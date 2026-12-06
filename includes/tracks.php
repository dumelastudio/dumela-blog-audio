<?php

namespace Dumela\BlogAudio;

defined( 'ABSPATH' ) || exit;

/** @return array{active:?array,candidate:?array} */
function track_state( int $post_id ): array {
	$stored = get_post_meta( $post_id, META_KEY, true );
	return array(
		'active'    => is_array( $stored['active'] ?? null ) ? $stored['active'] : null,
		'candidate' => is_array( $stored['candidate'] ?? null ) ? $stored['candidate'] : null,
	);
}

/** Bind audio to the saved article, including edits made outside this plugin. */
function post_hash( \WP_Post $post ): string {
	return hash( 'sha256', str_replace( array( "\r\n", "\r" ), "\n", $post->post_title . "\0" . $post->post_content ) );
}

function state_etag( array $state ): string {
	return hash( 'sha256', wp_json_encode( $state ) );
}

function has_legacy_player( string $html ): bool {
	return (bool) preg_match( '~(?:elevenlabs[-_]audio[-_]?native|elevenlabs-io-audio|elevenlabs\.io/player/audioNativeHelper\.js)~i', $html );
}

/** Only registered audio attachments and documented HTTPS playback URLs can be served. */
function track_url( array $track ): string {
	$attachment_id = (int) ( $track['attachment_id'] ?? 0 );
	if ( $attachment_id ) {
		$attachment = get_post( $attachment_id );
		if ( ! $attachment || 'attachment' !== $attachment->post_type || 'trash' === $attachment->post_status ||
			! in_array( $attachment->post_mime_type, array( 'audio/mpeg', 'audio/mp4', 'audio/x-m4a' ), true ) ) {
			return '';
		}
		$url = wp_get_attachment_url( $attachment_id );
		return $url ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
	}

	$url = $track['url'] ?? '';
	if ( ! is_string( $url ) || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) ||
		isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ||
		isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] );
	$path = $parts['path'] ?? '';
	if ( 'stream.mux.com' === $host ) {
		return preg_match( '~^/[A-Za-z0-9_-]{8,128}/audio\.m4a$~D', $path ) ? $url : '';
	}
	$allowed_hosts = (array) apply_filters( 'dumela_blog_audio_delivery_hosts', array() );
	if ( ! in_array( $host, $allowed_hosts, true ) || ! preg_match( '~^/[A-Za-z0-9_./-]+\.(?:mp3|m4a)$~iD', $path ) ||
		preg_match( '~(?:^|/)\.{1,2}(?:/|$)~', $path ) ) {
		return '';
	}
	return $url;
}

function track_current( ?array $track, \WP_Post $post ): bool {
	return is_string( $track['post_hash'] ?? null ) && hash_equals( post_hash( $post ), $track['post_hash'] );
}

/** @return array|\WP_Error */
function normalize_track( array $data, string $source_hash ) {
	$attachment_id = $data['attachment_id'] ?? 0;
	$locale = $data['locale'] ?? 'pt-BR';
	$url = $data['url'] ?? '';
	$voice = $data['voice'] ?? '';
	$duration = $data['duration'] ?? null;
	$peaks = array_key_exists( 'peaks', $data ) ? $data['peaks'] : array();
	$sample = $data['sample'] ?? false;
	$script_sha256 = $data['script_sha256'] ?? '';
	if ( ( ! is_string( $attachment_id ) && ! is_int( $attachment_id ) ) || ! preg_match( '/^[0-9]{1,12}$/D', (string) $attachment_id ) ||
		! is_string( $url ) || ! is_string( $locale ) || ! is_string( $voice ) || strlen( $voice ) > 120 ||
		! is_string( $script_sha256 ) || ( '' !== $script_sha256 && ! preg_match( '/^[a-f0-9]{64}$/D', $script_sha256 ) ) ||
		! preg_match( '/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8}){0,2}$/D', $locale ) ||
		! is_numeric( $duration ) || ! is_finite( (float) $duration ) || (float) $duration < 1 || (float) $duration > 21600 ||
		! is_array( $peaks ) || ( $peaks && count( $peaks ) < 8 ) || count( $peaks ) > 384 ||
		! in_array( $sample, array( true, false, 0, 1, '0', '1' ), true ) ) {
		return new \WP_Error( 'invalid_track', __( 'Confira duração, idioma, voz e forma de onda.', 'dumela-blog-audio' ), array( 'status' => 400 ) );
	}
	$normalized_peaks = array();
	foreach ( $peaks as $index => $peak ) {
		if ( $index !== count( $normalized_peaks ) ||
			( ! is_int( $peak ) && ! is_float( $peak ) ) || ! is_finite( (float) $peak ) || $peak < 0 || $peak > 1 ) {
			return new \WP_Error( 'invalid_track', __( 'Os picos devem ser números entre 0 e 1.', 'dumela-blog-audio' ), array( 'status' => 400 ) );
		}
		$normalized_peaks[] = round( (float) $peak, 4 );
	}
	$track = array(
		'attachment_id' => (int) $attachment_id,
		'url' => trim( $url ),
		'duration' => round( (float) $duration, 3 ),
		'peaks' => $normalized_peaks,
		'locale' => $locale,
		'voice' => sanitize_text_field( $voice ),
		'sample' => (bool) $sample,
		'post_hash' => $source_hash,
		'script_sha256' => $script_sha256,
	);
	if ( (bool) $track['attachment_id'] === (bool) $track['url'] || ! track_url( $track ) ||
		( $track['attachment_id'] && ! current_user_can( 'read_post', $track['attachment_id'] ) ) ) {
		return new \WP_Error( 'invalid_source', __( 'Informe um anexo MP3/M4A ou uma URL autorizada de áudio.', 'dumela-blog-audio' ), array( 'status' => 400 ) );
	}
	return $track;
}

function can_edit_track( int $post_id ): bool {
	return $post_id > 0 && 'post' === get_post_type( $post_id ) && current_user_can( 'edit_post', $post_id );
}

/** @return array|\WP_Error */
function get_editor_state( int $post_id ) {
	if ( ! can_edit_track( $post_id ) ) {
		return new \WP_Error( 'forbidden', __( 'Você precisa poder editar o post.', 'dumela-blog-audio' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'missing_post', __( 'O artigo não está mais disponível.', 'dumela-blog-audio' ), array( 'status' => 404 ) );
	}
	$state = track_state( $post_id );
	return $state + array(
		'post_hash' => post_hash( $post ),
		'etag' => state_etag( $state ),
		'active_current' => track_current( $state['active'], $post ),
		'candidate_current' => track_current( $state['candidate'], $post ),
	);
}

/** Apply one editorial action, protecting the article and state the editor reviewed. */
function change_track( int $post_id, string $action, string $source_hash, string $etag, array $data = array() ) {
	if ( ! can_edit_track( $post_id ) ) {
		return new \WP_Error( 'forbidden', __( 'Você precisa poder editar o post.', 'dumela-blog-audio' ), array( 'status' => 403 ) );
	}
	global $wpdb;
	$lock_key = hash_hmac( 'sha256', implode( ':', array( DB_NAME, $wpdb->posts, $post_id ) ), wp_salt( 'nonce' ) );
	$lock_path = trailingslashit( get_temp_dir() ) . 'dumela-blog-audio-' . $lock_key . '.lock';
	$lock = @fopen( $lock_path, 'c' );
	$busy = new \WP_Error( 'busy', __( 'A narração está indisponível para gravação neste momento. Tente novamente.', 'dumela-blog-audio' ), array( 'status' => 503 ) );
	if ( ! is_resource( $lock ) ) {
		return $busy;
	}
	$deadline = microtime( true ) + 2;
	try {
		do {
			if ( flock( $lock, LOCK_EX | LOCK_NB, $would_block ) ) {
				// Earlier permission checks may have primed this request's cache before the lock.
				wp_cache_delete( $post_id, 'posts' );
				wp_cache_delete( $post_id, 'post_meta' );
				return write_track( $post_id, $action, $source_hash, $etag, $data );
			}
			if ( ! $would_block ) {
				return $busy;
			}
			usleep( 50000 );
		} while ( microtime( true ) < $deadline );
		return $busy;
	} finally {
		// Closing releases the lock. Retain the file so waiting writers share one inode.
		fclose( $lock );
	}
}

/** Call with the post-specific lock held, including when creating its first meta row. */
function write_track( int $post_id, string $action, string $source_hash, string $etag, array $data ) {
	$state = get_editor_state( $post_id );
	if ( is_wp_error( $state ) ) {
		return $state;
	}
	if ( ! hash_equals( $state['post_hash'], $source_hash ) ) {
		return new \WP_Error( 'stale', __( 'O artigo ou a narração mudou. Recarregue o editor e confira a versão atual.', 'dumela-blog-audio' ), array( 'status' => 409 ) );
	}
	if ( 'stage' === $action ) {
		$track = normalize_track( $data, $source_hash );
		if ( is_wp_error( $track ) ) {
			return $track;
		}
		if ( $track === $state['active'] || $track === $state['candidate'] ) {
			return $state;
		}
	}
	if ( ! hash_equals( $state['etag'], $etag ) ) {
		return new \WP_Error( 'stale', __( 'A narração mudou. Recarregue o editor e confira a versão atual.', 'dumela-blog-audio' ), array( 'status' => 409 ) );
	}
	if ( in_array( $action, array( 'approve', 'withdraw' ), true ) && ! current_user_can( 'publish_posts' ) ) {
		return new \WP_Error( 'forbidden', __( 'A aprovação da narração exige permissão para publicar posts.', 'dumela-blog-audio' ), array( 'status' => 403 ) );
	}
	$previous = get_post_meta( $post_id, META_KEY, true );
	$next = array( 'active' => $state['active'], 'candidate' => $state['candidate'] );
	switch ( $action ) {
		case 'stage':
			$next['candidate'] = $track;
			break;
		case 'approve':
			$post = get_post( $post_id );
			if ( ! $post instanceof \WP_Post || ! $state['candidate_current'] || ! track_url( $state['candidate'] ) || has_legacy_player( $post->post_content ) ) {
				return new \WP_Error( 'not_ready', __( 'Confira a faixa da versão atual e substitua o player anterior, se houver, antes de aprovar.', 'dumela-blog-audio' ), array( 'status' => 409 ) );
			}
			$next['active'] = $next['candidate'];
			$next['candidate'] = null;
			break;
		case 'withdraw':
			$next['active'] = null;
			break;
		case 'discard':
			$next['candidate'] = null;
			break;
		default:
			return new \WP_Error( 'invalid_action', __( 'Ação de narração desconhecida.', 'dumela-blog-audio' ), array( 'status' => 400 ) );
	}
	if ( hash_equals( $etag, state_etag( $next ) ) ) {
		return $state;
	}
	$result = $previous ? update_post_meta( $post_id, META_KEY, wp_slash( $next ), $previous ) : add_post_meta( $post_id, META_KEY, wp_slash( $next ), true );
	if ( ! $result && track_state( $post_id ) !== $next ) {
		return new \WP_Error( 'stale', __( 'A narração mudou durante a gravação. Recarregue o editor.', 'dumela-blog-audio' ), array( 'status' => 409 ) );
	}
	if ( $state['active'] !== $next['active'] ) {
		do_action( 'litespeed_purge_post', $post_id );
	}
	return get_editor_state( $post_id );
}

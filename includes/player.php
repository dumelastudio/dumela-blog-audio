<?php

namespace Dumela\BlogAudio;

defined( 'ABSPATH' ) || exit;

function preview_access_allowed( int $post_id ): bool {
	return is_user_logged_in() && can_edit_track( $post_id );
}

function candidate_preview_nonce_valid( int $post_id ): bool {
	$token = $_GET[ PREVIEW_PARAM ] ?? null;
	return is_string( $token ) && (bool) wp_verify_nonce( wp_unslash( $token ), preview_action( $post_id ) );
}

function protect_preview_cache(): void {
	if ( ! is_preview() || ! player_post() ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	if ( ! headers_sent() ) {
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
	}
	do_action( 'litespeed_control_set_nocache', 'Dumela blog audio preview' );
}

function player_post(): ?\WP_Post {
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || ! is_singular( 'post' ) ||
		( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return null;
	}
	$post = get_queried_object();
	return $post instanceof \WP_Post ? $post : null;
}

function playable_track( \WP_Post $post ): ?array {
	if ( post_password_required( $post ) || has_legacy_player( $post->post_content ) ) {
		return null;
	}
	$preview = is_preview();
	if ( $preview ? ! preview_access_allowed( $post->ID ) : 'publish' !== $post->post_status ) {
		return null;
	}
	$state = track_state( $post->ID );
	if ( $preview && array_key_exists( PREVIEW_PARAM, $_GET ) ) {
		$tracks = candidate_preview_nonce_valid( $post->ID ) ? array( $state['candidate'] ) : array();
	} elseif ( $preview ) {
		$tracks = array( $state['active'], $state['candidate'] );
	} else {
		$tracks = array( $state['active'] );
	}
	foreach ( $tracks as $track ) {
		if ( track_current( $track, $post ) && track_url( $track ) ) {
			return $track;
		}
	}
	return null;
}

function enqueue_player(): void {
	$post = player_post();
	if ( ! $post || ! playable_track( $post ) ) {
		return;
	}
	wp_enqueue_style( 'dumela-blog-audio', plugins_url( 'assets/player.css', PLUGIN_FILE ), array(), VERSION );
	wp_enqueue_script( 'dumela-blog-audio', plugins_url( 'assets/player.js', PLUGIN_FILE ), array(), VERSION, true );
}

function prepend_player( string $content ): string {
	$post = player_post();
	if ( ! $post || ! in_the_loop() || ! is_main_query() || (int) get_the_ID() !== $post->ID ||
		false !== strpos( $content, 'data-dba-audio' ) || has_legacy_player( $content ) ) {
		return $content;
	}
	if ( is_preview() ) {
		// A preview can replace the loop's title or content with an autosave.
		$rendered_post = get_post();
		if ( ! $rendered_post instanceof \WP_Post || ! hash_equals( post_hash( $post ), post_hash( $rendered_post ) ) ) {
			return $content;
		}
	}
	$track = playable_track( $post );
	return $track ? render_player( $post, $track ) . $content : $content;
}

function render_player( \WP_Post $post, array $track ): string {
	$minutes = floor( $track['duration'] / 60 );
	$seconds = (int) $track['duration'] % 60;
	$label = $track['sample'] ? __( 'Ouvir trecho do artigo', 'dumela-blog-audio' ) : __( 'Ouvir o artigo', 'dumela-blog-audio' );
	$short_label = $track['sample'] ? __( 'Ouvir trecho', 'dumela-blog-audio' ) : $label;
	$source = track_url( $track );
	ob_start();
	?>
	<div class="dumela-blog-audio" role="group" aria-label="<?php esc_attr_e( 'Player de narração do artigo', 'dumela-blog-audio' ); ?>" data-dba-duration="<?php echo esc_attr( $track['duration'] ); ?>" data-dba-peaks="<?php echo esc_attr( wp_json_encode( $track['peaks'] ) ); ?>">
		<div data-dba-controls hidden>
			<button data-dba-play type="button" aria-label="<?php echo esc_attr( $label ); ?>">
				<span data-dba-play-icon aria-hidden="true">
					<svg data-dba-icon-play viewBox="0 0 24 24" focusable="false"><path fill="currentColor" d="M8 5.9v12.2a.8.8 0 0 0 1.2.7l9.1-6.1a.84.84 0 0 0 0-1.4L9.2 5.2a.8.8 0 0 0-1.2.7Z"/></svg>
					<svg data-dba-icon-pause viewBox="0 0 24 24" focusable="false"><path fill="currentColor" d="M7 5h2.75A1.25 1.25 0 0 1 11 6.25v11.5A1.25 1.25 0 0 1 9.75 19H7a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm7.25 0H17a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-2.75A1.25 1.25 0 0 1 13 17.75V6.25A1.25 1.25 0 0 1 14.25 5Z"/></svg>
				</span>
				<span data-dba-label><?php echo esc_html( $label ); ?></span>
			</button>
			<div data-dba-transport>
				<button data-dba-back type="button" aria-label="<?php esc_attr_e( 'Voltar 15 segundos', 'dumela-blog-audio' ); ?>" title="<?php esc_attr_e( 'Voltar 15 segundos', 'dumela-blog-audio' ); ?>" aria-disabled="true">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M4 11a8 8 0 1 1 3.5 7.9M4 5v6h6" stroke="currentColor" fill="none" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round"/>
						<text x="13" y="15.5" text-anchor="middle" font-size="8" font-weight="700" fill="currentColor">15</text>
					</svg>
				</button>
				<button data-dba-forward type="button" aria-label="<?php esc_attr_e( 'Avançar 15 segundos', 'dumela-blog-audio' ); ?>" title="<?php esc_attr_e( 'Avançar 15 segundos', 'dumela-blog-audio' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M20 11a8 8 0 1 0-3.5 7.9M20 5v6h-6" stroke="currentColor" fill="none" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round"/>
						<text x="11" y="15.5" text-anchor="middle" font-size="8" font-weight="700" fill="currentColor">15</text>
					</svg>
				</button>
			</div>
			<div data-dba-timeline>
				<span data-dba-caption aria-hidden="true"><span data-dba-caption-full><?php echo esc_html( $label ); ?></span><span data-dba-caption-short><?php echo esc_html( $short_label ); ?></span></span>
				<div data-dba-track>
					<div data-dba-wave aria-hidden="true"></div>
					<input data-dba-progress type="range" min="0" max="<?php echo esc_attr( $track['duration'] ); ?>" step="0.1" value="0" aria-label="<?php esc_attr_e( 'Posição na narração', 'dumela-blog-audio' ); ?>">
				</div>
				<span data-dba-clock aria-hidden="true"><span data-dba-elapsed>0:00</span><span>/</span><span data-dba-duration><?php echo esc_html( sprintf( '%d:%02d', $minutes, $seconds ) ); ?></span></span>
			</div>
			<span data-dba-cover aria-hidden="true"><?php echo get_the_post_thumbnail( $post, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '46px' ) ); ?></span>
			<div data-dba-speed-wrap>
				<button type="button" data-dba-speed aria-label="<?php esc_attr_e( 'Velocidade de reprodução: 1×', 'dumela-blog-audio' ); ?>" aria-haspopup="menu" aria-expanded="false" aria-controls="<?php echo esc_attr( 'dba-speed-' . $post->ID ); ?>">1×</button>
				<div id="<?php echo esc_attr( 'dba-speed-' . $post->ID ); ?>" data-dba-speed-menu role="menu" aria-label="<?php esc_attr_e( 'Velocidade de reprodução', 'dumela-blog-audio' ); ?>" hidden>
					<?php for ( $step = 10; $step <= 20; ++$step ) : ?>
						<?php $rate = $step / 10; ?>
						<button type="button" role="menuitemradio" tabindex="-1" aria-checked="<?php echo $step === 10 ? 'true' : 'false'; ?>" data-dba-rate="<?php echo esc_attr( $rate ); ?>"><?php echo esc_html( str_replace( '.', ',', (string) $rate ) . '×' ); ?></button>
					<?php endfor; ?>
				</div>
			</div>
		</div>
		<audio data-dba-audio data-src="<?php echo esc_url( $source ); ?>" preload="none" lang="<?php echo esc_attr( $track['locale'] ); ?>" hidden></audio>
		<span data-dba-status role="status" aria-live="polite"></span>
		<noscript><audio aria-label="<?php echo esc_attr( $label ); ?>" controls preload="none" src="<?php echo esc_url( $source ); ?>" lang="<?php echo esc_attr( $track['locale'] ); ?>"></audio></noscript>
	</div>
	<?php
	return (string) ob_get_clean();
}

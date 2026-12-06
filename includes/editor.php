<?php

namespace Dumela\BlogAudio;

defined( 'ABSPATH' ) || exit;

const EDITOR_FORM = 'dumela-blog-audio-editor';
const PREVIEW_PARAM = 'dumela_blog_audio_preview';

function add_editor_box(): void {
	add_meta_box( 'dumela-blog-audio', __( 'Narração Dumela', 'dumela-blog-audio' ), __NAMESPACE__ . '\\render_editor_box', 'post', 'normal', 'default' );
}

function preview_action( int $post_id ): string {
	return 'dumela_blog_audio_preview_' . $post_id;
}

function render_editor_box( \WP_Post $post ): void {
	$state = get_editor_state( $post->ID );
	if ( is_wp_error( $state ) ) {
		return;
	}
	$track = $state['candidate'] ?? array();
	$can_approve = current_user_can( 'publish_posts' );
	$approved_preview_url = $state['active_current'] && track_url( $state['active'] ) ?
		get_preview_post_link( $post ) : null;
	$candidate_preview_url = $state['candidate_current'] && track_url( $track ) ?
		get_preview_post_link( $post, array( PREVIEW_PARAM => wp_create_nonce( preview_action( $post->ID ) ) ) ) : null;
	?>
	<p><?php esc_html_e( 'Salve o texto do artigo antes de anexar a narração. A faixa fica em revisão até receber aprovação.', 'dumela-blog-audio' ); ?></p>
	<?php if ( $state['active'] ) : ?>
		<p><strong><?php echo $state['active_current'] ? esc_html__( 'Faixa aprovada para esta versão.', 'dumela-blog-audio' ) : esc_html__( 'O texto mudou. Gere uma nova faixa para voltar a exibir a narração.', 'dumela-blog-audio' ); ?></strong>
		<?php if ( $approved_preview_url ) : ?>
			<a href="<?php echo esc_url( $approved_preview_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ouvir faixa aprovada na prévia', 'dumela-blog-audio' ); ?></a>
		<?php endif; ?>
		<?php if ( $can_approve ) : ?>
			<button class="button" type="submit" form="<?php echo esc_attr( EDITOR_FORM ); ?>" name="track_action" value="withdraw" formnovalidate><?php esc_html_e( 'Retirar faixa aprovada', 'dumela-blog-audio' ); ?></button>
		<?php endif; ?>
		</p>
	<?php endif; ?>
	<?php if ( $state['candidate'] ) : ?>
		<p><strong><?php echo $state['candidate_current'] ? esc_html__( 'Faixa aguardando aprovação.', 'dumela-blog-audio' ) : esc_html__( 'Faixa em revisão de uma versão anterior.', 'dumela-blog-audio' ); ?></strong>
		<?php if ( $candidate_preview_url ) : ?>
			<a href="<?php echo esc_url( $candidate_preview_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ouvir na prévia do artigo', 'dumela-blog-audio' ); ?></a>
		<?php endif; ?>
		<?php if ( $can_approve && $state['candidate_current'] ) : ?>
			<button class="button" type="submit" form="<?php echo esc_attr( EDITOR_FORM ); ?>" name="track_action" value="approve" formnovalidate><?php esc_html_e( 'Aprovar faixa para o artigo', 'dumela-blog-audio' ); ?></button>
		<?php endif; ?>
		<button class="button" type="submit" form="<?php echo esc_attr( EDITOR_FORM ); ?>" name="track_action" value="discard" formnovalidate><?php esc_html_e( 'Descartar faixa em revisão', 'dumela-blog-audio' ); ?></button>
		</p>
	<?php endif; ?>
	<table class="form-table" role="presentation"><tbody>
	<tr><th><label for="dba-attachment"><?php esc_html_e( 'ID do anexo de áudio', 'dumela-blog-audio' ); ?></label></th><td>
		<input id="dba-attachment" name="attachment_id" form="<?php echo esc_attr( EDITOR_FORM ); ?>" type="number" min="1" value="<?php echo esc_attr( ( $track['attachment_id'] ?? 0 ) ?: '' ); ?>">
		<p class="description"><?php esc_html_e( 'Anexo MP3 ou M4A da Biblioteca de Mídia. Use este campo ou a URL.', 'dumela-blog-audio' ); ?></p>
	</td></tr>
	<tr><th><label for="dba-url"><?php esc_html_e( 'URL do áudio', 'dumela-blog-audio' ); ?></label></th><td>
		<input id="dba-url" name="url" form="<?php echo esc_attr( EDITOR_FORM ); ?>" type="url" class="large-text" value="<?php echo esc_attr( $track['url'] ?? '' ); ?>">
		<p class="description"><?php esc_html_e( 'Use o arquivo audio.m4a do Mux ou um MP3/M4A de um servidor autorizado.', 'dumela-blog-audio' ); ?></p>
	</td></tr>
	<tr><th><label for="dba-duration"><?php esc_html_e( 'Duração em segundos', 'dumela-blog-audio' ); ?></label></th><td>
		<input id="dba-duration" name="duration" form="<?php echo esc_attr( EDITOR_FORM ); ?>" type="number" min="1" max="21600" step="0.001" required value="<?php echo esc_attr( $track['duration'] ?? '' ); ?>">
	</td></tr>
	<tr><th><label for="dba-peaks"><?php esc_html_e( 'Picos de áudio em JSON', 'dumela-blog-audio' ); ?></label></th><td>
		<textarea id="dba-peaks" name="peaks" form="<?php echo esc_attr( EDITOR_FORM ); ?>" class="large-text code" rows="3"><?php echo esc_textarea( ! empty( $track['peaks'] ) ? wp_json_encode( $track['peaks'] ) : '' ); ?></textarea>
		<p class="description"><?php esc_html_e( 'Opcional. Cole uma lista de 8 a 384 números entre 0 e 1 para exibir a forma de onda.', 'dumela-blog-audio' ); ?></p>
	</td></tr>
	<tr><th><label for="dba-voice"><?php esc_html_e( 'Voz', 'dumela-blog-audio' ); ?></label></th><td>
		<input id="dba-voice" name="voice" form="<?php echo esc_attr( EDITOR_FORM ); ?>" type="text" class="regular-text" maxlength="120" value="<?php echo esc_attr( $track['voice'] ?? '' ); ?>">
	</td></tr>
	<tr><th><label for="dba-locale"><?php esc_html_e( 'Idioma', 'dumela-blog-audio' ); ?></label></th><td>
		<input id="dba-locale" name="locale" form="<?php echo esc_attr( EDITOR_FORM ); ?>" type="text" maxlength="21" required value="<?php echo esc_attr( $track['locale'] ?? 'pt-BR' ); ?>">
	</td></tr>
	<tr><th><label for="dba-script-sha256"><?php esc_html_e( 'SHA-256 do roteiro', 'dumela-blog-audio' ); ?></label></th><td>
		<input id="dba-script-sha256" name="script_sha256" form="<?php echo esc_attr( EDITOR_FORM ); ?>" type="text" class="regular-text code" spellcheck="false" maxlength="64" pattern="[a-f0-9]{64}" value="<?php echo esc_attr( $track['script_sha256'] ?? '' ); ?>">
		<p class="description"><?php esc_html_e( 'Opcional. Use finalSpokenSha256 se o manifesto inclui a assinatura sonora nesse campo. Caso contrário, use scriptSha256, se disponível.', 'dumela-blog-audio' ); ?></p>
	</td></tr>
	<tr><th><?php esc_html_e( 'Tipo de faixa', 'dumela-blog-audio' ); ?></th><td>
		<label><input name="sample" form="<?php echo esc_attr( EDITOR_FORM ); ?>" type="checkbox" value="1" <?php checked( ! empty( $track['sample'] ) ); ?>> <?php esc_html_e( 'Trecho demonstrativo', 'dumela-blog-audio' ); ?></label>
	</td></tr>
	</tbody></table>
	<p><button class="button button-primary" type="submit" form="<?php echo esc_attr( EDITOR_FORM ); ?>" name="track_action" value="stage"><?php esc_html_e( 'Salvar faixa para revisão', 'dumela-blog-audio' ); ?></button></p>
	<?php
}

/** Separate form keeps audio review actions from submitting or publishing the article. */
function render_editor_form(): void {
	global $post;
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->base || ! $post instanceof \WP_Post ) {
		return;
	}
	$state = get_editor_state( $post->ID );
	if ( is_wp_error( $state ) ) {
		return;
	}
	?>
	<form id="<?php echo esc_attr( EDITOR_FORM ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'dumela_blog_audio_' . $post->ID, '_dba_nonce', false ); ?>
		<input type="hidden" name="action" value="dumela_blog_audio">
		<input type="hidden" name="post_id" value="<?php echo esc_attr( $post->ID ); ?>">
		<input type="hidden" name="post_hash" value="<?php echo esc_attr( $state['post_hash'] ); ?>">
		<input type="hidden" name="etag" value="<?php echo esc_attr( $state['etag'] ); ?>">
	</form>
	<?php
}

function submit_editor_form(): void {
	$values = wp_unslash( $_POST );
	$post_id = isset( $values['post_id'] ) && is_string( $values['post_id'] ) ? absint( $values['post_id'] ) : 0;
	if ( ! can_edit_track( $post_id ) ) {
		wp_die( esc_html__( 'Você precisa poder editar o post.', 'dumela-blog-audio' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dumela_blog_audio_' . $post_id, '_dba_nonce' );
	$string = static function ( string $key ) use ( $values ): string {
		return is_string( $values[ $key ] ?? null ) ? trim( $values[ $key ] ) : '';
	};
	$peaks = $string( 'peaks' );
	$result = change_track( $post_id, $string( 'track_action' ), $string( 'post_hash' ), $string( 'etag' ), array(
		'attachment_id' => $string( 'attachment_id' ) ?: 0,
		'url' => $string( 'url' ),
		'duration' => $string( 'duration' ),
		'peaks' => '' === $peaks ? array() : json_decode( $peaks, false, 8 ),
		'voice' => $string( 'voice' ),
		'locale' => $string( 'locale' ),
		'sample' => '1' === $string( 'sample' ),
		'script_sha256' => $string( 'script_sha256' ),
	) );
	$notice = is_wp_error( $result ) ? $result->get_error_code() : 'saved';
	wp_safe_redirect( add_query_arg( 'dba_notice', $notice, get_edit_post_link( $post_id, 'raw' ) ) );
	exit;
}

function editor_notice(): void {
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->base || 'post' !== $screen->post_type || ! is_string( $_GET['dba_notice'] ?? null ) ) {
		return;
	}
	$notice = sanitize_key( wp_unslash( $_GET['dba_notice'] ) );
	$messages = array(
		'saved' => __( 'Narração atualizada.', 'dumela-blog-audio' ),
		'stale' => __( 'O post ou a narração mudou. Reabra o editor e confira a versão atual.', 'dumela-blog-audio' ),
		'busy' => __( 'A narração está indisponível para gravação neste momento. Tente novamente.', 'dumela-blog-audio' ),
		'forbidden' => __( 'Essa ação exige permissão para publicar posts.', 'dumela-blog-audio' ),
		'invalid_source' => __( 'Selecione um anexo MP3/M4A ou uma URL autorizada de áudio.', 'dumela-blog-audio' ),
		'invalid_track' => __( 'Confira a duração, o idioma, a voz, os picos e o SHA-256 do roteiro.', 'dumela-blog-audio' ),
		'invalid_action' => __( 'A ação de narração é inválida.', 'dumela-blog-audio' ),
		'not_ready' => __( 'Confira se a faixa é da versão atual. Se houver um player anterior, retire o embed antigo antes de aprovar.', 'dumela-blog-audio' ),
	);
	if ( isset( $messages[ $notice ] ) ) {
		printf( '<div class="notice %s is-dismissible"><p>%s</p></div>', 'saved' === $notice ? 'notice-success' : 'notice-error', esc_html( $messages[ $notice ] ) );
	}
}

function register_editor_routes(): void {
	$permission = static function ( \WP_REST_Request $request ): bool {
		return can_edit_track( (int) $request['id'] );
	};
	$respond = static function ( $result ) {
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$response = new \WP_REST_Response( $result );
		$response->header( 'Cache-Control', 'private, no-store' );
		return $response;
	};
	register_rest_route( 'dumela-blog-audio/v1', '/posts/(?P<id>\d+)', array(
		array(
			'methods' => \WP_REST_Server::READABLE,
			'permission_callback' => $permission,
			'callback' => static function ( \WP_REST_Request $request ) use ( $respond ) {
				return $respond( get_editor_state( (int) $request['id'] ) );
			},
		),
		array(
			'methods' => \WP_REST_Server::CREATABLE,
			'permission_callback' => $permission,
			'callback' => static function ( \WP_REST_Request $request ) use ( $respond ) {
				$body = $request->get_json_params();
				if ( ! is_string( $body['action'] ?? null ) || ! is_string( $body['post_hash'] ?? null ) || ! is_string( $body['etag'] ?? null ) ||
					( isset( $body['track'] ) && ! is_array( $body['track'] ) ) ) {
					return new \WP_Error( 'invalid_request', __( 'Informe ação, versão do post e versão da narração em JSON.', 'dumela-blog-audio' ), array( 'status' => 400 ) );
				}
				return $respond( change_track( (int) $request['id'], $body['action'], $body['post_hash'], $body['etag'], $body['track'] ?? array() ) );
			},
		),
	) );
}

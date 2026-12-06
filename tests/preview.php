<?php
/** Standalone CLI fixture for preview permissions and track selection. */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

class WP_Post {
	public $ID = 42;
	public $post_type = 'post';
	public $post_status;
	public $post_title = 'Título salvo';
	public $post_content = '<p>Artigo salvo.</p>';

	public function __construct( string $status ) {
		$this->post_status = $status;
	}
}

function add_action( ...$unused ) {}
function add_filter( ...$unused ) {}
function is_preview() { return $GLOBALS['preview']; }
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function is_admin() { return $GLOBALS['admin']; }
function wp_doing_ajax() { return $GLOBALS['ajax']; }
function is_feed() { return $GLOBALS['feed']; }
function is_embed() { return $GLOBALS['embed']; }
function is_singular( $type ) { return $GLOBALS['singular'] && 'post' === $type; }
function in_the_loop() { return $GLOBALS['loop']; }
function is_main_query() { return $GLOBALS['main']; }
function get_queried_object() { return $GLOBALS['queried']; }
function get_the_ID() { return $GLOBALS['rendered']->ID; }
function get_post( $id = null ) { return null === $id ? $GLOBALS['rendered'] : $GLOBALS['queried']; }
function get_post_type( $id ) { return 42 === $id ? 'post' : false; }
function get_post_meta( ...$unused ) { return $GLOBALS['tracks']; }
function post_password_required( $post ) { return $GLOBALS['password']; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_unslash( $value ) { return stripslashes( $value ); }
function wp_create_nonce( $action ) { return 'fixture-' . $action; }
function wp_verify_nonce( $token, $action ) { return wp_create_nonce( $action ) === $token; }
function get_preview_post_link( $post, $query = array() ) {
	return 'https://preview.invalid/?' . http_build_query( array( 'p' => $post->ID, 'preview' => 'true' ) + $query );
}
function is_wp_error( $value ) { return false; }
function current_user_can( $capability, $id = null ) {
	return 'edit_post' === $capability && 42 === $id && $GLOBALS['may_edit'];
}
function do_action( $name, ...$unused ) { $GLOBALS['actions'][] = $name; }
function nocache_headers() { ++$GLOBALS['nocache']; }
function __( $text, $domain ) { return $text; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $text, $domain ) { return esc_html( $text ); }
function esc_html_e( $text, $domain ) { echo esc_html( $text ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_attr_e( $text, $domain ) { echo esc_attr( $text ); }
function esc_textarea( $text ) { return esc_html( $text ); }
function esc_url( $text ) { return esc_attr( $text ); }
function checked( $value ) {}
function get_the_post_thumbnail( ...$unused ) { return ''; }

require dirname( __DIR__ ) . '/dumela-blog-audio.php';

use const Dumela\BlogAudio\PREVIEW_PARAM;
use function Dumela\BlogAudio\playable_track;
use function Dumela\BlogAudio\post_hash;
use function Dumela\BlogAudio\prepend_player;
use function Dumela\BlogAudio\protect_preview_cache;
use function Dumela\BlogAudio\preview_action;
use function Dumela\BlogAudio\render_editor_box;

function view( string $status, bool $preview, bool $logged_in, bool $may_edit ): void {
	$GLOBALS['queried'] = new WP_Post( $status );
	$GLOBALS['rendered'] = $GLOBALS['queried'];
	$GLOBALS['preview'] = $preview;
	$GLOBALS['logged_in'] = $logged_in;
	$GLOBALS['may_edit'] = $may_edit;
	foreach ( array( 'admin', 'ajax', 'feed', 'embed', 'password' ) as $flag ) {
		$GLOBALS[ $flag ] = false;
	}
	foreach ( array( 'singular', 'loop', 'main' ) as $flag ) {
		$GLOBALS[ $flag ] = true;
	}
	$GLOBALS['tracks'] = array(
		'active'    => track( 'approved01' ),
		'candidate' => track( 'candidate1' ),
	);
	$_GET = array();
}

function track( string $slug ): array {
	return array(
		'url'          => 'https://stream.mux.com/' . $slug . '/audio.m4a',
		'post_hash'    => post_hash( $GLOBALS['queried'] ),
		'locale'       => 'pt-BR',
		'duration'     => 15,
		'sample'       => false,
		'peaks'        => array_fill( 0, 8, 0.5 ),
	);
}

function expect( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
	++$GLOBALS['checks'];
}

function expect_track( ?string $kind, string $message ): void {
	$want = $kind ? $GLOBALS['tracks'][ $kind ] : null;
	expect( $want === playable_track( $GLOBALS['queried'] ), $message );
}

$GLOBALS['checks'] = 0;
$GLOBALS['actions'] = array();
$GLOBALS['nocache'] = 0;

view( 'publish', false, false, false );
expect_track( 'active', 'A página publicada continua com a faixa aprovada.' );
protect_preview_cache();
expect( 0 === $GLOBALS['nocache'] && ! defined( 'DONOTCACHEPAGE' ), 'A página pública continua cacheável.' );
$GLOBALS['tracks']['active'] = null;
expect_track( null, 'Uma faixa candidata não sai na página pública.' );
$_GET[ PREVIEW_PARAM ] = wp_create_nonce( preview_action( 42 ) );
expect_track( null, 'Nonce sem modo prévia não publica candidata.' );

foreach ( array( 'draft', 'future', 'pending', 'publish' ) as $status ) {
	view( $status, true, true, true );
	expect_track( 'active', 'Prévia de ' . $status . ' prefere aprovada.' );
	$GLOBALS['tracks']['active'] = null;
	expect_track( 'candidate', 'Prévia de ' . $status . ' usa candidata quando não há aprovada.' );
	$GLOBALS['tracks']['active'] = track( 'approved01' );
	$GLOBALS['tracks']['active']['post_hash'] = str_repeat( 'a', 64 );
	expect_track( 'candidate', 'Prévia usa candidata compatível quando a aprovada está desatualizada.' );
	$GLOBALS['tracks']['candidate']['post_hash'] = str_repeat( 'a', 64 );
	expect_track( null, 'Prévia exclui as duas faixas quando o texto mudou.' );
}

foreach ( array( 'draft', 'future', 'pending' ) as $status ) {
	view( $status, false, true, true );
	expect_track( null, 'Permalink normal de post ' . $status . ' não recebe player, mesmo para editor.' );
	view( $status, true, false, true );
	expect_track( null, 'Prévia requer sessão autenticada.' );
	view( $status, true, true, false );
	$_GET[ PREVIEW_PARAM ] = wp_create_nonce( preview_action( 42 ) );
	expect_track( null, 'Prévia requer permissão de edição do post, mesmo com nonce.' );
}

view( 'draft', true, true, true );
$_GET[ PREVIEW_PARAM ] = wp_create_nonce( preview_action( 42 ) );
expect_track( 'candidate', 'Link explícito escolhe a candidata quando a aprovada também existe.' );
$_GET[ PREVIEW_PARAM ] = wp_create_nonce( preview_action( 84 ) );
expect_track( null, 'Nonce de outro post não autoriza revisão.' );
$_GET[ PREVIEW_PARAM ] = array( wp_create_nonce( preview_action( 42 ) ) );
expect_track( null, 'Nonce enviado em formato inválido não autoriza revisão.' );
$_GET[ PREVIEW_PARAM ] = wp_create_nonce( preview_action( 42 ) );
$GLOBALS['tracks']['candidate'] = null;
expect_track( null, 'Link da candidata não substitui silenciosamente uma candidata ausente.' );

view( 'future', true, true, true );
protect_preview_cache();
expect( DONOTCACHEPAGE && 1 === $GLOBALS['nocache'] &&
	in_array( 'litespeed_control_set_nocache', $GLOBALS['actions'], true ), 'Prévia nativa sai do cache WordPress/LiteSpeed.' );
$html = $GLOBALS['queried']->post_content;
expect( false !== strpos( prepend_player( $html ), 'data-dba-audio' ), 'O player entra no conteúdo principal da prévia.' );
$GLOBALS['rendered'] = clone $GLOBALS['queried'];
$GLOBALS['rendered']->post_title = 'Título do autosave';
expect( $html === prepend_player( $html ), 'Título diferente na versão renderizada impede o player.' );
$GLOBALS['rendered'] = clone $GLOBALS['queried'];
$GLOBALS['rendered']->post_content = '<p>Texto modificado no autosave.</p>';
expect( $GLOBALS['rendered']->post_content === prepend_player( $GLOBALS['rendered']->post_content ), 'Corpo diferente no autosave impede o player.' );

view( 'draft', true, true, true );
$GLOBALS['password'] = true;
expect_track( null, 'Artigo protegido por senha mantém a proteção.' );
view( 'draft', true, true, true );
$GLOBALS['queried']->post_content .= '<div class="elevenlabs-io-audio"></div>';
$GLOBALS['tracks']['active'] = track( 'approved01' );
expect_track( null, 'Um embed legado continua incompatível com um segundo player.' );

foreach ( array( 'admin', 'ajax', 'feed', 'embed' ) as $flag ) {
	view( 'draft', true, true, true );
	$GLOBALS[ $flag ] = true;
	expect( $html === prepend_player( $html ), 'Player fica ausente em ' . $flag . '.' );
}
foreach ( array( 'singular', 'loop', 'main' ) as $flag ) {
	view( 'draft', true, true, true );
	$GLOBALS[ $flag ] = false;
	expect( $html === prepend_player( $html ), 'Player fica ausente fora de ' . $flag . '.' );
}

view( 'draft', true, true, true );
ob_start();
render_editor_box( $GLOBALS['queried'] );
$editor = ob_get_clean();
expect( false !== strpos( $editor, 'preview=true" target="_blank" rel="noopener noreferrer">Ouvir faixa aprovada' ), 'O box dá acesso à prévia padrão da faixa aprovada.' );
expect( false !== strpos( $editor, 'dumela_blog_audio_preview=fixture-dumela_blog_audio_preview_42' ), 'O box preserva o link explícito de candidata com nonce.' );

define( 'REST_REQUEST', true );
expect( $html === prepend_player( $html ), 'Player fica ausente no REST.' );

echo 'PASS: ' . $GLOBALS['checks'] . " verificações de prévia de áudio\n";

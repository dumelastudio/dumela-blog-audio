<?php
/**
 * Plugin Name: Dumela Blog Audio
 * Description: Adicione narração aos artigos com player de áudio e revisão no editor.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Dumela
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: dumela-blog-audio
 */

namespace Dumela\BlogAudio;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.0.0';
const PLUGIN_FILE = __FILE__;
const META_KEY = '_dumela_blog_audio';

require_once __DIR__ . '/includes/tracks.php';
require_once __DIR__ . '/includes/editor.php';
require_once __DIR__ . '/includes/player.php';

add_action( 'add_meta_boxes_post', __NAMESPACE__ . '\\add_editor_box' );
add_action( 'admin_footer', __NAMESPACE__ . '\\render_editor_form' );
add_action( 'admin_post_dumela_blog_audio', __NAMESPACE__ . '\\submit_editor_form' );
add_action( 'admin_notices', __NAMESPACE__ . '\\editor_notice' );
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_editor_routes' );
add_action( 'template_redirect', __NAMESPACE__ . '\\protect_preview_cache' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_player' );
add_filter( 'script_loader_tag', __NAMESPACE__ . '\\player_asset_tag', 20, 2 );
add_filter( 'style_loader_tag', __NAMESPACE__ . '\\player_asset_tag', 20, 2 );
// Prepend after standard WordPress formatting and reading-time plugins.
add_filter( 'the_content', __NAMESPACE__ . '\\prepend_player', 120 );

/** Keep the small UI assets available before interaction, including for cached guests. */
function player_asset_tag( string $html, string $handle ): string {
	if ( 'dumela-blog-audio' !== $handle ) {
		return $html;
	}
	$tag = new \WP_HTML_Tag_Processor( $html );
	if ( $tag->next_tag() ) {
		$tag->set_attribute( 'data-no-optimize', '1' );
		if ( 'SCRIPT' === $tag->get_tag() ) {
			$tag->set_attribute( 'data-no-defer', '1' );
		}
	}
	return $tag->get_updated_html();
}


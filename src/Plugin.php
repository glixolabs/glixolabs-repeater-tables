<?php
/**
 * Plugin wiring: the widget registration and the Plugins-screen link. No admin pages, options or notices (spec section 4).
 *
 * @package GlixoLabs\RepeaterTables
 */

namespace GlixoLabs\RepeaterTables;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks the plugin into WordPress and Elementor.
 */
final class Plugin {

	/**
	 * The docs page; the editor states link to its anchors.
	 */
	const DOCS_URL = 'https://glixolabs.com/docs/repeater-tables/';

	/**
	 * The product page; the upgrade note links to it (confirmed Oct 19, spec section 13).
	 */
	const PRODUCT_URL = 'https://glixolabs.com/repeater-tables/';

	/**
	 * Handle of assets/css/table.css, the only free asset.
	 */
	const STYLE_HANDLE = 'glrt-table';

	/**
	 * Add the hooks. Nothing here detects field plugins: detection is lazy (Fields::status()).
	 */
	public static function boot() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/editor/before_enqueue_styles', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GLRT_FILE ), array( __CLASS__, 'plugin_action_links' ) );
	}

	/**
	 * Register (never enqueue) the stylesheet; the widget's get_style_depends() makes Elementor enqueue it where the
	 * widget renders, so pages without the widget load nothing.
	 */
	public static function register_assets() {
		wp_register_style( self::STYLE_HANDLE, plugins_url( 'assets/css/table.css', GLRT_FILE ), array(), GLRT_VERSION );
	}

	/**
	 * Register the widget with Elementor.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor's widgets manager.
	 */
	public static function register_widget( $widgets_manager ) {
		$widgets_manager->register( new Widget() );
	}

	/**
	 * Add "How to use" to the plugin's row on the Plugins screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public static function plugin_action_links( $links ) {
		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( self::DOCS_URL ),
			esc_html__( 'How to use', 'glixolabs-repeater-tables' )
		);
		return $links;
	}
}

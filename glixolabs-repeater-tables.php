<?php
/**
 * Plugin Name:       GlixoLabs Repeater Tables
 * Description:       Show ACF Pro and Secure Custom Fields repeaters as real HTML tables, with headers and a caption, in Elementor. No Elementor Pro needed.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Elementor tested up to: 4.4.3
 * Author:            GlixoLabs
 * Author URI:        https://glixolabs.com
 * License:           GPL-2.0-or-later
 * Text Domain:       glixolabs-repeater-tables
 *
 * @package GlixoLabs\RepeaterTables
 */

defined( 'ABSPATH' ) || exit;

define( 'GLRT_VERSION', '1.0.0' );
define( 'GLRT_FILE', __FILE__ );
define( 'GLRT_DIR', plugin_dir_path( __FILE__ ) );

// No Composer runtime dependencies in the zip (spec section 4): a small PSR-4 autoloader for src/.
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'GlixoLabs\\RepeaterTables\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = GLRT_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

GlixoLabs\RepeaterTables\Plugin::boot();

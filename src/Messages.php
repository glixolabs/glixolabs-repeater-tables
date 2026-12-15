<?php
/**
 * Editor-only state messages (spec section 5). None of them ever renders on the front end.
 *
 * @package GlixoLabs\RepeaterTables
 */

namespace GlixoLabs\RepeaterTables;

defined( 'ABSPATH' ) || exit;

/**
 * Builds each state's message: what's wrong, the next action, and its docs anchor.
 */
final class Messages {

	/**
	 * No field plugin with repeaters (none installed, or ACF free).
	 *
	 * @return string HTML.
	 */
	public static function no_field_plugin() {
		return self::wrap(
			'no-field-plugin',
			esc_html__( 'Repeater fields need ACF Pro or Secure Custom Fields.', 'glixolabs-repeater-tables' ),
			self::docs_link( 'setup', __( 'How to set this up', 'glixolabs-repeater-tables' ) )
		);
	}

	/**
	 * No repeater in the field groups for this post's type.
	 *
	 * @return string HTML.
	 */
	public static function no_repeater() {
		$field_groups = sprintf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( admin_url( 'edit.php?post_type=acf-field-group' ) ),
			esc_html__( 'Add one in Field Groups', 'glixolabs-repeater-tables' )
		);
		return self::wrap(
			'no-repeater',
			esc_html__( 'No repeater fields are set up for this post type.', 'glixolabs-repeater-tables' ),
			$field_groups . ' · ' . self::docs_link( 'no-repeater', __( 'Help', 'glixolabs-repeater-tables' ) )
		);
	}

	/**
	 * The stored repeater key no longer resolves.
	 *
	 * @return string HTML.
	 */
	public static function repeater_missing() {
		return self::wrap(
			'repeater-missing',
			esc_html__( 'The repeater this table used no longer exists. Pick another under Source.', 'glixolabs-repeater-tables' ),
			self::docs_link( 'repeater-missing', __( 'Help', 'glixolabs-repeater-tables' ) )
		);
	}

	/**
	 * Columns is "Choose" and no chosen column is valid for the repeater.
	 *
	 * @return string HTML.
	 */
	public static function no_columns() {
		return self::wrap(
			'no-columns',
			esc_html__( 'Pick at least one column under Columns.', 'glixolabs-repeater-tables' ),
			self::docs_link( 'columns', __( 'Help', 'glixolabs-repeater-tables' ) )
		);
	}

	/**
	 * A link to an anchor on the docs page, opening in a new tab.
	 *
	 * @param string $anchor Anchor on the docs page.
	 * @param string $text   Link text (unescaped).
	 * @return string HTML.
	 */
	private static function docs_link( $anchor, $text ) {
		return sprintf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( Plugin::DOCS_URL . '#' . $anchor ),
			esc_html( $text )
		);
	}

	/**
	 * Wrap a message and its links. Callers pass already-escaped HTML.
	 *
	 * @param string $state   State slug, for the class name.
	 * @param string $message Escaped message text.
	 * @param string $links   Escaped link HTML.
	 * @return string HTML.
	 */
	private static function wrap( $state, $message, $links ) {
		return sprintf(
			'<div class="glrt glrt-editor-state glrt-editor-state--%1$s"><p>%2$s</p><p>%3$s</p></div>',
			esc_attr( $state ),
			$message,
			$links
		);
	}
}

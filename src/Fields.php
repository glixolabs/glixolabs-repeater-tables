<?php
/**
 * Field-plugin detection, the repeater list and row reading (spec sections 3 and 4).
 *
 * @package GlixoLabs\RepeaterTables
 */

namespace GlixoLabs\RepeaterTables;

defined( 'ABSPATH' ) || exit;

/**
 * Talks to ACF Pro or Secure Custom Fields through their shared API. Never detects them by plugin path or class.
 */
final class Fields {

	const SUPPORTED     = 'supported';
	const NOT_SUPPORTED = 'not-supported';
	const NOT_CHECKED   = 'not-checked';

	/**
	 * Whether a field plugin with repeaters is available.
	 *
	 * Lazy: ACF registers field types on `init` (priority 5), so any check before `init` would say "not supported" on a
	 * site that supports it. Before `init` this returns NOT_CHECKED instead.
	 *
	 * @return string One of the class constants.
	 */
	public static function status() {
		if ( ! did_action( 'init' ) ) {
			return self::NOT_CHECKED;
		}
		if ( ! function_exists( 'have_rows' ) || ! function_exists( 'acf_get_field_type' ) ) {
			return self::NOT_SUPPORTED;
		}
		return is_object( acf_get_field_type( 'repeater' ) ) ? self::SUPPORTED : self::NOT_SUPPORTED;
	}

	/**
	 * Top-level repeaters in the field groups whose location rules match the post, in group then field order.
	 *
	 * @param int $post_id Post the widget reads.
	 * @return array[] Each: key, name, label, group (group title), has_rows (bool).
	 */
	public static function repeaters( $post_id ) {
		if ( self::SUPPORTED !== self::status() || ! $post_id ) {
			return array();
		}
		$repeaters = array();
		foreach ( acf_get_field_groups( array( 'post_id' => $post_id ) ) as $group ) {
			foreach ( (array) acf_get_fields( $group ) as $field ) {
				if ( 'repeater' !== $field['type'] ) {
					continue;
				}
				$repeaters[] = array(
					'key'      => $field['key'],
					'name'     => $field['name'],
					'label'    => $field['label'],
					'group'    => $group['title'],
					'has_rows' => self::row_count( $field['key'], $post_id ) > 0,
				);
			}
		}
		return $repeaters;
	}

	/**
	 * Number of rows the repeater has on the post, without formatting any values.
	 *
	 * @param string $field_key Repeater field key.
	 * @param int    $post_id   Post ID.
	 * @return int
	 */
	public static function row_count( $field_key, $post_id ) {
		$raw = get_field( $field_key, $post_id, false );
		return is_array( $raw ) ? count( $raw ) : 0;
	}

	/**
	 * The repeater field definition for a stored key, or null when the key no longer resolves to a repeater.
	 *
	 * @param string $field_key Stored field key.
	 * @return array|null
	 */
	public static function repeater( $field_key ) {
		if ( self::SUPPORTED !== self::status() || ! $field_key ) {
			return null;
		}
		$field = acf_get_field( $field_key );
		return ( is_array( $field ) && 'repeater' === $field['type'] ) ? $field : null;
	}

	/**
	 * The repeater's rows, each keyed by sub-field name.
	 *
	 * Values arrive in each field's return format, except textarea and WYSIWYG, which are read unformatted so no
	 * wpautop or shortcode runs, and oEmbed, whose formatted value is embed HTML fetched from the provider; the cell
	 * shows the URL's host (spec sections 4 and 6).
	 *
	 * @param array $repeater Repeater field definition (from repeater()).
	 * @param int   $post_id  Post ID.
	 * @return array[]
	 */
	public static function rows( array $repeater, $post_id ) {
		$rows = array();
		if ( ! have_rows( $repeater['key'], $post_id ) ) {
			return $rows;
		}
		while ( have_rows( $repeater['key'], $post_id ) ) {
			the_row();
			$row = array();
			foreach ( $repeater['sub_fields'] as $sub_field ) {
				$formatted                 = ! in_array( $sub_field['type'], array( 'textarea', 'wysiwyg', 'oembed' ), true );
				$row[ $sub_field['name'] ] = get_sub_field( $sub_field['name'], $formatted );
			}
			$rows[] = $row;
		}
		return $rows;
	}
}

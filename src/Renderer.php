<?php
/**
 * Builds the table HTML from settings and rows (spec sections 4 and 6). The only rendering logic: the editor preview is
 * server output too.
 *
 * @package GlixoLabs\RepeaterTables
 */

namespace GlixoLabs\RepeaterTables;

defined( 'ABSPATH' ) || exit;

/**
 * Table markup, columns, caption, empty state and the three filters Pro attaches to.
 */
final class Renderer {

	/**
	 * Default empty-state text.
	 */
	const DEFAULT_EMPTY_TEXT = 'No entries yet.';

	/**
	 * Renders per element ID in this request, for unique IDs when the same element renders twice.
	 *
	 * @var int[]
	 */
	private static $counters = array();

	/**
	 * The columns to render for a repeater, and the chosen columns that aren't in it.
	 *
	 * @param array $repeater Repeater field definition.
	 * @param array $settings Widget settings.
	 * @return array{columns: array[], missing: string[]} Each column: sub_field (definition), header (text).
	 */
	public static function columns( array $repeater, array $settings ) {
		$by_key = array();
		foreach ( $repeater['sub_fields'] as $sub_field ) {
			$by_key[ $sub_field['key'] ] = $sub_field;
		}

		if ( 'choose' !== self::setting( $settings, 'columns_mode', 'all' ) ) {
			$columns = array();
			foreach ( $repeater['sub_fields'] as $sub_field ) {
				$columns[] = array(
					'sub_field' => $sub_field,
					'header'    => $sub_field['label'],
				);
			}
			return array(
				'columns' => $columns,
				'missing' => array(),
			);
		}

		$columns = array();
		$missing = array();
		$chosen  = isset( $settings['columns'] ) && is_array( $settings['columns'] ) ? $settings['columns'] : array();
		foreach ( $chosen as $item ) {
			$key = isset( $item['sub_field'] ) ? (string) $item['sub_field'] : '';
			if ( '' === $key ) {
				continue; // A row not picked yet isn't missing from the repeater: there's nothing to name.
			}
			$header = isset( $item['header_text'] ) ? trim( (string) $item['header_text'] ) : '';
			if ( isset( $by_key[ $key ] ) ) {
				$columns[] = array(
					'sub_field' => $by_key[ $key ],
					'header'    => '' !== $header ? $header : $by_key[ $key ]['label'],
				);
				continue;
			}
			if ( '' !== $header ) {
				$missing[] = $header;
			} else {
				$field     = function_exists( 'acf_get_field' ) ? acf_get_field( $key ) : null;
				$missing[] = is_array( $field ) ? $field['label'] : $key;
			}
		}
		return array(
			'columns' => $columns,
			'missing' => $missing,
		);
	}

	/**
	 * The widget's table, or its empty state.
	 *
	 * @param array   $repeater   Repeater field definition.
	 * @param array[] $rows       Rows keyed by sub-field name.
	 * @param array   $settings   Widget settings.
	 * @param string  $element_id Elementor element ID.
	 * @param bool    $is_editor  Editor or preview request.
	 * @return string HTML.
	 */
	public static function render( array $repeater, array $rows, array $settings, $element_id, $is_editor ) {
		$resolved = self::columns( $repeater, $settings );

		// Before the rows check: with no valid column, visitors get nothing, not the empty state.
		if ( ! $resolved['columns'] && 'choose' === self::setting( $settings, 'columns_mode', 'all' ) ) {
			if ( ! $is_editor ) {
				return '';
			}
			// The state below links to the same Help section, so the note doesn't repeat the link.
			$note = $resolved['missing'] ? self::missing_columns_note( $resolved['missing'], false ) : '';
			return $note . Messages::no_columns();
		}

		$note = ( $is_editor && $resolved['missing'] ) ? self::missing_columns_note( $resolved['missing'] ) : '';

		if ( ! $rows ) {
			return $note . self::empty_state( $settings, $is_editor );
		}

		$columns = $resolved['columns'];
		if ( ! $columns ) {
			return $note;
		}

		$id         = self::table_id( $element_id );
		$caption    = trim( (string) self::setting( $settings, 'caption', '' ) );
		$caption    = '' !== $caption ? $caption : $repeater['label'];
		$row_header = 'yes' === self::setting( $settings, 'row_header', '' );
		$visible    = 'yes' === self::setting( $settings, 'show_caption', '' );

		$defaults   = array(
			'wrapper' => array( 'class' => 'glrt' ),
			'table'   => array( 'class' => 'glrt-table' ),
		);
		$attributes = apply_filters( 'glrt_table_attributes', $defaults, $settings, $repeater );
		foreach ( $defaults as $part => $default ) {
			if ( ! isset( $attributes[ $part ] ) || ! is_array( $attributes[ $part ] ) ) {
				$attributes[ $part ] = $default;
			}
		}

		$head = '';
		foreach ( $columns as $column ) {
			$head .= '<th scope="col">' . esc_html( $column['header'] ) . '</th>';
		}

		$body = '';
		foreach ( $rows as $row ) {
			$body .= '<tr>';
			foreach ( $columns as $index => $column ) {
				$name  = $column['sub_field']['name'];
				$raw   = array_key_exists( $name, $row ) ? $row[ $name ] : null;
				$text  = Cells::text( $column['sub_field'], $raw );
				$attrs = apply_filters( 'glrt_cell_attributes', array(), $column['sub_field']['type'], $raw, $column['sub_field'] );
				if ( 0 === $index && $row_header ) {
					$body .= '<th scope="row"' . self::attributes( $attrs ) . '>' . $text . '</th>';
				} else {
					$body .= '<td' . self::attributes( $attrs ) . '>' . $text . '</td>';
				}
			}
			$body .= '</tr>';
		}

		$after = (string) apply_filters( 'glrt_after_table', '', $settings, $repeater );

		return $note
			. '<div' . self::attributes( $attributes['wrapper'] ) . '>'
			. '<div class="glrt-scroll" role="region" tabindex="0" aria-labelledby="' . esc_attr( $id . '-caption' ) . '">'
			. '<table' . self::attributes( $attributes['table'] ) . '>'
			. '<caption id="' . esc_attr( $id . '-caption' ) . '"' . ( $visible ? '' : ' class="glrt-sr-only"' ) . '>' . esc_html( $caption ) . '</caption>'
			. '<thead><tr>' . $head . '</tr></thead>'
			. '<tbody>' . $body . '</tbody>'
			. '</table>'
			. '</div>'
			. $after
			. '</div>';
	}

	/**
	 * No rows: the empty-state text for visitors, plus an explanation in the editor. Blank text: nothing for visitors.
	 *
	 * @param array $settings  Widget settings.
	 * @param bool  $is_editor Editor or preview request.
	 * @return string HTML.
	 */
	private static function empty_state( array $settings, $is_editor ) {
		$text    = trim( (string) self::setting( $settings, 'empty_text', __( 'No entries yet.', 'glixolabs-repeater-tables' ) ) );
		$visitor = '' !== $text ? '<p>' . esc_html( $text ) . '</p>' : '';
		$explain = '';
		if ( $is_editor ) {
			$explain = '<p class="glrt-editor-note">'
				. esc_html__( 'Visitors see this text because this field has no rows on this post.', 'glixolabs-repeater-tables' )
				. ' <a href="' . esc_url( Plugin::DOCS_URL . '#empty' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Help', 'glixolabs-repeater-tables' ) . '</a></p>';
		}
		if ( '' === $visitor && '' === $explain ) {
			return '';
		}
		return '<div class="glrt glrt-empty">' . $visitor . $explain . '</div>';
	}

	/**
	 * Editor note above the table naming chosen columns that aren't in this repeater. Text, not color alone.
	 *
	 * @param string[] $names Column names.
	 * @param bool     $help  Whether to end with the Help link. Off when the "no valid column" state follows, which has
	 *                        its own link to the same section.
	 * @return string HTML.
	 */
	private static function missing_columns_note( array $names, $help = true ) {
		$link = $help
			? ' <a href="' . esc_url( Plugin::DOCS_URL . '#columns' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Help', 'glixolabs-repeater-tables' ) . '</a>'
			: '';
		return '<p class="glrt-editor-note glrt-editor-note--columns">'
			. esc_html(
				sprintf(
					/* translators: %s: comma-separated column names. */
					__( 'Not in this repeater: %s. These columns are skipped on the page.', 'glixolabs-repeater-tables' ),
					implode( ', ', $names )
				)
			)
			. $link . '</p>';
	}

	/**
	 * A per-request ID: glrt-{element id}-{n}, unique even when the same element renders twice.
	 *
	 * @param string $element_id Elementor element ID.
	 * @return string
	 */
	private static function table_id( $element_id ) {
		$element_id = sanitize_html_class( (string) $element_id, 'widget' );
		if ( '' === $element_id ) {
			$element_id = 'widget';
		}
		self::$counters[ $element_id ] = isset( self::$counters[ $element_id ] ) ? self::$counters[ $element_id ] + 1 : 1;
		return 'glrt-' . $element_id . '-' . self::$counters[ $element_id ];
	}

	/**
	 * Escaped attribute string from an attribute array (from the filters, so treat as untrusted).
	 * Values get esc_attr only: a filter that adds a URL attribute (href, src) must esc_url it first.
	 *
	 * @param mixed $attributes Name => value.
	 * @return string
	 */
	private static function attributes( $attributes ) {
		$html = '';
		foreach ( (array) $attributes as $name => $value ) {
			$name = preg_replace( '/[^a-zA-Z0-9_:-]/', '', (string) $name );
			if ( '' === $name || ( 0 === stripos( $name, 'on' ) ) || null === $value || false === $value || is_array( $value ) || is_object( $value ) ) {
				continue;
			}
			$html .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
		}
		return $html;
	}

	/**
	 * A setting with a default when it's absent (not when it's empty).
	 *
	 * @param array  $settings Widget settings.
	 * @param string $key      Setting name.
	 * @param mixed  $fallback Default.
	 * @return mixed
	 */
	private static function setting( array $settings, $key, $fallback ) {
		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $fallback;
	}
}

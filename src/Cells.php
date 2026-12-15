<?php
/**
 * One cell's text per field type and return format (spec section 6, "Cell text in free").
 *
 * @package GlixoLabs\RepeaterTables
 */

namespace GlixoLabs\RepeaterTables;

defined( 'ABSPATH' ) || exit;

/**
 * Returns escaped HTML for one cell. Free shows text only; no value of any type may warn or throw.
 */
final class Cells {

	/**
	 * Escaped cell content.
	 *
	 * @param array $sub_field Sub-field definition.
	 * @param mixed $value     Value as read by Fields::rows().
	 * @return string HTML.
	 */
	public static function text( array $sub_field, $value ) {
		$type = isset( $sub_field['type'] ) ? (string) $sub_field['type'] : '';

		switch ( $type ) {
			case 'text':
			case 'number':
			case 'email':
			case 'url':
			case 'range':
			case 'color_picker':
			case 'date_picker':
			case 'date_time_picker':
			case 'time_picker':
				return esc_html( self::scalar( $value ) );

			case 'textarea':
				return nl2br( esc_html( self::scalar( $value ) ) );

			case 'wysiwyg':
				return esc_html( wp_strip_all_tags( strip_shortcodes( self::scalar( $value ) ) ) );

			case 'select':
			case 'checkbox':
			case 'radio':
			case 'button_group':
				$labels = array();
				foreach ( self::items( $value ) as $item ) {
					$labels[] = self::choice( $item, $sub_field );
				}
				return esc_html( self::join( $labels ) );

			case 'true_false':
				if ( null === $value || '' === $value ) {
					return '';
				}
				return $value ? esc_html__( 'Yes', 'glixolabs-repeater-tables' ) : esc_html__( 'No', 'glixolabs-repeater-tables' );

			case 'image':
				return esc_html( self::image( $value ) );

			case 'file':
				return esc_html( self::file_name( $value ) );

			case 'gallery':
				$count = is_array( $value ) ? count( $value ) : 0;
				/* translators: %s: number of images in a gallery field. */
				return $count ? esc_html( sprintf( _n( '%s image', '%s images', $count, 'glixolabs-repeater-tables' ), number_format_i18n( $count ) ) ) : '';

			case 'link':
				return esc_html( self::link( $value ) );

			case 'oembed':
				return esc_html( self::host( self::scalar( $value ) ) );

			case 'post_object':
			case 'relationship':
				return esc_html( self::join( array_map( array( __CLASS__, 'post_title' ), self::items( $value ) ) ) );

			case 'taxonomy':
				return esc_html( self::join( array_map( array( __CLASS__, 'term_name' ), self::items( $value ) ) ) );

			case 'user':
				return esc_html( self::join( array_map( array( __CLASS__, 'user_name' ), self::items( $value ) ) ) );

			case 'page_link':
				return esc_html( self::join( array_map( array( __CLASS__, 'page_link' ), self::items( $value ) ) ) );

			case 'repeater':
				$count = is_array( $value ) ? count( $value ) : 0;
				if ( ! $count ) {
					return esc_html__( 'No items', 'glixolabs-repeater-tables' );
				}
				/* translators: %s: number of rows in a nested repeater. */
				return esc_html( sprintf( _n( '%s item', '%s items', $count, 'glixolabs-repeater-tables' ), number_format_i18n( $count ) ) );

			default:
				// Password, group, flexible content, clone, map and unknown types.
				return '';
		}
	}

	/**
	 * A scalar value as a string; anything else as ''.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function scalar( $value ) {
		return is_scalar( $value ) && ! is_bool( $value ) ? (string) $value : '';
	}

	/**
	 * A value that may be one item or a list, as a list. Associative arrays (one image, link or user array) are one
	 * item.
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	private static function items( $value ) {
		if ( null === $value || false === $value || '' === $value ) {
			return array();
		}
		if ( is_array( $value ) && array_values( $value ) === $value ) {
			return $value;
		}
		return array( $value );
	}

	/**
	 * Non-empty texts joined with ", ".
	 *
	 * @param string[] $texts Texts.
	 * @return string
	 */
	private static function join( array $texts ) {
		return implode( ', ', array_filter( array_map( 'strval', $texts ), 'strlen' ) );
	}

	/**
	 * A choice field's label for one item in any return format (value, label or array).
	 *
	 * @param mixed $item      One returned item.
	 * @param array $sub_field Sub-field definition, for its choices.
	 * @return string
	 */
	private static function choice( $item, array $sub_field ) {
		if ( is_array( $item ) ) {
			return isset( $item['label'] ) ? self::scalar( $item['label'] ) : '';
		}
		$item    = self::scalar( $item );
		$choices = isset( $sub_field['choices'] ) && is_array( $sub_field['choices'] ) ? $sub_field['choices'] : array();
		if ( 'label' !== ( $sub_field['return_format'] ?? '' ) && isset( $choices[ $item ] ) ) {
			return self::scalar( $choices[ $item ] );
		}
		return $item;
	}

	/**
	 * An image's alt text, else its title, else its file name. Never a URL or an ID.
	 *
	 * @param mixed $value Image array, URL or attachment ID.
	 * @return string
	 */
	private static function image( $value ) {
		if ( is_array( $value ) ) {
			foreach ( array( 'alt', 'title', 'filename' ) as $key ) {
				if ( isset( $value[ $key ] ) && '' !== self::scalar( $value[ $key ] ) ) {
					return self::scalar( $value[ $key ] );
				}
			}
			return '';
		}
		$id = self::attachment_id( $value );
		if ( $id ) {
			$alt = self::scalar( get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			if ( '' !== $alt ) {
				return $alt;
			}
			$title = get_the_title( $id );
			if ( '' !== $title ) {
				return $title;
			}
		}
		return self::file_name( $value );
	}

	/**
	 * A file's name.
	 *
	 * @param mixed $value File array, URL or attachment ID.
	 * @return string
	 */
	private static function file_name( $value ) {
		if ( is_array( $value ) ) {
			return isset( $value['filename'] ) ? self::scalar( $value['filename'] ) : '';
		}
		if ( is_numeric( $value ) ) {
			$path = get_attached_file( (int) $value );
			return $path ? wp_basename( $path ) : '';
		}
		$path = wp_parse_url( self::scalar( $value ), PHP_URL_PATH );
		return is_string( $path ) && '' !== $path ? wp_basename( $path ) : '';
	}

	/**
	 * The attachment ID for an ID or a URL; 0 when unknown.
	 *
	 * @param mixed $value Attachment ID or URL.
	 * @return int
	 */
	private static function attachment_id( $value ) {
		if ( is_numeric( $value ) ) {
			return (int) $value;
		}
		$url = self::scalar( $value );
		return '' !== $url ? (int) attachment_url_to_postid( $url ) : 0;
	}

	/**
	 * A link's title, else its URL's host.
	 *
	 * @param mixed $value Link array or URL.
	 * @return string
	 */
	private static function link( $value ) {
		if ( is_array( $value ) ) {
			$title = isset( $value['title'] ) ? self::scalar( $value['title'] ) : '';
			if ( '' !== $title ) {
				return $title;
			}
			return self::host( isset( $value['url'] ) ? self::scalar( $value['url'] ) : '' );
		}
		return self::host( self::scalar( $value ) );
	}

	/**
	 * A URL's host (`example.com`), or '' when it has none.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function host( $url ) {
		$host = '' !== $url ? wp_parse_url( $url, PHP_URL_HOST ) : null;
		return is_string( $host ) ? $host : '';
	}

	/**
	 * A post's title.
	 *
	 * @param mixed $item WP_Post or post ID.
	 * @return string
	 */
	private static function post_title( $item ) {
		if ( $item instanceof \WP_Post ) {
			return get_the_title( $item );
		}
		return is_numeric( $item ) && get_post( (int) $item ) ? get_the_title( (int) $item ) : '';
	}

	/**
	 * A term's name.
	 *
	 * @param mixed $item WP_Term or term ID.
	 * @return string
	 */
	private static function term_name( $item ) {
		if ( is_numeric( $item ) ) {
			$item = get_term( (int) $item );
		}
		return $item instanceof \WP_Term ? $item->name : '';
	}

	/**
	 * A user's display name.
	 *
	 * @param mixed $item User array, WP_User or user ID.
	 * @return string
	 */
	private static function user_name( $item ) {
		if ( is_array( $item ) ) {
			return isset( $item['display_name'] ) ? self::scalar( $item['display_name'] ) : '';
		}
		if ( is_numeric( $item ) ) {
			$item = get_userdata( (int) $item );
		}
		return $item instanceof \WP_User ? $item->display_name : '';
	}

	/**
	 * A page link's post title, else the URL's host.
	 *
	 * @param mixed $item URL.
	 * @return string
	 */
	private static function page_link( $item ) {
		$url     = self::scalar( $item );
		$post_id = '' !== $url ? url_to_postid( $url ) : 0;
		return $post_id ? get_the_title( $post_id ) : self::host( $url );
	}
}

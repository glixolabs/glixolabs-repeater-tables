<?php
/**
 * The one resolver for "the post this widget reads" (spec section 4).
 *
 * @package GlixoLabs\RepeaterTables
 */

namespace GlixoLabs\RepeaterTables;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the content post for the Source options, row reading and editor states.
 */
final class Context {

	/**
	 * Whether this request is the Elementor editor or its preview (where editor-only states show).
	 *
	 * @return bool
	 */
	public static function is_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$elementor = \Elementor\Plugin::$instance;
		return ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() )
			|| ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() );
	}

	/**
	 * The post this widget reads.
	 *
	 * Front end: the post Elementor is rendering (in a Loop Grid item, that item's post). Editor: the post being edited,
	 * or, in an Elementor Pro template, the template's preview post.
	 *
	 * @return int Post ID, or 0 when there is none.
	 */
	public static function post_id() {
		if ( ! self::is_editor() ) {
			return (int) get_the_ID();
		}

		$document = \Elementor\Plugin::$instance->documents->get_current();
		if ( ! $document ) {
			return (int) get_the_ID();
		}

		$preview = self::template_preview_post_id( $document );
		return $preview ? $preview : (int) $document->get_main_id();
	}

	/**
	 * The preview post of an Elementor Pro template ("Preview Dynamic Content as"), or 0 for any other document.
	 *
	 * Elementor Pro's API for this isn't documented and its source isn't public (spec section 4). This reads
	 * `get_preview_as_query_args()` when the document has it, which is how Elementor Pro's theme documents expose the
	 * preview post; the template check after PR a (spec section 13, item 1) is what proves it on a real Elementor Pro.
	 *
	 * @param object $document Elementor document.
	 * @return int
	 */
	public static function template_preview_post_id( $document ) {
		if ( ! is_object( $document ) || ! method_exists( $document, 'get_preview_as_query_args' ) ) {
			return 0;
		}
		$args = $document->get_preview_as_query_args();
		if ( ! is_array( $args ) ) {
			return 0;
		}
		foreach ( array( 'p', 'page_id', 'post__in' ) as $key ) {
			if ( empty( $args[ $key ] ) ) {
				continue;
			}
			$id = is_array( $args[ $key ] ) ? reset( $args[ $key ] ) : $args[ $key ];
			return absint( $id );
		}
		return 0;
	}
}

<?php
/**
 * The Repeater Table widget (spec sections 4 and 5).
 *
 * @package GlixoLabs\RepeaterTables
 */

namespace GlixoLabs\RepeaterTables;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Classic widget. No content_template(): Elementor re-renders on the server after each change, so the editor preview
 * is server output. is_dynamic_content() is deliberately not overridden (Elementor's default: dynamic, uncached).
 */
class Widget extends Widget_Base {

	/**
	 * Permanent: stored in every page that uses the widget.
	 */
	const NAME = 'glixolabs-repeater-table';

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return self::NAME;
	}

	/**
	 * Widget title in the panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Repeater Table', 'glixolabs-repeater-tables' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Panel category.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Panel search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'table', 'repeater', 'acf', 'scf', 'custom fields', 'secure custom fields' );
	}

	/**
	 * Single-wrapper markup: there is no inner container element, so selectors start at {{WRAPPER}} .glrt.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * The table stylesheet. Elementor enqueues it only where the widget renders.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( Plugin::STYLE_HANDLE );
	}

	/**
	 * Free enqueues no script (spec section 6).
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array();
	}

	/**
	 * Content tab: Source, Columns, Table, then the upgrade note. Style tab: register_style_controls().
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_source',
			array(
				'label' => esc_html__( 'Source', 'glixolabs-repeater-tables' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'repeater',
			array(
				'label'   => esc_html__( 'Repeater', 'glixolabs-repeater-tables' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => self::is_editor_request() ? self::repeater_options( Context::post_id() ) : array( '' => '' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_columns',
			array(
				'label' => esc_html__( 'Columns', 'glixolabs-repeater-tables' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'columns_mode',
			array(
				'label'   => esc_html__( 'Columns', 'glixolabs-repeater-tables' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'    => esc_html__( 'All', 'glixolabs-repeater-tables' ),
					'choose' => esc_html__( 'Choose', 'glixolabs-repeater-tables' ),
				),
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'       => esc_html__( 'Chosen columns', 'glixolabs-repeater-tables' ),
				'type'        => Controls_Manager::REPEATER,
				'condition'   => array( 'columns_mode' => 'choose' ),
				// {{ }} escapes in Elementor's templates; {{{ }}} would print Header text as HTML in the editor.
				'title_field' => '{{ header_text }}',
				'fields'      => array(
					array(
						'name'    => 'sub_field',
						'label'   => esc_html__( 'Sub-field', 'glixolabs-repeater-tables' ),
						'type'    => Controls_Manager::SELECT,
						'default' => '',
						'options' => self::is_editor_request() ? self::sub_field_options( Context::post_id() ) : array( '' => '' ),
					),
					array(
						'name'        => 'header_text',
						'label'       => esc_html__( 'Header text', 'glixolabs-repeater-tables' ),
						'type'        => Controls_Manager::TEXT,
						// Add Item fills only fields with a default, and title_field reads this one: without it, the row
						// title throws and the new row never appears.
						'default'     => '',
						'placeholder' => esc_html__( 'Uses the field label', 'glixolabs-repeater-tables' ),
					),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_table',
			array(
				'label' => esc_html__( 'Table', 'glixolabs-repeater-tables' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'       => esc_html__( 'Caption', 'glixolabs-repeater-tables' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Uses the repeater\'s field label', 'glixolabs-repeater-tables' ),
			)
		);
		$this->add_control(
			'show_caption',
			array(
				'label'   => esc_html__( 'Show caption on the page', 'glixolabs-repeater-tables' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
		$this->add_control(
			'row_header',
			array(
				'label'   => esc_html__( 'First column is a row header', 'glixolabs-repeater-tables' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'   => esc_html__( 'Empty-state text', 'glixolabs-repeater-tables' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'No entries yet.', 'glixolabs-repeater-tables' ),
			)
		);
		// The one static upgrade line (spec section 5): last in the Content tab, no other upgrade text anywhere.
		$this->add_control(
			'upgrade_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'separator'       => 'before',
				'content_classes' => 'elementor-descriptor',
				'raw'             => esc_html__( 'Pro adds sorting, search, pagination and filters.', 'glixolabs-repeater-tables' )
					. ' <a href="' . esc_url( Plugin::PRODUCT_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Learn more', 'glixolabs-repeater-tables' ) . '</a>',
			)
		);
		$this->end_controls_section();

		$this->register_style_controls();
	}

	/**
	 * Style tab (spec section 5). Every selector starts with {{WRAPPER}} .glrt (AT-40). No control has a default value:
	 * the defaults live in assets/css/table.css, where they meet the contrast rules in section 9, and controls only
	 * override them.
	 */
	private function register_style_controls() {
		$cells = '{{WRAPPER}} .glrt-table th, {{WRAPPER}} .glrt-table td';

		$this->start_controls_section(
			'section_style_table',
			array(
				'label' => esc_html__( 'Table', 'glixolabs-repeater-tables' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'border_width',
			array(
				'label'      => esc_html__( 'Border width', 'glixolabs-repeater-tables' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 10,
					),
				),
				'selectors'  => array( $cells => 'border-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'border_style',
			array(
				'label'     => esc_html__( 'Border style', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''       => esc_html__( 'Default', 'glixolabs-repeater-tables' ),
					'solid'  => esc_html__( 'Solid', 'glixolabs-repeater-tables' ),
					'dashed' => esc_html__( 'Dashed', 'glixolabs-repeater-tables' ),
					'dotted' => esc_html__( 'Dotted', 'glixolabs-repeater-tables' ),
					'double' => esc_html__( 'Double', 'glixolabs-repeater-tables' ),
					'none'   => esc_html__( 'None', 'glixolabs-repeater-tables' ),
				),
				'selectors' => array( $cells => 'border-style: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'border_color',
			array(
				'label'     => esc_html__( 'Border color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $cells => 'border-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'cell_padding',
			array(
				'label'      => esc_html__( 'Cell padding', 'glixolabs-repeater-tables' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( $cells => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => esc_html__( 'Text alignment', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'start'  => array(
						'title' => esc_html__( 'Start', 'glixolabs-repeater-tables' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Center', 'glixolabs-repeater-tables' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => esc_html__( 'End', 'glixolabs-repeater-tables' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( $cells => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$head = '{{WRAPPER}} .glrt-table thead th';
		$this->start_controls_section(
			'section_style_header',
			array(
				'label' => esc_html__( 'Header', 'glixolabs-repeater-tables' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'header_typography',
				'selector' => $head,
			)
		);
		$this->add_control(
			'header_color',
			array(
				'label'     => esc_html__( 'Text color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $head => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'header_background',
			array(
				'label'     => esc_html__( 'Background color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $head => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'header_border_width',
			array(
				'label'      => esc_html__( 'Bottom border width', 'glixolabs-repeater-tables' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 10,
					),
				),
				'selectors'  => array( $head => 'border-bottom-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'header_border_color',
			array(
				'label'     => esc_html__( 'Bottom border color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $head => 'border-bottom-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		// Body cells include the row header (a th in tbody), so it styles with its row.
		$body = '{{WRAPPER}} .glrt-table tbody td, {{WRAPPER}} .glrt-table tbody th';
		$this->start_controls_section(
			'section_style_body',
			array(
				'label' => esc_html__( 'Body', 'glixolabs-repeater-tables' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'body_typography',
				'selector' => $body,
			)
		);
		$this->add_control(
			'body_color',
			array(
				'label'     => esc_html__( 'Text color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $body => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'body_background',
			array(
				'label'     => esc_html__( 'Background color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $body => 'background-color: {{VALUE}};' ),
			)
		);
		// The stripe rule outranks the body background (tr:nth-child adds specificity), so stripes show over it.
		$this->add_control(
			'striped',
			array(
				'label'     => esc_html__( 'Striped rows', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .glrt-table tbody tr:nth-child(even) > *' => 'background-color: var(--glrt-stripe, #f2f2f2);' ),
			)
		);
		$this->add_control(
			'stripe_color',
			array(
				'label'     => esc_html__( 'Stripe color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'striped' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .glrt-table' => '--glrt-stripe: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$caption = '{{WRAPPER}} .glrt-table caption';
		$this->start_controls_section(
			'section_style_caption',
			array(
				'label'     => esc_html__( 'Caption', 'glixolabs-repeater-tables' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_caption' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_typography',
				'selector' => $caption,
			)
		);
		$this->add_control(
			'caption_color',
			array(
				'label'     => esc_html__( 'Text color', 'glixolabs-repeater-tables' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $caption => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Options for a chosen column: every sub-field of every repeater on the post, as "Sub-field label — Repeater label",
	 * escaped. Static: a column whose sub-field isn't in the selected repeater is flagged and skipped (AT-27).
	 *
	 * @param int $post_id The post this widget reads.
	 * @return array<string,string> Sub-field key => label.
	 */
	public static function sub_field_options( $post_id ) {
		$options = array( '' => esc_html__( 'Pick a sub-field', 'glixolabs-repeater-tables' ) );
		foreach ( Fields::repeaters( $post_id ) as $listed ) {
			$repeater = Fields::repeater( $listed['key'] );
			if ( ! $repeater ) {
				continue;
			}
			foreach ( $repeater['sub_fields'] as $sub_field ) {
				/* translators: 1: sub-field label, 2: repeater label. */
				$options[ $sub_field['key'] ] = esc_html( sprintf( __( '%1$s — %2$s', 'glixolabs-repeater-tables' ), $sub_field['label'], $repeater['label'] ) );
			}
		}
		return $options;
	}

	/**
	 * Only editor requests build the Source options, so front-end page loads never query field groups.
	 *
	 * @return bool
	 */
	private static function is_editor_request() {
		return is_admin() || Context::is_editor();
	}

	/**
	 * The Repeater select's options: automatic first, then the post's top-level repeaters, labels escaped (Elementor's
	 * select prints labels unescaped).
	 *
	 * @param int $post_id The post this widget reads.
	 * @return array<string,string> Field key => label.
	 */
	public static function repeater_options( $post_id ) {
		$options = array( '' => esc_html__( 'Automatic: first repeater with rows', 'glixolabs-repeater-tables' ) );
		foreach ( Fields::repeaters( $post_id ) as $repeater ) {
			/* translators: 1: repeater field label, 2: field group title. */
			$label = sprintf( __( '%1$s (%2$s)', 'glixolabs-repeater-tables' ), $repeater['label'], $repeater['group'] );
			if ( ! $repeater['has_rows'] ) {
				$label .= __( ' — no rows on this post', 'glixolabs-repeater-tables' );
			}
			$options[ $repeater['key'] ] = esc_html( $label );
		}
		return $options;
	}

	/**
	 * Print the widget.
	 */
	protected function render() {
		echo $this->render_html( $this->get_settings_for_display(), Context::post_id(), Context::is_editor() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_html() escapes every value.
	}

	/**
	 * The widget's HTML for given settings, post and mode. Every value is escaped here.
	 *
	 * Editor-only states return their message in the editor and nothing on the front end.
	 *
	 * @param array $settings  Widget settings.
	 * @param int   $post_id   The post this widget reads.
	 * @param bool  $is_editor Editor or preview request.
	 * @return string HTML.
	 */
	public function render_html( array $settings, $post_id, $is_editor ) {
		if ( Fields::SUPPORTED !== Fields::status() ) {
			return $is_editor ? Messages::no_field_plugin() : '';
		}

		$stored = isset( $settings['repeater'] ) ? (string) $settings['repeater'] : '';
		if ( '' !== $stored ) {
			$repeater = Fields::repeater( $stored );
			if ( ! $repeater ) {
				return $is_editor ? Messages::repeater_missing() : '';
			}
		} else {
			$repeater = self::automatic_repeater( $post_id );
			if ( ! $repeater ) {
				return $is_editor ? Messages::no_repeater() : '';
			}
		}

		return Renderer::render( $repeater, Fields::rows( $repeater, $post_id ), $settings, $this->get_id(), $is_editor );
	}

	/**
	 * The automatic default: the first repeater with rows on this post, else the first repeater.
	 *
	 * @param int $post_id The post this widget reads.
	 * @return array|null Repeater field definition.
	 */
	private static function automatic_repeater( $post_id ) {
		$repeaters = Fields::repeaters( $post_id );
		if ( ! $repeaters ) {
			return null;
		}
		$chosen = $repeaters[0];
		foreach ( $repeaters as $candidate ) {
			if ( $candidate['has_rows'] ) {
				$chosen = $candidate;
				break;
			}
		}
		return Fields::repeater( $chosen['key'] );
	}
}

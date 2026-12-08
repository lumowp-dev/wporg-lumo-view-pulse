<?php
/**
 * Elementor controls for ordering a list by views.
 *
 * @package LumoViewPulse
 * @since 1.16.0
 */

namespace LumoViewPulse\Integrations\Order;

defined( 'ABSPATH' ) || exit;

/**
 * Injects the blue Order by views controls.
 */
class Controls {

	/**
	 * Widgets that already received the controls.
	 *
	 * @var array<string, bool>
	 */
	private static $added = array();

	/**
	 * Whether editor CSS is queued.
	 *
	 * @var bool
	 */
	private static $styled = false;

	/**
	 * JetEngine widgets and the section the control belongs in.
	 *
	 * @since 1.16.0
	 * @return array<string, string>
	 */
	public static function jet_targets(): array {
		return array(
			'jet-listing-grid'        => 'section_custom_query',
			'jet-engine-maps-listing' => 'section_custom_query',
		);
	}

	/**
	 * Lumo Pro Toolkit widgets and the section the control belongs in.
	 *
	 * @since 1.16.0
	 * @return array<string, string>
	 */
	public static function toolkit_targets(): array {
		return array(
			'lumo-listing-grid'   => 'section_query',
			'lumo-loop-grid'      => 'section_query',
			'lumo-loop-carousel'  => 'section_query',
		);
	}

	/**
	 * Register injection hooks for a widget map.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, string> $targets Widget name => section id.
	 */
	public static function register( array $targets ): void {
		self::enqueue_style();
		foreach ( $targets as $widget => $section ) {
			add_action(
				'elementor/element/' . $widget . '/' . $section . '/before_section_end',
				static function ( $element ) use ( $widget ) {
					self::add( $element, $widget );
				}
			);
		}
	}

	/**
	 * Editor-only panel styles.
	 *
	 * @since 1.16.0
	 */
	private static function enqueue_style(): void {
		if ( self::$styled ) {
			return;
		}
		self::$styled = true;
		add_action(
			'elementor/editor/after_enqueue_styles',
			static function () {
				wp_enqueue_style(
					'lumovipu-order-control',
					LUMOVIPU_URL . 'assets/css/integrations/order-control.css',
					array(),
					LUMOVIPU_VERSION
				);
			}
		);
	}

	/**
	 * Add the controls once per widget type.
	 *
	 * @since 1.16.0
	 *
	 * @param object $element Widget.
	 * @param string $widget  Widget name.
	 */
	public static function add( $element, string $widget ): void {
		if ( isset( self::$added[ $widget ] ) || ! is_object( $element ) || ! method_exists( $element, 'add_control' ) ) {
			return;
		}
		if ( ! class_exists( '\Elementor\Controls_Manager' ) ) {
			return;
		}
		self::$added[ $widget ] = true;

		$select    = \Elementor\Controls_Manager::SELECT;
		$condition = self::condition( $widget );
		$period    = $condition;
		$period['lumovipu_order_views'] = array( 'desc', 'asc' );

		$order_control = array(
			'label'       => __( 'Order by views', 'lumo-view-pulse' ),
			'label_block' => true,
			'type'        => $select,
			'default'     => '',
			'options'     => array(
				''     => __( 'Widget order', 'lumo-view-pulse' ),
				'desc' => __( 'Most viewed first', 'lumo-view-pulse' ),
				'asc'  => __( 'Least viewed first', 'lumo-view-pulse' ),
			),
			'description' => self::description( $widget ),
		);
		if ( ! empty( $condition ) ) {
			$order_control['condition'] = $condition;
		}
		$element->add_control( 'lumovipu_order_views', $order_control );

		$element->add_control(
			'lumovipu_order_period',
			array(
				'label'       => __( 'Views period', 'lumo-view-pulse' ),
				'label_block' => true,
				'type'        => $select,
				'default'   => 'total',
				'options'   => array(
					'total' => __( 'All time', 'lumo-view-pulse' ),
					'today' => __( 'Today', 'lumo-view-pulse' ),
					'week'  => __( 'This week', 'lumo-view-pulse' ),
					'month' => __( 'This month', 'lumo-view-pulse' ),
					'year'  => __( 'This year', 'lumo-view-pulse' ),
				),
				'condition' => $period,
			)
		);
	}

	/**
	 * When the control is relevant.
	 *
	 * @since 1.16.0
	 *
	 * @param string $widget Widget name.
	 * @return array<string, mixed>
	 */
	private static function condition( string $widget ): array {
		if ( in_array( $widget, array( 'lumo-loop-grid', 'lumo-loop-carousel' ), true ) ) {
			return array( 'source' => 'posts' );
		}
		if ( in_array( $widget, array( 'jet-listing-grid', 'jet-engine-maps-listing' ), true ) ) {
			return array( 'is_archive_template!' => 'yes' );
		}
		return array();
	}

	/**
	 * Help under the control.
	 *
	 * @since 1.16.0
	 *
	 * @param string $widget Widget name.
	 * @return string
	 */
	private static function description( string $widget ): string {
		if ( in_array( $widget, array( 'jet-listing-grid', 'jet-engine-maps-listing' ), true ) ) {
			return __( 'Sorts this grid by counted views. Archive templates keep the main query order.', 'lumo-view-pulse' );
		}
		if ( 'lumo-listing-grid' === $widget ) {
			return __( 'Sorts this grid by counted views, including the current archive query. A Listing Filters sort still wins.', 'lumo-view-pulse' );
		}
		return __( 'Sorts this query by counted views. Manual selection keeps the order you typed.', 'lumo-view-pulse' );
	}
}

<?php
/**
 * Boots view sorting for JetEngine and Lumo Pro Toolkit lists.
 *
 * @package LumoViewPulse
 * @since 1.16.0
 */

namespace LumoViewPulse\Integrations\Order;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks query builders without editing those plugins.
 */
class Module {

	/**
	 * Choices attached to a JetEngine query object.
	 *
	 * @var \SplObjectStorage|null
	 */
	private static $jet_queries = null;

	/**
	 * Whether JetEngine hooks are already attached.
	 *
	 * @var bool
	 */
	private static $jet_booted = false;

	/**
	 * Whether Toolkit hooks are already attached.
	 *
	 * @var bool
	 */
	private static $toolkit_booted = false;

	/**
	 * JetEngine listing queries.
	 *
	 * @since 1.16.0
	 */
	public static function boot_jetengine(): void {
		if ( self::$jet_booted ) {
			return;
		}
		self::$jet_booted = true;
		Controls::register( Controls::jet_targets() );

		add_filter( 'jet-engine/listing/grid/posts-query-args', array( __CLASS__, 'jet_posts_args' ), 20, 3 );
		add_action( 'jet-engine/query-builder/listings/on-query', array( __CLASS__, 'jet_on_query' ), 20, 2 );
		add_filter( 'jet-engine/query-builder/types/posts-query/args', array( __CLASS__, 'jet_builder_args' ), 20, 2 );

		// Hook: lumovipu/order/jetengine/booted. After JetEngine view sorting is hooked.
		do_action( 'lumovipu/order/jetengine/booted' );
	}

	/**
	 * Lumo Pro Toolkit listing and loop queries.
	 *
	 * @since 1.16.0
	 */
	public static function boot_toolkit(): void {
		if ( self::$toolkit_booted ) {
			return;
		}
		self::$toolkit_booted = true;
		Controls::register( Controls::toolkit_targets() );

		add_filter( 'lumo_pt/listing_grid/query_args', array( __CLASS__, 'toolkit_listing_args' ), 20, 3 );
		add_filter( 'lumo_pt/listing_grid/current_query_args', array( __CLASS__, 'toolkit_listing_args' ), 20, 3 );
		add_filter( 'lumo_pt/loop_grid/query_args', array( __CLASS__, 'toolkit_loop_args' ), 20, 2 );

		// Hook: lumovipu/order/toolkit/booted. After Toolkit view sorting is hooked.
		do_action( 'lumovipu/order/toolkit/booted' );
	}

	/**
	 * Legacy JetEngine posts query.
	 *
	 * @since 1.16.0
	 *
	 * @param mixed $args     Query args.
	 * @param mixed $widget   Renderer.
	 * @param mixed $settings Widget settings.
	 * @return mixed
	 */
	public static function jet_posts_args( $args, $widget = null, $settings = array() ) {
		unset( $widget );
		if ( ! is_array( $args ) || ! is_array( $settings ) || ! isset( $args['post_type'] ) ) {
			return $args;
		}
		if ( ! empty( $settings['is_archive_template'] ) && filter_var( $settings['is_archive_template'], FILTER_VALIDATE_BOOLEAN ) ) {
			return $args;
		}
		return Sorter::apply( $args, $settings );
	}

	/**
	 * Remember a custom-query choice before JetEngine runs WP_Query.
	 *
	 * @since 1.16.0
	 *
	 * @param object $query    Query builder query.
	 * @param mixed  $settings Widget settings.
	 */
	public static function jet_on_query( $query, $settings = array() ): void {
		if ( ! is_object( $query ) || ! isset( $query->query_type ) || 'posts' !== $query->query_type || ! is_array( $settings ) ) {
			return;
		}
		$choice = Sorter::choice( $settings );
		if ( null === $choice ) {
			return;
		}
		self::jet_storage()->offsetSet( $query, $choice );
	}

	/**
	 * Custom Query posts args.
	 *
	 * @since 1.16.0
	 *
	 * @param mixed $args  Query args.
	 * @param mixed $query Query builder query.
	 * @return mixed
	 */
	public static function jet_builder_args( $args, $query = null ) {
		if ( ! is_array( $args ) || ! is_object( $query ) || ! self::jet_storage()->contains( $query ) ) {
			return $args;
		}
		$choice = self::jet_storage()->offsetGet( $query );
		if ( ! is_array( $choice ) ) {
			return $args;
		}
		return Sorter::apply_choice( $args, $choice, array() );
	}

	/**
	 * Toolkit Listing Grid, including the current archive query.
	 *
	 * @since 1.16.0
	 *
	 * @param mixed $args     Query args.
	 * @param mixed $settings Widget settings.
	 * @param mixed $filters  Visitor filters.
	 * @return mixed
	 */
	public static function toolkit_listing_args( $args, $settings = array(), $filters = array() ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}
		return Sorter::listing(
			$args,
			is_array( $settings ) ? $settings : array(),
			is_array( $filters ) ? $filters : array()
		);
	}

	/**
	 * Toolkit Loop Grid and Loop Carousel share this query filter.
	 *
	 * @since 1.16.0
	 *
	 * @param mixed $args     Query args.
	 * @param mixed $settings Widget settings.
	 * @return mixed
	 */
	public static function toolkit_loop_args( $args, $settings = array() ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}
		return Sorter::apply( $args, is_array( $settings ) ? $settings : array() );
	}

	/**
	 * Object map for JetEngine custom queries.
	 *
	 * @since 1.16.0
	 * @return \SplObjectStorage
	 */
	private static function jet_storage(): \SplObjectStorage {
		if ( ! self::$jet_queries instanceof \SplObjectStorage ) {
			self::$jet_queries = new \SplObjectStorage();
		}
		return self::$jet_queries;
	}
}

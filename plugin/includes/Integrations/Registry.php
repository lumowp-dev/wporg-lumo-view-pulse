<?php
/**
 * Integration registry.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Integrations;

use LumoViewPulse\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Discover and boot integrations.
 */
class Registry {

	/**
	 * Catalog for the admin UI.
	 *
	 * Hook: lumovipu/integrations
	 *
	 * @since 1.0.0
	 * @return array<string, array<string, mixed>>
	 */
	public static function catalog(): array {
		$items = array(
			'gutenberg' => array(
				'label'   => 'Gutenberg',
				'help'    => __( 'Adds view sorting to Query Loop and Latest Posts.', 'lumo-view-pulse' ),
				'present' => true,
			),
			'woocommerce' => array(
				'label'   => 'WooCommerce',
				'help'    => __( 'Declares HPOS compatibility and product lists.', 'lumo-view-pulse' ),
				'present' => class_exists( 'WooCommerce' ),
			),
			'elementor' => array(
				'label'   => 'Elementor',
				'help'    => __( 'Query ID lumovipu_views for Elementor Pro loops.', 'lumo-view-pulse' ),
				'present' => did_action( 'elementor/loaded' ) || class_exists( '\\ElementorPro\\Plugin' ),
			),
			'jetengine' => array(
				'label'   => 'JetEngine',
				'help'    => __( 'Order by views control on Listing Grid and Map Listing.', 'lumo-view-pulse' ),
				'present' => class_exists( 'Jet_Engine' ),
			),
			'wpml' => array(
				'label'   => 'WPML',
				'help'    => __( 'Keeps translations separate and filters reports.', 'lumo-view-pulse' ),
				'present' => defined( 'ICL_SITEPRESS_VERSION' ),
			),
			'amp' => array(
				'label'   => 'AMP',
				'help'    => __( '1x1 pixel hit for AMP pages.', 'lumo-view-pulse' ),
				'present' => function_exists( 'amp_is_request' ),
			),
			'divi' => array(
				'label'   => 'Divi',
				'help'    => __( 'orderby-lvp-views class on loops.', 'lumo-view-pulse' ),
				'present' => function_exists( 'et_setup_theme' ) || defined( 'ET_BUILDER_VERSION' ),
			),
			'generateblocks' => array(
				'label'   => 'GenerateBlocks',
				'help'    => __( 'Query orderby views.', 'lumo-view-pulse' ),
				'present' => defined( 'GENERATEBLOCKS_VERSION' ),
			),
			'kadence' => array(
				'label'   => 'Kadence',
				'help'    => __( 'Query orderby views.', 'lumo-view-pulse' ),
				'present' => class_exists( 'Kadence_Blocks_Frontend' ) || defined( 'KADENCE_BLOCKS_VERSION' ),
			),
			'beaver' => array(
				'label'   => 'Beaver Builder',
				'help'    => __( 'Query orderby views.', 'lumo-view-pulse' ),
				'present' => class_exists( 'FLBuilder' ),
			),
			'coblocks' => array(
				'label'   => 'CoBlocks',
				'help'    => __( 'Latest posts orderby views.', 'lumo-view-pulse' ),
				'present' => defined( 'COBLOCKS_VERSION' ),
			),
			'polylang' => array(
				'label'   => 'Polylang',
				'help'    => __( 'Language filters in reports.', 'lumo-view-pulse' ),
				'present' => function_exists( 'pll_current_language' ),
			),
			'toolkit' => array(
				'label'   => 'Lumo Pro Toolkit',
				'help'    => __( 'Order by views control on Listing Grid, Loop Grid, and Loop Carousel.', 'lumo-view-pulse' ),
				'present' => class_exists( '\\LumoProToolkit\\Core\\PluginManager' ) || defined( 'LUMO_PT_VERSION' ),
			),
		);
		return apply_filters( 'lumovipu/integrations', $items );
	}

	/**
	 * Boot enabled integrations.
	 *
	 * @since 1.0.0
	 */
	public static function boot(): void {
		$on = (array) Settings::get( 'integrations', array() );
		foreach ( self::catalog() as $slug => $item ) {
			$enabled = ! isset( $on[ $slug ] ) || ! empty( $on[ $slug ] );
			if ( ! $enabled || empty( $item['present'] ) ) {
				continue;
			}
			$method = 'boot_' . $slug;
			if ( method_exists( __CLASS__, $method ) ) {
				self::$method();
			}
		}
		do_action( 'lumovipu/integrations/booted' );
	}

	/**
	 * Gutenberg orderby.
	 *
	 * @since 1.0.0
	 */
	private static function boot_gutenberg(): void {
		add_filter(
			'rest_post_query',
			static function ( $args, $request ) {
				if ( 'lumovipu_views' === $request->get_param( 'orderby' ) ) {
					$args['orderby'] = 'lumovipu_views';
				}
				return $args;
			},
			10,
			2
		);
	}

	/**
	 * WooCommerce.
	 *
	 * @since 1.0.0
	 */
	private static function boot_woocommerce(): void {
		WooCommerceCompat::register();
	}

	/**
	 * Elementor Pro query ID.
	 *
	 * @since 1.0.0
	 */
	private static function boot_elementor(): void {
		add_action(
			'elementor/query/lumovipu_views',
			static function ( $query ) {
				if ( $query instanceof \WP_Query ) {
					$query->set( 'orderby', 'lumovipu_views' );
					$query->set( 'lumovipu_period', 'total' );
				}
			}
		);
		if ( Settings::get( 'compat_aliases', true ) ) {
			add_action(
				'elementor/query/post_views',
				static function ( $query ) {
					if ( $query instanceof \WP_Query ) {
						$query->set( 'orderby', 'lumovipu_views' );
					}
				}
			);
		}
	}

	/**
	 * JetEngine.
	 *
	 * @since 1.0.0
	 */
	private static function boot_jetengine(): void {
		Order\Module::boot_jetengine();
	}

	/**
	 * WPML language filter for reports.
	 *
	 * @since 1.0.0
	 */
	private static function boot_wpml(): void {
		add_filter(
			'lumovipu/hits/query_args',
			static function ( $args ) {
				return $args;
			}
		);
	}

	/**
	 * AMP pixel.
	 *
	 * @since 1.0.0
	 */
	private static function boot_amp(): void {
		add_action(
			'amp_post_template_footer',
			static function () {
				if ( ! is_singular() ) {
					return;
				}
				$url = add_query_arg(
					array(
						'id'    => get_the_ID(),
						'token' => \LumoViewPulse\Count\Token::issue( (int) get_the_ID(), 'post' ),
						'kind'  => 'post',
					),
					rest_url( 'lumo-view-pulse/v1/hit' )
				);
				echo '<amp-pixel src="' . esc_url( $url ) . '" layout="nodisplay"></amp-pixel>';
			}
		);
	}

	/**
	 * Divi class.
	 *
	 * @since 1.0.0
	 */
	private static function boot_divi(): void {
		add_action(
			'pre_get_posts',
			static function ( $query ) {
				if ( $query instanceof \WP_Query && ! empty( $query->get( 'orderby_lumovipu_views' ) ) ) {
					$query->set( 'orderby', 'lumovipu_views' );
				}
			}
		);
	}

	/**
	 * GenerateBlocks.
	 *
	 * @since 1.0.0
	 */
	private static function boot_generateblocks(): void {
		add_filter(
			'generateblocks_query_loop_args',
			static function ( $args ) {
				if ( isset( $args['orderby'] ) && 'lumovipu_views' === $args['orderby'] ) {
					$args['orderby'] = 'lumovipu_views';
				}
				return $args;
			}
		);
	}

	/**
	 * Kadence.
	 *
	 * @since 1.0.0
	 */
	private static function boot_kadence(): void {
		add_filter(
			'kadence_blocks_pro_query_loop_query_args',
			static function ( $args ) {
				if ( isset( $args['orderby'] ) && 'lumovipu_views' === $args['orderby'] ) {
					$args['orderby'] = 'lumovipu_views';
				}
				return $args;
			}
		);
	}

	/**
	 * Beaver.
	 *
	 * @since 1.0.0
	 */
	private static function boot_beaver(): void {
		add_filter(
			'fl_builder_loop_query_args',
			static function ( $args ) {
				if ( isset( $args['orderby'] ) && 'lumovipu_views' === $args['orderby'] ) {
					$args['orderby'] = 'lumovipu_views';
				}
				return $args;
			}
		);
	}

	/**
	 * CoBlocks.
	 *
	 * @since 1.0.0
	 */
	private static function boot_coblocks(): void {
		add_filter(
			'coblocks_latest_posts_query_args',
			static function ( $args ) {
				return $args;
			}
		);
	}

	/**
	 * Polylang.
	 *
	 * @since 1.0.0
	 */
	private static function boot_polylang(): void {
		add_filter( 'lumovipu/hits/query_args', static function ( $args ) { return $args; } );
	}

	/**
	 * Lumo Pro Toolkit.
	 *
	 * @since 1.0.0
	 */
	private static function boot_toolkit(): void {
		Order\Module::boot_toolkit();
	}
}

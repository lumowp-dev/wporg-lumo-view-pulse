<?php
/**
 * Admin assets.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue admin CSS/JS.
 */
class Assets {

	/**
	 * Current admin tab, with aliases for retired screens.
	 *
	 * @since 1.8.0
	 *
	 * @param string $default Fallback tab.
	 * @return string
	 */
	public static function resolve_tab( string $default = 'pulse' ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $default;
		$aliases = array(
			'counting'     => 'setup',
			'display'      => 'setup',
			'emails'       => 'reports',
			'integrations' => 'settings',
		);
		if ( isset( $aliases[ $tab ] ) ) {
			$tab = $aliases[ $tab ];
		}
		return $tab;
	}

	/**
	 * Enqueue on the plugin screen.
	 *
	 * Hook: lumovipu/admin/enqueue_assets
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function enqueue( string $hook ): void {
		if ( WpMenu::get_hook_suffix( 'lumo-view-pulse' ) !== $hook ) {
			return;
		}

		$tab = self::resolve_tab();

		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'lumovipu-admin-base', LUMOVIPU_URL . 'assets/css/admin/admin-base.css', array(), LUMOVIPU_VERSION );
		wp_enqueue_style( 'lumovipu-admin-forms', LUMOVIPU_URL . 'assets/css/admin/admin-forms.css', array( 'lumovipu-admin-base' ), LUMOVIPU_VERSION );
		wp_enqueue_style( 'lumovipu-admin-content', LUMOVIPU_URL . 'assets/css/admin/admin-content.css', array( 'lumovipu-admin-forms' ), LUMOVIPU_VERSION );

		$tab_css = LUMOVIPU_PATH . 'assets/css/admin/tab-' . $tab . '.css';
		if ( file_exists( $tab_css ) ) {
			wp_enqueue_style( 'lumovipu-tab-' . $tab, LUMOVIPU_URL . 'assets/css/admin/tab-' . $tab . '.css', array( 'lumovipu-admin-content' ), LUMOVIPU_VERSION );
		}

		$locale = get_locale();
		if ( 0 === strpos( $locale, 'fa' ) || 0 === strpos( $locale, 'ar' ) ) {
			wp_enqueue_style( 'lumovipu-rtl-font', LUMOVIPU_URL . 'assets/css/admin/admin-rtl-font.css', array( 'lumovipu-admin-base' ), LUMOVIPU_VERSION );
		}

		wp_enqueue_script( 'lumovipu-admin-base', LUMOVIPU_URL . 'assets/js/admin/admin-base.js', array( 'jquery' ), LUMOVIPU_VERSION, true );

		$tab_js = LUMOVIPU_PATH . 'assets/js/admin/tab-' . $tab . '.js';
		if ( file_exists( $tab_js ) ) {
			wp_enqueue_script( 'lumovipu-tab-' . $tab, LUMOVIPU_URL . 'assets/js/admin/tab-' . $tab . '.js', array( 'lumovipu-admin-base' ), LUMOVIPU_VERSION, true );
		}

		$strings = array(
			'saving'  => __( 'Saving...', 'lumo-view-pulse' ),
			'saved'   => __( 'Saved', 'lumo-view-pulse' ),
			'error'   => __( 'Something went wrong.', 'lumo-view-pulse' ),
			'loading' => __( 'Loading...', 'lumo-view-pulse' ),
			'today'   => __( 'Today', 'lumo-view-pulse' ),
			'week'    => __( 'This week', 'lumo-view-pulse' ),
			'month'   => __( 'This month', 'lumo-view-pulse' ),
			'total'   => __( 'All time', 'lumo-view-pulse' ),
			'empty'      => __( 'No published views yet. Open a post or product to start the first count.', 'lumo-view-pulse' ),
			/* translators: %d: number of content types being counted */
			'type_count' => __( '%d counting', 'lumo-view-pulse' ),
			/* translators: %d: number of content types showing a badge */
			'type_badge' => __( '%d showing a badge', 'lumo-view-pulse' ),
		);
		if ( 'boost' === $tab ) {
			$strings = array_merge( $strings, Boost::js_data()['strings'] );
			wp_enqueue_style( 'lumovipu-admin-boost', LUMOVIPU_URL . 'assets/css/admin/admin-boost.css', array( 'lumovipu-admin-content' ), LUMOVIPU_VERSION );
			wp_localize_script( 'lumovipu-admin-base', 'lumovipuBoost', Boost::js_data() );
		}

		wp_localize_script(
			'lumovipu-admin-base',
			'lumovipuAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'lumovipu_admin' ),
				'tab'     => $tab,
				'strings' => $strings,
			)
		);

		do_action( 'lumovipu/admin/enqueue_assets', $hook, $tab );
	}
}

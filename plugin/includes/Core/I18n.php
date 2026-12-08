<?php
/**
 * Translations.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Core;

defined( 'ABSPATH' ) || exit;

/**
 * I18n loader.
 */
class I18n {

	/**
	 * Remove empty Loco PHP translations.
	 *
	 * @since 1.0.0
	 */
	public static function cleanup_empty_l10n(): void {
		$domain    = 'lumo-view-pulse';
		$locale    = determine_locale();
		$l10n_file = LUMOVIPU_PATH . 'languages/' . $domain . '-' . $locale . '.l10n.php';
		if ( file_exists( $l10n_file ) ) {
			$l10n_data = include $l10n_file;
			if ( is_array( $l10n_data ) && isset( $l10n_data['messages'] ) && empty( $l10n_data['messages'] ) ) {
				wp_delete_file( $l10n_file );
			}
		}
	}

	/**
	 * Load text domain on plugins_loaded priority 1.
	 *
	 * @since 1.0.0
	 */
	public static function load(): void {
		$domain = 'lumo-view-pulse';
		$locale = determine_locale();
		self::cleanup_empty_l10n();

		$mofile_global = WP_LANG_DIR . '/plugins/' . $domain . '-' . $locale . '.mo';
		if ( file_exists( $mofile_global ) ) {
			load_textdomain( $domain, $mofile_global );
		}

		$mofile_plugin = LUMOVIPU_PATH . 'languages/' . $domain . '-' . $locale . '.mo';
		if ( file_exists( $mofile_plugin ) ) {
			load_textdomain( $domain, $mofile_plugin );
		}
	}
}

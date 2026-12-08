<?php
/**
 * Bot detector.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

use LumoViewPulse\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Original UA matcher. Empty UA is treated as a bot.
 */
class Crawler {

	/**
	 * Whether the request looks like a bot.
	 *
	 * Hook: lumovipu/bots/patterns - extra substrings.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ua User agent.
	 * @return bool
	 */
	public static function is_bot( string $ua ): bool {
		$ua = strtolower( trim( $ua ) );
		if ( '' === $ua ) {
			return true;
		}

		if ( false !== strpos( $ua, 'wp-rocket' ) ) {
			return false;
		}

		$patterns = array(
			'googlebot',
			'bingbot',
			'slurp',
			'duckduckbot',
			'baiduspider',
			'yandex',
			'facebookexternalhit',
			'twitterbot',
			'linkedinbot',
			'ahrefs',
			'semrush',
			'mj12bot',
			'dotbot',
			'petalbot',
			'applebot',
			'ia_archiver',
			'screaming frog',
			'crawler',
			'spider',
		);

		if ( Settings::get( 'exclude_ai_bots', true ) ) {
			$patterns = array_merge(
				$patterns,
				array( 'gptbot', 'chatgpt', 'claudebot', 'anthropic', 'bytespider', 'ccbot', 'google-extended' )
			);
		}

		$patterns = apply_filters( 'lumovipu/bots/patterns', $patterns );

		foreach ( $patterns as $pattern ) {
			if ( is_string( $pattern ) && '' !== $pattern && false !== strpos( $ua, strtolower( $pattern ) ) ) {
				return true;
			}
		}

		return false;
	}
}

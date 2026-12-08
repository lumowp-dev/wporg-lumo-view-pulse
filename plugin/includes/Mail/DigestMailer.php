<?php
/**
 * Digest mailer.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Mail;

use LumoViewPulse\Core\Clock;
use LumoViewPulse\Core\Settings;
use LumoViewPulse\Query\ViewsQuery;
use LumoViewPulse\Storage\HitsRepository;
use LumoViewPulse\Storage\Period;

defined( 'ABSPATH' ) || exit;

/**
 * Sends HTML + plain via wp_mail.
 */
class DigestMailer {

	/**
	 * Scheduled tick.
	 *
	 * @since 1.0.0
	 */
	public static function tick(): void {
		if ( ! Settings::get( 'mail_enabled', false ) ) {
			return;
		}
		$freq = (string) Settings::get( 'mail_frequency', 'weekly' );
		if ( ! self::due( $freq ) ) {
			return;
		}
		self::send( false, '' );
	}

	/**
	 * Test send.
	 *
	 * @since 1.0.0
	 *
	 * @param string $to Recipient.
	 * @return true|\WP_Error
	 */
	public static function send_test( string $to ) {
		return self::send( true, $to );
	}

	/**
	 * Send digest.
	 *
	 * Hook: lumovipu/email/recipients
	 *
	 * @since 1.0.0
	 *
	 * @param bool   $is_test Test flag.
	 * @param string $to      Override recipient.
	 * @return true|\WP_Error
	 */
	public static function send( bool $is_test, string $to ) {
		ViewsQuery::flush_for_read();

		$lock_key = 'lumovipu_mail_lock';
		if ( ! $is_test && ! add_option( $lock_key, time(), '', false ) ) {
			self::status( 'skipped_locked', __( 'A send is already in progress.', 'lumo-view-pulse' ), false );
			self::log_event( 'skipped', 'Digest skipped because another send is locked.' );
			return new \WP_Error( 'lumovipu_locked', __( 'A send is already in progress.', 'lumo-view-pulse' ) );
		}

		$kind   = HitsRepository::KIND_POST;
		$today  = HitsRepository::sum( $kind, Period::GRAIN_DAY, Clock::now()->format( 'Ymd' ) );
		$week   = HitsRepository::sum( $kind, Period::GRAIN_WEEK, Clock::now()->format( 'oW' ) );
		$total  = HitsRepository::sum( $kind, Period::GRAIN_TOTAL, 'total' );
		$top    = ViewsQuery::top( array( 'number' => (int) Settings::get( 'mail_top_n', 10 ), 'period' => '7d', 'post_type' => array( 'any' ) ) );
		$thresh = (int) Settings::get( 'mail_threshold', 10 );

		if ( empty( (array) Settings::get( 'post_types', array() ) ) ) {
			self::finish_lock( $is_test, $lock_key );
			self::status( 'skipped_no_types', __( 'No content types selected.', 'lumo-view-pulse' ), false );
			self::log_event( 'skipped', 'No content types selected.' );
			return new \WP_Error( 'lumovipu_no_types', __( 'No content types selected.', 'lumo-view-pulse' ) );
		}

		if ( $week < $thresh && ! Settings::get( 'mail_send_empty', false ) && ! $is_test ) {
			self::finish_lock( $is_test, $lock_key );
			self::status( 'skipped_threshold', __( 'Below the view threshold.', 'lumo-view-pulse' ), false );
			self::log_event( 'skipped', 'Below the view threshold.' );
			return new \WP_Error( 'lumovipu_threshold', __( 'Below the view threshold.', 'lumo-view-pulse' ) );
		}

		if ( $is_test && $total < 1 && $week < 1 ) {
			self::finish_lock( $is_test, $lock_key );
			self::status( 'skipped_empty_test', __( 'No view data to send yet.', 'lumo-view-pulse' ), false );
			self::log_event( 'skipped', 'No view data to send yet.' );
			return new \WP_Error( 'lumovipu_empty', __( 'No view data to send yet.', 'lumo-view-pulse' ) );
		}

		$html  = DigestTemplate::html( $today, $week, $total, $top );
		$plain = DigestTemplate::plain( $today, $week, $total, $top );

		$recipients = $is_test && is_email( $to ) ? array( $to ) : self::recipients();
		$recipients = apply_filters( 'lumovipu/email/recipients', $recipients, $is_test ? 'test' : 'cron' );
		if ( empty( $recipients ) ) {
			self::finish_lock( $is_test, $lock_key );
			self::status( 'skipped_no_recipients', __( 'No recipients set.', 'lumo-view-pulse' ), false );
			self::log_event( 'skipped', 'No recipients set.' );
			return new \WP_Error( 'lumovipu_recipients', __( 'No recipients set.', 'lumo-view-pulse' ) );
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Lumo Mail SMTP multipart contract.
		$GLOBALS['lumomail_alt_body'] = $plain;
		$sent = wp_mail(
			$recipients,
			$is_test ? __( 'View Pulse test digest', 'lumo-view-pulse' ) : __( 'View Pulse digest', 'lumo-view-pulse' ),
			$html,
			array( 'Content-Type: text/html; charset=UTF-8' )
		);
		unset( $GLOBALS['lumomail_alt_body'] );

		self::finish_lock( $is_test, $lock_key );

		if ( ! $sent ) {
			self::status( 'failed', __( 'WordPress could not send the email.', 'lumo-view-pulse' ), false );
			self::log_event( 'failed', 'wp_mail returned false.' );
			return new \WP_Error( 'lumovipu_mail', __( 'WordPress could not send the email.', 'lumo-view-pulse' ) );
		}

		if ( ! $is_test ) {
			update_option( 'lumovipu_mail_last_sent', time(), false );
		}
		self::status( 'sent', __( 'Email sent.', 'lumo-view-pulse' ), true );
		self::log_event( 'sent', 'Digest sent.' );
		return true;
	}

	/**
	 * Recipients list.
	 *
	 * @since 1.0.0
	 * @return array<int, string>
	 */
	private static function recipients(): array {
		$raw   = (string) Settings::get( 'mail_recipients', '' );
		$parts = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
		$out   = array();
		foreach ( $parts as $part ) {
			if ( is_email( $part ) ) {
				$out[] = $part;
			}
		}
		return $out;
	}

	/**
	 * Whether a scheduled send is due.
	 *
	 * @since 1.0.0
	 *
	 * @param string $freq Frequency.
	 * @return bool
	 */
	private static function due( string $freq ): bool {
		$last = (int) get_option( 'lumovipu_mail_last_sent', 0 );
		$now  = Clock::now();
		if ( 'daily' === $freq ) {
			return $last < $now->setTime( 0, 0 )->getTimestamp();
		}
		if ( 'monthly' === $freq ) {
			return $last < $now->modify( 'first day of this month' )->setTime( 0, 0 )->getTimestamp();
		}
		$monday = $now->modify( 'monday this week' )->setTime( 9, 0 );
		return $now >= $monday && $last < $monday->getTimestamp();
	}

	/**
	 * Persist admin-visible status.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code    Code.
	 * @param string $reason  Reason.
	 * @param bool   $success Success.
	 */
	private static function status( string $code, string $reason, bool $success ): void {
		update_option(
			Settings::MAIL_STATUS,
			array(
				'code'    => $code,
				'reason'  => $reason,
				'success' => $success,
				'time'    => time(),
			),
			false
		);
	}

	/**
	 * Optional Lumo Mail log.
	 *
	 * @since 1.0.0
	 *
	 * @param string $status Status.
	 * @param string $note   Note.
	 */
	private static function log_event( string $status, string $note ): void {
		$payload = array(
			'source'  => 'lumo-view-pulse',
			'status'  => $status,
			'message' => $note,
		);
		do_action( 'lumovipu_mail_log', $payload );
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Interoperability with Lumo Mail SMTP when that plugin is installed.
		if ( has_action( 'lumomail_log_event' ) ) {
			do_action( 'lumomail_log_event', $payload );
		}
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * Drop lock.
	 *
	 * @since 1.0.0
	 *
	 * @param bool   $is_test Test.
	 * @param string $key     Option.
	 */
	private static function finish_lock( bool $is_test, string $key ): void {
		if ( ! $is_test ) {
			delete_option( $key );
		}
	}
}

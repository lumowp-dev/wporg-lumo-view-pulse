<?php
/**
 * Reports tab — export plus digest email.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

use LumoViewPulse\Admin\Views\Fields;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Admin tab view locals.

$status = get_option( \LumoViewPulse\Core\Settings::MAIL_STATUS, array() );
?>
<?php Fields::section_open( 'dashicons-media-spreadsheet', __( 'Export reports', 'lumo-view-pulse' ), __( 'Download view totals. Files never include IP addresses or visit hashes.', 'lumo-view-pulse' ) ); ?>
	<?php
	Fields::segment_row(
		'lumovipu_export_period',
		__( 'Period', 'lumo-view-pulse' ),
		'',
		array(
			'total' => __( 'All time', 'lumo-view-pulse' ),
			'7d'    => __( '7 days', 'lumo-view-pulse' ),
			'30d'   => __( '30 days', 'lumo-view-pulse' ),
			'month' => __( 'Month', 'lumo-view-pulse' ),
			'year'  => __( 'Year', 'lumo-view-pulse' ),
		),
		'total',
		'lvp-export-period'
	);
	?>
	<div class="lvp-actions">
		<button type="button" class="lvp-btn-save" id="lvp-export-csv"><?php esc_html_e( 'Download CSV', 'lumo-view-pulse' ); ?></button>
		<button type="button" class="lvp-btn" id="lvp-export-xml"><?php esc_html_e( 'Download XML', 'lumo-view-pulse' ); ?></button>
	</div>
	<?php Fields::tip( 'info', __( 'Pick a period, then download. The export is a snapshot — it does not change stored counts.', 'lumo-view-pulse' ) ); ?>
<?php Fields::section_close(); ?>

<form id="lvp-settings-form" class="lvp-form">
	<?php Fields::section_open( 'dashicons-email', __( 'Digest email', 'lumo-view-pulse' ), __( 'A scheduled summary sent through WordPress mail so delivery can be logged.', 'lumo-view-pulse' ) ); ?>
		<?php Fields::switch_row( 'mail_enabled', __( 'Send scheduled summaries', 'lumo-view-pulse' ), __( 'Uses WordPress cron and wp_mail.', 'lumo-view-pulse' ), ! empty( $settings['mail_enabled'] ) ); ?>
		<?php
		Fields::segment_row(
			'mail_frequency',
			__( 'Frequency', 'lumo-view-pulse' ),
			'',
			array(
				'daily'   => __( 'Daily', 'lumo-view-pulse' ),
				'weekly'  => __( 'Weekly', 'lumo-view-pulse' ),
				'monthly' => __( 'Monthly', 'lumo-view-pulse' ),
			),
			$settings['mail_frequency']
		);
		Fields::text_row( 'mail_recipients', 'lvp-mail-recipients', __( 'Recipients (comma separated)', 'lumo-view-pulse' ), $settings['mail_recipients'] );
		Fields::text_row( 'mail_threshold', 'lvp-mail-threshold', __( 'Minimum views before sending', 'lumo-view-pulse' ), $settings['mail_threshold'], '', 'number', array( 'min' => 0 ) );
		Fields::text_row( 'mail_top_n', 'lvp-mail-top-n', __( 'Top items to include', 'lumo-view-pulse' ), $settings['mail_top_n'], '', 'number', array( 'min' => 1, 'max' => 50 ) );
		Fields::switch_row( 'mail_send_empty', __( 'Send even when empty', 'lumo-view-pulse' ), __( 'Still deliver a digest when nothing crossed the threshold.', 'lumo-view-pulse' ), ! empty( $settings['mail_send_empty'] ) );
		Fields::switch_row( 'mail_include_trend', __( 'Include trend', 'lumo-view-pulse' ), __( 'Compare the period to the previous window.', 'lumo-view-pulse' ), ! empty( $settings['mail_include_trend'] ) );
		Fields::switch_row( 'mail_include_signals', __( 'Include movers', 'lumo-view-pulse' ), __( 'Call out items that jumped or dropped.', 'lumo-view-pulse' ), ! empty( $settings['mail_include_signals'] ) );
		?>
		<?php if ( ! empty( $status['reason'] ) ) : ?>
			<?php Fields::tip( 'info', (string) $status['reason'] ); ?>
		<?php endif; ?>
	<?php Fields::section_close(); ?>
</form>

<?php Fields::section_open( 'dashicons-email-alt', __( 'Send a test', 'lumo-view-pulse' ), __( 'Fire one digest now so you can confirm delivery before enabling the schedule.', 'lumo-view-pulse' ) ); ?>
	<?php Fields::text_row( '', 'lvp-test-to', __( 'Test recipient', 'lumo-view-pulse' ), wp_get_current_user()->user_email, '', 'email' ); ?>
	<div class="lvp-actions">
		<button type="button" class="lvp-btn-save" id="lvp-test-email"><?php esc_html_e( 'Send test email', 'lumo-view-pulse' ); ?></button>
	</div>
<?php Fields::section_close(); ?>

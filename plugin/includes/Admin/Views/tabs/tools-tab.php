<?php
/**
 * Tools tab.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

use LumoViewPulse\Admin\Views\Fields;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Admin tab view locals.

$health = \LumoViewPulse\Admin\Admin::health();
?>
<?php
Fields::stat_cards(
	array(
		array(
			'label' => __( 'Hit rows', 'lumo-view-pulse' ),
			'value' => number_format_i18n( (int) $health['hit_rows'] ),
			'tone'  => 'brand',
			'icon'  => 'dashicons-database',
			'hint'  => __( 'Stored daily rows', 'lumo-view-pulse' ),
		),
		array(
			'label' => __( 'Last hit', 'lumo-view-pulse' ),
			'value' => $health['last_hit'] ? wp_date( get_option( 'date_format' ), (int) $health['last_hit'] ) : __( 'None yet', 'lumo-view-pulse' ),
			'tone'  => 'blue',
			'icon'  => 'dashicons-clock',
			'hint'  => $health['last_hit'] ? wp_date( get_option( 'time_format' ), (int) $health['last_hit'] ) : __( 'No visit recorded', 'lumo-view-pulse' ),
		),
		array(
			'label' => __( 'Post Views Counter', 'lumo-view-pulse' ),
			'value' => $health['pvc_active'] ? __( 'Active', 'lumo-view-pulse' ) : __( 'Not active', 'lumo-view-pulse' ),
			'tone'  => $health['pvc_active'] ? 'yellow' : 'green',
			'icon'  => 'dashicons-chart-bar',
			'hint'  => $health['pvc_active'] ? __( 'Two counters can double-count', 'lumo-view-pulse' ) : __( 'No second counter found', 'lumo-view-pulse' ),
		),
		array(
			'label' => __( 'Product CDN addon', 'lumo-view-pulse' ),
			'value' => $health['cdn_addon'] ? __( 'Detected', 'lumo-view-pulse' ) : __( 'Not detected', 'lumo-view-pulse' ),
			'tone'  => $health['cdn_addon'] ? 'yellow' : 'blue',
			'icon'  => 'dashicons-cloud',
			'hint'  => $health['cdn_addon'] ? __( 'Import once, then keep a single counter', 'lumo-view-pulse' ) : __( 'Nothing to import from CDN', 'lumo-view-pulse' ),
		),
	)
);
?>

<?php Fields::section_open( 'dashicons-heart', __( 'Health', 'lumo-view-pulse' ), __( 'Flush the write buffer if totals look a few minutes behind.', 'lumo-view-pulse' ) ); ?>
	<div class="lvp-actions">
		<button type="button" class="lvp-btn" id="lvp-flush"><?php esc_html_e( 'Flush buffer', 'lumo-view-pulse' ); ?></button>
	</div>
	<?php Fields::tip( 'info', __( 'Hits can sit in object cache for a few minutes. Flush writes them to the database immediately.', 'lumo-view-pulse' ) ); ?>
<?php Fields::section_close(); ?>

<?php Fields::section_open( 'dashicons-download', __( 'Import', 'lumo-view-pulse' ), __( 'Bring stored totals from another counter. Analyse first, then import.', 'lumo-view-pulse' ) ); ?>
	<div class="lvp-import-card">
		<div class="lvp-import-card-head">
			<span class="dashicons dashicons-migrate"></span>
			<div>
				<strong><?php esc_html_e( 'Source and strategy', 'lumo-view-pulse' ); ?></strong>
				<p class="lvp-form-help"><?php esc_html_e( 'Choose the plugin whose stored totals you want to bring in, then how they should merge with existing rows.', 'lumo-view-pulse' ); ?></p>
			</div>
		</div>
		<?php
		Fields::segment_row(
			'lumovipu_provider',
			__( 'Source', 'lumo-view-pulse' ),
			'',
			array(
				'pvc'         => 'Post Views Counter',
				'cdn'         => 'Lumo CDN addon',
				'wppostviews' => 'WP-PostViews',
				'statify'     => 'Statify',
				'pvc_meta'    => __( 'Custom meta', 'lumo-view-pulse' ),
			),
			'pvc',
			'lvp-import-provider'
		);
		Fields::segment_row(
			'lumovipu_strategy',
			__( 'Strategy', 'lumo-view-pulse' ),
			'',
			array(
				'merge'       => __( 'Add to existing', 'lumo-view-pulse' ),
				'override'    => __( 'Replace', 'lumo-view-pulse' ),
				'skip'        => __( 'Skip existing', 'lumo-view-pulse' ),
				'keep-higher' => __( 'Keep higher', 'lumo-view-pulse' ),
				'fill-empty'  => __( 'Fill empty only', 'lumo-view-pulse' ),
			),
			'merge'
		);
		?>
		<div class="lvp-actions">
			<button type="button" class="lvp-btn" id="lvp-import-analyse"><?php esc_html_e( 'Analyse', 'lumo-view-pulse' ); ?></button>
			<button type="button" class="lvp-btn-save" id="lvp-import-run"><?php esc_html_e( 'Import', 'lumo-view-pulse' ); ?></button>
		</div>
		<div id="lvp-import-result" class="lvp-form-help"></div>
	</div>
<?php Fields::section_close(); ?>

<?php Fields::section_open( 'dashicons-undo', __( 'Reset', 'lumo-view-pulse' ), __( 'Recalculate one item from daily rows, or clear stored counts. Clearing cannot be undone.', 'lumo-view-pulse' ), '', '' ); ?>
	<?php Fields::text_row( '', 'lvp-tool-id', __( 'Content ID', 'lumo-view-pulse' ), '', __( 'Used for recalculate and clear-this-item. Leave empty only when clearing all counts.', 'lumo-view-pulse' ), 'number', array( 'min' => 1 ) ); ?>
	<div class="lvp-actions">
		<button type="button" class="lvp-btn" id="lvp-recalc"><?php esc_html_e( 'Recalculate total from daily rows', 'lumo-view-pulse' ); ?></button>
		<button type="button" class="lvp-btn" id="lvp-reset-one"><?php esc_html_e( 'Clear this item', 'lumo-view-pulse' ); ?></button>
		<button type="button" class="lvp-btn lvp-btn-danger" id="lvp-reset-all"><?php esc_html_e( 'Clear all counts', 'lumo-view-pulse' ); ?></button>
	</div>
	<?php Fields::tip( 'warning', __( 'Clear all counts wipes every stored total. Export a report first if you may need the numbers later.', 'lumo-view-pulse' ) ); ?>
<?php Fields::section_close(); ?>

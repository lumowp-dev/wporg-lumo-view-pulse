<?php
/**
 * Pulse dashboard tab.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

use LumoViewPulse\Admin\Views\Fields;

defined( 'ABSPATH' ) || exit;
?>
<div class="lvp-stat-cards" id="lvp-kpi-grid">
	<div class="lvp-loading-state"><span class="lvp-spinner"></span><p><?php esc_html_e( 'Loading...', 'lumo-view-pulse' ); ?></p></div>
</div>

<?php Fields::section_open( 'dashicons-list-view', __( 'Top content', 'lumo-view-pulse' ), __( 'Pages and products with the most views.', 'lumo-view-pulse' ) ); ?>
	<div class="lvp-table-wrap">
		<table class="lvp-table" id="lvp-top-table">
			<thead>
				<tr>
					<th scope="col" class="lvp-col-num">#</th>
					<th scope="col"><?php esc_html_e( 'Title', 'lumo-view-pulse' ); ?></th>
					<th scope="col" class="lvp-col-share"><?php esc_html_e( 'Share', 'lumo-view-pulse' ); ?></th>
					<th scope="col" class="lvp-col-views"><?php esc_html_e( 'Views', 'lumo-view-pulse' ); ?></th>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
	</div>
	<p class="lvp-empty" id="lvp-top-empty" hidden><?php esc_html_e( 'No published views yet. Open a post or product to start the first count.', 'lumo-view-pulse' ); ?></p>
<?php Fields::section_close(); ?>

<div class="lvp-dims" id="lvp-dims" hidden>
	<?php Fields::section_open( 'dashicons-smartphone', __( 'Devices', 'lumo-view-pulse' ), __( 'How visitors arrive by device. Share and raw counts update with the rest of Pulse.', 'lumo-view-pulse' ) ); ?>
		<div class="lvp-pad">
			<ul class="lvp-dim-list" id="lvp-dim-device"></ul>
		</div>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-admin-links', __( 'Referrers', 'lumo-view-pulse' ), __( 'Where traffic came from. Direct and internal visits stay grouped together.', 'lumo-view-pulse' ) ); ?>
		<div class="lvp-pad">
			<ul class="lvp-dim-list" id="lvp-dim-ref"></ul>
		</div>
	<?php Fields::section_close(); ?>
</div>

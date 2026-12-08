<?php
/**
 * Boost / placement tab.
 *
 * @package LumoViewPulse
 * @since 1.11.0
 */

use LumoViewPulse\Admin\Boost;
use LumoViewPulse\Admin\Views\Fields;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Admin tab view locals.

$types   = Boost::list_types();
$options = array( '' => __( 'All types', 'lumo-view-pulse' ) );
foreach ( $types as $type ) {
	$obj = get_post_type_object( $type );
	$options[ $type ] = $obj && ! empty( $obj->labels->name ) ? (string) $obj->labels->name : $type;
}
?>
<?php Fields::tip( 'warning', __( 'This tool is for product and content placement. It raises the all-time total so items can sit higher in popular lists and view-sorted queries. It is not a visitor log and must not be used to present fake traffic.', 'lumo-view-pulse' ) ); ?>

<?php Fields::section_open( 'dashicons-plus-alt', __( 'Find content', 'lumo-view-pulse' ), __( 'Search by title, then switch on the items you want to raise.', 'lumo-view-pulse' ) ); ?>
	<div class="lvp-boost-toolbar">
		<label class="lvp-boost-search-wrap">
			<span class="screen-reader-text"><?php esc_html_e( 'Search', 'lumo-view-pulse' ); ?></span>
			<input type="search" id="lvp-boost-q" class="lvp-boost-search" placeholder="<?php esc_attr_e( 'Search title…', 'lumo-view-pulse' ); ?>">
		</label>
		<select id="lvp-boost-type" class="lvp-boost-type">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( (string) $value ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="button" class="lvp-btn" id="lvp-boost-search"><?php esc_html_e( 'Search', 'lumo-view-pulse' ); ?></button>
	</div>
	<div class="lvp-table-wrap">
		<table class="lvp-table" id="lvp-boost-table">
			<thead>
				<tr>
					<th scope="col" class="lvp-col-check">
						<label class="lvp-switch lvp-switch-sm lvp-switch-solo">
							<input type="checkbox" class="lvp-switch-input" id="lvp-boost-check-all">
							<span class="lvp-switch-slider"></span>
							<span class="screen-reader-text"><?php esc_html_e( 'Select all', 'lumo-view-pulse' ); ?></span>
						</label>
					</th>
					<th scope="col"><?php esc_html_e( 'Title', 'lumo-view-pulse' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'lumo-view-pulse' ); ?></th>
					<th scope="col" class="lvp-col-views"><?php esc_html_e( 'Views', 'lumo-view-pulse' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr class="lvp-boost-empty-row">
					<td colspan="4"><?php esc_html_e( 'Search to load posts, pages, or products.', 'lumo-view-pulse' ); ?></td>
				</tr>
			</tbody>
		</table>
	</div>
<?php Fields::section_close(); ?>

<?php Fields::section_open( 'dashicons-chart-line', __( 'Amount', 'lumo-view-pulse' ), __( 'Pick a preset or type a custom number. The amount is added to each selected item.', 'lumo-view-pulse' ) ); ?>
	<div class="lvp-boost-presets" id="lvp-boost-tab-presets">
		<?php foreach ( Boost::presets() as $preset ) : ?>
			<button type="button" class="lvp-boost-preset" data-amount="<?php echo esc_attr( (string) $preset ); ?>">
				<?php echo esc_html( '+' . number_format_i18n( $preset ) ); ?>
			</button>
		<?php endforeach; ?>
	</div>
	<label class="lvp-boost-custom-label" for="lvp-boost-tab-custom"><?php esc_html_e( 'Custom amount', 'lumo-view-pulse' ); ?></label>
	<input type="number" min="1" max="<?php echo esc_attr( (string) Boost::MAX_AMOUNT ); ?>" id="lvp-boost-tab-custom" class="lvp-boost-custom" placeholder="<?php esc_attr_e( 'e.g. 750', 'lumo-view-pulse' ); ?>">
	<div class="lvp-actions">
		<button type="button" class="lvp-btn-save" id="lvp-boost-tab-apply"><?php esc_html_e( 'Add to selected', 'lumo-view-pulse' ); ?></button>
	</div>
<?php Fields::section_close(); ?>

<?php
/**
 * Settings tab — admin extras plus integrations.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

use LumoViewPulse\Admin\Views\Fields;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Admin tab view locals.

$map   = \LumoViewPulse\Integrations\Registry::catalog();
$on    = (array) $settings['integrations'];
$icons = array(
	'gutenberg'      => 'dashicons-screenoptions',
	'woocommerce'    => 'dashicons-products',
	'elementor'      => 'dashicons-align-wide',
	'jetengine'      => 'dashicons-admin-tools',
	'wpml'           => 'dashicons-translation',
	'amp'            => 'dashicons-smartphone',
	'divi'           => 'dashicons-admin-appearance',
	'generateblocks' => 'dashicons-block-default',
	'kadence'        => 'dashicons-layout',
	'beaver'         => 'dashicons-welcome-widgets-menus',
	'coblocks'       => 'dashicons-grid-view',
	'polylang'       => 'dashicons-translation',
	'toolkit'        => 'dashicons-superhero-alt',
);
?>
<form id="lvp-settings-form" class="lvp-form">
	<?php Fields::section_open( 'dashicons-admin-generic', __( 'Admin extras', 'lumo-view-pulse' ), __( 'List columns, toolbar, dashboard widget, and what happens on uninstall.', 'lumo-view-pulse' ) ); ?>
		<?php
		$items = array(
			'admin_column'        => array( __( 'Views column in lists', 'lumo-view-pulse' ), __( 'Shows a sortable column on posts, pages, products, and media.', 'lumo-view-pulse' ) ),
			'traffic_signal'      => array( __( 'Month-to-month trend', 'lumo-view-pulse' ), __( 'Compares the current month grain to the previous month.', 'lumo-view-pulse' ) ),
			'restrict_edit'       => array( __( 'Only administrators can edit totals', 'lumo-view-pulse' ), __( 'Applies to the editor, Quick Edit, and REST.', 'lumo-view-pulse' ) ),
			'toolbar'             => array( __( 'Toolbar count', 'lumo-view-pulse' ), __( 'Shows the total on singular views in the admin bar.', 'lumo-view-pulse' ) ),
			'wp_dashboard'        => array( __( 'Dashboard widget', 'lumo-view-pulse' ), __( 'Adds a compact widget on the WordPress dashboard.', 'lumo-view-pulse' ) ),
			'compat_aliases'      => array( __( 'Compatibility aliases', 'lumo-view-pulse' ), __( 'Loads pvc_* functions only when Post Views Counter is not active.', 'lumo-view-pulse' ) ),
			'delete_on_uninstall' => array( __( 'Delete data on uninstall', 'lumo-view-pulse' ), __( 'Removes tables and options when the plugin is deleted. Deactivation keeps data.', 'lumo-view-pulse' ) ),
		);
		foreach ( $items as $key => $copy ) {
			Fields::switch_row( $key, $copy[0], $copy[1], ! empty( $settings[ $key ] ) );
		}
		?>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-admin-plugins', __( 'Integrations', 'lumo-view-pulse' ), __( 'Toggles apply only when the other plugin is installed.', 'lumo-view-pulse' ) ); ?>
		<div class="lvp-module-grid">
			<?php foreach ( $map as $slug => $item ) : ?>
				<?php
				$present = ! empty( $item['present'] );
				$active  = ! empty( $on[ $slug ] ) || ! isset( $on[ $slug ] );
				$icon    = isset( $icons[ $slug ] ) ? $icons[ $slug ] : 'dashicons-admin-plugins';
				?>
				<article class="lvp-module-card<?php echo $active && $present ? ' is-on' : ''; ?><?php echo $present ? '' : ' is-disabled'; ?>">
					<div class="lvp-module-card-top">
						<span class="lvp-module-card-icon" aria-hidden="true"><span class="dashicons <?php echo esc_attr( $icon ); ?>"></span></span>
						<label class="lvp-switch lvp-switch-solo">
							<input type="hidden" name="integrations[<?php echo esc_attr( $slug ); ?>]" value="0">
							<input type="checkbox" class="lvp-switch-input" name="integrations[<?php echo esc_attr( $slug ); ?>]" value="1" <?php checked( $active ); ?> <?php disabled( ! $present ); ?>>
							<span class="lvp-switch-slider"></span>
							<span class="screen-reader-text"><?php echo esc_html( $item['label'] ); ?></span>
						</label>
					</div>
					<h3 class="lvp-module-card-title"><?php echo esc_html( $item['label'] ); ?></h3>
					<p class="lvp-module-card-desc"><?php echo esc_html( $present ? $item['help'] : __( 'Not installed on this site.', 'lumo-view-pulse' ) ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
		<?php Fields::tip( 'info', __( 'A disabled card means that plugin is not on this site. The switch stays off until it is installed.', 'lumo-view-pulse' ) ); ?>
	<?php Fields::section_close(); ?>
</form>

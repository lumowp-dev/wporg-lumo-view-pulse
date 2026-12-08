<?php
/**
 * Admin settings shell.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Admin view locals included from Admin::render().

use LumoViewPulse\Core\Settings;

$settings    = Settings::all();
$site_locale = get_locale();
$is_fa       = 0 === strpos( $site_locale, 'fa' );
$is_ar       = 0 === strpos( $site_locale, 'ar' );
$is_rtl_site = $is_fa || $is_ar || is_rtl();
$locale_cls  = $is_fa ? ' lvp-locale-fa' : ( $is_ar ? ' lvp-locale-ar' : '' );
$rtl_cls     = $is_rtl_site ? ' lvp-rtl' : '';
$current_tab = \LumoViewPulse\Admin\Assets::resolve_tab();

$tabs = array(
	'pulse'    => array(
		'title' => __( 'Pulse', 'lumo-view-pulse' ),
		'desc'  => __( 'Overview & totals', 'lumo-view-pulse' ),
		'icon'  => 'dashicons-chart-area',
	),
	'setup'    => array(
		'title' => __( 'Setup', 'lumo-view-pulse' ),
		'desc'  => __( 'Types, badge & engine', 'lumo-view-pulse' ),
		'icon'  => 'dashicons-admin-settings',
	),
	'reports'  => array(
		'title' => __( 'Reports', 'lumo-view-pulse' ),
		'desc'  => __( 'Export & digests', 'lumo-view-pulse' ),
		'icon'  => 'dashicons-media-spreadsheet',
	),
	'tools'    => array(
		'title' => __( 'Tools', 'lumo-view-pulse' ),
		'desc'  => __( 'Health & import', 'lumo-view-pulse' ),
		'icon'  => 'dashicons-admin-tools',
	),
	'boost'    => array(
		'title' => __( 'Boost', 'lumo-view-pulse' ),
		'desc'  => __( 'Raise list ranking', 'lumo-view-pulse' ),
		'icon'  => 'dashicons-plus-alt',
	),
	'settings' => array(
		'title' => __( 'Settings', 'lumo-view-pulse' ),
		'desc'  => __( 'Admin & integrations', 'lumo-view-pulse' ),
		'icon'  => 'dashicons-admin-generic',
	),
);
if ( ! isset( $tabs[ $current_tab ] ) ) {
	$current_tab = 'pulse';
}

$tab_intros = array(
	'pulse'    => __( 'See totals, top content, and how traffic arrives — today through all time.', 'lumo-view-pulse' ),
	'setup'    => __( 'Choose what to count, where the badge prints, and how visits are recorded.', 'lumo-view-pulse' ),
	'reports'  => __( 'Download view totals or send a scheduled digest through WordPress mail.', 'lumo-view-pulse' ),
	'tools'    => __( 'Check counter health, import older totals, and reset counts when you need a clean slate.', 'lumo-view-pulse' ),
	'boost'    => __( 'This is for product and content placement — so items can rise in popular lists. It is not a visitor log and must not be used to show fake traffic.', 'lumo-view-pulse' ),
	'settings' => __( 'Admin list columns, toolbar, dashboard widget, and builder integrations.', 'lumo-view-pulse' ),
);

$mode        = (string) ( $settings['mode'] ?? 'beacon' );
$mode_labels = array(
	'beacon' => __( 'Beacon', 'lumo-view-pulse' ),
	'rest'   => __( 'REST', 'lumo-view-pulse' ),
	'php'    => __( 'Server', 'lumo-view-pulse' ),
);
$mode_label  = isset( $mode_labels[ $mode ] ) ? $mode_labels[ $mode ] : $mode_labels['beacon'];
$can_save    = in_array( $current_tab, array( 'setup', 'reports', 'settings' ), true );
?>
<div class="lvp-settings-wrap<?php echo esc_attr( $locale_cls . $rtl_cls ); ?>" <?php echo $is_rtl_site ? 'dir="rtl"' : ''; ?>>
	<div class="lvp-header-banner">
		<div class="lvp-header-accent" aria-hidden="true"></div>
		<div class="lvp-header-content">
			<div class="lvp-header-left">
				<div class="lvp-plugin-icon" aria-hidden="true">
					<img class="lvp-plugin-icon-img" src="<?php echo esc_url( LUMOVIPU_URL . 'assets/images/icon.png?ver=' . rawurlencode( LUMOVIPU_VERSION . '-wave' ) ); ?>" alt="" width="64" height="64" decoding="async" />
				</div>
				<div class="lvp-header-info">
					<h1 class="lvp-plugin-title"><?php esc_html_e( 'Lumo', 'lumo-view-pulse' ); ?> <span class="lvp-plugin-title-accent"><?php esc_html_e( 'View Pulse', 'lumo-view-pulse' ); ?></span></h1>
					<p class="lvp-plugin-description"><?php esc_html_e( 'Cache-safe view tracking, reports, and storefront lists.', 'lumo-view-pulse' ); ?></p>
				</div>
			</div>
			<div class="lvp-header-right">
				<div class="lvp-status-container">
					<span class="lvp-status-badge lvp-status-enabled">
						<span class="lvp-status-dot"></span>
						<?php
						/* translators: %s: counting mode label */
						echo esc_html( sprintf( __( '%s mode', 'lumo-view-pulse' ), $mode_label ) );
						?>
					</span>
				</div>
				<div class="lvp-header-actions">
					<span class="lvp-version-badge">
						<?php
						/* translators: %s: plugin version */
						printf( esc_html__( 'v%s', 'lumo-view-pulse' ), esc_html( LUMOVIPU_VERSION ) );
						?>
					</span>
					<?php if ( $can_save ) : ?>
						<button type="button" class="lvp-btn-save" id="lvp-save-settings">
							<span class="dashicons dashicons-saved"></span>
							<?php esc_html_e( 'Save Changes', 'lumo-view-pulse' ); ?>
						</button>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<div class="lvp-admin-container">
		<nav class="lvp-nav-rail">
			<?php foreach ( $tabs as $tab_id => $tab ) : ?>
				<a class="lvp-nav-item<?php echo $current_tab === $tab_id ? ' active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=lumo-view-pulse&tab=' . $tab_id ) ); ?>" title="<?php echo esc_attr( $tab['title'] ); ?>">
					<div class="lvp-nav-icon-wrap"><span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>"></span></div>
					<div class="lvp-nav-label">
						<?php echo esc_html( $tab['title'] ); ?>
						<div class="lvp-nav-meta"><?php echo esc_html( $tab['desc'] ); ?></div>
					</div>
				</a>
			<?php endforeach; ?>
		</nav>
		<main class="lvp-main-content">
			<div class="lvp-tab-content active">
				<?php if ( isset( $tabs[ $current_tab ] ) ) : ?>
					<div class="lvp-tab-hero">
						<div class="lvp-tab-hero-icon" aria-hidden="true">
							<span class="dashicons <?php echo esc_attr( $tabs[ $current_tab ]['icon'] ); ?>"></span>
						</div>
						<div class="lvp-tab-hero-text">
							<h2 class="lvp-tab-hero-title"><?php echo esc_html( $tabs[ $current_tab ]['title'] ); ?></h2>
							<p class="lvp-tab-hero-desc"><?php echo esc_html( $tab_intros[ $current_tab ] ?? $tabs[ $current_tab ]['desc'] ); ?></p>
						</div>
					</div>
				<?php endif; ?>
				<?php
				$tab_file = LUMOVIPU_PATH . 'includes/Admin/Views/tabs/' . $current_tab . '-tab.php';
				if ( file_exists( $tab_file ) ) {
					include $tab_file;
				}
				?>
			</div>
		</main>
	</div>
	<div class="lvp-toast" id="lvp-toast" hidden></div>
</div>

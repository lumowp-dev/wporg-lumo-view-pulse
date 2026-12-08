<?php
/**
 * Setup tab — Quick Setup plus counting and display.
 *
 * @package LumoViewPulse
 * @since 1.8.0
 */

use LumoViewPulse\Admin\Views\Fields;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Admin tab view locals.

$cache_plugins  = \LumoViewPulse\Admin\Admin::cache_plugins();
$public_types   = get_post_types( array( 'public' => true ), 'objects' );
$type_icons     = array(
	'post'              => 'dashicons-admin-post',
	'page'              => 'dashicons-admin-page',
	'product'           => 'dashicons-products',
	'attachment'        => 'dashicons-admin-media',
	'product_variation' => 'dashicons-screenoptions',
);
$all_type_slugs = array_keys( $public_types );
?>
<form id="lvp-settings-form" class="lvp-form">
	<div class="lvp-showcase">
		<div>
			<span class="lvp-showcase-label"><?php esc_html_e( 'Quick Setup', 'lumo-view-pulse' ); ?></span>
			<p class="lvp-showcase-text"><?php esc_html_e( 'Three decisions get the counter live. Save when the types, badge, and engine look right.', 'lumo-view-pulse' ); ?></p>
		</div>
		<ol class="lvp-quick-steps">
			<li>
				<span class="lvp-quick__num">1</span>
				<strong><?php esc_html_e( 'Types', 'lumo-view-pulse' ); ?></strong>
				<span><?php esc_html_e( 'Count and badge, per type', 'lumo-view-pulse' ); ?></span>
			</li>
			<li>
				<span class="lvp-quick__num">2</span>
				<strong><?php esc_html_e( 'Badge', 'lumo-view-pulse' ); ?></strong>
				<span><?php esc_html_e( 'Place it on the page', 'lumo-view-pulse' ); ?></span>
			</li>
			<li>
				<span class="lvp-quick__num">3</span>
				<strong><?php esc_html_e( 'Engine', 'lumo-view-pulse' ); ?></strong>
				<span><?php esc_html_e( 'Beacon for cached sites', 'lumo-view-pulse' ); ?></span>
			</li>
		</ol>
	</div>

	<?php if ( ! empty( $cache_plugins ) && 'php' === $settings['mode'] ) : ?>
		<?php Fields::tip( 'warning', __( 'A page cache plugin is active. Server counting will miss most visits. Use Beacon mode.', 'lumo-view-pulse' ) ); ?>
	<?php endif; ?>

	<?php Fields::section_open( 'dashicons-screenoptions', __( 'Content types', 'lumo-view-pulse' ), __( 'Count records the view. Badge prints the number on the storefront. Turn them on separately for each public type.', 'lumo-view-pulse' ), 'lvp-qs-types', __( 'Start here', 'lumo-view-pulse' ) ); ?>
		<div class="lvp-type-toolbar">
			<div>
				<span class="lvp-form-label"><?php esc_html_e( 'What this site should track', 'lumo-view-pulse' ); ?></span>
				<p class="lvp-type-summary" id="lvp-type-summary"></p>
			</div>
			<div class="lvp-preset-row" role="group" aria-label="<?php esc_attr_e( 'Quick presets', 'lumo-view-pulse' ); ?>">
				<button type="button" class="lvp-preset" data-types="product,page"><?php esc_html_e( 'Store', 'lumo-view-pulse' ); ?></button>
				<button type="button" class="lvp-preset" data-types="post,page"><?php esc_html_e( 'Blog', 'lumo-view-pulse' ); ?></button>
				<button type="button" class="lvp-preset" data-types="<?php echo esc_attr( implode( ',', $all_type_slugs ) ); ?>"><?php esc_html_e( 'All public', 'lumo-view-pulse' ); ?></button>
			</div>
		</div>
		<div class="lvp-type-grid">
			<?php foreach ( $public_types as $type ) : ?>
				<?php
				$slug    = $type->name;
				$counted = in_array( $slug, (array) $settings['post_types'], true );
				$badged  = in_array( $slug, (array) $settings['display_types'], true );
				$icon    = isset( $type_icons[ $slug ] ) ? $type_icons[ $slug ] : 'dashicons-admin-generic';
				?>
				<div class="lvp-type-card<?php echo ( $counted || $badged ) ? ' is-live' : ''; ?>" data-type="<?php echo esc_attr( $slug ); ?>">
					<div class="lvp-type-card__head">
						<span class="lvp-type-card__icon dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
						<div>
							<strong><?php echo esc_html( $type->label ); ?></strong>
							<span class="lvp-type-card__slug"><?php echo esc_html( $slug ); ?></span>
						</div>
					</div>
					<div class="lvp-type-card__toggles">
						<?php
						Fields::mini_switch( 'post_types[]', $slug, __( 'Count', 'lumo-view-pulse' ), $counted, 'lvp-type-toggle' );
						Fields::mini_switch( 'display_types[]', $slug, __( 'Badge', 'lumo-view-pulse' ), $badged, 'lvp-type-toggle' );
						?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php Fields::tip( 'info', __( 'Types with Count off never increment a view and never print an automatic badge. Shortcodes and blocks can still show a number if you place them by hand.', 'lumo-view-pulse' ) ); ?>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-visibility', __( 'Badge', 'lumo-view-pulse' ), __( 'The storefront number: wording, placement, and which total to show.', 'lumo-view-pulse' ), 'lvp-qs-badge' ); ?>
		<?php Fields::text_row( 'label', 'lvp-label', __( 'Label', 'lumo-view-pulse' ), $settings['label'], __( 'Printed next to the count when the label switch is on.', 'lumo-view-pulse' ) ); ?>
		<?php
		Fields::segment_row(
			'position',
			__( 'Where the badge appears', 'lumo-view-pulse' ),
			__( 'Manual only means shortcodes, blocks, and widgets — not automatic insert.', 'lumo-view-pulse' ),
			array(
				'before' => __( 'Before content', 'lumo-view-pulse' ),
				'after'  => __( 'After content', 'lumo-view-pulse' ),
				'manual' => __( 'Manual only', 'lumo-view-pulse' ),
			),
			$settings['position']
		);
		Fields::segment_row(
			'period',
			__( 'Which total to show', 'lumo-view-pulse' ),
			'',
			array(
				'total' => __( 'All time', 'lumo-view-pulse' ),
				'today' => __( 'Today', 'lumo-view-pulse' ),
				'7d'    => __( '7 days', 'lumo-view-pulse' ),
				'30d'   => __( '30 days', 'lumo-view-pulse' ),
			),
			$settings['period']
		);
		?>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-performance', __( 'Counting engine', 'lumo-view-pulse' ), __( 'Beacon is the default. It counts after the page loads and works with cache.', 'lumo-view-pulse' ), 'lvp-qs-engine' ); ?>
		<div class="lvp-card-selector">
			<?php
			$modes = array(
				'beacon' => array( __( 'Beacon (recommended)', 'lumo-view-pulse' ), __( 'Counts after the page loads. Works with cache.', 'lumo-view-pulse' ) ),
				'rest'   => array( __( 'REST fetch', 'lumo-view-pulse' ), __( 'Same endpoint, uses fetch instead of sendBeacon.', 'lumo-view-pulse' ) ),
				'php'    => array( __( 'Server', 'lumo-view-pulse' ), __( 'Counts in PHP. Use only when pages are not cached.', 'lumo-view-pulse' ) ),
			);
			foreach ( $modes as $val => $copy ) :
				?>
				<label class="lvp-card-option">
					<input type="radio" name="mode" value="<?php echo esc_attr( $val ); ?>" <?php checked( $settings['mode'], $val ); ?>>
					<strong><?php echo esc_html( $copy[0] ); ?></strong>
					<span class="lvp-card-desc"><?php echo esc_html( $copy[1] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php Fields::tip( 'info', __( 'If you run a page cache plugin, keep Beacon. Server mode only sees uncached PHP requests.', 'lumo-view-pulse' ) ); ?>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-art', __( 'Badge look and extras', 'lumo-view-pulse' ), __( 'Icon, label, number format, and a live refresh for cached pages.', 'lumo-view-pulse' ) ); ?>
		<?php
		$look = array(
			'show_icon'        => array( __( 'Show icon', 'lumo-view-pulse' ), __( 'Uses the WordPress visibility icon.', 'lumo-view-pulse' ) ),
			'show_label'       => array( __( 'Show label', 'lumo-view-pulse' ), __( 'Print the text next to the count.', 'lumo-view-pulse' ) ),
			'use_format'       => array( __( 'Format numbers', 'lumo-view-pulse' ), __( 'Use the site locale grouping.', 'lumo-view-pulse' ) ),
			'dynamic'          => array( __( 'Refresh on cached pages', 'lumo-view-pulse' ), __( 'Loads the live total after the page opens.', 'lumo-view-pulse' ) ),
			'compat_css_class' => array( __( 'Add legacy CSS class', 'lumo-view-pulse' ), __( 'Also output the post-views class for old theme CSS.', 'lumo-view-pulse' ) ),
		);
		foreach ( $look as $key => $copy ) {
			Fields::switch_row( $key, $copy[0], $copy[1], ! empty( $settings[ $key ] ) );
		}
		?>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-clock', __( 'Session, timezone, and engagement', 'lumo-view-pulse' ), __( 'How long a visitor stays unique, which clock daily totals use, and optional wait-before-count gates.', 'lumo-view-pulse' ) ); ?>
		<?php
		Fields::segment_row(
			'storage',
			__( 'Visitor session', 'lumo-view-pulse' ),
			'',
			array(
				'cookie'     => __( 'Cookie session', 'lumo-view-pulse' ),
				'cookieless' => __( 'Browser storage', 'lumo-view-pulse' ),
			),
			$settings['storage']
		);
		Fields::text_row( 'interval_hours', 'lvp-interval-hours', __( 'Hours before the same visitor counts again', 'lumo-view-pulse' ), $settings['interval_hours'], '', 'number', array( 'min' => 1, 'max' => 720 ) );
		Fields::segment_row(
			'timezone',
			__( 'Timezone for daily totals', 'lumo-view-pulse' ),
			'',
			array(
				'local' => __( 'Site timezone', 'lumo-view-pulse' ),
				'gmt'   => __( 'UTC', 'lumo-view-pulse' ),
			),
			$settings['timezone']
		);
		?>
		<?php Fields::tip( 'info', __( 'Set both engagement gates to 0 to count as soon as the page is ready.', 'lumo-view-pulse' ) ); ?>
		<?php
		Fields::text_row( 'engagement_seconds', 'lvp-engagement-seconds', __( 'Wait seconds before counting', 'lumo-view-pulse' ), $settings['engagement_seconds'], '', 'number', array( 'min' => 0 ) );
		Fields::text_row( 'engagement_scroll', 'lvp-engagement-scroll', __( 'Scroll percent before counting', 'lumo-view-pulse' ), $settings['engagement_scroll'], '', 'number', array( 'min' => 0, 'max' => 100 ) );
		?>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-category', __( 'Archives and special screens', 'lumo-view-pulse' ), __( 'Optional counts for archives, search, account screens, and not-found pages.', 'lumo-view-pulse' ) ); ?>
		<?php
		$archives = array(
			'count_terms'   => array( __( 'Term archives', 'lumo-view-pulse' ), __( 'Categories, tags, and other taxonomies.', 'lumo-view-pulse' ) ),
			'count_authors' => array( __( 'Author archives', 'lumo-view-pulse' ), __( 'Author listing pages.', 'lumo-view-pulse' ) ),
			'count_home'    => array( __( 'Homepage', 'lumo-view-pulse' ), __( 'The front page of the site.', 'lumo-view-pulse' ) ),
			'count_archive' => array( __( 'Other archives', 'lumo-view-pulse' ), __( 'Post type archives that are not a single item.', 'lumo-view-pulse' ) ),
			'count_date'    => array( __( 'Date archives', 'lumo-view-pulse' ), __( 'Year, month, and day listings.', 'lumo-view-pulse' ) ),
			'count_search'  => array( __( 'Search results', 'lumo-view-pulse' ), __( 'The search results screen.', 'lumo-view-pulse' ) ),
			'count_404'     => array( __( 'Not found pages', 'lumo-view-pulse' ), __( 'The 404 template.', 'lumo-view-pulse' ) ),
			'count_auth'    => array( __( 'Account screens', 'lumo-view-pulse' ), __( 'Login and account pages.', 'lumo-view-pulse' ) ),
		);
		foreach ( $archives as $key => $copy ) {
			Fields::switch_row( $key, $copy[0], $copy[1], ! empty( $settings[ $key ] ) );
		}
		?>
	<?php Fields::section_close(); ?>

	<?php Fields::section_open( 'dashicons-hidden', __( 'Exclusions', 'lumo-view-pulse' ), __( 'Skip bots, roles, IPs, and guests so the totals stay useful.', 'lumo-view-pulse' ) ); ?>
		<?php
		$ex = array(
			'exclude_bots'      => array( __( 'Skip known bots', 'lumo-view-pulse' ), __( 'Search crawlers and common automation.', 'lumo-view-pulse' ) ),
			'exclude_ai_bots'   => array( __( 'Skip training crawlers', 'lumo-view-pulse' ), __( 'Known model and training user-agents.', 'lumo-view-pulse' ) ),
			'exclude_logged_in' => array( __( 'Skip logged-in visitors', 'lumo-view-pulse' ), __( 'Anyone with a WordPress session.', 'lumo-view-pulse' ) ),
			'exclude_guests'    => array( __( 'Skip guests', 'lumo-view-pulse' ), __( 'Visitors who are not logged in.', 'lumo-view-pulse' ) ),
			'strict_unique'     => array( __( 'Strict unique window', 'lumo-view-pulse' ), __( 'Tighter matching inside the session interval.', 'lumo-view-pulse' ) ),
			'object_cache'      => array( __( 'Buffer writes in object cache', 'lumo-view-pulse' ), __( 'Batch hits before they hit the database.', 'lumo-view-pulse' ) ),
			'respect_dnt'       => array( __( 'Honor Do Not Track', 'lumo-view-pulse' ), __( 'Skip browsers that send the DNT header.', 'lumo-view-pulse' ) ),
		);
		foreach ( $ex as $key => $copy ) {
			Fields::switch_row( $key, $copy[0], $copy[1], ! empty( $settings[ $key ] ) );
		}
		?>
		<div class="lvp-form-row">
			<span class="lvp-form-label"><?php esc_html_e( 'Skip these roles', 'lumo-view-pulse' ); ?></span>
			<p class="lvp-form-help"><?php esc_html_e( 'Switched-on roles never increment a view.', 'lumo-view-pulse' ); ?></p>
			<div class="lvp-chip-row lvp-role-switches">
				<?php foreach ( wp_roles()->get_names() as $slug => $name ) : ?>
					<?php Fields::mini_switch( 'exclude_roles[]', $slug, translate_user_role( $name ), in_array( $slug, (array) $settings['exclude_roles'], true ), 'lvp-role-switch' ); ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		Fields::textarea_row( 'exclude_ips', 'lvp-exclude-ips', __( 'Skip these IPs', 'lumo-view-pulse' ), $settings['exclude_ips'], __( 'One per line. Wildcards and CIDR ranges are allowed.', 'lumo-view-pulse' ), 3 );
		Fields::segment_row(
			'ip_strategy',
			__( 'IP detection', 'lumo-view-pulse' ),
			'',
			array(
				'remote_addr' => __( 'Direct connection', 'lumo-view-pulse' ),
				'trusted'     => __( 'Trusted proxies', 'lumo-view-pulse' ),
				'auto'        => __( 'Automatic', 'lumo-view-pulse' ),
			),
			$settings['ip_strategy']
		);
		Fields::textarea_row( 'trusted_proxy_cidrs', 'lvp-trusted-proxies', __( 'Trusted proxy ranges', 'lumo-view-pulse' ), $settings['trusted_proxy_cidrs'], '', 2 );
		?>
	<?php Fields::section_close(); ?>
</form>

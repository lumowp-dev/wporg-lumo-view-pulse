<?php
/**
 * List table columns and editors.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Admin;

use LumoViewPulse\Core\Settings;
use LumoViewPulse\Storage\HitsRepository;
use LumoViewPulse\Storage\Period;

defined( 'ABSPATH' ) || exit;

/**
 * Admin columns, submitbox, quick/bulk edit.
 */
class Columns {

	/**
	 * Register.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		if ( ! Settings::get( 'admin_column', true ) ) {
			return;
		}

		$types = (array) Settings::get( 'post_types', array( 'post', 'page' ) );
		foreach ( $types as $type ) {
			add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'column' ) );
			add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'cell' ), 10, 2 );
			add_filter( 'manage_edit-' . $type . '_sortable_columns', array( __CLASS__, 'sortable' ) );
		}

		add_filter( 'manage_media_columns', array( __CLASS__, 'column' ) );
		add_action( 'manage_media_custom_column', array( __CLASS__, 'cell' ), 10, 2 );
		add_filter( 'manage_upload_sortable_columns', array( __CLASS__, 'sortable' ) );

		add_action( 'pre_get_posts', array( __CLASS__, 'sort_query' ) );
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'submitbox' ) );
		add_action( 'save_post', array( __CLASS__, 'save_submitbox' ), 20, 2 );
		add_action( 'quick_edit_custom_box', array( __CLASS__, 'quick_edit' ), 10, 2 );
		add_action( 'bulk_edit_custom_box', array( __CLASS__, 'quick_edit' ), 10, 2 );
		add_action( 'wp_ajax_inline-save', array( __CLASS__, 'maybe_quick_save' ), 0 );
	}

	/**
	 * Add column.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public static function column( array $columns ): array {
		$columns['lumovipu_views'] = __( 'Views', 'lumo-view-pulse' );
		if ( Settings::get( 'traffic_signal', true ) && 'upload.php' !== $GLOBALS['pagenow'] ) {
			$columns['lumovipu_signal'] = __( 'Trend', 'lumo-view-pulse' );
		}
		return $columns;
	}

	/**
	 * Cell output.
	 *
	 * @since 1.0.0
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public static function cell( $column, $post_id ): void {
		$post_id = (int) $post_id;
		if ( 'lumovipu_views' === $column ) {
			$total = lumovipu_get_views( $post_id, 'total' );
			printf(
				'<span class="lvp-col-views" data-id="%s">%s</span>',
				esc_attr( (string) $post_id ),
				esc_html( number_format_i18n( $total ) )
			);
			return;
		}
		if ( 'lumovipu_signal' === $column ) {
			echo wp_kses_post( self::signal_html( $post_id ) );
		}
	}

	/**
	 * Sortable map.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public static function sortable( array $columns ): array {
		$columns['lumovipu_views'] = 'lumovipu_views';
		return $columns;
	}

	/**
	 * Sort admin list.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Query $query Query.
	 */
	public static function sort_query( $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( 'lumovipu_views' !== $query->get( 'orderby' ) ) {
			return;
		}
		$query->set( 'orderby', 'lumovipu_views' );
		$query->set( 'lumovipu_period', 'total' );
	}

	/**
	 * Submit box field.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function submitbox( $post ): void {
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		if ( ! self::can_edit( $post->ID ) ) {
			return;
		}
		wp_nonce_field( 'lumovipu_edit_total', 'lumovipu_edit_total_nonce' );
		$total = lumovipu_get_views( (int) $post->ID, 'total' );
		echo '<div class="misc-pub-section lvp-submitbox">';
		echo '<label for="lumovipu_total">' . esc_html__( 'View total', 'lumo-view-pulse' ) . '</label> ';
		printf( '<input type="number" min="0" name="lumovipu_total" id="lumovipu_total" value="%d" style="width:90px">', (int) $total );
		echo '<p class="description">' . esc_html__( 'This updates the all-time total only. Daily rows stay as they are unless you recalculate from Tools.', 'lumo-view-pulse' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Save submitbox.
	 *
	 * @since 1.0.0
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public static function save_submitbox( $post_id, $post ): void {
		if ( ! isset( $_POST['lumovipu_edit_total_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lumovipu_edit_total_nonce'] ) ), 'lumovipu_edit_total' ) ) {
			return;
		}
		if ( ! self::can_edit( (int) $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['lumovipu_total'] ) ) {
			return;
		}
		HitsRepository::set_total( (int) $post_id, HitsRepository::KIND_POST, absint( $_POST['lumovipu_total'] ) );
	}

	/**
	 * Quick / bulk field.
	 *
	 * @since 1.0.0
	 *
	 * @param string $column    Column.
	 * @param string $post_type Type.
	 */
	public static function quick_edit( $column, $post_type ): void {
		if ( 'lumovipu_views' !== $column ) {
			return;
		}
		wp_nonce_field( 'lumovipu_edit_total', 'lumovipu_edit_total_nonce' );
		echo '<fieldset class="inline-edit-col-right"><div class="inline-edit-col"><label><span class="title">' . esc_html__( 'Views', 'lumo-view-pulse' ) . '</span>';
		echo '<input type="number" min="0" name="lumovipu_total" value=""></label></div></fieldset>';
	}

	/**
	 * Persist quick edit when WP saves inline.
	 *
	 * @since 1.0.0
	 */
	public static function maybe_quick_save(): void {
		if ( ! isset( $_POST['lumovipu_edit_total_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lumovipu_edit_total_nonce'] ) ), 'lumovipu_edit_total' ) ) {
			return;
		}
		$post_id = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0;
		if ( $post_id < 1 || ! self::can_edit( $post_id ) || ! isset( $_POST['lumovipu_total'] ) || '' === $_POST['lumovipu_total'] ) {
			return;
		}
		HitsRepository::set_total( $post_id, HitsRepository::KIND_POST, absint( $_POST['lumovipu_total'] ) );
	}

	/**
	 * Edit permission (one meaning for classic and block).
	 *
	 * @since 1.0.0
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function can_edit( int $post_id ): bool {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}
		if ( Settings::get( 'restrict_edit', false ) ) {
			return Settings::current_user_can( 'edit_totals' );
		}
		return true;
	}

	/**
	 * Month-over-month signal.
	 *
	 * @since 1.0.0
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function signal_html( int $post_id ): string {
		$now   = \LumoViewPulse\Core\Clock::now();
		$this_m = HitsRepository::get( $post_id, HitsRepository::KIND_POST, Period::GRAIN_MONTH, $now->format( 'Ym' ) );
		$prev   = HitsRepository::get( $post_id, HitsRepository::KIND_POST, Period::GRAIN_MONTH, $now->modify( '-1 month' )->format( 'Ym' ) );
		$min    = (int) Settings::get( 'signal_min_views', 10 );
		$pct_t  = (int) Settings::get( 'signal_change_pct', 25 );
		if ( $this_m < $min || $prev < $min ) {
			return '<span class="lvp-signal lvp-signal-flat">-</span>';
		}
		$change = ( ( $this_m - $prev ) / max( 1, $prev ) ) * 100;
		if ( $change >= $pct_t ) {
			return '<span class="lvp-signal lvp-signal-up">' . esc_html( (string) round( $change ) ) . '%</span>';
		}
		if ( $change <= -1 * $pct_t ) {
			return '<span class="lvp-signal lvp-signal-down">' . esc_html( (string) round( $change ) ) . '%</span>';
		}
		return '<span class="lvp-signal lvp-signal-flat">' . esc_html( (string) round( $change ) ) . '%</span>';
	}
}

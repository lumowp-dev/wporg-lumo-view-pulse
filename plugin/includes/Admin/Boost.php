<?php
/**
 * Placement boost — add to all-time totals for list ranking.
 *
 * @package LumoViewPulse
 * @since 1.11.0
 */

namespace LumoViewPulse\Admin;

use LumoViewPulse\Core\Settings;
use LumoViewPulse\Storage\HitsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * List-row modal and settings-tab boost.
 */
class Boost {

	public const MAX_AMOUNT = 1000000;
	public const MAX_ITEMS  = 40;

	/**
	 * Register admin hooks.
	 *
	 * @since 1.11.0
	 */
	public static function register(): void {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_list' ) );
		add_action( 'admin_footer', array( __CLASS__, 'footer_modal' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
		add_action( 'wp_ajax_lumovipu_boost_views', array( __CLASS__, 'ajax_boost' ) );
		add_action( 'wp_ajax_lumovipu_boost_search', array( __CLASS__, 'ajax_search' ) );

		$types = self::list_types();
		foreach ( $types as $type ) {
			add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_action' ) );
			add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column_button' ), 20, 2 );
		}
	}

	/**
	 * Preset amounts.
	 *
	 * @since 1.11.0
	 *
	 * @return array<int, int>
	 */
	public static function presets(): array {
		return array( 50, 100, 250, 500, 1000, 2500, 5000 );
	}

	/**
	 * Post types that show boost controls.
	 *
	 * @since 1.11.0
	 *
	 * @return array<int, string>
	 */
	public static function list_types(): array {
		$types = array_values( array_filter( array_map( 'sanitize_key', (array) Settings::get( 'post_types', array( 'post', 'page' ) ) ) ) );
		if ( post_type_exists( 'product' ) && ! in_array( 'product', $types, true ) ) {
			$types[] = 'product';
		}
		return $types;
	}

	/**
	 * Bulk dropdown item.
	 *
	 * @since 1.11.0
	 *
	 * @param array<string, string> $actions Actions.
	 * @return array<string, string>
	 */
	public static function bulk_action( array $actions ): array {
		$actions['lumovipu_boost'] = __( 'Add views', 'lumo-view-pulse' );
		return $actions;
	}

	/**
	 * Row action under the title.
	 *
	 * @since 1.11.0
	 *
	 * @param array<string, string> $actions Actions.
	 * @param \WP_Post              $post    Post.
	 * @return array<string, string>
	 */
	public static function row_actions( array $actions, $post ): array {
		if ( ! $post instanceof \WP_Post || ! Columns::can_edit( (int) $post->ID ) ) {
			return $actions;
		}
		if ( ! in_array( $post->post_type, self::list_types(), true ) ) {
			return $actions;
		}
		$total     = lumovipu_get_views( (int) $post->ID, 'total' );
		$actions['lumovipu_boost'] = sprintf(
			'<a href="#" class="lvp-boost-open" data-id="%d" data-title="%s" data-total="%d">%s</a>',
			(int) $post->ID,
			esc_attr( get_the_title( $post ) ),
			(int) $total,
			esc_html__( 'Add views', 'lumo-view-pulse' )
		);
		return $actions;
	}

	/**
	 * Compact opener beside the views number.
	 *
	 * @since 1.11.0
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column_button( $column, $post_id ): void {
		if ( 'lumovipu_views' !== $column || ! Columns::can_edit( (int) $post_id ) ) {
			return;
		}
		printf(
			'<button type="button" class="lvp-boost-open lvp-boost-col-btn" data-id="%d" data-title="%s" data-total="%d" title="%s"><span class="dashicons dashicons-plus-alt2"></span></button>',
			(int) $post_id,
			esc_attr( get_the_title( (int) $post_id ) ),
			(int) lumovipu_get_views( (int) $post_id, 'total' ),
			esc_attr__( 'Add views', 'lumo-view-pulse' )
		);
	}

	/**
	 * Assets on post/product lists.
	 *
	 * @since 1.11.0
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function enqueue_list( string $hook ): void {
		if ( 'edit.php' !== $hook ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
		if ( ! in_array( $type, self::list_types(), true ) ) {
			return;
		}

		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'lumovipu-admin-boost', LUMOVIPU_URL . 'assets/css/admin/admin-boost.css', array(), LUMOVIPU_VERSION );
		wp_enqueue_script( 'lumovipu-list-boost', LUMOVIPU_URL . 'assets/js/admin/list-boost.js', array( 'jquery' ), LUMOVIPU_VERSION, true );
		wp_localize_script( 'lumovipu-list-boost', 'lumovipuBoost', self::js_data() );
	}

	/**
	 * Shared JS payload.
	 *
	 * @since 1.11.0
	 *
	 * @return array<string, mixed>
	 */
	public static function js_data(): array {
		return array(
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'lumovipu_admin' ),
			'presets' => self::presets(),
			'strings' => array(
				'apply'    => __( 'Add to totals', 'lumo-view-pulse' ),
				'cancel'   => __( 'Cancel', 'lumo-view-pulse' ),
				'custom'   => __( 'Custom amount', 'lumo-view-pulse' ),
				'need_sel' => __( 'Select at least one item.', 'lumo-view-pulse' ),
				'need_amt' => __( 'Choose a preset or enter a custom amount.', 'lumo-view-pulse' ),
				'working'  => __( 'Adding…', 'lumo-view-pulse' ),
				'done'     => __( 'Totals updated.', 'lumo-view-pulse' ),
				'error'    => __( 'Something went wrong.', 'lumo-view-pulse' ),
				'empty'    => __( 'No matching content.', 'lumo-view-pulse' ),
				'select'   => __( 'Select', 'lumo-view-pulse' ),
			),
		);
	}

	/**
	 * Modal shell on list screens.
	 *
	 * @since 1.11.0
	 */
	public static function footer_modal(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit' !== $screen->base || ! in_array( $screen->post_type, self::list_types(), true ) ) {
			return;
		}
		self::render_modal();
	}

	/**
	 * Modal markup.
	 *
	 * @since 1.11.0
	 */
	public static function render_modal(): void {
		?>
		<div class="lvp-modal" id="lvp-boost-modal" hidden>
			<div class="lvp-modal-overlay" data-lvp-boost-close></div>
			<div class="lvp-modal-content lvp-modal-content-sm" role="dialog" aria-modal="true" aria-labelledby="lvp-boost-title">
				<div class="lvp-modal-header">
					<h3 id="lvp-boost-title"><?php esc_html_e( 'Add views', 'lumo-view-pulse' ); ?></h3>
					<button type="button" class="lvp-modal-close" data-lvp-boost-close aria-label="<?php esc_attr_e( 'Close', 'lumo-view-pulse' ); ?>">&times;</button>
				</div>
				<div class="lvp-modal-body">
					<p class="lvp-boost-target" id="lvp-boost-target"></p>
					<p class="lvp-boost-note"><?php esc_html_e( 'Adds to the all-time total so items can rise in popular lists and view-sorted queries. This is not a visitor log.', 'lumo-view-pulse' ); ?></p>
					<div class="lvp-boost-presets" id="lvp-boost-presets">
						<?php foreach ( self::presets() as $preset ) : ?>
							<button type="button" class="lvp-boost-preset" data-amount="<?php echo esc_attr( (string) $preset ); ?>">
								<?php echo esc_html( '+' . number_format_i18n( $preset ) ); ?>
							</button>
						<?php endforeach; ?>
					</div>
					<label class="lvp-boost-custom-label" for="lvp-boost-custom"><?php esc_html_e( 'Custom amount', 'lumo-view-pulse' ); ?></label>
					<input type="number" min="1" max="<?php echo esc_attr( (string) self::MAX_AMOUNT ); ?>" id="lvp-boost-custom" class="lvp-boost-custom" placeholder="<?php esc_attr_e( 'e.g. 750', 'lumo-view-pulse' ); ?>">
				</div>
				<div class="lvp-modal-footer">
					<button type="button" class="lvp-btn" data-lvp-boost-close><?php esc_html_e( 'Cancel', 'lumo-view-pulse' ); ?></button>
					<button type="button" class="lvp-btn-save" id="lvp-boost-apply"><?php esc_html_e( 'Add to totals', 'lumo-view-pulse' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Apply a boost to one or more posts.
	 *
	 * @since 1.11.0
	 */
	public static function ajax_boost(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );

		$ids = array();
		if ( isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ) {
			$ids = array_map( 'absint', wp_unslash( $_POST['ids'] ) );
		} elseif ( isset( $_POST['post_id'] ) ) {
			$ids = array( absint( wp_unslash( $_POST['post_id'] ) ) );
		}
		$ids    = array_values( array_unique( array_filter( $ids ) ) );
		$amount = isset( $_POST['amount'] ) ? absint( wp_unslash( $_POST['amount'] ) ) : 0;

		if ( empty( $ids ) ) {
			wp_send_json_error( array( 'message' => __( 'Select at least one item.', 'lumo-view-pulse' ) ) );
		}
		if ( $amount < 1 || $amount > self::MAX_AMOUNT ) {
			wp_send_json_error( array( 'message' => __( 'Choose a preset or enter a custom amount.', 'lumo-view-pulse' ) ) );
		}
		if ( count( $ids ) > self::MAX_ITEMS ) {
			$ids = array_slice( $ids, 0, self::MAX_ITEMS );
		}

		$items = array();
		foreach ( $ids as $id ) {
			if ( ! Columns::can_edit( $id ) ) {
				continue;
			}
			$total   = HitsRepository::add_total( $id, HitsRepository::KIND_POST, $amount );
			$items[] = array(
				'id'    => $id,
				'total' => $total,
				'label' => number_format_i18n( $total ),
			);
		}

		if ( empty( $items ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'lumo-view-pulse' ) ) );
		}

		wp_send_json_success(
			array(
				'items'  => $items,
				'amount' => $amount,
			)
		);
	}

	/**
	 * Search content for the Boost tab.
	 *
	 * @since 1.11.0
	 */
	public static function ajax_search(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );
		if ( ! Settings::current_user_can() ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'lumo-view-pulse' ) ) );
		}

		$search = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
		$type   = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : '';
		$types  = self::list_types();
		if ( '' !== $type && in_array( $type, $types, true ) ) {
			$types = array( $type );
		}

		$query = new \WP_Query(
			array(
				's'              => $search,
				'post_type'      => $types,
				'post_status'    => array( 'publish', 'private', 'draft', 'pending' ),
				'posts_per_page' => 20,
				'orderby'        => '' !== $search ? 'relevance' : 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		$rows = array();
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post || ! Columns::can_edit( (int) $post->ID ) ) {
				continue;
			}
			$obj    = get_post_type_object( $post->post_type );
			$total  = lumovipu_get_views( (int) $post->ID, 'total' );
			$rows[] = array(
				'id'         => (int) $post->ID,
				'title'      => get_the_title( $post ),
				'type'       => $obj && ! empty( $obj->labels->singular_name ) ? (string) $obj->labels->singular_name : $post->post_type,
				'total'      => $total,
				'total_label'=> number_format_i18n( $total ),
			);
		}

		wp_send_json_success( array( 'rows' => $rows ) );
	}
}

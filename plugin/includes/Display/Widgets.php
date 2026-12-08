<?php
/**
 * Classic widget.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Display;

defined( 'ABSPATH' ) || exit;

/**
 * Most viewed widget (switches, no native select).
 */
class Widgets extends \WP_Widget {

	/**
	 * Register widget after widgets_init.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_action(
			'widgets_init',
			static function () {
				register_widget( __CLASS__ );
			}
		);
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_form_assets' ) );
		add_action( 'customize_controls_enqueue_scripts', array( __CLASS__, 'enqueue_form_assets' ) );
	}

	/**
	 * Switch styles for the widget form.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $hook Current admin hook (empty in Customizer).
	 */
	public static function enqueue_form_assets( $hook = '' ): void {
		if ( is_string( $hook ) && '' !== $hook && ! in_array( $hook, array( 'widgets.php', 'customize.php' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'lumovipu-widget-form', LUMOVIPU_URL . 'assets/css/admin/widget-form.css', array(), LUMOVIPU_VERSION );
	}

	/**
	 * Construct.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct(
			'lumovipu_top_widget',
			__( 'Lumo View Pulse Top', 'lumo-view-pulse' ),
			array( 'description' => __( 'A list of most viewed content.', 'lumo-view-pulse' ) )
		);
	}

	/**
	 * Front output.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $args     Args.
	 * @param array<string, mixed> $instance Instance.
	 */
	public function widget( $args, $instance ) {
		$title  = isset( $instance['title'] ) ? $instance['title'] : __( 'Most viewed', 'lumo-view-pulse' );
		$number = isset( $instance['number'] ) ? (int) $instance['number'] : 5;
		$types  = isset( $instance['types'] ) && is_array( $instance['types'] ) ? $instance['types'] : array( 'post' );
		$period = isset( $instance['period'] ) ? (string) $instance['period'] : 'total';

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$html = Frontend::top_list(
			array(
				'number'    => $number,
				'post_type' => $types,
				'period'    => $period,
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Frontend::top_list().
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Form.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $instance Instance.
	 */
	public function form( $instance ) {
		$title  = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		$number = isset( $instance['number'] ) ? (int) $instance['number'] : 5;
		$types  = isset( $instance['types'] ) && is_array( $instance['types'] ) ? $instance['types'] : array( 'post' );
		$period = isset( $instance['period'] ) ? (string) $instance['period'] : 'total';
		?>
		<div class="lvp-widget-form">
		<p>
			<label><?php esc_html_e( 'Title', 'lumo-view-pulse' ); ?></label>
			<input class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label><?php esc_html_e( 'Number of items', 'lumo-view-pulse' ); ?></label>
			<input class="tiny-text" name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>" type="number" min="1" max="50" value="<?php echo esc_attr( (string) $number ); ?>">
		</p>
		<p><?php esc_html_e( 'Content types', 'lumo-view-pulse' ); ?></p>
		<div class="lvp-widget-switches">
		<?php
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$checked = in_array( $type->name, $types, true );
			?>
			<label class="lvp-switch lvp-switch-sm">
				<input type="checkbox" class="lvp-switch-input" name="<?php echo esc_attr( $this->get_field_name( 'types' ) ); ?>[]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( $checked ); ?>>
				<span class="lvp-switch-slider"></span>
				<span class="lvp-switch-label"><strong><?php echo esc_html( $type->label ); ?></strong></span>
			</label>
			<?php
		}
		?>
		</div>
		<?php
		$periods = array(
			'total' => __( 'All time', 'lumo-view-pulse' ),
			'7d'    => __( 'Last 7 days', 'lumo-view-pulse' ),
			'30d'   => __( 'Last 30 days', 'lumo-view-pulse' ),
			'month' => __( 'This month', 'lumo-view-pulse' ),
			'year'  => __( 'This year', 'lumo-view-pulse' ),
		);
		echo '<p>' . esc_html__( 'Period', 'lumo-view-pulse' ) . '</p>';
		echo '<div class="lvp-widget-switches">';
		foreach ( $periods as $value => $label ) {
			printf(
				'<label class="lvp-switch lvp-switch-sm"><input type="radio" class="lvp-switch-input" name="%1$s" value="%2$s" %3$s><span class="lvp-switch-slider"></span><span class="lvp-switch-label"><strong>%4$s</strong></span></label>',
				esc_attr( $this->get_field_name( 'period' ) ),
				esc_attr( $value ),
				checked( $period, $value, false ),
				esc_html( $label )
			);
		}
		echo '</div></div>';
	}

	/**
	 * Save.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $new New.
	 * @param array<string, mixed> $old Old.
	 * @return array<string, mixed>
	 */
	public function update( $new, $old ) {
		$types = isset( $new['types'] ) ? array_map( 'sanitize_key', (array) $new['types'] ) : array( 'post' );
		if ( empty( $types ) ) {
			$types = array( 'post' );
		}
		$period = isset( $new['period'] ) ? sanitize_key( $new['period'] ) : 'total';
		if ( ! in_array( $period, array( 'total', '7d', '30d', 'month', 'year' ), true ) ) {
			$period = 'total';
		}
		return array(
			'title'  => isset( $new['title'] ) ? sanitize_text_field( $new['title'] ) : '',
			'number' => isset( $new['number'] ) ? max( 1, min( 50, (int) $new['number'] ) ) : 5,
			'types'  => $types,
			'period' => $period,
		);
	}
}

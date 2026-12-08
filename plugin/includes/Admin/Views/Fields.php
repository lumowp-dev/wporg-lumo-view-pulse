<?php
/**
 * Reusable settings field renderers.
 *
 * @package LumoViewPulse
 * @since 1.9.0
 */

namespace LumoViewPulse\Admin\Views;

defined( 'ABSPATH' ) || exit;

/**
 * Admin field helpers (Rank Rocket content pattern).
 */
class Fields {

	/**
	 * Open a section box.
	 *
	 * @since 1.9.0
	 *
	 * @param string $icon  Dashicon class.
	 * @param string $title Title.
	 * @param string $desc  Description.
	 * @param string $id    Optional HTML id.
	 * @param string $chip  Optional header chip.
	 */
	public static function section_open( string $icon, string $title, string $desc = '', string $id = '', string $chip = '' ): void {
		$id_attr = '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '';
		?>
		<div class="lvp-section"<?php echo $id_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="lvp-section-header">
				<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
				<div class="lvp-section-heading">
					<h2 class="lvp-section-title"><?php echo esc_html( $title ); ?></h2>
					<?php if ( '' !== $desc ) : ?>
						<p class="lvp-section-desc"><?php echo esc_html( $desc ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( '' !== $chip ) : ?>
					<span class="lvp-section-chip"><?php echo esc_html( $chip ); ?></span>
				<?php endif; ?>
			</div>
			<div class="lvp-section-content">
		<?php
	}

	/**
	 * Close a section box.
	 *
	 * @since 1.9.0
	 */
	public static function section_close(): void {
		echo '</div></div>';
	}

	/**
	 * Label-left / switch-right row.
	 *
	 * @since 1.9.0
	 *
	 * @param string $name    Field name.
	 * @param string $label   Label.
	 * @param string $desc    Help text.
	 * @param bool   $checked Checked.
	 * @param array  $args    Optional disabled, extra_class, value.
	 */
	public static function switch_row( string $name, string $label, string $desc, bool $checked, array $args = array() ): void {
		$disabled = ! empty( $args['disabled'] );
		$value    = isset( $args['value'] ) ? (string) $args['value'] : '1';
		$extra    = isset( $args['extra_class'] ) ? (string) $args['extra_class'] : '';
		?>
		<div class="lvp-form-row lvp-field-row lvp-switch-row<?php echo $extra ? ' ' . esc_attr( $extra ) : ''; ?>">
			<div class="lvp-field-th">
				<span class="lvp-form-label"><?php echo esc_html( $label ); ?></span>
				<?php if ( '' !== $desc ) : ?>
					<p class="lvp-field-desc"><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<div class="lvp-field-td">
				<label class="lvp-switch lvp-switch-solo<?php echo $disabled ? ' is-disabled' : ''; ?>">
					<?php if ( ! empty( $args['hidden_off'] ) ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
					<?php endif; ?>
					<input type="checkbox" class="lvp-switch-input" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $checked ); ?> <?php disabled( $disabled ); ?>>
					<span class="lvp-switch-slider"></span>
					<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
				</label>
			</div>
		</div>
		<?php
	}

	/**
	 * Compact labeled switch (multi-select lists).
	 *
	 * @since 1.13.0
	 *
	 * @param string $name    Field name.
	 * @param string $value   Input value.
	 * @param string $label   Visible label.
	 * @param bool   $checked Checked.
	 * @param string $class   Extra label classes.
	 */
	public static function mini_switch( string $name, string $value, string $label, bool $checked, string $class = '' ): void {
		$classes = trim( 'lvp-switch lvp-switch-sm ' . $class );
		?>
		<label class="<?php echo esc_attr( $classes ); ?>">
			<input type="checkbox" class="lvp-switch-input" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $checked ); ?>>
			<span class="lvp-switch-slider"></span>
			<span class="lvp-switch-label"><strong><?php echo esc_html( $label ); ?></strong></span>
		</label>
		<?php
	}

	/**
	 * Text / number / email input row.
	 *
	 * @since 1.9.0
	 *
	 * @param string $name    Name.
	 * @param string $id      HTML id.
	 * @param string $label   Label.
	 * @param mixed  $value   Value.
	 * @param string $help    Help.
	 * @param string $type    Input type.
	 * @param array  $attrs   Extra attributes (min, max, rows).
	 */
	public static function text_row( string $name, string $id, string $label, $value, string $help = '', string $type = 'text', array $attrs = array() ): void {
		?>
		<div class="lvp-form-row">
			<label class="lvp-form-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input
				id="<?php echo esc_attr( $id ); ?>"
				class="lvp-form-input"
				type="<?php echo esc_attr( $type ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				value="<?php echo esc_attr( is_scalar( $value ) ? (string) $value : '' ); ?>"
				<?php
				foreach ( $attrs as $attr => $attr_val ) {
					echo esc_attr( $attr ) . '="' . esc_attr( (string) $attr_val ) . '" ';
				}
				?>
			>
			<?php if ( '' !== $help ) : ?>
				<p class="lvp-form-help"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Textarea row.
	 *
	 * @since 1.9.0
	 *
	 * @param string $name  Name.
	 * @param string $id    HTML id.
	 * @param string $label Label.
	 * @param mixed  $value Value.
	 * @param string $help  Help.
	 * @param int    $rows  Rows.
	 */
	public static function textarea_row( string $name, string $id, string $label, $value, string $help = '', int $rows = 3 ): void {
		?>
		<div class="lvp-form-row">
			<label class="lvp-form-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<textarea id="<?php echo esc_attr( $id ); ?>" class="lvp-form-input" name="<?php echo esc_attr( $name ); ?>" rows="<?php echo esc_attr( (string) $rows ); ?>"><?php echo esc_textarea( is_scalar( $value ) ? (string) $value : '' ); ?></textarea>
			<?php if ( '' !== $help ) : ?>
				<p class="lvp-form-help"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Segmented radio row.
	 *
	 * @since 1.9.0
	 *
	 * @param string               $name    Name.
	 * @param string               $label   Label.
	 * @param string               $help    Help.
	 * @param array<string,string> $options Value => label.
	 * @param mixed                $current Current value.
	 * @param string               $wrap_id Optional wrap id.
	 */
	public static function segment_row( string $name, string $label, string $help, array $options, $current, string $wrap_id = '' ): void {
		?>
		<div class="lvp-form-row">
			<?php if ( '' !== $label ) : ?>
				<span class="lvp-form-label"><?php echo esc_html( $label ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $help ) : ?>
				<p class="lvp-form-help"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
			<div class="lvp-segmented"<?php echo '' !== $wrap_id ? ' id="' . esc_attr( $wrap_id ) . '"' : ''; ?>>
				<?php foreach ( $options as $val => $lab ) : ?>
					<label class="lvp-segment">
						<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $val ); ?>" <?php checked( (string) $current, (string) $val ); ?>>
						<span class="lvp-segment-text"><?php echo esc_html( $lab ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Tip callout.
	 *
	 * @since 1.9.0
	 *
	 * @param string $type info|success|warning.
	 * @param string $text Text.
	 */
	public static function tip( string $type, string $text ): void {
		$icons = array(
			'info'    => 'info-outline',
			'success' => 'yes-alt',
			'warning' => 'warning',
		);
		$icon  = $icons[ $type ] ?? 'info-outline';
		?>
		<div class="lvp-tip lvp-tip-<?php echo esc_attr( $type ); ?>">
			<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
			<span><?php echo esc_html( $text ); ?></span>
		</div>
		<?php
	}

	/**
	 * Stat cards.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int, array{label:string,value:string|int,tone?:string,icon?:string,hint?:string}> $cards Cards.
	 */
	public static function stat_cards( array $cards ): void {
		if ( empty( $cards ) ) {
			return;
		}
		?>
		<div class="lvp-stat-cards">
			<?php foreach ( $cards as $card ) : ?>
				<div class="lvp-stat-card lvp-stat-<?php echo esc_attr( $card['tone'] ?? 'blue' ); ?>">
					<div class="lvp-stat-card-header">
						<p class="lvp-stat-card-title"><?php echo esc_html( $card['label'] ); ?></p>
						<?php if ( ! empty( $card['icon'] ) ) : ?>
							<span class="lvp-stat-card-icon" aria-hidden="true"><span class="dashicons <?php echo esc_attr( $card['icon'] ); ?>"></span></span>
						<?php endif; ?>
					</div>
					<p class="lvp-stat-card-value"><?php echo esc_html( (string) $card['value'] ); ?></p>
					<?php if ( ! empty( $card['hint'] ) ) : ?>
						<p class="lvp-stat-card-hint"><?php echo esc_html( (string) $card['hint'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}

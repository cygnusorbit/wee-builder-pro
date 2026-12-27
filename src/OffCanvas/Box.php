<?php
/**
 * The "Off Canvas Options" box on an Off Canvas item's edit screen.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\OffCanvas;

use WeeBuilderPro\Admin\Collections;
use WeeBuilderPro\Admin\ConditionAssets;
use WeeBuilderPro\Admin\OffCanvasList;
use WeeBuilderPro\Admin\ThemeBuilderPage;

defined( 'ABSPATH' ) || exit;

final class Box {

	private const NONCE = 'wee_oc_options';

	public static function hooks(): void {
		if ( false === has_action( 'add_meta_boxes_' . OffCanvasList::CPT, array( self::class, 'add' ) ) ) {
			add_action( 'add_meta_boxes_' . OffCanvasList::CPT, array( self::class, 'add' ) );
			add_action( 'save_post_' . OffCanvasList::CPT, array( self::class, 'save' ), 10, 1 );
			add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		}
	}

	public static function add(): void {
		add_meta_box( 'wee-oc-options', __( 'Off Canvas Options', 'wee-builder-pro' ), array( self::class, 'render' ), OffCanvasList::CPT, 'normal', 'high' );
	}

	public static function assets( mixed $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || OffCanvasList::CPT !== ( get_current_screen()->post_type ?? '' ) ) {
			return;
		}
		$ver = static fn( string $file ): string => WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( WEE_BUILDER_PRO_PATH . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		ConditionAssets::register();
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( ConditionAssets::STYLE );
		wp_enqueue_style( 'wee-builder-pro-admin', plugins_url( 'assets/admin.css', WEE_BUILDER_PRO_FILE ), array( ConditionAssets::STYLE ), $ver( 'assets/admin.css' ) );
		wp_enqueue_style( 'wee-oc-box', plugins_url( 'assets/oc-box.css', WEE_BUILDER_PRO_FILE ), array( 'wee-builder-pro-admin' ), $ver( 'assets/oc-box.css' ) );
		wp_enqueue_script( 'wee-builder-pro-admin', plugins_url( 'assets/admin.js', WEE_BUILDER_PRO_FILE ), array( ConditionAssets::PICKER ), $ver( 'assets/admin.js' ), true );
		wp_enqueue_script( 'wee-oc-box', plugins_url( 'assets/oc-box.js', WEE_BUILDER_PRO_FILE ), array( 'jquery', 'wp-color-picker', 'wee-builder-pro-admin' ), $ver( 'assets/oc-box.js' ), true );
	}

	public static function save( int $id ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( (string) $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( Collections::CAP ) ) {
			return;
		}
		$raw          = isset( $_POST['wee_oc'] ) && is_array( $_POST['wee_oc'] ) ? wp_unslash( $_POST['wee_oc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Settings::sanitize().
		$raw['conditions'] = isset( $_POST['rules'] ) && is_array( $_POST['rules'] ) ? wp_unslash( $_POST['rules'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Settings::sanitize().
		update_post_meta( $id, Settings::META, wp_slash( Settings::sanitize( $raw ) ) );
	}

	public static function render( \WP_Post $post ): void {
		$values = Settings::values( (int) $post->ID );
		wp_nonce_field( self::NONCE, self::NONCE );
		echo '<p class="wee-oc-box__link">' . esc_html__( 'Link that opens and closes this item:', 'wee-builder-pro' ) . ' <code>#wee-oc__' . (int) $post->ID . '</code></p>';
		echo '<div class="wee-oc-box"><div class="wee-oc-box__tabs" role="tablist">';
		$first = true;
		foreach ( Settings::tabs() as $slug => $tab ) {
			echo '<button type="button" role="tab" class="wee-oc-box__tab' . ( $first ? ' is-on' : '' ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '" data-tab="' . esc_attr( $slug ) . '">' . esc_html( $tab['label'] ) . '</button>';
			$first = false;
		}
		echo '</div><div class="wee-oc-box__panels">';
		$first = true;
		foreach ( Settings::tabs() as $slug => $tab ) {
			echo '<div class="wee-oc-box__panel" role="tabpanel" data-panel="' . esc_attr( $slug ) . '"' . ( $first ? '' : ' hidden' ) . '>';
			foreach ( $tab['fields'] as $key => $field ) {
				echo '<div class="wee-oc-row" data-key="' . esc_attr( $key ) . '"' . ( $field['show'] ? ' data-show="' . esc_attr( (string) wp_json_encode( $field['show'] ) ) . '"' : '' ) . '>';
				echo '<div class="wee-oc-row__text"><strong>' . esc_html( $field['label'] ) . '</strong><p>' . esc_html( $field['desc'] ) . '</p></div><div class="wee-oc-row__field">';
				self::control( $key, $field, $values[ $key ] );
				echo '</div></div>';
			}
			echo '</div>';
			$first = false;
		}
		echo '</div></div>';
	}

	/** @param mixed $value Saved value. */
	private static function control( string $key, array $f, $value ): void {
		$name  = 'wee_oc[' . $key . ']';
		$label = $f['label'];
		switch ( $f['type'] ) {
			case 'btn':
				echo '<span class="wee-oc-set" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
				foreach ( $f['options'] as $v => $text ) {
					echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $v ) . '"' . checked( (string) $value, (string) $v, false ) . '><span>' . esc_html( $text ) . '</span></label>';
				}
				echo '</span>';
				break;
			case 'select':
			case 'multi':
				$multi = 'multi' === $f['type'];
				echo '<select name="' . esc_attr( $name . ( $multi ? '[]' : '' ) ) . '" aria-label="' . esc_attr( $label ) . '"' . ( $multi ? ' multiple size="' . (int) min( 6, count( $f['options'] ) ) . '"' : '' ) . '>';
				foreach ( $f['options'] as $v => $text ) {
					$sel = $multi ? in_array( (string) $v, (array) $value, true ) : (string) $value === (string) $v;
					echo '<option value="' . esc_attr( (string) $v ) . '"' . ( $sel ? ' selected' : '' ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select>';
				break;
			case 'sides':
			case 'corners':
			case 'xy':
				$parts = 'xy' === $f['type']
					? array( 'x' => array( '&#8596;', __( 'Horizontal', 'wee-builder-pro' ) ), 'y' => array( '&#8597;', __( 'Vertical', 'wee-builder-pro' ) ) )
					: ( 'corners' === $f['type']
						? array( 'top' => array( '&#8598;', __( 'Top left', 'wee-builder-pro' ) ), 'right' => array( '&#8599;', __( 'Top right', 'wee-builder-pro' ) ), 'bottom' => array( '&#8600;', __( 'Bottom right', 'wee-builder-pro' ) ), 'left' => array( '&#8601;', __( 'Bottom left', 'wee-builder-pro' ) ) )
						: array( 'top' => array( '&#8593;', __( 'Top', 'wee-builder-pro' ) ), 'right' => array( '&#8594;', __( 'Right', 'wee-builder-pro' ) ), 'bottom' => array( '&#8595;', __( 'Bottom', 'wee-builder-pro' ) ), 'left' => array( '&#8592;', __( 'Left', 'wee-builder-pro' ) ) ) );
				echo '<span class="wee-oc-dims">';
				foreach ( $parts as $side => $part ) {
					echo '<span><i aria-hidden="true">' . $part[0] . '</i><input type="text" name="' . esc_attr( $name . '[' . $side . ']' ) . '" value="' . esc_attr( (string) ( $value[ $side ] ?? '' ) ) . '" aria-label="' . esc_attr( $label . ' ' . $part[1] ) . '"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed entity.
				}
				echo '</span>';
				break;
			case 'range':
				echo '<span class="wee-oc-range"><input type="number" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( (string) $f['options'][0] ) . '" max="' . esc_attr( (string) $f['options'][1] ) . '" step="' . esc_attr( (string) $f['options'][2] ) . '" aria-label="' . esc_attr( $label ) . '"><input type="range" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( (string) $f['options'][0] ) . '" max="' . esc_attr( (string) $f['options'][1] ) . '" step="' . esc_attr( (string) $f['options'][2] ) . '" aria-hidden="true" tabindex="-1"></span>';
				break;
			case 'color':
				echo '<input type="text" class="wee-oc-color" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" aria-label="' . esc_attr( $label ) . '">';
				break;
			case 'image':
				echo '<span class="wee-oc-image"><input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" aria-label="' . esc_attr( $label ) . '"><button type="button" class="button wee-oc-browse">' . esc_html__( 'Browse', 'wee-builder-pro' ) . '</button></span>';
				break;
			case 'icon':
				echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" list="wee-oc-icons" aria-label="' . esc_attr( $label ) . '" placeholder="x"><datalist id="wee-oc-icons">';
				foreach ( array_keys( \WeeBuilder\Elements\Core\Icon::ICONS ) as $slug ) {
					echo '<option value="' . esc_attr( $slug ) . '"></option>';
				}
				echo '</datalist>';
				break;
			case 'conditions':
				$blank = array( 'mode' => 'include', 'type' => '', 'value' => '' );
				$rows  = array() === (array) $value ? array( $blank ) : array_values( (array) $value );
				foreach ( $rows as $i => $rule ) {
					ThemeBuilderPage::rule_row( (string) $i, $rule );
				}
				echo '<template class="wee-tb__tpl">';
				ThemeBuilderPage::rule_row( '__i__', $blank );
				echo '</template>';
				break;
			default:
				echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" aria-label="' . esc_attr( $label ) . '">';
		}
	}
}

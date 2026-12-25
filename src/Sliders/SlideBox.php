<?php
/**
 * The "Slide Options" box on Add/Edit Slide.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Sliders;

defined( 'ABSPATH' ) || exit;

final class SlideBox {

	public static function hooks(): void {
		add_action( 'add_meta_boxes_' . Sliders::CPT, array( self::class, 'boxes' ) );
		add_action( 'save_post_' . Sliders::CPT, array( self::class, 'save' ) );
	}

	public static function boxes(): void {
		add_meta_box( 'wee-slide-options', __( 'Slide Options', 'wee-builder-pro' ), array( self::class, 'render' ), Sliders::CPT, 'normal', 'high' );
	}

	public static function render( \WP_Post $post ): void {
		$saved = (array) get_post_meta( $post->ID, Sliders::SLIDE, true );
		wp_nonce_field( 'wee_slide_' . $post->ID, 'wee_slide_nonce' );
		echo '<div class="wee-slide">';

		foreach ( Schema::slide() as $key => $field ) {
			list( $type, $label, $help, $default ) = $field;
			$show  = isset( $field[5] ) ? ' data-show="' . esc_attr( $field[5] ) . '"' : '';
			$value = (string) ( $saved[ $key ] ?? $default );
			$id    = 'wee-slide-' . $key;
			$name  = 'wee_slide[' . $key . ']';

			if ( 'heading' === $type ) {
				echo '<h3' . $show . '>' . esc_html( $label ) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput
				continue;
			}
			echo '<div class="wee-slide__row"' . $show . '><div class="wee-slide__label"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><p>' . esc_html( $help ) . '</p></div><div class="wee-slide__control">'; // phpcs:ignore WordPress.Security.EscapeOutput

			if ( 'buttons' === $type ) {
				echo '<div class="wee-slide__buttons" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
				foreach ( $field[4] as $choice => $text ) {
					echo '<label><input type="radio" name="' . esc_attr( $name ) . '" data-key="' . esc_attr( $key ) . '" value="' . esc_attr( $choice ) . '"' . checked( $value, (string) $choice, false ) . '><span>' . esc_html( $text ) . '</span></label>';
				}
				echo '</div>';
			} elseif ( 'select' === $type ) {
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $field[4] as $choice => $text ) {
					echo '<option value="' . esc_attr( $choice ) . '"' . selected( $value, (string) $choice, false ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'html' === $type ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4">' . esc_textarea( $value ) . '</textarea>';
			} elseif ( 'upload' === $type ) {
				echo '<input type="url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"><button type="button" class="button wee-slide__upload" data-type="' . esc_attr( 'preview_image' === $key ? 'image' : 'video' ) . '" data-target="' . esc_attr( $id ) . '">' . esc_html__( 'Upload', 'wee-builder-pro' ) . '</button>';
			} else {
				echo '<input type="' . ( 'url' === $type ? 'url' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( 'color' === $type ? ' class="wee-slide__color"' : '' ) . '>';
			}
			echo '</div></div>';
		}
		echo '</div>';
	}

	public static function save( int $post_id ): void {
		$nonce = isset( $_POST['wee_slide_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['wee_slide_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wee_slide_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw  = (array) wp_unslash( $_POST['wee_slide'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned per field.
		$data = array();
		foreach ( Schema::slide() as $key => $field ) {
			if ( 'heading' !== $field[0] ) {
				$data[ $key ] = Schema::clean( $field, $raw[ $key ] ?? $field[3] );
			}
		}
		update_post_meta( $post_id, Sliders::SLIDE, wp_slash( $data ) );
	}
}

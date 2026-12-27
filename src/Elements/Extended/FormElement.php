<?php
/**
 * Form: a contact form with a field list, spam protection and a mail to the
 * recipient you choose.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Extended;

use WeeBuilderPro\Elements\Scope;
use WeeBuilderPro\Elements\ThemeElement;
use WeeBuilderPro\Extended\Assets;
use WeeBuilderPro\Extended\Forms;

defined( 'ABSPATH' ) || exit;

final class FormElement extends ThemeElement {

	public const MAX_FIELDS = 12;

	public function type(): string {
		return 'form';
	}

	public function label(): string {
		return __( 'Form', 'wee-builder-pro' );
	}

	public function category(): string {
		return 'extended';
	}

	public function style_groups(): array {
		return array( 'spacing', 'typography', 'color', 'background', 'border' );
	}

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Fields', 'wee-builder-pro' ) => array(
					'fields' => array( 1, '' ),
				),
				__( 'Button', 'wee-builder-pro' ) => array(
					'button' => array( 1, '' ),
				),
				__( 'Email', 'wee-builder-pro' ) => array(
					'to' => array( 1, __( 'Send to', 'wee-builder-pro' ) ),
					'subject' => array( 1, __( 'Subject', 'wee-builder-pro' ) ),
					'success' => array( 1, __( 'Thank you', 'wee-builder-pro' ) ),
				),
			),
			array(
				'to' => __( 'Empty: site admin email.', 'wee-builder-pro' ),
				'success' => __( 'Shown after sending.', 'wee-builder-pro' ),
			),
			array(),
		);
	}

	protected function raw_schema(): array {
		return array(
			array(
				'key'         => 'fields',
				'label'       => __( 'Fields', 'wee-builder-pro' ),
				'type'        => 'repeater',
				'min'         => 1,
				'max'         => self::MAX_FIELDS,
				'title_key'   => 'label',
				'item_schema' => array(
					array( 'key' => 'label', 'label' => __( 'Label', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'Name', 'wee-builder-pro' ) ),
					array(
						'key'     => 'type',
						'label'   => __( 'Type', 'wee-builder-pro' ),
						'type'    => 'select',
						'options' => array(
							'text'     => __( 'Text', 'wee-builder-pro' ),
							'email'    => __( 'Email', 'wee-builder-pro' ),
							'tel'      => __( 'Phone', 'wee-builder-pro' ),
							'textarea' => __( 'Message', 'wee-builder-pro' ),
							'select'   => __( 'Dropdown', 'wee-builder-pro' ),
						),
						'default' => 'text',
					),
					array( 'key' => 'required', 'label' => __( 'Required', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
					array( 'key' => 'options', 'label' => __( 'Dropdown options (comma separated)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
				),
				'default'     => array(
					array( 'label' => __( 'Name', 'wee-builder-pro' ), 'type' => 'text', 'required' => true, 'options' => '' ),
					array( 'label' => __( 'Email', 'wee-builder-pro' ), 'type' => 'email', 'required' => true, 'options' => '' ),
					array( 'label' => __( 'Message', 'wee-builder-pro' ), 'type' => 'textarea', 'required' => true, 'options' => '' ),
				),
			),
			array( 'key' => 'button', 'label' => __( 'Button text', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'Send', 'wee-builder-pro' ) ),
			array( 'key' => 'to', 'label' => __( 'Send to (empty: the site admin email)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
			array( 'key' => 'subject', 'label' => __( 'Email subject', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'New message from your website', 'wee-builder-pro' ) ),
			array( 'key' => 'success', 'label' => __( 'Message after sending', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'Thank you! Your message was sent.', 'wee-builder-pro' ) ),
		);
	}

	/**
	 * The clean definition that is stored on the server.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array<string,mixed>
	 */
	public function definition( array $node ): array {
		$fields = array();

		foreach ( (array) $this->content( $node, 'fields' ) as $field ) {
			if ( count( $fields ) >= self::MAX_FIELDS || ! is_array( $field ) ) {
				continue;
			}

			$type = isset( $field['type'] ) && is_string( $field['type'] ) && in_array( $field['type'], array( 'text', 'email', 'tel', 'textarea', 'select' ), true ) ? $field['type'] : 'text';
			$opts = array();

			if ( 'select' === $type && isset( $field['options'] ) && is_string( $field['options'] ) ) {
				$opts = array_values( array_filter( array_map( 'sanitize_text_field', explode( ',', $field['options'] ) ), static fn( $o ): bool => '' !== $o ) );
			}

			$fields[] = array(
				'label'    => isset( $field['label'] ) && is_string( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '',
				'type'     => $type,
				'required' => ! empty( $field['required'] ),
				'options'  => $opts,
			);
		}

		$to = sanitize_email( $this->string( $node, 'to' ) );

		return array(
			'fields'  => $fields,
			'to'      => is_email( $to ) ? $to : '',
			'subject' => sanitize_text_field( $this->string( $node, 'subject' ) ),
			'success' => sanitize_text_field( $this->string( $node, 'success' ) ),
			'button'  => sanitize_text_field( $this->string( $node, 'button' ) ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$def = $this->definition( $node );

		if ( array() === $def['fields'] ) {
			return '';
		}

		Assets::use();

		$id   = isset( $node['id'] ) && is_string( $node['id'] ) ? sanitize_html_class( $node['id'] ) : 'form';
		$html = '';

		foreach ( $def['fields'] as $i => $field ) {
			$fid   = 'wee-f-' . $id . '-' . $i;
			$req   = $field['required'] ? ' required aria-required="true"' : '';
			$label = '<label for="' . esc_attr( $fid ) . '">' . esc_html( $field['label'] ) . ( $field['required'] ? ' <span aria-hidden="true">*</span>' : '' ) . '</label>';

			if ( 'textarea' === $field['type'] ) {
				$control = '<textarea id="' . esc_attr( $fid ) . '" name="f' . $i . '" rows="5"' . $req . '></textarea>';
			} elseif ( 'select' === $field['type'] ) {
				$control = '<select id="' . esc_attr( $fid ) . '" name="f' . $i . '"' . $req . '><option value=""></option>';

				foreach ( $field['options'] as $option ) {
					$control .= '<option value="' . esc_attr( $option ) . '">' . esc_html( $option ) . '</option>';
				}

				$control .= '</select>';
			} else {
				$control = '<input id="' . esc_attr( $fid ) . '" name="f' . $i . '" type="' . esc_attr( $field['type'] ) . '"' . $req . '>';
			}

			$html .= '<p class="wee-form__field">' . $label . $control . '</p>';
		}

		$key    = Scope::is_preview() ? 'preview' : Forms::remember( $def );
		$status = '';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$flag = isset( $_GET['wee_form'] ) && is_string( $_GET['wee_form'] ) ? sanitize_text_field( wp_unslash( $_GET['wee_form'] ) ) : '';

		if ( $flag === $key . '-ok' ) {
			$status = esc_html( $def['success'] );
		} elseif ( $flag === $key . '-err' ) {
			$status = esc_html__( 'The message could not be sent. Please check the fields and try again.', 'wee-builder-pro' );
		}

		return '<form class="wee-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-wee-form novalidate>'
			. '<input type="hidden" name="action" value="' . esc_attr( Forms::ACTION ) . '">'
			. '<input type="hidden" name="form" value="' . esc_attr( $key ) . '">'
			. '<input type="hidden" name="tk" value="' . esc_attr( Forms::token() ) . '">'
			. '<p class="wee-form__hp" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'wee-builder-pro' ) . '<input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></p>'
			. $html
			. '<p class="wee-form__actions"><button type="submit" class="wee-form__submit">' . esc_html( '' !== $def['button'] ? $def['button'] : __( 'Send', 'wee-builder-pro' ) ) . '</button></p>'
			. '<div class="wee-form__status" role="status" aria-live="polite">' . $status . '</div></form>';
	}

	public function placeholder( array $node ): string {
		return __( 'Form', 'wee-builder-pro' );
	}
}

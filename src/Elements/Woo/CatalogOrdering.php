<?php
/**
 * Catalog Ordering: the "sort by" select of the shop. WooCommerce applies the
 * chosen order to the main query itself.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class CatalogOrdering extends WooElement {

	public function type(): string {
		return 'catalog-ordering';
	}

	public function label(): string {
		return __( 'Sorting', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'label',
				'label'   => __( 'Label', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => __( 'Sort by', 'wee-builder-pro' ),
			),
		);
	}

	/**
	 * The options: value => label.
	 *
	 * @return array<string,string>
	 */
	public static function options(): array {
		$options = apply_filters( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
			'woocommerce_catalog_orderby',
			array(
				'menu_order' => __( 'Default sorting', 'wee-builder-pro' ),
				'popularity' => __( 'Sort by popularity', 'wee-builder-pro' ),
				'rating'     => __( 'Sort by average rating', 'wee-builder-pro' ),
				'date'       => __( 'Sort by latest', 'wee-builder-pro' ),
				'price'      => __( 'Sort by price: low to high', 'wee-builder-pro' ),
				'price-desc' => __( 'Sort by price: high to low', 'wee-builder-pro' ),
			)
		);

		$out = array();

		foreach ( is_array( $options ) ? $options : array() as $key => $label ) {
			if ( is_string( $key ) && is_string( $label ) ) {
				$out[ $key ] = $label;
			}
		}

		return $out;
	}

	public function render( array $node, string $children_html ): string {
		$options = self::options();

		if ( array() === $options ) {
			return '';
		}

		self::style();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : (string) get_option( 'woocommerce_default_catalog_orderby', 'menu_order' );
		$current = isset( $options[ $current ] ) ? $current : (string) array_key_first( $options );
		$label   = $this->string( $node, 'label' );
		$id      = 'wee-orderby-' . substr( md5( wp_json_encode( $node ) ?: '' ), 0, 6 );
		$action  = (string) apply_filters( 'wee_builder_local_url', (string) preg_replace( '#/page/\d+/?$#', '/', (string) strtok( add_query_arg( array() ), '?' ) ) ); // wee-patch-1185
		$hidden  = '';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		foreach ( $_GET as $key => $value ) {
			if ( ! is_string( $key ) || in_array( $key, array( 'orderby', 'paged', 'product-page' ), true ) || ! is_scalar( $value ) ) {
				continue;
			}

			$hidden .= '<input type="hidden" name="' . esc_attr( sanitize_text_field( $key ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( (string) $value ) ) ) . '">';
		}

		$select = '';

		foreach ( $options as $value => $text ) {
			$select .= '<option value="' . esc_attr( $value ) . '"' . selected( $current, $value, false ) . '>' . esc_html( $text ) . '</option>';
		}

		return '<form class="wee-catalog-ordering" method="get" action="' . esc_url( (string) $action ) . '">'
			. ( '' !== $label ? '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>' : '' )
			. '<select id="' . esc_attr( $id ) . '" name="orderby" onchange="this.form.submit()">' . $select . '</select>'
			. $hidden
			. '<noscript><button type="submit">' . esc_html__( 'Apply', 'wee-builder-pro' ) . '</button></noscript></form>';
	}

	public function placeholder( array $node ): string {
		return __( 'Sorting', 'wee-builder-pro' );
	}
}

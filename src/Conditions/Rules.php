<?php
/**
 * Display condition rules: the allowed rule types and their sanitizer.
 *
 * A rule is `{ mode: include|exclude, type, value }`. A template shows where
 * at least one include rule matches and no exclude rule matches.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Conditions;

defined( 'ABSPATH' ) || exit;

final class Rules {

	public const MAX_RULES = 20;

	/**
	 * Rule type => [ label, value kind (none|post_type|id|term|role), specificity ].
	 * A higher specificity wins when priorities are equal.
	 *
	 * @return array<string,array{label:string,value:string,weight:int}>
	 */
	public static function types(): array {
		$types = array(
			'all'        => array( 'label' => __( 'Entire site', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 1 ),
			'logged_in'  => array( 'label' => __( 'Logged in users', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 2 ),
			'logged_out' => array( 'label' => __( 'Logged out visitors', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 2 ),
			'role'       => array( 'label' => __( 'User role', 'wee-builder-pro' ), 'value' => 'role', 'weight' => 3 ),
			'archive'    => array( 'label' => __( 'All archives', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 4 ),
			'post_type'  => array( 'label' => __( 'Post type', 'wee-builder-pro' ), 'value' => 'post_type', 'weight' => 5 ),
			'front_page' => array( 'label' => __( 'Front page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'blog'       => array( 'label' => __( 'Posts page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'search'     => array( 'label' => __( 'Search results', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'not_found'  => array( 'label' => __( '404 page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'author'     => array( 'label' => __( 'Author archives', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 6 ),
			'author_id'  => array( 'label' => __( 'Specific author', 'wee-builder-pro' ), 'value' => 'user', 'weight' => 8 ),
			'term'       => array( 'label' => __( 'Taxonomy term (taxonomy:id)', 'wee-builder-pro' ), 'value' => 'term', 'weight' => 8 ),
			'post'       => array( 'label' => __( 'Specific post or page (ID)', 'wee-builder-pro' ), 'value' => 'id', 'weight' => 9 ),
			'demo'       => array( 'label' => __( 'Demo (own address)', 'wee-builder-pro' ), 'value' => 'demo', 'weight' => 10 ),
		);

		$types += self::shop_types();

		/**
		 * Filters the condition rule types. Modules add `type => [label, value:none, weight]`
		 * and set the matching flag (same key, bool) in the context through
		 * `wee_builder_pro_condition_context`.
		 *
		 * @param array<string,array{label:string,value:string,weight:int}> $types Types.
		 */
		$filtered = apply_filters( 'wee_builder_pro_condition_types', $types );

		return is_array( $filtered ) ? $filtered : $types;
	}

	/**
	 * Rule types that exist only while WooCommerce is active.
	 *
	 * @return array<string,array{label:string,value:string,weight:int}>
	 */
	private static function shop_types(): array {
		if ( ! \WeeBuilderPro\Woo\Module::active() ) {
			return array();
		}

		return array(
			'woo_archive'  => array( 'label' => __( 'Shop: any product archive', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 5 ),
			'woo_product'  => array( 'label' => __( 'Shop: any product page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 6 ),
			'woo_shop'     => array( 'label' => __( 'Shop: the shop page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'woo_cart'     => array( 'label' => __( 'Shop: cart page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'woo_checkout' => array( 'label' => __( 'Shop: checkout page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'woo_account'  => array( 'label' => __( 'Shop: my account pages', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 ),
			'woo_on_sale'  => array( 'label' => __( 'Shop: product on sale', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 8 ),
		);
	}

	/**
	 * Clean raw rules: unknown types and bad values are dropped.
	 *
	 * @param mixed $raw Raw rules.
	 * @return array<int,array{mode:string,type:string,value:string}>
	 */
	public static function sanitize( mixed $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$types = self::types();
		$out   = array();

		foreach ( array_values( $raw ) as $rule ) {
			if ( count( $out ) >= self::MAX_RULES ) {
				break;
			}
			if ( ! is_array( $rule ) || ! isset( $rule['type'] ) || ! is_string( $rule['type'] ) || ! array_key_exists( $rule['type'], $types ) ) {
				continue;
			}

			$mode  = isset( $rule['mode'] ) && 'exclude' === $rule['mode'] ? 'exclude' : 'include';
			$value = self::clean_value( $types[ $rule['type'] ]['value'], isset( $rule['value'] ) && is_scalar( $rule['value'] ) ? (string) $rule['value'] : '' );

			if ( null === $value ) {
				continue;
			}

			$out[] = array( 'mode' => $mode, 'type' => $rule['type'], 'value' => $value );
		}

		return $out;
	}

	/**
	 * @param string $kind  Value kind.
	 * @param string $value Raw value.
	 * @return string|null Clean value, or null to drop the rule.
	 */
	private static function clean_value( string $kind, string $value ): ?string {
		$value = trim( $value );

		switch ( $kind ) {
			case 'none':
				return '';
			case 'post_type':
				$key = sanitize_key( $value );

				return '' !== $key && post_type_exists( $key ) ? $key : null;
			case 'user':
			case 'id':
				return ctype_digit( $value ) && (int) $value > 0 ? (string) (int) $value : null;
			case 'term':
				return 1 === preg_match( '/^[a-z0-9_-]{1,32}:[1-9][0-9]{0,9}$/', $value ) ? $value : null;
			case 'role':
			case 'demo':
				$key = sanitize_key( $value );

				return '' !== $key ? $key : null;
		}

		return null;
	}
}

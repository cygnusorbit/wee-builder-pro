<?php
/**
 * Scripts and styles of the condition pickers (editor widget and the Theme
 * Builder screen), with the data they need.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

use WeeBuilderPro\Conditions\Rules;
use WeeBuilderPro\Rest\Lookup;

defined( 'ABSPATH' ) || exit;

final class ConditionAssets {

	public const PICKER     = 'wee-pro-picker';
	public const CONDITIONS = 'wee-pro-conditions';
	public const STYLE      = 'wee-pro-conditions';

	/**
	 * Data for `window.weeProConditions`.
	 *
	 * @return array<string,mixed>
	 */
	public static function config(): array {
		$types = array();

		foreach ( Rules::types() as $slug => $def ) {
			$types[] = array( 'type' => $slug, 'label' => $def['label'], 'kind' => $def['value'] );
		}

		$post_types = array();

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			$post_types[] = array( 'value' => $pt->name, 'label' => $pt->labels->name );
		}

		$roles = array();

		foreach ( wp_roles()->get_names() as $role => $name ) {
			$roles[] = array( 'value' => (string) $role, 'label' => translate_user_role( $name ) );
		}

		return array(
			'rest'      => esc_url_raw( rest_url( Lookup::NAMESPACE . '/' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'types'     => $types,
			'postTypes' => $post_types,
			'roles'     => $roles,
			'demos'     => \WeeBuilderPro\Demos\Scopes::options(),
			'i18n'      => array(
				'choose'    => __( 'Choose…', 'wee-builder-pro' ),
				'search'    => __( 'Search…', 'wee-builder-pro' ),
				'none'      => __( 'Nothing found', 'wee-builder-pro' ),
				'include'   => __( 'Include', 'wee-builder-pro' ),
				'exclude'   => __( 'Exclude', 'wee-builder-pro' ),
				'mode'      => __( 'Include or exclude', 'wee-builder-pro' ),
				'condition' => __( 'Condition', 'wee-builder-pro' ),
				'remove'    => __( 'Remove condition', 'wee-builder-pro' ),
				'add'       => __( 'Add condition', 'wee-builder-pro' ),
				'empty'     => __( 'No conditions yet: this template is not shown anywhere.', 'wee-builder-pro' ),
			),
		);
	}

	/**
	 * Register the scripts and the style (idempotent).
	 */
	public static function register(): void {
		if ( wp_script_is( self::PICKER, 'registered' ) ) {
			return;
		}

		$json = wp_json_encode( self::config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		wp_register_script( self::PICKER, plugins_url( 'assets/picker.js', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION, true );
		wp_add_inline_script( self::PICKER, 'window.weeProConditions = ' . ( is_string( $json ) ? $json : '{}' ) . ';', 'before' );
		wp_register_script( self::CONDITIONS, plugins_url( 'assets/conditions.js', WEE_BUILDER_PRO_FILE ), array( self::PICKER ), WEE_BUILDER_PRO_VERSION, true );
		wp_register_style( self::STYLE, plugins_url( 'assets/conditions.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
	}
}

<?php
/**
 * WordPress Widget element support: the widget's own settings form for the editor panel.
 * wee-patch-880.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Rest;

use WeeBuilderPro\Elements\Wp\WpWidget;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class WpWidgets {

	public const HANDLE = 'wee-pro-wp-widget';

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'rest_api_init', array( self::class, 'register' ) ) ) {
			add_action( 'rest_api_init', array( self::class, 'register' ) );
			add_filter( 'wee_builder_editor_script_deps', array( self::class, 'script_deps' ), 10, 2 );
		}
	}

	public static function register(): void {
		register_rest_route(
			Lookup::NAMESPACE,
			'/wp-widget-form',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'form' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
				'args'                => array(
					'class'    => array( 'type' => 'string', 'required' => true ),
					'instance' => array( 'type' => 'object', 'default' => array() ),
				),
			)
		);
	}

	/**
	 * The widget's settings form, with field names `widget-<id_base>[__i__][<key>]`.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function form( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$class = (string) $request->get_param( 'class' );

		if ( ! isset( WpWidget::classes()[ $class ] ) ) {
			return new WP_Error( 'wee_pro_unknown_widget', __( 'Unknown widget.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}

		$widget   = $GLOBALS['wp_widget_factory']->widgets[ $class ];
		$instance = $request->get_param( 'instance' );
		$instance = is_array( $instance ) ? $instance : array();

		$widget->_set( '__i__' );
		ob_start();
		$result = $widget->form( $instance );
		$html   = (string) ob_get_clean();

		return new WP_REST_Response(
			array(
				'html'   => 'noform' === $result ? '' : $html,
				'idBase' => (string) $widget->id_base,
			),
			200
		);
	}

	/**
	 * `wee_builder_editor_script_deps`: load the field widget in every editor.
	 *
	 * @param mixed $handles Handles so far.
	 * @param mixed $post    Post being edited.
	 * @return mixed
	 */
	public static function script_deps( mixed $handles, mixed $post = null ): mixed {
		unset( $post );

		if ( ! is_array( $handles ) || ! current_user_can( 'edit_posts' ) ) {
			return $handles;
		}

		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			$classes = array();

			foreach ( WpWidget::classes() as $class => $name ) {
				if ( '' !== $class ) {
					$classes[] = array( 'value' => $class, 'label' => $name );
				}
			}

			$json = wp_json_encode(
				array(
					'rest'    => esc_url_raw( rest_url( Lookup::NAMESPACE . '/' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'classes' => $classes,
					'i18n'    => array(
						'choose' => __( '— Choose a widget —', 'wee-builder-pro' ),
						'label'  => __( 'Widget', 'wee-builder-pro' ),
						'none'   => __( 'This widget has no settings.', 'wee-builder-pro' ),
						'failed' => __( 'The widget form could not be loaded.', 'wee-builder-pro' ),
					),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			);

			wp_register_script( self::HANDLE, plugins_url( 'assets/wp-widget-field.js', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION, true );
			wp_add_inline_script( self::HANDLE, 'window.weeProWpWidgets = ' . ( is_string( $json ) ? $json : '{}' ) . ';', 'before' );
			wp_register_style( self::HANDLE, plugins_url( 'assets/wp-widget-field.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		}

		wp_enqueue_style( self::HANDLE );
		$handles[] = self::HANDLE;

		return $handles;
	}
}

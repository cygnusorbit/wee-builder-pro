<?php
/**
 * Display conditions and priority inside the Wee-Builder editor: the
 * "Settings" tab of a theme template (nothing selected) shows them, with
 * pickers for posts, terms, users, post types and roles.
 *
 * Core only provides the generic contract (`wee_builder_document_settings`,
 * `wee_builder_save_document_settings`, field widgets and
 * `wee_builder_editor_script_deps`); this class fills it in.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

use WeeBuilderPro\Templates\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class EditorSettings {

	public const WIDGET = 'wee-pro-conditions';

	/**
	 * Hook into Core. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_document_settings', array( self::class, 'settings' ) ) ) {
			add_filter( 'wee_builder_document_settings', array( self::class, 'settings' ), 10, 2 );
			add_action( 'wee_builder_save_document_settings', array( self::class, 'save' ), 10, 2 );
			add_filter( 'wee_builder_editor_script_deps', array( self::class, 'script_deps' ), 10, 2 );
		}
	}

	/**
	 * Whether the post is a theme template the current user may configure.
	 *
	 * @param mixed $post Post.
	 */
	private static function is_template( mixed $post ): bool {
		return $post instanceof WP_Post && PostType::NAME === $post->post_type && current_user_can( 'edit_theme_options' ) && current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * `wee_builder_editor_script_deps`: load the conditions widget.
	 *
	 * @param mixed $handles Handles so far.
	 * @param mixed $post    Post being edited.
	 * @return mixed
	 */
	public static function script_deps( mixed $handles, mixed $post = null ): mixed {
		if ( ! is_array( $handles ) || ! self::is_template( $post ) ) {
			return $handles;
		}

		ConditionAssets::register();
		wp_enqueue_style( ConditionAssets::STYLE );
		$handles[] = ConditionAssets::CONDITIONS;

		return $handles;
	}

	/**
	 * `wee_builder_document_settings`.
	 *
	 * @param mixed $settings Settings so far.
	 * @param mixed $post     Post.
	 * @return mixed
	 */
	public static function settings( mixed $settings, mixed $post = null ): mixed {
		if ( ! is_array( $settings ) || ! self::is_template( $post ) ) {
			return $settings;
		}

		$type   = PostType::type_of( $post->ID );
		$fields = array();
		$values = array();

		if ( PostType::uses_conditions( $type ) ) {
			$fields[]             = array(
				'key'    => 'priority',
				'label'  => __( 'Priority (lower wins)', 'wee-builder-pro' ),
				'type'   => 'number',
				'min'    => 0,
				'max'    => 1000,
				'step'   => 1,
				'help'   => __( 'When two templates match, the lower number is used.', 'wee-builder-pro' ),
			);
			$fields[]             = array(
				'key'    => 'conditions',
				'label'  => __( 'Show on', 'wee-builder-pro' ),
				'type'   => 'widget',
				'widget' => self::WIDGET,
			);
			$values['priority']   = PostType::priority_of( $post->ID );
			$values['conditions'] = PostType::rules_of( $post->ID );
		}

		if ( array() === $fields ) {
			return $settings;
		}

		$settings['title']  = sprintf(
			/* translators: %s: template type, for example Header. */
			__( '%s display', 'wee-builder-pro' ),
			PostType::types()[ $type ] ?? __( 'Template', 'wee-builder-pro' )
		);
		$settings['fields'] = $fields;
		$settings['values'] = $values;

		return $settings;
	}

	/**
	 * `wee_builder_save_document_settings`.
	 *
	 * @param mixed $post_id Post id.
	 * @param mixed $values  Submitted values.
	 */
	public static function save( mixed $post_id, mixed $values ): void {
		$post = is_int( $post_id ) ? get_post( $post_id ) : null;

		if ( ! self::is_template( $post ) || ! is_array( $values ) ) {
			return;
		}

		$type = PostType::type_of( $post->ID );

		if ( ! PostType::uses_conditions( $type ) ) {
			return;
		}

		$priority = isset( $values['priority'] ) && is_numeric( $values['priority'] ) ? (int) $values['priority'] : PostType::priority_of( $post->ID );
		$rules    = isset( $values['conditions'] ) && is_array( $values['conditions'] ) ? $values['conditions'] : PostType::rules_of( $post->ID );

		PostType::save_settings( $post->ID, $type, $priority, $rules );
	}
}

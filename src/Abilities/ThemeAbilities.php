<?php
/**
 * Abilities (MCP phase 6a): header, footer and other theme templates.
 *
 * - wee-builder/list-theme-templates
 * - wee-builder/get-theme-template
 * - wee-builder/create-theme-template   always inactive (draft)
 * - wee-builder/update-theme-template   settings and/or tree
 * - wee-builder/set-theme-template-active   needs confirm_live: true
 *
 * Needs `edit_theme_options` and the `theme_builder` feature, like the Theme
 * Builder screen. An active template changes the whole site, so changing one
 * (and switching one on or off) needs `confirm_live: true`. A tree save keeps
 * the previous tree once: restore-page works on templates too.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Abilities;

use WeeBuilder\Abilities\WriteAbilities;
use WeeBuilder\Admin\EditorPage;
use WeeBuilder\Document;
use WeeBuilderPro\Conditions\Rules;
use WeeBuilderPro\Templates\PostType;
use WP_Error;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class ThemeAbilities {

	/**
	 * Add the definitions to the builder's abilities filter.
	 */
	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_abilities', array( self::class, 'add' ) ) ) {
			add_filter( 'wee_builder_abilities', array( self::class, 'add' ) );
		}
	}

	/**
	 * Same rule as the Theme Builder screen.
	 */
	public static function can_manage(): bool {
		return current_user_can( 'edit_theme_options' ) && ( ! class_exists( '\WeeBuilder\Features\Gate' ) || \WeeBuilder\Features\Gate::allows( 'theme_builder' ) );
	}

	/**
	 * @param mixed $defs Definitions so far.
	 * @return array<string,array<string,mixed>>
	 */
	public static function add( mixed $defs ): array {
		$defs  = is_array( $defs ) ? $defs : array();
		$any   = array( 'type' => 'object', 'additionalProperties' => true );
		$id    = array( 'type' => 'integer', 'minimum' => 1 );
		$live  = array( 'type' => 'boolean', 'description' => 'Required to change an active template (it is live on the site).' );
		$tree  = array( 'type' => 'object', 'description' => 'Document tree { "root": [ ... ] } as for create-page.', 'properties' => array( 'root' => array( 'type' => 'array' ) ), 'required' => array( 'root' ) );
		$rules = array(
			'type'        => 'array',
			'description' => 'Display conditions: [ { "mode": "include|exclude", "type": "all|front_page|post_type|post|term|...", "value": "..." } ]. Unknown types are dropped (warning).',
			'items'       => array( 'type' => 'object' ),
		);
		$meta  = static fn( bool $readonly, bool $destructive, bool $idempotent ): array => array(
			'annotations' => array(
				'readonly'    => $readonly,
				'destructive' => $destructive,
				'idempotent'  => $idempotent,
			),
		);
		$perm  = array( self::class, 'can_manage' );

		$defs['wee-builder/list-theme-templates'] = array(
			'label'               => __( 'List theme templates', 'wee-builder' ),
			'description'         => __( 'Lists header, footer and other theme templates: id, title, type, active, priority, conditions.', 'wee-builder' ),
			'input_schema'        => array( 'type' => 'object', 'properties' => array( 'type' => array( 'type' => 'string' ) ), 'additionalProperties' => false, 'default' => array() ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'list_templates' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/get-theme-template']   = array(
			'label'               => __( 'Get a theme template', 'wee-builder' ),
			'description'         => __( 'One theme template with its settings and element tree.', 'wee-builder' ),
			'input_schema'        => array( 'type' => 'object', 'properties' => array( 'id' => $id ), 'required' => array( 'id' ), 'additionalProperties' => false ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'get_template' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/create-theme-template'] = array(
			'label'               => __( 'Create a theme template (inactive)', 'wee-builder' ),
			'description'         => __( 'Creates a header, footer, single, archive, search, 404 or loop-item template, inactive. Optional tree, conditions and priority (lower wins). Turn it on with set-theme-template-active after a person has reviewed it.', 'wee-builder' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'title'      => array( 'type' => 'string', 'maxLength' => 200 ),
					'type'       => array( 'type' => 'string' ),
					'tree'       => $tree,
					'conditions' => $rules,
					'priority'   => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 1000 ),
					'dry_run'    => array( 'type' => 'boolean' ),
				),
				'required'             => array( 'type' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'create_template' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, false ),
		);
		$defs['wee-builder/update-theme-template'] = array(
			'label'               => __( 'Update a theme template', 'wee-builder' ),
			'description'         => __( 'Changes title, conditions, priority and/or tree of a template. The active state is not changed here. An active template needs confirm_live.', 'wee-builder' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'           => $id,
					'title'        => array( 'type' => 'string', 'maxLength' => 200 ),
					'tree'         => $tree,
					'conditions'   => $rules,
					'priority'     => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 1000 ),
					'confirm_live' => $live,
					'dry_run'      => array( 'type' => 'boolean' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'update_template' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, true ),
		);
		$defs['wee-builder/set-theme-template-active'] = array(
			'label'               => __( 'Turn a theme template on or off', 'wee-builder' ),
			'description'         => __( 'Activates (replaces the theme header/footer where its conditions match) or deactivates a template. This changes the live site: it always needs confirm_live: true, so ask the site owner first.', 'wee-builder' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => $id, 'active' => array( 'type' => 'boolean' ), 'confirm_live' => $live ),
				'required'             => array( 'id', 'active', 'confirm_live' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'set_active' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, true ),
		);

		return $defs;
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>
	 */
	public static function list_templates( mixed $input = null ): array {
		$input = is_array( $input ) ? $input : array();
		$want  = isset( $input['type'] ) && is_string( $input['type'] ) ? $input['type'] : '';
		$out   = array();

		foreach ( get_posts( array( 'post_type' => PostType::NAME, 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => 100, 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true ) ) as $post ) {
			if ( $post instanceof WP_Post && ( '' === $want || PostType::type_of( $post->ID ) === $want ) ) {
				$out[] = self::summary( $post );
			}
		}

		return array( 'templates' => $out, 'types' => PostType::types(), 'condition_types' => array_map( static fn( $d ) => $d['label'], Rules::types() ) );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function get_template( mixed $input = null ): array|WP_Error {
		$post = self::template( $input );

		return $post instanceof WP_Error ? $post : self::summary( $post ) + array( 'tree' => Document::load( $post->ID ) );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function create_template( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$type  = isset( $input['type'] ) && is_string( $input['type'] ) ? $input['type'] : '';
		if ( ! array_key_exists( $type, PostType::types() ) ) {
			return new WP_Error( 'wee_pro_bad_type', __( 'Unknown template type. Use list-theme-templates for the types.', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		$warnings = array();
		$tree     = null;
		if ( isset( $input['tree'] ) ) {
			$tree = WriteAbilities::check_tree( $input['tree'], 'tpl' );
			if ( $tree instanceof WP_Error ) {
				return $tree;
			}
			$warnings = $tree['warnings'];
		}
		$rules = null;
		if ( isset( $input['conditions'] ) && is_array( $input['conditions'] ) ) {
			$rules    = Rules::sanitize( $input['conditions'] );
			$warnings = array_merge( $warnings, self::rule_warnings( $input['conditions'], $rules ) );
		}

		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true, 'type' => $type, 'conditions' => $rules, 'tree' => $tree['tree'] ?? null, 'warnings' => $warnings );
		}

		$id = PostType::create( isset( $input['title'] ) && is_string( $input['title'] ) ? $input['title'] : '', $type );
		if ( $id instanceof WP_Error ) {
			return $id;
		}
		if ( null !== $rules || isset( $input['priority'] ) ) {
			PostType::save_settings( $id, $type, isset( $input['priority'] ) ? (int) $input['priority'] : PostType::priority_of( $id ), $rules ?? PostType::rules_of( $id ) );
		}
		if ( isset( $input['tree'] ) ) {
			$saved = Document::save( $id, $input['tree'] );
			if ( $saved instanceof WP_Error ) {
				wp_delete_post( $id, true );
				return $saved;
			}
		}

		$post = get_post( $id );

		return ( $post instanceof WP_Post ? self::summary( $post ) : array( 'id' => $id ) ) + array( 'warnings' => $warnings );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function update_template( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$post  = self::template( $input );
		if ( $post instanceof WP_Error ) {
			return $post;
		}

		$changes_site = isset( $input['tree'] ) || isset( $input['conditions'] ) || isset( $input['priority'] );
		if ( $changes_site && 'publish' === $post->post_status && empty( $input['confirm_live'] ) ) {
			return new WP_Error( 'wee_builder_confirm_live', __( 'This template is active on the live site. Ask the site owner, then call again with confirm_live: true.', 'wee-builder-pro' ), array( 'status' => 409 ) );
		}

		$warnings = array();
		if ( isset( $input['tree'] ) ) {
			$checked = WriteAbilities::check_tree( $input['tree'], 'p' . $post->ID );
			if ( $checked instanceof WP_Error ) {
				return $checked;
			}
			$warnings = $checked['warnings'];
		}
		$rules = null;
		if ( isset( $input['conditions'] ) && is_array( $input['conditions'] ) ) {
			$rules    = Rules::sanitize( $input['conditions'] );
			$warnings = array_merge( $warnings, self::rule_warnings( $input['conditions'], $rules ) );
		}
		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true, 'id' => $post->ID, 'conditions' => $rules, 'tree' => $checked['tree'] ?? null, 'warnings' => $warnings );
		}

		if ( isset( $input['title'] ) && is_string( $input['title'] ) && '' !== trim( $input['title'] ) ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_title' => wp_slash( trim( wp_strip_all_tags( $input['title'] ) ) ) ) );
		}
		if ( null !== $rules || isset( $input['priority'] ) ) {
			PostType::save_settings( $post->ID, PostType::type_of( $post->ID ), isset( $input['priority'] ) ? (int) $input['priority'] : PostType::priority_of( $post->ID ), $rules ?? PostType::rules_of( $post->ID ) );
		}
		if ( isset( $input['tree'] ) ) {
			$raw = get_post_meta( $post->ID, Document::META_DATA, true );
			if ( is_string( $raw ) && '' !== $raw ) {
				update_post_meta( $post->ID, WriteAbilities::META_PREV, wp_slash( $raw ) );
			}
			$saved = Document::save( $post->ID, $input['tree'] );
			if ( $saved instanceof WP_Error ) {
				return $saved;
			}
		}

		$fresh = get_post( $post->ID );

		return ( $fresh instanceof WP_Post ? self::summary( $fresh ) : array( 'id' => $post->ID ) ) + array( 'warnings' => $warnings );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function set_active( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$post  = self::template( $input );
		if ( $post instanceof WP_Error ) {
			return $post;
		}
		if ( empty( $input['confirm_live'] ) ) {
			return new WP_Error( 'wee_builder_confirm_live', __( 'Turning a template on or off changes the live site. Ask the site owner, then call again with confirm_live: true.', 'wee-builder-pro' ), array( 'status' => 409 ) );
		}

		$result = wp_update_post( array( 'ID' => $post->ID, 'post_status' => ! empty( $input['active'] ) ? 'publish' : 'draft' ), true );
		if ( $result instanceof WP_Error ) {
			return $result;
		}
		\WeeBuilderPro\Templates\Resolver::flush();

		$fresh = get_post( $post->ID );

		return $fresh instanceof WP_Post ? self::summary( $fresh ) : array( 'id' => $post->ID );
	}

	/**
	 * The theme template for an `id` input.
	 *
	 * @param mixed $input Input.
	 */
	private static function template( mixed $input ): WP_Post|WP_Error {
		$id   = is_array( $input ) && isset( $input['id'] ) ? (int) $input['id'] : 0;
		$post = $id > 0 ? get_post( $id ) : null;

		if ( ! $post instanceof WP_Post || PostType::NAME !== $post->post_type || 'trash' === $post->post_status ) {
			return new WP_Error( 'wee_pro_not_found', __( 'Theme template not found.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}

		return $post;
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function summary( WP_Post $post ): array {
		return array(
			'id'         => $post->ID,
			'title'      => get_the_title( $post ),
			'type'       => PostType::type_of( $post->ID ),
			'active'     => 'publish' === $post->post_status,
			'priority'   => PostType::priority_of( $post->ID ),
			'conditions' => PostType::rules_of( $post->ID ),
			'edit_url'   => EditorPage::url( $post->ID ),
		);
	}

	/**
	 * Warn about rules that were dropped.
	 *
	 * @param array<mixed> $raw   Raw rules.
	 * @param array<mixed> $clean Clean rules.
	 * @return string[]
	 */
	private static function rule_warnings( array $raw, array $clean ): array {
		return count( $clean ) < count( $raw )
			? array( sprintf( '%d of %d conditions were dropped (unknown type or invalid value).', count( $raw ) - count( $clean ), count( $raw ) ) )
			: array();
	}
}

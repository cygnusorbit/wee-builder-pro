<?php
/**
 * Theme templates: the `wee_theme_tpl` post type and its meta.
 *
 * A theme template is a normal Wee-Builder document (edited in the full-screen
 * editor) plus three settings: its type (header, footer, ...), the display
 * conditions (Conditions\Rules) and a priority. The post type is private (no
 * front end URL); only users who can edit the theme options manage it.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Templates;

use WeeBuilderPro\Conditions\Rules;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class PostType {

	public const NAME = 'wee_theme_tpl';

	public const META_TYPE       = '_wee_tpl_type';
	public const META_CONDITIONS = '_wee_tpl_conditions';
	public const META_PRIORITY   = '_wee_tpl_priority';

	public const DEFAULT_PRIORITY = 10;

	/**
	 * Types that fill the page between the header and the footer.
	 */
	public const PAGE_TYPES = array( 'single', 'archive', 'search', 'error_404' );

	/**
	 * Whether a type is chosen by display conditions (loop items are picked
	 * by id in a Loop Grid, so they have none).
	 *
	 * @param string $type Type slug.
	 */
	public static function uses_conditions( string $type ): bool {
		return 'loop_item' !== $type;
	}

	/**
	 * Template types this release applies on the front end.
	 *
	 * @return array<string,string> slug => label.
	 */
	public static function types(): array {
		$types = array(
			'header'     => __( 'Header', 'wee-builder-pro' ),
			'footer'     => __( 'Footer', 'wee-builder-pro' ),
			'single'     => __( 'Single (post, page)', 'wee-builder-pro' ),
			'archive'    => __( 'Archive', 'wee-builder-pro' ),
			'search'     => __( 'Search results', 'wee-builder-pro' ),
			'error_404'  => __( '404 page', 'wee-builder-pro' ),
			'loop_item'  => __( 'Loop item (one post in a list)', 'wee-builder-pro' ),
		);

		/**
		 * Filters the theme template types.
		 *
		 * @param array<string,string> $types slug => label.
		 */
		$types = apply_filters( 'wee_builder_pro_template_types', $types );

		return is_array( $types ) ? array_filter( $types, 'is_string' ) : array();
	}

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'init', array( self::class, 'register' ) ) ) {
			add_action( 'init', array( self::class, 'register' ) );
		}
		if ( false === has_filter( 'wee_builder_supports_post', array( self::class, 'supports_post' ) ) ) {
			add_filter( 'wee_builder_supports_post', array( self::class, 'supports_post' ), 10, 2 );
		}
		// The registered type may already exist when hooks() runs late (tests).
		if ( did_action( 'init' ) && ! post_type_exists( self::NAME ) ) {
			self::register();
		}
	}

	/**
	 * Register the post type and its meta.
	 */
	public static function register(): void {
		if ( post_type_exists( self::NAME ) ) {
			return;
		}

		$cap = 'edit_theme_options';

		register_post_type(
			self::NAME,
			array(
				'labels'          => array(
					'name'          => __( 'Theme templates', 'wee-builder-pro' ),
					'singular_name' => __( 'Theme template', 'wee-builder-pro' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title', 'editor', 'revisions' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'create_posts'           => $cap,
				),
			)
		);
	}

	/**
	 * Let the Core editor open theme templates (the type is private, which
	 * Core's default check refuses).
	 *
	 * @param mixed $supports Default decision.
	 * @param mixed $post     Post.
	 */
	public static function supports_post( mixed $supports, mixed $post = null ): bool {
		if ( $post instanceof WP_Post && self::NAME === $post->post_type && 'trash' !== $post->post_status ) {
			return true;
		}

		return (bool) $supports;
	}

	/**
	 * Create a template.
	 *
	 * @param string $title Title.
	 * @param string $type  Template type slug.
	 * @return int|\WP_Error Post id.
	 */
	public static function create( string $title, string $type ): int|\WP_Error {
		if ( ! array_key_exists( $type, self::types() ) ) {
			return new \WP_Error( 'wee_pro_bad_type', __( 'Unknown template type.', 'wee-builder-pro' ) );
		}

		$title = trim( wp_strip_all_tags( $title ) );
		$id    = wp_insert_post(
			array(
				'post_type'   => self::NAME,
				'post_status' => 'draft',
				'post_title'  => '' === $title ? self::types()[ $type ] : $title,
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		update_post_meta( $id, self::META_TYPE, $type );
		update_post_meta( $id, self::META_PRIORITY, self::DEFAULT_PRIORITY );
		update_post_meta( $id, self::META_CONDITIONS, wp_slash( wp_json_encode( array( array( 'mode' => 'include', 'type' => 'all', 'value' => '' ) ) ) ) );

		return (int) $id;
	}

	/**
	 * The type of a template, '' when unknown.
	 *
	 * @param int $id Post id.
	 */
	public static function type_of( int $id ): string {
		$type = (string) get_post_meta( $id, self::META_TYPE, true );

		return array_key_exists( $type, self::types() ) ? $type : '';
	}

	/**
	 * The priority of a template (lower wins).
	 *
	 * @param int $id Post id.
	 */
	public static function priority_of( int $id ): int {
		$value = get_post_meta( $id, self::META_PRIORITY, true );

		return '' === $value ? self::DEFAULT_PRIORITY : max( 0, min( 1000, (int) $value ) );
	}

	/**
	 * The rules of a template (sanitized).
	 *
	 * @param int $id Post id.
	 * @return array<int,array{mode:string,type:string,value:string}>
	 */
	public static function rules_of( int $id ): array {
		$raw = get_post_meta( $id, self::META_CONDITIONS, true );

		return Rules::sanitize( is_string( $raw ) ? json_decode( $raw, true ) : $raw );
	}

	/**
	 * Store settings of a template.
	 *
	 * @param int                 $id       Post id.
	 * @param string              $type     Type slug.
	 * @param int                 $priority Priority.
	 * @param array<int,mixed>    $rules    Raw rules.
	 */
	public static function save_settings( int $id, string $type, int $priority, array $rules ): void {
		if ( array_key_exists( $type, self::types() ) ) {
			update_post_meta( $id, self::META_TYPE, $type );
		}
		update_post_meta( $id, self::META_PRIORITY, max( 0, min( 1000, $priority ) ) );
		update_post_meta( $id, self::META_CONDITIONS, wp_slash( wp_json_encode( Rules::sanitize( $rules ) ) ) );
		Resolver::flush();
	}
}

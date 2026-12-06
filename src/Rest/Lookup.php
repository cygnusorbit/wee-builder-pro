<?php
/**
 * Lookup endpoint for the condition pickers: search posts, terms and users,
 * or turn a stored value back into a label.
 *
 * GET /wee-builder-pro/v1/lookup?kind=post|term|user&q=<text>   (search)
 * GET /wee-builder-pro/v1/lookup?kind=...&value=<stored value>  (label)
 *
 * Needs `edit_theme_options`, like the Theme Builder itself.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Rest;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Lookup {

	public const NAMESPACE = 'wee-builder-pro/v1';

	public const LIMIT = 20;

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'rest_api_init', array( self::class, 'register' ) ) ) {
			add_action( 'rest_api_init', array( self::class, 'register' ) );
		}
	}

	/**
	 * Register the route.
	 */
	public static function register(): void {
		register_rest_route(
			self::NAMESPACE,
			'/lookup',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => array(
					'kind'  => array( 'type' => 'string', 'enum' => array( 'post', 'term', 'user' ), 'required' => true ),
					'q'     => array( 'type' => 'string', 'default' => '' ),
					'value' => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}

	/**
	 * Who may look things up.
	 */
	public static function permission(): bool {
		return current_user_can( 'edit_theme_options' );
	}

	/**
	 * Route callback.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function handle( WP_REST_Request $request ): WP_REST_Response {
		$kind  = (string) $request->get_param( 'kind' );
		$q     = trim( (string) $request->get_param( 'q' ) );
		$value = trim( (string) $request->get_param( 'value' ) );

		$items = array();

		if ( 'post' === $kind ) {
			$items = '' !== $value ? self::post_by_value( $value ) : self::posts( $q );
		} elseif ( 'term' === $kind ) {
			$items = '' !== $value ? self::term_by_value( $value ) : self::terms( $q );
		} elseif ( 'user' === $kind ) {
			$items = '' !== $value ? self::user_by_value( $value ) : self::users( $q );
		}

		return new WP_REST_Response( $items );
	}

	/**
	 * @param string $q Search text.
	 * @return array<int,array{value:string,label:string,hint:string}>
	 */
	public static function posts( string $q ): array {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );

		$posts = get_posts(
			array(
				'post_type'        => array_values( $types ),
				'post_status'      => array( 'publish', 'private', 'draft', 'future' ),
				's'                => $q,
				'numberposts'      => self::LIMIT,
				'orderby'          => '' === $q ? 'date' : 'relevance',
				'suppress_filters' => true,
				'no_found_rows'    => true,
			)
		);

		$out = array();

		foreach ( $posts as $post ) {
			$out[] = array(
				'value' => (string) $post->ID,
				'label' => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'wee-builder-pro' ),
				'hint'  => $post->post_type . ' #' . $post->ID,
			);
		}

		return $out;
	}

	/**
	 * @param string $value Post id.
	 * @return array<int,array{value:string,label:string,hint:string}>
	 */
	private static function post_by_value( string $value ): array {
		$post = ctype_digit( $value ) ? get_post( (int) $value ) : null;

		return $post ? array( array( 'value' => (string) $post->ID, 'label' => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'wee-builder-pro' ), 'hint' => $post->post_type . ' #' . $post->ID ) ) : array();
	}

	/**
	 * Public taxonomies' terms matching $q; the value is `taxonomy:id`.
	 *
	 * @param string $q Search text.
	 * @return array<int,array{value:string,label:string,hint:string}>
	 */
	public static function terms( string $q ): array {
		$taxes = array_values( get_taxonomies( array( 'public' => true ), 'names' ) );
		$terms = get_terms(
			array(
				'taxonomy'   => $taxes,
				'name__like' => $q,
				'number'     => self::LIMIT,
				'hide_empty' => false,
			)
		);

		$out = array();

		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$tax   = get_taxonomy( $term->taxonomy );
			$out[] = array(
				'value' => $term->taxonomy . ':' . $term->term_id,
				'label' => $term->name,
				'hint'  => $tax ? (string) $tax->labels->singular_name : $term->taxonomy,
			);
		}

		return $out;
	}

	/**
	 * @param string $value `taxonomy:id`.
	 * @return array<int,array{value:string,label:string,hint:string}>
	 */
	private static function term_by_value( string $value ): array {
		if ( 1 !== preg_match( '/^([a-z0-9_-]{1,32}):([1-9][0-9]{0,9})$/', $value, $m ) ) {
			return array();
		}

		$term = get_term( (int) $m[2], $m[1] );
		$tax  = get_taxonomy( $m[1] );

		return $term instanceof \WP_Term ? array( array( 'value' => $value, 'label' => $term->name, 'hint' => $tax ? (string) $tax->labels->singular_name : $m[1] ) ) : array();
	}

	/**
	 * Users by display name or login. No emails are returned.
	 *
	 * @param string $q Search text.
	 * @return array<int,array{value:string,label:string,hint:string}>
	 */
	public static function users( string $q ): array {
		$users = get_users(
			array(
				'search'         => '' === $q ? '' : '*' . $q . '*',
				'search_columns' => array( 'user_login', 'display_name', 'user_nicename' ),
				'number'         => self::LIMIT,
				'orderby'        => 'display_name',
				'fields'         => array( 'ID', 'display_name', 'user_login' ),
			)
		);

		$out = array();

		foreach ( $users as $user ) {
			$out[] = array( 'value' => (string) $user->ID, 'label' => $user->display_name, 'hint' => '@' . $user->user_login );
		}

		return $out;
	}

	/**
	 * @param string $value User id.
	 * @return array<int,array{value:string,label:string,hint:string}>
	 */
	private static function user_by_value( string $value ): array {
		$user = ctype_digit( $value ) ? get_userdata( (int) $value ) : false;

		return $user ? array( array( 'value' => (string) $user->ID, 'label' => $user->display_name, 'hint' => '@' . $user->user_login ) ) : array();
	}
}

<?php
/**
 * Custom icon sets (Icomoon zips, post type wee_icon_set) for the builder's
 * icon picker and for rendering. wee-patch-1318.
 *
 * @package WeeBuilderPro
 */

declare(strict_types=1);

namespace WeeBuilderPro\Frontend;

use WeeBuilderPro\Admin\IconSets;

defined( 'ABSPATH' ) || exit;

/**
 * Answers the builder's two icon filters.
 */
final class CustomIcons {

	public static function hooks(): void {
		add_filter( 'wee_builder_icon_sets', array( self::class, 'sets' ) );
		add_filter( 'wee_builder_custom_icon', array( self::class, 'icon' ), 10, 3 );
	}

	/**
	 * Every set that has icons: id, label, icons (name, width, paths).
	 *
	 * @param mixed $sets Sets so far.
	 */
	public static function sets( $sets ): array {
		$sets  = is_array( $sets ) ? $sets : array();
		$posts = get_posts(
			array(
				'post_type'   => IconSets::CPT,
				'post_status' => array( 'publish', 'draft', 'private' ),
				'numberposts' => 50,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);

		foreach ( $posts as $post ) {
			$icons = self::read( (int) $post->ID );
			if ( $icons ) {
				$sets[] = array(
					'id'    => (int) $post->ID,
					'label' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
					'icons' => array_values( $icons ),
				);
			}
		}

		return $sets;
	}

	/**
	 * One icon of one set.
	 *
	 * @param mixed  $found Icon so far.
	 * @param int    $id    Set post ID.
	 * @param string $name  Icon name.
	 * @return mixed
	 */
	public static function icon( $found, int $id, string $name ) {
		$post = get_post( $id );

		if ( ! $post || IconSets::CPT !== $post->post_type || 'trash' === $post->post_status ) {
			return $found;
		}

		return self::read( $id )[ $name ] ?? $found;
	}

	/**
	 * The saved icons of a set by name, only well-formed ones.
	 */
	private static function read( int $id ): array {
		static $cache = array();

		if ( isset( $cache[ $id ] ) ) {
			return $cache[ $id ];
		}

		$data = json_decode( (string) get_post_field( 'post_content', $id ), true );
		$out  = array();

		foreach ( is_array( $data ) ? $data : array() as $icon ) {
			$name  = is_array( $icon ) ? (string) ( $icon['name'] ?? '' ) : '';
			$paths = is_array( $icon ) && is_array( $icon['paths'] ?? null ) ? $icon['paths'] : array();
			$paths = array_values(
				array_filter(
					$paths,
					static fn ( $path ) => is_string( $path ) && 1 === preg_match( '/^[MmLlHhVvCcSsQqTtAaZz0-9eE\s,.\-]+$/', $path )
				)
			);

			if ( 1 === preg_match( '/^[a-z0-9_-]+$/', $name ) && $paths ) {
				$out[ $name ] = array(
					'name'  => $name,
					'width' => max( 1, (int) ( $icon['width'] ?? 1024 ) ),
					'paths' => $paths,
				);
			}
		}

		$cache[ $id ] = $out;

		return $out;
	}
}

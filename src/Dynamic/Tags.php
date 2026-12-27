<?php
/**
 * The dynamic tags: where a bound value comes from.
 *
 * Each tag has a slug, a label, a group, what it returns (text, url or
 * image), the arguments it takes and a resolver. Third parties add tags with
 * the `wee_builder_pro_dynamic_tags` filter (same shape, plus `resolve`).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Dynamic;

use WeeBuilderPro\Elements\Scope;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Tags {

	/**
	 * User fields a tag may print (never email or login: pages get cached).
	 */
	public const USER_FIELDS = array( 'display_name', 'first_name', 'last_name', 'nickname', 'description' );

	/**
	 * @var array<string,array<string,mixed>>|null
	 */
	private static ?array $cache = null;

	/**
	 * Forget the built list (tests).
	 */
	public static function reset(): void {
		self::$cache = null;
	}

	/**
	 * All tags keyed by slug.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$tags = array();

		foreach ( self::builtin() as $tag ) {
			$tags[ $tag['slug'] ] = $tag;
		}

		/**
		 * Filters the dynamic tags. Each tag: slug, label, group, returns
		 * (text|url|image), args (list of key/label/placeholder) and
		 * resolve (callable( array $args, ?WP_Post $post ): mixed).
		 *
		 * @param array<string,array<string,mixed>> $tags Tags keyed by slug.
		 */
		$filtered = apply_filters( 'wee_builder_pro_dynamic_tags', $tags );

		self::$cache = array();

		foreach ( is_array( $filtered ) ? $filtered : array() as $tag ) {
			if ( is_array( $tag ) && isset( $tag['slug'], $tag['resolve'] ) && is_string( $tag['slug'] ) && is_callable( $tag['resolve'] ) ) {
				self::$cache[ $tag['slug'] ] = $tag;
			}
		}

		return self::$cache;
	}

	/**
	 * Descriptors for the editor (no callables).
	 *
	 * @param mixed $existing Tags added by others on the Core filter.
	 * @return array<int,array<string,mixed>>
	 */
	public static function for_editor( mixed $existing = array() ): array {
		$out = is_array( $existing ) ? $existing : array();

		foreach ( self::all() as $tag ) {
			$out[] = array(
				'slug'    => $tag['slug'],
				'label'   => $tag['label'] ?? $tag['slug'],
				'group'   => $tag['group'] ?? '',
				'returns' => $tag['returns'] ?? 'text',
				'args'    => $tag['args'] ?? array(),
			);
		}

		return $out;
	}

	/**
	 * Resolve a tag. Returns a string, an image array (id, url, alt) or null.
	 *
	 * @param string               $slug Tag slug.
	 * @param array<string,string> $args Arguments.
	 */
	public static function resolve( string $slug, array $args ): mixed {
		$tags = self::all();

		if ( ! isset( $tags[ $slug ] ) ) {
			return null;
		}

		$value = call_user_func( $tags[ $slug ]['resolve'], $args, Scope::post() );

		if ( ( null === $value || '' === $value || array() === $value ) && isset( $args['fallback'] ) && '' !== $args['fallback'] ) {
			return (string) $args['fallback'];
		}

		if ( is_string( $value ) && '' !== $value && ( isset( $args['before'] ) || isset( $args['after'] ) ) ) {
			// Optional plain-text prefix/suffix around a non-empty value (e.g. "Explore " + title).
			$before = isset( $args['before'] ) ? (string) $args['before'] : '';
			$after  = isset( $args['after'] ) ? (string) $args['after'] : '';
			$value  = ! empty( $tags[ $slug ]['markup'] ) ? esc_html( $before ) . $value . esc_html( $after ) : $before . $value . $after;
		}

		return $value;
	}

	/**
	 * The built-in tags.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function builtin(): array {
		$post_group = __( 'Post', 'wee-builder-pro' );
		$fallback   = array( 'key' => 'fallback', 'label' => __( 'Fallback', 'wee-builder-pro' ), 'placeholder' => '' );
		$format     = array( 'key' => 'format', 'label' => __( 'Date format', 'wee-builder-pro' ), 'placeholder' => 'F j, Y' );

		return array(
			array(
				'slug'    => 'post_title',
				'label'   => __( 'Post title', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? get_the_title( $p ) : null,
			),
			array(
				'slug'    => 'post_title_split',
				'label'   => __( 'Post title (last capitalised part highlighted)', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'markup'  => true,
				'args'    => array(),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					if ( ! $p ) {
						return null;
					}

					$title = get_the_title( $p );

					// wee-patch-1450: Page Options > Loop Grid > Highlighted Words of this post.
					$options = get_post_meta( $p->ID, 'weelloow_page_options', true );
					$words   = is_array( $options ) ? trim( (string) ( $options['lg_hl'] ?? '' ) ) : '';

					if ( '' !== $words ) {
						$plain = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
						$at    = mb_strrpos( $plain, $words );

						if ( false !== $at ) {
							return esc_html( mb_substr( $plain, 0, $at ) ) . '<span class="wee-heading__hl">' . esc_html( $words ) . '</span>' . esc_html( mb_substr( $plain, $at + mb_strlen( $words ) ) );
						}
					}

					if ( 1 === preg_match( '/\A(.+?)([A-Z][a-z0-9]+)\z/u', $title, $m ) ) {
						return esc_html( $m[1] ) . '<span class="wee-heading__hl">' . esc_html( $m[2] ) . '</span>';
					}

					return esc_html( $title );
				},
			),
			array(
				'slug'    => 'title_initial',
				'label'   => __( 'Post title first letter', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? mb_strtoupper( mb_substr( wp_strip_all_tags( get_the_title( $p ) ), 0, 1 ) ) : null,
			),
			array(
				'slug'    => 'post_excerpt',
				'label'   => __( 'Post excerpt', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p && ! post_password_required( $p ) ? wp_strip_all_tags( get_the_excerpt( $p ) ) : null,
			),
			array(
				'slug'    => 'post_date',
				'label'   => __( 'Post date', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array( $format ),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? (string) get_the_date( $a['format'] ?? '', $p ) : null,
			),
			array(
				'slug'    => 'post_modified',
				'label'   => __( 'Last updated', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array( $format ),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? (string) get_the_modified_date( $a['format'] ?? '', $p ) : null,
			),
			array(
				'slug'    => 'post_url',
				'label'   => __( 'Post link', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'url',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? (string) get_permalink( $p ) : null,
			),
			array(
				'slug'    => 'post_terms',
				'label'   => __( 'Post terms', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array(
					array( 'key' => 'taxonomy', 'label' => __( 'Taxonomy', 'wee-builder-pro' ), 'placeholder' => 'category' ),
					array( 'key' => 'separator', 'label' => __( 'Separator', 'wee-builder-pro' ), 'placeholder' => ', ' ),
				),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$tax = isset( $a['taxonomy'] ) && '' !== $a['taxonomy'] ? sanitize_key( $a['taxonomy'] ) : 'category';

					if ( ! $p || ! is_object_in_taxonomy( $p->post_type, $tax ) ) {
						return null;
					}

					$terms = get_the_terms( $p, $tax );

					return is_array( $terms ) ? implode( $a['separator'] ?? ', ', wp_list_pluck( $terms, 'name' ) ) : null;
				},
			),
			array(
				'slug'    => 'post_terms_chips',
				'label'   => __( 'Post terms as chips (first taxonomy highlighted)', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'markup'  => true,
				'args'    => array(
					array( 'key' => 'taxonomy', 'label' => __( 'Taxonomies (comma separated)', 'wee-builder-pro' ), 'placeholder' => 'category,post_tag' ),
				),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					if ( ! $p ) {
						return null;
					}

					$out = '';

					foreach ( array_filter( array_map( 'sanitize_key', explode( ',', isset( $a['taxonomy'] ) ? $a['taxonomy'] : 'category' ) ) ) as $i => $tax ) {
						$terms = is_object_in_taxonomy( $p->post_type, $tax ) ? get_the_terms( $p, $tax ) : false;

						if ( is_array( $terms ) ) {
							// Keep the order the terms were created in (not alphabetical).
							usort( $terms, static fn( $x, $y ) => $x->term_id <=> $y->term_id );
						}

						foreach ( is_array( $terms ) ? $terms : array() as $t ) {
							$out .= '<span class="wee-chip' . ( 0 === $i ? ' wee-chip--hl' : '' ) . '">' . esc_html( $t->name ) . '</span>';
						}

						// Each taxonomy starts its own row of chips.
						if ( is_array( $terms ) && $terms ) {
							$out .= '<span class="wee-chip-break" aria-hidden="true"></span>';
						}
					}

					return '' !== $out ? $out : null;
				},
			),
			array(
				'slug'    => 'comments_count',
				'label'   => __( 'Comment count', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? (string) get_comments_number( $p ) : null,
			),
			array(
				'slug'    => 'featured_image',
				'label'   => __( 'Featured image', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'image',
				'args'    => array(),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?array {
					$id = $p ? (int) get_post_thumbnail_id( $p ) : 0;
					$src = $id > 0 ? wp_get_attachment_image_src( $id, 'full' ) : false;

					return is_array( $src ) ? array( 'id' => $id, 'url' => (string) $src[0], 'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) : null;
				},
			),
			array(
				'slug'    => 'custom_field',
				'label'   => __( 'Custom field', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array(
					array( 'key' => 'key', 'label' => __( 'Field key', 'wee-builder-pro' ), 'placeholder' => 'price' ),
					$fallback,
				),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$key = $a['key'] ?? '';

					if ( ! $p || '' === $key || ! self::meta_allowed( $key, $p ) ) {
						return null;
					}

					$value = get_post_meta( $p->ID, $key, true );

					return is_scalar( $value ) ? (string) $value : null;
				},
			),
			array(
				'slug'    => 'author_name',
				'label'   => __( 'Author name', 'wee-builder-pro' ),
				'group'   => __( 'Author', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? (string) get_the_author_meta( 'display_name', (int) $p->post_author ) : null,
			),
			array(
				'slug'    => 'author_url',
				'label'   => __( 'Author archive link', 'wee-builder-pro' ),
				'group'   => __( 'Author', 'wee-builder-pro' ),
				'returns' => 'url',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? get_author_posts_url( (int) $p->post_author ) : null,
			),
			array(
				'slug'    => 'author_bio',
				'label'   => __( 'Author bio', 'wee-builder-pro' ),
				'group'   => __( 'Author', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => $p ? (string) get_the_author_meta( 'description', (int) $p->post_author ) : null,
			),
			array(
				'slug'    => 'author_avatar',
				'label'   => __( 'Author avatar', 'wee-builder-pro' ),
				'group'   => __( 'Author', 'wee-builder-pro' ),
				'returns' => 'image',
				'args'    => array(),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?array {
					$url = $p ? get_avatar_url( (int) $p->post_author, array( 'size' => 256 ) ) : false;

					return is_string( $url ) && '' !== $url ? array( 'id' => 0, 'url' => $url, 'alt' => (string) get_the_author_meta( 'display_name', (int) $p->post_author ) ) : null;
				},
			),
			array(
				'slug'    => 'user_field',
				'label'   => __( 'Logged-in user field', 'wee-builder-pro' ),
				'group'   => __( 'User', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array(
					array( 'key' => 'field', 'label' => __( 'Field', 'wee-builder-pro' ), 'placeholder' => 'display_name' ),
					$fallback,
				),
				'resolve' => static function ( array $a ): ?string {
					$field = $a['field'] ?? 'display_name';

					if ( ! is_user_logged_in() || ! in_array( $field, self::USER_FIELDS, true ) ) {
						return null;
					}

					return (string) get_the_author_meta( $field, get_current_user_id() );
				},
			),
			array(
				'slug'    => 'site_title',
				'label'   => __( 'Site title', 'wee-builder-pro' ),
				'group'   => __( 'Site', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn(): string => get_bloginfo( 'name' ),
			),
			array(
				'slug'    => 'site_tagline',
				'label'   => __( 'Site tagline', 'wee-builder-pro' ),
				'group'   => __( 'Site', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn(): string => get_bloginfo( 'description' ),
			),
			array(
				'slug'    => 'site_url',
				'label'   => __( 'Home link', 'wee-builder-pro' ),
				'group'   => __( 'Site', 'wee-builder-pro' ),
				'returns' => 'url',
				'args'    => array(),
				'resolve' => static fn(): string => home_url( '/' ),
			),
			array(
				'slug'    => 'loop_number',
				'label'   => __( 'Loop item number', 'wee-builder-pro' ),
				'group'   => $post_group,
				'returns' => 'text',
				'args'    => array( array( 'key' => 'pad', 'label' => __( 'Digits', 'wee-builder-pro' ), 'placeholder' => '2' ) ),
				'resolve' => static function ( array $a ): ?string {
					$n = Scope::index();

					if ( $n < 1 ) {
						return null;
					}

					$pad = isset( $a['pad'] ) && is_numeric( $a['pad'] ) ? max( 1, min( 4, (int) $a['pad'] ) ) : 2;

					return str_pad( (string) $n, $pad, '0', STR_PAD_LEFT );
				},
			),
			array(
				'slug'    => 'current_year',
				'label'   => __( 'Current year', 'wee-builder-pro' ),
				'group'   => __( 'Site', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn(): string => wp_date( 'Y' ),
			),
			array(
				'slug'    => 'search_query',
				'label'   => __( 'Search query', 'wee-builder-pro' ),
				'group'   => __( 'Site', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array(),
				'resolve' => static fn(): string => get_search_query(),
			),
		);
	}

	/**
	 * Whether a post meta key may be printed.
	 *
	 * Protected keys (leading underscore) stay private unless the
	 * `wee_builder_pro_allow_meta` filter says otherwise; so does the meta of
	 * a post the visitor may not read.
	 *
	 * @param string  $key  Meta key.
	 * @param WP_Post $post Post.
	 */
	public static function meta_allowed( string $key, WP_Post $post ): bool {
		$allowed = ! is_protected_meta( $key, 'post' );

		/**
		 * Filters whether a custom field may be shown by a dynamic tag.
		 *
		 * @param bool    $allowed Default: public keys only.
		 * @param string  $key     Meta key.
		 * @param WP_Post $post    Post.
		 */
		$allowed = (bool) apply_filters( 'wee_builder_pro_allow_meta', $allowed, $key, $post );

		if ( ! $allowed ) {
			return false;
		}

		if ( post_password_required( $post ) ) {
			return false;
		}

		return 'publish' === $post->post_status || current_user_can( 'read_post', $post->ID );
	}
}

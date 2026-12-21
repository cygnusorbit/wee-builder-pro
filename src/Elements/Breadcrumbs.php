<?php
/**
 * Breadcrumbs: Home > section > current page, as an ordered list.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class Breadcrumbs extends ThemeElement {

	public function type(): string {
		return 'breadcrumbs';
	}

	public function label(): string {
		return __( 'Breadcrumbs', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'separator',
				'label'   => __( 'Separator', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '›',
			),
			array(
				'key'     => 'home',
				'label'   => __( 'Home label', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => __( 'Home', 'wee-builder-pro' ),
			),
			array(
				'key'     => 'current',
				'label'   => __( 'Show the current page', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
		);
	}

	/**
	 * The trail: list of [ label, url ] (url '' for the current page).
	 *
	 * @param string $home Home label.
	 * @return array<int,array{0:string,1:string}>
	 */
	public static function trail( string $home ): array {
		$trail = array( array( $home, home_url( '/' ) ) );

		if ( is_front_page() ) {
			return array( array( $home, '' ) );
		}

		if ( is_404() ) {
			$trail[] = array( __( 'Page not found', 'wee-builder-pro' ), '' );
		} elseif ( is_search() ) {
			/* translators: %s: search query */
			$trail[] = array( sprintf( __( 'Search results for: %s', 'wee-builder-pro' ), get_search_query() ), '' );
		} elseif ( is_singular() ) {
			$post = get_queried_object();

			if ( $post instanceof \WP_Post ) {
				if ( 'post' === $post->post_type ) {
					$cats = get_the_category( $post->ID );

					if ( array() !== $cats ) {
						$chain = array_reverse( get_ancestors( (int) $cats[0]->term_id, 'category', 'taxonomy' ) );

						foreach ( $chain as $term_id ) {
							$term = get_term( (int) $term_id, 'category' );
							if ( $term instanceof \WP_Term ) {
								$trail[] = array( $term->name, (string) get_term_link( $term ) );
							}
						}

						$trail[] = array( $cats[0]->name, (string) get_term_link( $cats[0] ) );
					}
				} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
					foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
						$trail[] = array( get_the_title( (int) $ancestor_id ), (string) get_permalink( (int) $ancestor_id ) );
					}
				} else {
					$type = get_post_type_object( $post->post_type );
					$link = get_post_type_archive_link( $post->post_type );

					if ( $type && $link ) {
						$trail[] = array( (string) $type->labels->name, $link );
					}
				}

				$trail[] = array( get_the_title( $post ), '' );
			}
		} elseif ( is_archive() || is_home() ) {
			$trail[] = array( wp_strip_all_tags( ArchiveTitle::title( false ) ), '' );
		}

		return $trail;
	}

	public function render( array $node, string $children_html ): string {
		$home = $this->string( $node, 'home' );
		$home = '' === $home ? __( 'Home', 'wee-builder-pro' ) : $home;

		if ( Scope::is_preview() ) {
			$trail = array( array( $home, '#' ), array( __( 'Section', 'wee-builder-pro' ), '#' ), array( __( 'Current page', 'wee-builder-pro' ), '' ) );
		} else {
			$trail = self::trail( $home );
		}

		if ( true !== $this->content( $node, 'current' ) ) {
			array_pop( $trail );
		}

		if ( array() === $trail ) {
			return '';
		}

		$separator = $this->string( $node, 'separator' );
		$items     = array();
		$last      = count( $trail ) - 1;

		foreach ( $trail as $i => $crumb ) {
			$label = esc_html( $crumb[0] );
			$inner = '' !== $crumb[1] ? '<a href="' . esc_url( $crumb[1] ) . '">' . $label . '</a>' : '<span aria-current="page">' . $label . '</span>';
			$items[] = '<li class="wee-breadcrumbs__item">' . $inner . ( $i < $last ? '<span class="wee-breadcrumbs__sep" aria-hidden="true">' . esc_html( $separator ) . '</span>' : '' ) . '</li>';
		}

		return self::base_css() . '<nav class="wee-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'wee-builder-pro' ) . '"><ol class="wee-breadcrumbs__list">' . implode( '', $items ) . '</ol></nav>';
	}
}

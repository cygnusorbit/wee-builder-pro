<?php
/**
 * Archive Title: "Category: News", "Search results for: x", "Page not found".
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class ArchiveTitle extends ThemeElement {

	public function type(): string {
		return 'archive-title';
	}

	public function label(): string {
		return __( 'Archive Title', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'tag',
				'label'   => __( 'HTML tag', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => self::tag_options(),
				'default' => 'h1',
			),
			array(
				'key'     => 'prefix',
				'label'   => __( 'Show the prefix (Category:, Tag:)', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
		);
	}

	/**
	 * The title text for the main query.
	 *
	 * @param bool $prefix Keep the "Category:" style prefix.
	 */
	public static function title( bool $prefix ): string {
		if ( is_404() ) {
			return __( 'Page not found', 'wee-builder-pro' );
		}

		if ( is_search() ) {
			/* translators: %s: search query */
			return sprintf( __( 'Search results for: %s', 'wee-builder-pro' ), get_search_query() );
		}

		if ( is_home() && ! is_front_page() ) {
			return (string) single_post_title( '', false );
		}

		if ( is_home() ) {
			return __( 'Latest posts', 'wee-builder-pro' );
		}

		if ( ! $prefix ) {
			add_filter( 'get_the_archive_title_prefix', '__return_empty_string', 99 );
		}

		$title = wp_strip_all_tags( (string) get_the_archive_title() );

		if ( ! $prefix ) {
			remove_filter( 'get_the_archive_title_prefix', '__return_empty_string', 99 );
		}

		return $title;
	}

	public function render( array $node, string $children_html ): string {
		if ( Scope::is_preview() ) {
			$title = __( 'Archive title', 'wee-builder-pro' );
		} else {
			$title = self::title( true === $this->content( $node, 'prefix' ) );
		}

		$tag = self::tag( $this->string( $node, 'tag' ) );

		return '' === $title ? '' : '<' . $tag . ' class="wee-archive-title">' . esc_html( $title ) . '</' . $tag . '>';
	}
}

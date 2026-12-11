<?php
/**
 * Result Count: "Showing 1 to 12 of 40 results" for the main query.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class ResultCount extends WooElement {

	public function type(): string {
		return 'result-count';
	}

	public function label(): string {
		return __( 'Result Count', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array();
	}

	/**
	 * The sentence for a result set.
	 *
	 * @param int $total    All results.
	 * @param int $per_page Results per page.
	 * @param int $current  Current page.
	 */
	public static function sentence( int $total, int $per_page, int $current ): string {
		if ( $total <= 0 ) {
			return '';
		}

		if ( 1 === $total ) {
			return __( 'Showing the single result', 'wee-builder-pro' );
		}

		$per_page = $per_page > 0 ? $per_page : $total;
		$first    = ( $per_page * max( 1, $current ) ) - $per_page + 1;
		$last     = min( $total, $per_page * max( 1, $current ) );

		if ( $total <= $per_page || -1 === $per_page ) {
			/* translators: %d: total results. */
			return sprintf( _n( 'Showing all %d result', 'Showing all %d results', $total, 'wee-builder-pro' ), $total );
		}

		/* translators: 1: first result, 2: last result, 3: total results. */
		return sprintf( __( 'Showing %1$d to %2$d of %3$d results', 'wee-builder-pro' ), $first, $last, $total );
	}

	public function render( array $node, string $children_html ): string {
		self::style();

		if ( \WeeBuilderPro\Elements\Scope::is_preview() ) {
			return '<p class="wee-result-count">' . esc_html( self::sentence( 12, 12, 1 ) ) . '</p>';
		}

		global $wp_query;

		if ( ! $wp_query instanceof \WP_Query || ! ( is_post_type_archive( 'product' ) || is_tax( get_object_taxonomies( 'product' ) ) || is_search() ) ) {
			return '';
		}

		$text = self::sentence( (int) $wp_query->found_posts, (int) $wp_query->get( 'posts_per_page' ), max( 1, (int) $wp_query->get( 'paged' ) ) );

		return '' === $text ? '' : '<p class="wee-result-count" role="status">' . esc_html( $text ) . '</p>';
	}

	public function placeholder( array $node ): string {
		return self::sentence( 12, 12, 1 );
	}
}

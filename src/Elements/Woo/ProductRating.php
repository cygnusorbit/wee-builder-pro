<?php
/**
 * Product Rating: the star rating and the review count.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class ProductRating extends WooElement {

	public function type(): string {
		return 'product-rating';
	}

	public function label(): string {
		return __( 'Product Rating', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'align' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'count',
				'label'   => __( 'Show the review count', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'empty',
				'label'   => __( 'Show empty stars when there are no reviews', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
		);
	}

	public function render( array $node, string $children_html ): string {
		$product = self::product();

		if ( null === $product || ! wc_review_ratings_enabled() ) {
			return '';
		}

		self::style();

		$rating = (float) $product->get_average_rating();
		$count  = (int) $product->get_review_count();

		if ( $rating <= 0 && true !== $this->content( $node, 'empty' ) ) {
			return '';
		}

		$html = '<div class="wee-product-rating">' . wp_kses_post( wc_get_rating_html( $rating, $count ) );

		if ( true === $this->content( $node, 'count' ) ) {
			/* translators: %d: number of reviews. */
			$html .= '<span class="wee-product-rating__count">(' . esc_html( sprintf( _n( '%d review', '%d reviews', $count, 'wee-builder-pro' ), $count ) ) . ')</span>';
		}

		return $html . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Product Rating', 'wee-builder-pro' );
	}
}

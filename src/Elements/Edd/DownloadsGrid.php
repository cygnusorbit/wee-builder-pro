<?php
/**
 * Downloads Grid: cards with image, title, price and the buy button.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Edd;

use WeeBuilderPro\Elements\Scope;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class DownloadsGrid extends EddElement {

	public function type(): string {
		return 'edd-downloads';
	}

	public function label(): string {
		return __( 'Downloads Grid', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			array(
				self::number_field( 8 ),
				array(
					'key'     => 'orderby',
					'label'   => __( 'Order by', 'wee-builder-pro' ),
					'type'    => 'select',
					'options' => array(
						'date'  => __( 'Newest', 'wee-builder-pro' ),
						'title' => __( 'Title', 'wee-builder-pro' ),
						'rand'  => __( 'Random', 'wee-builder-pro' ),
					),
					'default' => 'date',
				),
				array( 'key' => 'category', 'label' => __( 'Category slug (empty: all)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
				array( 'key' => 'buy', 'label' => __( 'Show the buy button', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			),
			self::grid_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$n       = $this->content( $node, 'number' );
		$n       = is_numeric( $n ) ? max( 1, min( 24, (int) $n ) ) : 8;
		$orderby = $this->string( $node, 'orderby' );
		$args    = array(
			'post_type'      => 'download',
			'post_status'    => 'publish',
			'posts_per_page' => $n,
			'orderby'        => in_array( $orderby, array( 'date', 'title', 'rand' ), true ) ? $orderby : 'date',
			'order'          => 'title' === $orderby ? 'ASC' : 'DESC',
			'no_found_rows'  => true,
		);
		$cat     = sanitize_title( $this->string( $node, 'category' ) );

		if ( '' !== $cat ) {
			$args['tax_query'] = array( array( 'taxonomy' => 'download_category', 'field' => 'slug', 'terms' => array( $cat ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}

		$query = new WP_Query( $args );

		if ( array() === $query->posts ) {
			return self::note( __( 'No downloads yet.', 'wee-builder-pro' ) );
		}

		$cards = array();
		$buy   = true === $this->content( $node, 'buy' ) && ! Scope::is_preview();

		foreach ( $query->posts as $post ) {
			$link  = esc_url( (string) get_permalink( $post ) );
			$thumb = has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'medium' ) : '';

			$cards[] = '<article class="wee-edd-card"><a class="wee-edd-card__link" href="' . $link . '">' . $thumb
				. '<h3 class="wee-edd-card__title">' . esc_html( get_the_title( $post ) ) . '</h3></a>'
				. '<div class="wee-edd-price">' . esc_html( self::price_text( (int) $post->ID ) ) . '</div>'
				. ( $buy ? '<div class="wee-edd-buy">' . (string) edd_get_purchase_link( array( 'download_id' => (int) $post->ID, 'price' => false ) ) . '</div>' : '' )
				. '</article>';
		}

		return $this->grid_html( $node, $cards, 'wee-edd-grid' );
	}

	public function placeholder( array $node ): string {
		return __( 'Downloads Grid', 'wee-builder-pro' );
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'gap' );
	}
}

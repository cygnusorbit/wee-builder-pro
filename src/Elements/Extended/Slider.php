<?php
/**
 * Slider: slides with an image and a caption, scroll-snap based, with
 * arrows, dots, keyboard support and optional autoplay (off when the visitor
 * prefers reduced motion).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Extended;

use WeeBuilder\Support\RichText;
use WeeBuilderPro\Elements\ThemeElement;
use WeeBuilderPro\Extended\Assets;

defined( 'ABSPATH' ) || exit;

final class Slider extends ThemeElement {

	public const MAX_SLIDES = 12;

	public function type(): string {
		return 'slider';
	}

	public function label(): string {
		return __( 'Slider', 'wee-builder-pro' );
	}

	public function category(): string {
		return 'extended';
	}

	public function style_groups(): array {
		return array( 'spacing', 'color', 'border' );
	}

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Slides', 'wee-builder-pro' ) => array(
					'slides' => array( 1, '' ),
				),
				__( 'Playback', 'wee-builder-pro' ) => array(
					'autoplay' => array( 1, '' ),
					'interval' => array( 1, __( 'Seconds', 'wee-builder-pro' ) ),
					'arrows' => array( 2, __( 'Arrows', 'wee-builder-pro' ) ),
					'dots' => array( 2, __( 'Dots', 'wee-builder-pro' ) ),
				),
			),
			array(
				'interval' => __( 'Seconds per slide.', 'wee-builder-pro' ),
			),
			array(),
		);
	}

	protected function raw_schema(): array {
		return array(
			array(
				'key'         => 'slides',
				'label'       => __( 'Slides', 'wee-builder-pro' ),
				'type'        => 'repeater',
				'min'         => 1,
				'max'         => self::MAX_SLIDES,
				'title_key'   => 'title',
				'item_schema' => array(
					array( 'key' => 'title', 'label' => __( 'Title', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'Slide', 'wee-builder-pro' ) ),
					array( 'key' => 'image', 'label' => __( 'Image', 'wee-builder-pro' ), 'type' => 'image', 'default' => array( 'id' => 0, 'url' => '', 'alt' => '' ) ),
					array( 'key' => 'caption', 'label' => __( 'Caption', 'wee-builder-pro' ), 'type' => 'richtext', 'default' => '' ),
				),
				'default'     => array(
					array( 'title' => __( 'Slide 1', 'wee-builder-pro' ), 'image' => array( 'id' => 0, 'url' => '', 'alt' => '' ), 'caption' => __( 'First slide', 'wee-builder-pro' ) ),
					array( 'title' => __( 'Slide 2', 'wee-builder-pro' ), 'image' => array( 'id' => 0, 'url' => '', 'alt' => '' ), 'caption' => __( 'Second slide', 'wee-builder-pro' ) ),
				),
			),
			array( 'key' => 'autoplay', 'label' => __( 'Autoplay', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => false ),
			array( 'key' => 'interval', 'label' => __( 'Seconds per slide', 'wee-builder-pro' ), 'type' => 'number', 'min' => 2, 'max' => 20, 'step' => 1, 'default' => 5 ),
			array( 'key' => 'arrows', 'label' => __( 'Show arrows', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'dots', 'label' => __( 'Show dots', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$slides = array();

		foreach ( (array) $this->content( $node, 'slides' ) as $slide ) {
			if ( is_array( $slide ) && count( $slides ) < self::MAX_SLIDES ) {
				$slides[] = $slide;
			}
		}

		if ( array() === $slides ) {
			return '';
		}

		Assets::use();

		$total    = count( $slides );
		$interval = $this->content( $node, 'interval' );
		$ms       = true === $this->content( $node, 'autoplay' ) ? 1000 * ( is_numeric( $interval ) ? max( 2, min( 20, (int) $interval ) ) : 5 ) : 0;
		$html     = '';

		foreach ( $slides as $i => $slide ) {
			$image = isset( $slide['image'] ) && is_array( $slide['image'] ) ? $slide['image'] : array();
			$url   = isset( $image['url'] ) && is_string( $image['url'] ) ? $image['url'] : '';
			$alt   = isset( $image['alt'] ) && is_string( $image['alt'] ) ? $image['alt'] : '';
			$cap   = isset( $slide['caption'] ) && is_string( $slide['caption'] ) ? RichText::kses( $slide['caption'] ) : '';

			/* translators: 1: slide number, 2: total slides. */
			$label = sprintf( __( 'Slide %1$d of %2$d', 'wee-builder-pro' ), $i + 1, $total );

			$html .= '<div class="wee-slider__slide" role="group" aria-roledescription="slide" aria-label="' . esc_attr( $label ) . '">'
				. ( '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="' . ( 0 === $i ? 'eager' : 'lazy' ) . '">' : '' )
				. ( '' !== $cap ? '<div class="wee-slider__caption">' . $cap . '</div>' : '' ) . '</div>';
		}

		$arrows = true === $this->content( $node, 'arrows' ) && $total > 1
			? '<button type="button" class="wee-slider__arrow wee-slider__arrow--prev" data-dir="-1" aria-label="' . esc_attr__( 'Previous slide', 'wee-builder-pro' ) . '">&#8249;</button><button type="button" class="wee-slider__arrow wee-slider__arrow--next" data-dir="1" aria-label="' . esc_attr__( 'Next slide', 'wee-builder-pro' ) . '">&#8250;</button>'
			: '';

		return '<section class="wee-slider" data-wee-slider data-autoplay="' . $ms . '" data-dots="' . ( true === $this->content( $node, 'dots' ) && $total > 1 ? '1' : '0' ) . '" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Slider', 'wee-builder-pro' ) . '">'
			. '<div class="wee-slider__track" tabindex="0">' . $html . '</div>' . $arrows . '</section>';
	}

	public function placeholder( array $node ): string {
		return __( 'Slider', 'wee-builder-pro' );
	}
}

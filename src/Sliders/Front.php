<?php
/**
 * Shows a slider on the site: [wee_slider name="slug"].
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Sliders;

defined( 'ABSPATH' ) || exit;

final class Front {

	public const TAG = 'wee_slider';

	public static function hooks(): void {
		add_shortcode( self::TAG, array( self::class, 'render' ) );
	}

	/** The text a user pastes into a page. */
	public static function code( string $slug ): string {
		return '[' . self::TAG . ' name="' . $slug . '"]';
	}

	public static function render( mixed $atts ): string {
		$atts = shortcode_atts( array( 'name' => '' ), (array) $atts, self::TAG );
		$term = get_term_by( 'slug', sanitize_title( (string) $atts['name'] ), Sliders::TAX );
		if ( ! $term instanceof \WP_Term ) {
			return self::hint( __( 'Slider not found.', 'wee-builder-pro' ) );
		}
		$set    = Sliders::settings( (int) $term->term_id );
		$slides = get_posts(
			array(
				'post_type'      => Sliders::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => $set['orderby'],
				'order'          => $set['order'],
				'tax_query'      => array( array( 'taxonomy' => Sliders::TAX, 'terms' => (int) $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( ! $slides ) {
			return self::hint( __( 'This slider has no published slides yet.', 'wee-builder-pro' ) );
		}
		self::assets();

		$full  = ! empty( $set['full_screen'] );
		$style = array(
			'--w'       => $full ? '100%' : self::length( $set['size'][0], '100%' ),
			'--h'       => $full ? '100vh' : self::length( $set['size'][1], '400px' ),
			'--content' => self::length( $set['content_width'], '1100px' ),
			'--arrow'   => self::length( $set['arrow_size'], '25px' ),
			'--box-w'   => self::length( $set['box_size'][0], '63px' ),
			'--box-h'   => self::length( $set['box_size'][1], '63px' ),
			'--dot'     => sanitize_hex_color( (string) $set['indicator_color'] ) ?: '#fff',
			'--time'    => max( 0, (int) $set['animation_speed'] ) . 'ms',
			'--sens'    => (string) min( 1, max( 0, (float) $set['typo_sensitivity'] ) ),
			'--floor'   => (string) max( 0, (float) $set['min_font_factor'] ),
		);
		$many = count( $slides ) > 1;
		$out  = '<div class="wee-slider is-' . esc_attr( $set['animation'] ) . ( $full ? ' is-full' : '' ) . '" style="' . esc_attr( self::css( $style ) ) . '" data-speed="' . (int) $set['speed'] . '" data-loop="' . (int) $set['loop'] . '" data-autoplay="' . (int) $set['autoplay'] . '" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( $term->name ) . '">';
		$out .= '<div class="wee-slider__track">';
		foreach ( $slides as $i => $post ) {
			$out .= self::slide( $post, 0 === $i );
		}
		$out .= '</div>';
		if ( $many && ! empty( $set['nav_arrows'] ) ) {
			$out .= '<button type="button" class="wee-slider__arrow is-prev" aria-label="' . esc_attr__( 'Previous slide', 'wee-builder-pro' ) . '"></button><button type="button" class="wee-slider__arrow is-next" aria-label="' . esc_attr__( 'Next slide', 'wee-builder-pro' ) . '"></button>';
		}
		if ( $many && 'pagination' === $set['indicator'] ) {
			$out .= '<div class="wee-slider__dots">';
			foreach ( array_keys( $slides ) as $i ) {
				/* translators: %d: slide number. */
				$out .= '<button type="button" aria-label="' . esc_attr( sprintf( __( 'Slide %d', 'wee-builder-pro' ), $i + 1 ) ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '></button>';
			}
			$out .= '</div>';
		}
		if ( 'scroll' === $set['indicator'] ) {
			$out .= '<button type="button" class="wee-slider__down" aria-label="' . esc_attr__( 'Scroll down', 'wee-builder-pro' ) . '"></button>';
		}
		return $out . '</div>';
	}

	private static function slide( \WP_Post $post, bool $first ): string {
		$saved = (array) get_post_meta( $post->ID, Sliders::SLIDE, true );
		$s     = array();
		foreach ( Schema::slide() as $key => $field ) {
			$s[ $key ] = $saved[ $key ] ?? $field[3];
		}
		$align = $s['content_alignment'];
		$out   = '<div class="wee-slider__slide is-' . esc_attr( $align ) . ( $first ? ' is-active' : '' ) . '"' . ( $first ? '' : ' inert' ) . '>';
		$out  .= self::background( $post, $s );
		$out  .= '<div class="wee-slider__content">' . self::text( $s, 'heading', $align, 60 ) . self::text( $s, 'caption', $align, 24 ) . '</div>';
		if ( 'full' === $s['link_type'] && '' !== $s['slide_link'] ) {
			$target = 'yes' === $s['slide_target'] ? ' target="_blank" rel="noopener"' : '';
			$out   .= '<a class="wee-slider__link" href="' . esc_url( $s['slide_link'] ) . '"' . $target . ' aria-label="' . esc_attr( get_the_title( $post ) ) . '"></a>';
		}
		return $out . '</div>';
	}

	private static function background( \WP_Post $post, array $s ): string {
		$type  = $s['type'];
		$image = (string) get_the_post_thumbnail_url( $post, 'full' );
		if ( 'image' === $type ) {
			return '' !== $image ? '<div class="wee-slider__bg" style="' . esc_attr( 'background-image:url("' . esc_url_raw( $image ) . '")' ) . '"></div>' : '<div class="wee-slider__bg"></div>';
		}
		$auto = 'yes' === $s['autoplay_video'];
		$mute = 'yes' === $s['mute_video'];
		$loop = 'yes' === $s['loop_video'];
		$bare = 'yes' === $s['hide_video_controls'];
		$fit  = 'contain' === $s['video_display'] ? 'contain' : 'cover';
		$out  = '<div class="wee-slider__bg is-' . $fit . '" style="' . esc_attr( '--ratio:' . self::ratio( (string) $s['aspect_ratio'] ) ) . '">';
		if ( 'self-hosted-video' === $type ) {
			$poster = '' !== $s['preview_image'] ? $s['preview_image'] : $image;
			$out   .= '<video playsinline preload="metadata" poster="' . esc_url( $poster ) . '"' . ( $auto ? ' data-autoplay' : '' ) . ( $mute ? ' muted' : '' ) . ( $loop ? ' loop' : '' ) . ( $bare ? '' : ' controls' ) . '>';
			foreach ( array( 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg' ) as $key => $mime ) {
				if ( '' !== $s[ $key ] ) {
					$out .= '<source src="' . esc_url( $s[ $key ] ) . '" type="' . $mime . '">';
				}
			}
			$out .= '</video>';
		} else {
			$youtube = 'youtube' === $type;
			$id      = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $s[ $youtube ? 'youtube_id' : 'vimeo_id' ] );
			if ( '' !== $id ) {
				$query = $youtube
					? array( 'autoplay' => (int) $auto, 'mute' => (int) $mute, 'loop' => (int) $loop, 'playlist' => $id, 'controls' => (int) ! $bare, 'playsinline' => 1, 'rel' => 0 )
					: array( 'autoplay' => (int) $auto, 'muted' => (int) $mute, 'loop' => (int) $loop, 'controls' => (int) ! $bare );
				$src   = add_query_arg( $query, ( $youtube ? 'https://www.youtube-nocookie.com/embed/' : 'https://player.vimeo.com/video/' ) . $id );
				$out  .= '<iframe data-src="' . esc_url( $src ) . '" title="' . esc_attr( get_the_title( $post ) ) . '" allow="autoplay; fullscreen"></iframe>';
			}
		}
		$overlay = sanitize_hex_color( (string) $s['video_bg_color'] );
		return $out . ( $overlay ? '<span class="wee-slider__overlay" style="background:' . esc_attr( $overlay ) . '"></span>' : '' ) . '</div>';
	}

	/** Heading or caption, with its size, colours and separator. */
	private static function text( array $s, string $part, string $align, int $default ): string {
		if ( '' === trim( (string) $s[ $part ] ) ) {
			return '';
		}
		$level = (string) $s[ $part . '_size' ];
		$tag   = ctype_digit( $level ) ? 'h' . $level : 'div';
		$style = array(
			'--size' => (string) ( (float) $s[ $part . '_font_size' ] ?: $default ),
			'color'  => sanitize_hex_color( (string) $s[ $part . '_color' ] ) ?: '#fff',
		);
		$class = 'wee-slider__' . $part;
		if ( 'yes' === $s[ $part . '_bg' ] ) {
			$class        .= ' has-bg';
			$style['--bg'] = sanitize_hex_color( (string) $s[ $part . '_bg_color' ] ) ?: '#000';
		}
		if ( 'center' === $align && 'none' !== $s[ $part . '_separator' ] ) {
			$class .= ' has-sep sep-' . sanitize_html_class( (string) $s[ $part . '_separator' ] );
		}
		return '<' . $tag . ' class="' . esc_attr( $class ) . '" style="' . esc_attr( self::css( $style ) ) . '"><span>' . wp_kses_post( $s[ $part ] ) . '</span></' . $tag . '>';
	}

	private static function css( array $style ): string {
		$out = '';
		foreach ( $style as $key => $value ) {
			$out .= $key . ':' . $value . ';';
		}
		return $out;
	}

	private static function length( mixed $value, string $fallback ): string {
		$value = trim( (string) $value );
		if ( ! preg_match( '/^\d+(\.\d+)?(px|%|vh|vw|em|rem)?$/', $value ) ) {
			return $fallback;
		}
		return is_numeric( $value ) ? $value . 'px' : $value;
	}

	private static function ratio( string $value ): string {
		return preg_match( '/^(\d+)\s*:\s*(\d+)$/', $value, $m ) && $m[1] > 0 && $m[2] > 0 ? $m[1] . '/' . $m[2] : '16/9';
	}

	/** Editors see why nothing shows; visitors see nothing. */
	private static function hint( string $message ): string {
		return current_user_can( Sliders::CAP ) ? '<p class="wee-slider-empty">' . esc_html( $message ) . '</p>' : '';
	}

	private static function assets(): void {
		foreach ( array( 'slider-front.css', 'slider-front.js' ) as $file ) {
			$url = plugins_url( 'assets/' . $file, WEE_BUILDER_PRO_FILE );
			$ver = WEE_BUILDER_PRO_VERSION . '.' . (int) filemtime( plugin_dir_path( WEE_BUILDER_PRO_FILE ) . 'assets/' . $file );
			if ( str_ends_with( $file, '.css' ) ) {
				wp_enqueue_style( 'wee-slider-front', $url, array(), $ver );
			} else {
				wp_enqueue_script( 'wee-slider-front', $url, array(), $ver, true );
			}
		}
	}
}

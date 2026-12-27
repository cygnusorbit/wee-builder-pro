<?php
/**
 * Off Canvas on the site: which items a page needs, their markup and styles.
 * An item is printed when its conditions match the page, or when the page
 * links to it (#wee-oc__ID, #wee-open-oc__ID, #wee-close-oc__ID).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\OffCanvas;

use WeeBuilder\Document;
use WeeBuilder\Frontend;
use WeeBuilder\Style\Compiler;
use WeeBuilderPro\Admin\OffCanvasList;
use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;

defined( 'ABSPATH' ) || exit;

final class Front {

	private const LINK = '/#wee-(?:open-|close-)?oc__(\d+)/';

	/** @var int Output buffer level opened for link detection, 0 when none. */
	private static $level = 0;

	/** @var array<int,true> */
	private static $linked = array();

	public static function hooks(): void {
		if ( false !== has_action( 'wp_footer', array( self::class, 'output' ) ) ) {
			return;
		}
		add_action( 'wp_body_open', array( self::class, 'start' ), 0 );
		add_action( 'wp_footer', array( self::class, 'stop' ), 0 );
		add_action( 'wp_footer', array( self::class, 'output' ), 5 );
	}

	private static function skip(): bool {
		return is_admin() || is_feed() || is_embed()
			|| ( class_exists( '\\WeeBuilder\\Canvas\\PagePreview' ) && method_exists( '\\WeeBuilder\\Canvas\\PagePreview', 'target' ) && \WeeBuilder\Canvas\PagePreview::target() > 0 );
	}

	public static function start(): void {
		if ( ! self::skip() && 0 === self::$level && self::has_items() && ob_start() ) { // wee-patch-1428
			self::$level = ob_get_level();
		}
	}

	/** Is any Off Canvas item published? Without one there is no link to look for. */
	private static function has_items(): bool {
		return array() !== get_posts(
			array(
				'post_type'   => OffCanvasList::CPT,
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
	}

	/** Read what the page printed, to find the links, and pass it on unchanged. */
	public static function stop(): void {
		if ( self::$level > 0 && ob_get_level() === self::$level ) {
			self::note( (string) ob_get_contents() );
			ob_end_flush();
		}
		self::$level = 0;
	}

	private static function note( string $html ): void {
		if ( preg_match_all( self::LINK, $html, $m ) ) {
			foreach ( $m[1] as $id ) {
				self::$linked[ (int) $id ] = true;
			}
		}
	}

	public static function output(): void {
		if ( self::skip() ) {
			return;
		}
		$items = get_posts(
			array(
				'post_type'   => OffCanvasList::CPT,
				'post_status' => 'publish',
				'numberposts' => 100,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		if ( array() === $items ) {
			return;
		}
		$done  = array();
		$print = '';
		$ctx   = null;
		// Repeats while printed content links to further items.
		do {
			$added = false;
			foreach ( $items as $item ) {
				$id = (int) $item->ID;
				if ( isset( $done[ $id ] ) ) {
					continue;
				}
				$v    = Settings::values( $id );
				$want = isset( self::$linked[ $id ] );
				if ( ! $want && 'yes' === $v['conditions_enabled'] ) {
					$ctx  = $ctx ?? Context::current();
					$want = Evaluator::matches( $v['conditions'], $ctx );
				}
				if ( ! $want || ! self::allowed( $v ) ) {
					continue;
				}
				$html = self::markup( $item, $v );
				self::note( $html );
				$print      .= $html;
				$done[ $id ] = true;
				$added       = true;
			}
		} while ( $added );

		if ( '' === $print ) {
			return;
		}
		$ver = static fn( string $file ): string => WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( WEE_BUILDER_PRO_PATH . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_enqueue_style( 'wee-oc-front', plugins_url( 'assets/oc-front.css', WEE_BUILDER_PRO_FILE ), array(), $ver( 'assets/oc-front.css' ) );
		wp_enqueue_script( 'wee-oc-front', plugins_url( 'assets/oc-front.js', WEE_BUILDER_PRO_FILE ), array(), $ver( 'assets/oc-front.js' ), true );
		echo $print; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in markup().
	}

	/** Rules the server can decide: dates and users. */
	private static function allowed( array $v ): bool {
		$now = current_datetime()->getTimestamp();
		foreach ( array( 'publish_date_after' => 1, 'publish_date_until' => -1 ) as $key => $sign ) {
			$date = '' !== $v[ $key ] ? date_create_immutable( $v[ $key ], wp_timezone() ) : false;
			if ( $date && $sign * ( $now - $date->getTimestamp() ) < 0 ) {
				return false;
			}
		}
		if ( 'logged-out' === $v['users'] ) {
			return ! is_user_logged_in();
		}
		if ( 'logged-in' === $v['users'] ) {
			if ( ! is_user_logged_in() ) {
				return false;
			}
			$roles = (array) $v['users_roles'];
			return array() === $roles || array() !== array_intersect( $roles, (array) wp_get_current_user()->roles );
		}
		return true;
	}

	private static function sides( array $value, string $prefix, array $names, array &$vars ): void {
		foreach ( $names as $side => $name ) {
			if ( isset( $value[ $side ] ) && '' !== $value[ $side ] ) {
				$vars[ sprintf( $prefix, $name ) ] = self::length( $value[ $side ] );
			}
		}
	}

	/** A bare number means pixels. */
	private static function length( string $value ): string {
		return is_numeric( $value ) && 0.0 !== (float) $value ? $value . 'px' : $value;
	}

	/** @return array<string,string> CSS custom properties. */
	private static function vars( array $v ): array {
		$bar  = 'sliding-bar' === $v['type'];
		$vars = array();
		$set  = static function ( string $name, string $value ) use ( &$vars ): void {
			$value = Settings::css( $value );
			if ( '' !== $value ) {
				$vars[ $name ] = $value;
			}
		};
		$set( '--wee-oc-w', self::length( $v['width'] ) );
		if ( ! $bar ) {
			$set( '--wee-oc-x', $v['horizontal_position'] );
			$set( '--wee-oc-y', $v['vertical_position'] );
			if ( 'custom' === $v['height'] ) {
				$set( '--wee-oc-h', self::length( $v['custom_height'] ) );
			}
		} else {
			$set( '--wee-oc-h', self::length( $v['sb_height'] ) );
		}
		$set( '--wee-oc-justify', $v['align_content'] );
		$set( '--wee-oc-valign', $v['valign_content'] );
		$set( '--wee-oc-wrap', $v['content_wrap'] );
		$set( '--wee-oc-bg', $v['background_color'] );
		if ( '' !== $v['background_image'] ) {
			$vars['--wee-oc-bg-image'] = 'url("' . esc_url_raw( $v['background_image'] ) . '")';
			$set( '--wee-oc-bg-pos', $v['background_position'] );
			$set( '--wee-oc-bg-repeat', $v['background_repeat'] );
			$set( '--wee-oc-bg-size', 'custom' === $v['background_size'] ? $v['background_custom_size'] : $v['background_size'] );
			$set( '--wee-oc-bg-blend', 'none' === $v['background_blend_mode'] ? '' : $v['background_blend_mode'] );
		}
		$set( '--wee-oc-scroll-bg', $v['oc_scrollbar_background'] );
		$set( '--wee-oc-scroll-thumb', $v['oc_scrollbar_handle_color'] );
		self::sides( $v['border_radius'], '--wee-oc-r%s', array( 'top' => 'tl', 'right' => 'tr', 'bottom' => 'br', 'left' => 'bl' ), $vars );
		self::sides( $v['border_width'], '--wee-oc-b%s', array( 'top' => 't', 'right' => 'r', 'bottom' => 'b', 'left' => 'l' ), $vars );
		self::sides( $v['margin'], '--wee-oc-m%s', array( 'top' => 't', 'right' => 'r', 'bottom' => 'b', 'left' => 'l' ), $vars );
		self::sides( $v['padding'], '--wee-oc-p%s', array( 'top' => 't', 'right' => 'r', 'bottom' => 'b', 'left' => 'l' ), $vars );
		self::sides( $v['close_button_margin'], '--wee-oc-cm%s', array( 'top' => 't', 'right' => 'r', 'bottom' => 'b', 'left' => 'l' ), $vars );
		$set( '--wee-oc-border', $v['border_color'] );
		$set( '--wee-oc-z', $v['z_index'] );
		if ( 'yes' === $v['box_shadow'] ) {
			$x = self::length( (string) ( $v['box_shadow_position']['x'] ?? '' ) );
			$y = self::length( (string) ( $v['box_shadow_position']['y'] ?? '' ) );
			$set( '--wee-oc-shadow', ( '' === $x ? '0' : $x ) . ' ' . ( '' === $y ? '0' : $y ) . ' ' . (float) $v['box_shadow_blur'] . 'px ' . (float) $v['box_shadow_spread'] . 'px ' . ( '' === $v['box_shadow_color'] ? 'rgba(0,0,0,.3)' : $v['box_shadow_color'] ) );
		}
		if ( 'yes' === $v['overlay'] ) {
			$set( '--wee-oc-overlay', $v['overlay_background_color'] );
			$vars['--wee-oc-blur'] = (float) $v['overlay_backdrop_blur'] . 'px';
			if ( '' !== $v['overlay_background_image'] ) {
				$vars['--wee-oc-ov-image'] = 'url("' . esc_url_raw( $v['overlay_background_image'] ) . '")';
				$set( '--wee-oc-ov-pos', $v['overlay_background_position'] );
				$set( '--wee-oc-ov-repeat', $v['overlay_background_repeat'] );
				$set( '--wee-oc-ov-size', 'custom' === $v['overlay_background_size'] ? $v['overlay_background_custom_size'] : $v['overlay_background_size'] );
				$set( '--wee-oc-ov-blend', 'none' === $v['overlay_background_blend_mode'] ? '' : $v['overlay_background_blend_mode'] );
			}
		}
		$set( '--wee-oc-close', $v['close_button_color'] );
		$set( '--wee-oc-close-hover', $v['close_button_color_hover'] );
		$vars['--wee-oc-close-size'] = (float) $v['close_icon_size'] . 'px';
		return $vars;
	}

	/** Tablet and phone values of the responsive settings. */
	private static function responsive( int $id, array $v ): string {
		$css = '';
		foreach ( array( 'medium' => Compiler::BREAKPOINTS['tablet'], 'small' => Compiler::BREAKPOINTS['mobile'] ) as $suffix => $max ) {
			$map  = array( '--wee-oc-w' => self::length( $v[ 'width_' . $suffix ] ) );
			if ( 'popup' === $v['type'] ) {
				$map['--wee-oc-x'] = $v[ 'horizontal_position_' . $suffix ];
				$map['--wee-oc-y'] = $v[ 'vertical_position_' . $suffix ];
				if ( 'custom' === $v['height'] ) {
					$map['--wee-oc-h'] = self::length( $v[ 'custom_height_' . $suffix ] );
				}
			}
			$rules = '';
			foreach ( $map as $name => $value ) {
				$value = Settings::css( $value );
				if ( '' !== $value ) {
					$rules .= $name . ':' . $value . ' !important;';
				}
			}
			if ( '' !== $rules ) {
				$css .= '@media (max-width:' . (int) $max . 'px){.wee-oc[data-wee-oc="' . $id . '"]{' . $rules . '}}';
			}
		}
		return '' === $css ? '' : '<style>' . $css . '</style>';
	}

	private static function content( \WP_Post $item ): string {
		$id = (int) $item->ID;
		if ( Document::is_enabled( $id ) ) {
			return Frontend::embed( $id, true );
		}
		return do_shortcode( wpautop( do_blocks( $item->post_content ) ) );
	}

	/** What the script needs. */
	private static function config( array $v ): array {
		$bar  = 'sliding-bar' === $v['type'];
		$keys = array( 'type', 'position', 'transition', 'off_canvas_state', 'overlay', 'overlay_page_scrollbar', 'overlay_close_on_click', 'close_on_anchor_click', 'close_on_esc', 'auto_close_after_time', 'show_close_button_after_time', 'on_page_load', 'time_on_page', 'time_on_page_duration', 'on_scroll', 'scroll_direction', 'scroll_to', 'scroll_position', 'scroll_element', 'on_click', 'on_click_element', 'exit_intent', 'after_inactivity', 'inactivity_duration', 'frequency', 'frequency_xdays', 'frequency_xtimes', 'after_x_page_views', 'number_of_page_views', 'after_x_sessions', 'number_of_sessions', 'when_arriving_from', 'until_consent_interaction', 'device' );
		$out  = array_intersect_key( $v, array_flip( $keys ) );
		foreach ( array( 'enter', 'exit' ) as $way ) {
			$p           = $bar ? 'sb_' . $way : $way;
			$out[ $way ] = array(
				'name'   => $v[ $p . '_animation' ],
				'dir'    => $bar ? $v['position'] : ( array( 'down' => 'top', 'up' => 'bottom' )[ $v[ $way . '_animation_direction' ] ] ?? $v[ $way . '_animation_direction' ] ),
				'speed'  => (float) $v[ $p . '_animation_speed' ],
				'timing' => $v[ $p . '_animation_timing' ],
			);
		}
		$out['tablet'] = Compiler::BREAKPOINTS['tablet'];
		$out['mobile'] = Compiler::BREAKPOINTS['mobile'];
		$out['cookie'] = class_exists( '\\WeeCore\\Options\\Parity\\Privacy' ) ? \WeeCore\Options\Parity\Privacy::COOKIE : 'weelloow_consent';
		return $out;
	}

	private static function markup( \WP_Post $item, array $v ): string {
		$id      = (int) $item->ID;
		$bar     = 'sliding-bar' === $v['type'];
		$classes = array( 'wee-oc', 'wee-oc--' . $v['type'], 'wee-oc--layout-' . $v['content_layout'] );
		if ( $bar ) {
			$classes[] = 'wee-oc--' . $v['position'];
		} else {
			$classes[] = 'wee-oc--height-' . $v['height'];
		}
		if ( 'yes' !== $v['overlay'] ) {
			$classes[] = 'wee-oc--no-overlay';
		}
		if ( 'default' !== $v['oc_scrollbar'] ) {
			$classes[] = 'wee-oc--scroll-' . $v['oc_scrollbar'];
		}
		foreach ( preg_split( '/\s+/', (string) $v['css_class'], -1, PREG_SPLIT_NO_EMPTY ) as $class ) {
			$classes[] = sanitize_html_class( $class );
		}
		$style = '';
		foreach ( self::vars( $v ) as $name => $value ) {
			$style .= $name . ':' . $value . ';';
		}
		$title = '' !== $item->post_title ? $item->post_title : __( 'Dialog', 'wee-builder-pro' );
		$close = '';
		if ( 'yes' === $v['close_button'] ) {
			$icon   = '' !== $v['close_button_custom_icon'] ? \WeeBuilder\Elements\Core\Icon::svg( $v['close_button_custom_icon'] ) : '';
			$icon   = '' !== $icon ? $icon : \WeeBuilder\Elements\Core\Icon::svg( 'x' );
			$close  = '<button type="button" class="wee-oc__close wee-oc__close--' . esc_attr( $v['close_button_position'] ) . ( '' !== $v['show_close_button_after_time'] ? ' is-waiting' : '' ) . '" aria-label="' . esc_attr__( 'Close', 'wee-builder-pro' ) . '">' . $icon . '</button>';
		}

		return self::responsive( $id, $v )
			. '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . ( '' !== $v['css_id'] ? ' id="' . esc_attr( sanitize_html_class( $v['css_id'] ) ) . '"' : '' ) . ' data-wee-oc="' . $id . '" data-settings="' . esc_attr( (string) wp_json_encode( self::config( $v ) ) ) . '" style="' . esc_attr( $style ) . '" hidden>'
			. '<div class="wee-oc__panel" role="dialog" aria-label="' . esc_attr( $title ) . '"' . ( ! $bar && 'yes' === $v['overlay'] ? ' aria-modal="true"' : '' ) . ' tabindex="-1">'
			. $close . '<div class="wee-oc__inner"><div class="wee-oc__content">' . self::content( $item ) . '</div></div></div></div>';
	}
}

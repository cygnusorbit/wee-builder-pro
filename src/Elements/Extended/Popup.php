<?php
/**
 * Popup: a modal dialog opened by a delay, scroll depth, exit intent or a
 * click on any element you point at. Remembers a dismissal if asked to.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Extended;

use WeeBuilder\Support\RichText;
use WeeBuilderPro\Elements\Scope;
use WeeBuilderPro\Elements\ThemeElement;
use WeeBuilderPro\Extended\Assets;

defined( 'ABSPATH' ) || exit;

final class Popup extends ThemeElement {

	public function type(): string {
		return 'popup';
	}

	public function label(): string {
		return __( 'Popup', 'wee-builder-pro' );
	}

	public function category(): string {
		return 'extended';
	}

	public function style_groups(): array {
		return array( 'spacing', 'typography', 'color', 'background', 'border' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'title', 'label' => __( 'Title', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'Hello!', 'wee-builder-pro' ) ),
			array( 'key' => 'body', 'label' => __( 'Content', 'wee-builder-pro' ), 'type' => 'richtext', 'default' => __( 'Add your popup content here.', 'wee-builder-pro' ) ),
			array(
				'key'     => 'trigger',
				'label'   => __( 'Open', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'delay'  => __( 'After a delay', 'wee-builder-pro' ),
					'scroll' => __( 'After scrolling', 'wee-builder-pro' ),
					'exit'   => __( 'When the visitor is about to leave', 'wee-builder-pro' ),
					'click'  => __( 'When something is clicked', 'wee-builder-pro' ),
				),
				'default' => 'delay',
			),
			array( 'key' => 'delay', 'label' => __( 'Delay (seconds)', 'wee-builder-pro' ), 'type' => 'number', 'min' => 0, 'max' => 120, 'step' => 1, 'default' => 5 ),
			array( 'key' => 'scroll', 'label' => __( 'Scroll depth (%)', 'wee-builder-pro' ), 'type' => 'number', 'min' => 5, 'max' => 100, 'step' => 5, 'default' => 50 ),
			array( 'key' => 'selector', 'label' => __( 'Element to click (CSS selector, for "clicked")', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
			array( 'key' => 'audience', 'label' => __( 'Show to', 'wee-builder-pro' ), 'type' => 'select', 'options' => array( 'all' => __( 'Everyone', 'wee-builder-pro' ), 'guests' => __( 'Visitors who are not logged in', 'wee-builder-pro' ), 'members' => __( 'Logged-in users only', 'wee-builder-pro' ) ), 'default' => 'all' ), // popup-conditions-078
			array( 'key' => 'dev_desktop', 'label' => __( 'Show on desktop', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'dev_tablet', 'label' => __( 'Show on tablet', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'dev_mobile', 'label' => __( 'Show on mobile', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'visitor', 'label' => __( 'Visitors', 'wee-builder-pro' ), 'type' => 'select', 'options' => array( 'all' => __( 'New and returning', 'wee-builder-pro' ), 'new' => __( 'First visit only', 'wee-builder-pro' ), 'returning' => __( 'Returning visitors only', 'wee-builder-pro' ) ), 'default' => 'all' ),
			array( 'key' => 'from', 'label' => __( 'Show from (YYYY-MM-DD, empty = always)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
			array( 'key' => 'until', 'label' => __( 'Show until (YYYY-MM-DD, empty = always)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
			array( 'key' => 'urlmatch', 'label' => __( 'Only when the address contains (empty = anywhere)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
			array(
				'key'     => 'again',
				'label'   => __( 'Show again', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'always'  => __( 'Every time', 'wee-builder-pro' ),
					'session' => __( 'Once per visit', 'wee-builder-pro' ),
					'day'     => __( 'Once a day', 'wee-builder-pro' ),
					'never'   => __( 'Never after it was closed', 'wee-builder-pro' ),
				),
				'default' => 'session',
			),
		);
	}

	public function render( array $node, string $children_html ): string {
		$title = $this->string( $node, 'title' );
		$body  = RichText::kses( $this->string( $node, 'body' ) );

		if ( Scope::is_preview() ) {
			return '<div class="wee-popup-preview"><strong>' . esc_html( $title ) . '</strong><div>' . $body . '</div></div>';
		}

		if ( ! $this->allowed_now( $node ) ) {
			return '';
		}

		Assets::use();

		$id      = 'wee-popup-' . sanitize_html_class( isset( $node['id'] ) && is_string( $node['id'] ) ? $node['id'] : 'x' );
		$trigger = in_array( $this->string( $node, 'trigger' ), array( 'delay', 'scroll', 'exit', 'click' ), true ) ? $this->string( $node, 'trigger' ) : 'delay';
		$again   = in_array( $this->string( $node, 'again' ), array( 'always', 'session', 'day', 'never' ), true ) ? $this->string( $node, 'again' ) : 'session';
		$delay   = $this->content( $node, 'delay' );
		$scroll  = $this->content( $node, 'scroll' );

		return '<div class="wee-popup" id="' . esc_attr( $id ) . '" hidden data-wee-popup data-trigger="' . esc_attr( $trigger ) . '" data-delay="' . (int) ( is_numeric( $delay ) ? max( 0, min( 120, (int) $delay ) ) : 5 ) . '" data-scroll="' . (int) ( is_numeric( $scroll ) ? max( 5, min( 100, (int) $scroll ) ) : 50 ) . '" data-selector="' . esc_attr( $this->string( $node, 'selector' ) ) . '" data-again="' . esc_attr( $again ) . '"' . $this->condition_attrs( $node ) . '>'
			. '<div class="wee-popup__overlay" data-wee-close></div>'
			. '<div class="wee-popup__dialog" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $id ) . '-t" tabindex="-1">'
			. '<button type="button" class="wee-popup__close" data-wee-close aria-label="' . esc_attr__( 'Close', 'wee-builder-pro' ) . '">&times;</button>'
			. ( '' !== $title ? '<h2 class="wee-popup__title" id="' . esc_attr( $id ) . '-t">' . esc_html( $title ) . '</h2>' : '' )
			. '<div class="wee-popup__body">' . $body . '</div></div></div>';
	}

	/**
	 * Server-side display conditions: audience and date range.
	 *
	 * @param array<string,mixed> $node Node.
	 */
	private function allowed_now( array $node ): bool {
		$audience = $this->string( $node, 'audience' );

		if ( ( 'guests' === $audience && is_user_logged_in() ) || ( 'members' === $audience && ! is_user_logged_in() ) ) {
			return false;
		}

		$now = (int) current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- site-time dates.

		foreach ( array( 'from' => false, 'until' => true ) as $key => $end ) {
			$raw = trim( $this->string( $node, $key ) );

			if ( 1 !== preg_match( '/\A\d{4}-\d{2}-\d{2}\z/', $raw ) ) {
				continue;
			}

			$stamp = strtotime( $raw . ( $end ? ' 23:59:59' : ' 00:00:00' ) );

			if ( false !== $stamp && ( $end ? $now > $stamp : $now < $stamp ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Client-side conditions as data attributes (devices, visitor, address).
	 *
	 * @param array<string,mixed> $node Node.
	 */
	private function condition_attrs( array $node ): string {
		$devices = array();

		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
			if ( false !== $this->content( $node, 'dev_' . $device ) ) {
				$devices[] = $device;
			}
		}

		$visitor = in_array( $this->string( $node, 'visitor' ), array( 'new', 'returning' ), true ) ? $this->string( $node, 'visitor' ) : 'all';
		$attrs   = ' data-devices="' . esc_attr( implode( ',', $devices ) ) . '" data-visitor="' . esc_attr( $visitor ) . '"';
		$match   = trim( $this->string( $node, 'urlmatch' ) );

		return '' === $match ? $attrs : $attrs . ' data-urlmatch="' . esc_attr( $match ) . '"';
	}

	public function placeholder( array $node ): string {
		return __( 'Popup', 'wee-builder-pro' );
	}
}

<?php
/**
 * Notifications: unread count and the list, for the logged-in member only.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Bp;

defined( 'ABSPATH' ) || exit;

final class Notifications extends BpElement {

	public function type(): string {
		return 'bp-notifications';
	}

	public function label(): string {
		return __( 'Notifications', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'list', 'label' => __( 'Show the list', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'empty', 'label' => __( 'Text when there are none', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'No new notifications.', 'wee-builder-pro' ) ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$user = (int) get_current_user_id();

		if ( $user <= 0 || ! function_exists( 'bp_notifications_get_notifications_for_user' ) || ! bp_is_active( 'notifications' ) ) {
			return self::note( __( 'Notifications show for logged-in members.', 'wee-builder-pro' ) );
		}

		self::enqueue_style();

		$items = bp_notifications_get_notifications_for_user( $user, 'array' );
		$items = is_array( $items ) ? array_slice( $items, 0, 20 ) : array();
		$html  = '<div class="wee-bp-notifications"><span class="wee-bp-notifications__count" aria-label="' . esc_attr( sprintf( /* translators: %d: count. */ _n( '%d unread notification', '%d unread notifications', count( $items ), 'wee-builder-pro' ), count( $items ) ) ) . '">' . count( $items ) . '</span>';

		if ( true === $this->content( $node, 'list' ) ) {
			if ( array() === $items ) {
				$html .= '<p class="wee-bp-notifications__empty">' . esc_html( $this->string( $node, 'empty' ) ) . '</p>';
			} else {
				$html .= '<ul class="wee-bp-notifications__list">';

				foreach ( $items as $item ) {
					$text  = is_array( $item ) ? wp_strip_all_tags( (string) ( $item['text'] ?? '' ) ) : '';
					$href  = is_array( $item ) ? (string) ( $item['href'] ?? '' ) : '';
					$html .= '<li>' . ( '' !== $href ? '<a href="' . esc_url( $href ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text ) ) . '</li>';
				}

				$html .= '</ul>';
			}
		}

		return $html . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Notifications', 'wee-builder-pro' );
	}
}

<?php
/**
 * Activity Stream: the latest site-wide activity, or the shown member's.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Bp;

defined( 'ABSPATH' ) || exit;

final class ActivityStream extends BpElement {

	public function type(): string {
		return 'bp-activity';
	}

	public function label(): string {
		return __( 'Activity Stream', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'scope',
				'label'   => __( 'Activity of', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'site'   => __( 'The whole site', 'wee-builder-pro' ),
					'member' => __( 'The member whose profile is shown', 'wee-builder-pro' ),
				),
				'default' => 'site',
			),
			self::number_field( 10 ),
		);
	}

	public function render( array $node, string $children_html ): string {
		if ( ! function_exists( 'bp_activity_get' ) || ! bp_is_active( 'activity' ) ) {
			return self::note( __( 'The BuddyPress Activity component is off.', 'wee-builder-pro' ) );
		}

		$n    = $this->content( $node, 'number' );
		$n    = is_numeric( $n ) ? max( 1, min( 24, (int) $n ) ) : 10;
		$args = array( 'per_page' => $n, 'display_comments' => false );

		if ( 'member' === $this->string( $node, 'scope' ) ) {
			$id = self::member_id();

			if ( $id <= 0 ) {
				return '';
			}

			$args['filter'] = array( 'user_id' => $id );
		}

		$found = bp_activity_get( $args );
		$items = is_array( $found ) && isset( $found['activities'] ) && is_array( $found['activities'] ) ? $found['activities'] : array();

		if ( array() === $items ) {
			return self::note( __( 'No activity yet.', 'wee-builder-pro' ) );
		}

		self::enqueue_style();

		$html = '<ul class="wee-bp-activity">';

		foreach ( $items as $item ) {
			$id    = (int) ( $item->user_id ?? 0 );
			$html .= '<li class="wee-bp-activity__item">' . wp_kses_post( self::avatar( $id, 'thumb' ) )
				. '<div class="wee-bp-activity__body"><div class="wee-bp-activity__action">' . wp_kses_post( (string) ( $item->action ?? '' ) ) . '</div>';

			if ( ! empty( $item->content ) ) {
				$html .= '<div class="wee-bp-activity__content">' . wp_kses_post( (string) $item->content ) . '</div>';
			}

			$html .= '<time class="wee-bp-activity__time">' . esc_html( human_time_diff( (int) strtotime( (string) $item->date_recorded . ' UTC' ), time() ) ) . ' ' . esc_html__( 'ago', 'wee-builder-pro' ) . '</time></div></li>';
		}

		return $html . '</ul>';
	}

	public function placeholder( array $node ): string {
		return __( 'Activity Stream', 'wee-builder-pro' );
	}
}

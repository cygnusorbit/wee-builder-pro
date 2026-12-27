<?php
/**
 * Member Directory: a grid of members (active, newest, popular, A-Z, online).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Bp;

defined( 'ABSPATH' ) || exit;

final class MemberDirectory extends BpElement {

	public function type(): string {
		return 'bp-members';
	}

	public function label(): string {
		return __( 'Member Directory', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			array(
				array(
					'key'     => 'order',
					'label'   => __( 'Show', 'wee-builder-pro' ),
					'type'    => 'select',
					'options' => array(
						'active'       => __( 'Recently active', 'wee-builder-pro' ),
						'newest'       => __( 'Newest', 'wee-builder-pro' ),
						'popular'      => __( 'Most friends', 'wee-builder-pro' ),
						'alphabetical' => __( 'A to Z', 'wee-builder-pro' ),
						'online'       => __( 'Online now', 'wee-builder-pro' ),
					),
					'default' => 'active',
				),
				self::number_field(),
				array( 'key' => 'activity', 'label' => __( 'Show last active', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			),
			self::grid_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$order = $this->string( $node, 'order' );
		$order = in_array( $order, array( 'active', 'newest', 'popular', 'alphabetical', 'online' ), true ) ? $order : 'active';
		$n     = $this->content( $node, 'number' );
		$n     = is_numeric( $n ) ? max( 1, min( 24, (int) $n ) ) : 8;

		$found = bp_core_get_users( array( 'type' => $order, 'per_page' => $n, 'populate_extras' => false ) );
		$users = is_array( $found ) && isset( $found['users'] ) && is_array( $found['users'] ) ? $found['users'] : array();

		if ( array() === $users ) {
			return self::note( __( 'No members to show yet.', 'wee-builder-pro' ) );
		}

		$cards = array();

		foreach ( $users as $user ) {
			$id = (int) ( $user->ID ?? 0 );

			if ( $id <= 0 ) {
				continue;
			}

			$last  = true === $this->content( $node, 'activity' ) ? bp_get_last_activity( $id ) : '';
			$cards[] = '<article class="wee-bp-member"><a class="wee-bp-member__link" href="' . esc_url( self::member_url( $id ) ) . '">'
				. wp_kses_post( self::avatar( $id ) )
				. '<span class="wee-bp-member__name">' . esc_html( bp_core_get_user_displayname( $id ) ) . '</span></a>'
				. ( '' !== (string) $last ? '<span class="wee-bp-member__meta">' . esc_html( wp_strip_all_tags( (string) $last ) ) . '</span>' : '' )
				. '</article>';
		}

		return $this->grid_html( $node, $cards, 'wee-bp-members' );
	}

	public function placeholder( array $node ): string {
		return __( 'Member Directory', 'wee-builder-pro' );
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'gap' );
	}
}

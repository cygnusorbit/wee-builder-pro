<?php
/**
 * Group Directory: a grid of public groups.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Bp;

defined( 'ABSPATH' ) || exit;

final class GroupDirectory extends BpElement {

	public function type(): string {
		return 'bp-groups';
	}

	public function label(): string {
		return __( 'Group Directory', 'wee-builder-pro' );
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
						'popular'      => __( 'Most members', 'wee-builder-pro' ),
						'alphabetical' => __( 'A to Z', 'wee-builder-pro' ),
					),
					'default' => 'active',
				),
				self::number_field( 6 ),
				array( 'key' => 'description', 'label' => __( 'Show description', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			),
			self::grid_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		if ( ! function_exists( 'groups_get_groups' ) || ! bp_is_active( 'groups' ) ) {
			return self::note( __( 'The BuddyPress Groups component is off.', 'wee-builder-pro' ) );
		}

		$order = $this->string( $node, 'order' );
		$order = in_array( $order, array( 'active', 'newest', 'popular', 'alphabetical' ), true ) ? $order : 'active';
		$n     = $this->content( $node, 'number' );
		$n     = is_numeric( $n ) ? max( 1, min( 24, (int) $n ) ) : 6;

		$found  = groups_get_groups( array( 'type' => $order, 'per_page' => $n ) );
		$groups = is_array( $found ) && isset( $found['groups'] ) && is_array( $found['groups'] ) ? $found['groups'] : array();

		if ( array() === $groups ) {
			return self::note( __( 'No groups to show yet.', 'wee-builder-pro' ) );
		}

		$cards = array();

		foreach ( $groups as $group ) {
			$link = function_exists( 'bp_get_group_url' ) ? bp_get_group_url( $group ) : bp_get_group_permalink( $group );
			$desc = true === $this->content( $node, 'description' ) ? wp_trim_words( wp_strip_all_tags( (string) ( $group->description ?? '' ) ), 20 ) : '';

			$cards[] = '<article class="wee-bp-group"><a class="wee-bp-group__link" href="' . esc_url( (string) $link ) . '">'
				. wp_kses_post( (string) bp_core_fetch_avatar( array( 'item_id' => (int) $group->id, 'object' => 'group', 'type' => 'full', 'html' => true ) ) )
				. '<span class="wee-bp-group__name">' . esc_html( (string) $group->name ) . '</span></a>'
				. ( '' !== $desc ? '<p class="wee-bp-group__desc">' . esc_html( $desc ) . '</p>' : '' )
				. '</article>';
		}

		return $this->grid_html( $node, $cards, 'wee-bp-groups' );
	}

	public function placeholder( array $node ): string {
		return __( 'Group Directory', 'wee-builder-pro' );
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'gap' );
	}
}

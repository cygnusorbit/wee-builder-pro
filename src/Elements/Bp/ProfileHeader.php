<?php
/**
 * Profile Header: avatar, name, mention name, last active and one profile field
 * of the member whose profile is shown.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Bp;

defined( 'ABSPATH' ) || exit;

final class ProfileHeader extends BpElement {

	public function type(): string {
		return 'bp-profile-header';
	}

	public function label(): string {
		return __( 'Profile Header', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'mention', 'label' => __( 'Show @name', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'activity', 'label' => __( 'Show last active', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'field', 'label' => __( 'Profile field to show (name)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$id = self::member_id();

		if ( $id <= 0 ) {
			return '';
		}

		self::enqueue_style();

		$html = '<div class="wee-bp-profile-header">' . wp_kses_post( self::avatar( $id ) ) . '<div class="wee-bp-profile-header__body">'
			. '<h2 class="wee-bp-profile-header__name">' . esc_html( bp_core_get_user_displayname( $id ) ) . '</h2>';

		if ( true === $this->content( $node, 'mention' ) && function_exists( 'bp_activity_get_user_mentionname' ) ) {
			$html .= '<span class="wee-bp-profile-header__mention">@' . esc_html( bp_activity_get_user_mentionname( $id ) ) . '</span>';
		}

		if ( true === $this->content( $node, 'activity' ) ) {
			$last = bp_get_last_activity( $id );

			if ( '' !== (string) $last ) {
				$html .= '<span class="wee-bp-profile-header__active">' . esc_html( wp_strip_all_tags( (string) $last ) ) . '</span>';
			}
		}

		$field = trim( $this->string( $node, 'field' ) );

		if ( '' !== $field && function_exists( 'xprofile_get_field_data' ) && bp_is_active( 'xprofile' ) ) {
			$value = xprofile_get_field_data( $field, $id );
			$value = is_array( $value ) ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value;

			if ( '' !== $value ) {
				$html .= '<p class="wee-bp-profile-header__field">' . esc_html( wp_strip_all_tags( $value ) ) . '</p>';
			}
		}

		return $html . '</div></div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Profile Header', 'wee-builder-pro' );
	}
}

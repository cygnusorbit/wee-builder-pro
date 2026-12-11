<?php
/**
 * Base of the BuddyPress elements (category "Community").
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Bp;

use WeeBuilderPro\Elements\Module\ModuleElement;
use WeeBuilderPro\Elements\Scope;

defined( 'ABSPATH' ) || exit;

abstract class BpElement extends ModuleElement {

	public function category(): string {
		return 'community';
	}

	/**
	 * The member in scope: the displayed profile, else (in the editor) the
	 * current user.
	 */
	public static function member_id(): int {
		$id = function_exists( 'bp_displayed_user_id' ) ? (int) bp_displayed_user_id() : 0;

		if ( $id > 0 ) {
			return $id;
		}

		return Scope::is_preview() ? (int) get_current_user_id() : 0;
	}

	/**
	 * A member's profile address (the function changed in BuddyPress 12).
	 *
	 * @param int $id User id.
	 */
	public static function member_url( int $id ): string {
		return function_exists( 'bp_members_get_user_url' ) ? (string) bp_members_get_user_url( $id ) : (string) bp_core_get_user_domain( $id );
	}

	/**
	 * Member avatar markup (BuddyPress escapes it).
	 *
	 * @param int    $id   User id.
	 * @param string $type thumb|full.
	 */
	public static function avatar( int $id, string $type = 'full' ): string {
		return (string) bp_core_fetch_avatar( array( 'item_id' => $id, 'type' => $type, 'html' => true ) );
	}
}

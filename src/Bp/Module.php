<?php
/**
 * BuddyPress module: loads only when BuddyPress is active.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Bp;

use WeeBuilderPro\Elements\Bp as E;

defined( 'ABSPATH' ) || exit;

final class Module {

	private static bool $hooked = false;

	public static function active(): bool {
		return (bool) apply_filters( 'wee_builder_pro_bp_active', function_exists( 'buddypress' ) && function_exists( 'bp_is_active' ) );
	}

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;

		add_action( 'wee_builder_register_elements', array( self::class, 'register_elements' ), 26 );
		add_filter( 'wee_builder_pro_condition_types', array( self::class, 'types' ) );
		add_filter( 'wee_builder_pro_condition_context', array( self::class, 'context' ) );
		add_filter( 'wee_builder_pro_dynamic_tags', array( self::class, 'tags' ) );

		// BuddyPress 12+ no longer sets `->domain` on the user globals. Plugins
		// written for older versions (myCRED, others) still read it, which prints
		// warnings before the page's doctype. Give them the property again.
		add_action( 'bp_setup_nav', array( self::class, 'legacy_domain' ), 1 );
		add_filter( 'logout_url', array( self::class, 'legacy_domain_filter' ), 1 );
	}

	/**
	 * Define `->domain` on the displayed and logged-in user globals when missing.
	 */
	public static function legacy_domain(): void {
		if ( ! self::active() ) {
			return;
		}

		$bp = buddypress();

		foreach ( array( 'displayed_user' => 'bp_displayed_user_url', 'loggedin_user' => 'bp_loggedin_user_url' ) as $key => $fn ) {
			if ( ! isset( $bp->$key ) || ! is_object( $bp->$key ) || isset( $bp->$key->domain ) ) {
				continue;
			}

			$old = 'displayed_user' === $key ? 'bp_displayed_user_domain' : 'bp_loggedin_user_domain';

			if ( function_exists( $fn ) ) {
				$bp->$key->domain = (string) $fn();
			} elseif ( function_exists( $old ) ) {
				$bp->$key->domain = (string) $old();
			} else {
				$bp->$key->domain = '';
			}
		}
	}

	/**
	 * Same, as a pass-through filter callback.
	 *
	 * @param mixed $url Logout url.
	 * @return mixed
	 */
	public static function legacy_domain_filter( mixed $url ): mixed {
		self::legacy_domain();

		return $url;
	}

	/**
	 * @param mixed $registry Core registry.
	 */
	public static function register_elements( mixed $registry ): void {
		if ( ! self::active() || ! $registry instanceof \WeeBuilder\Elements\Registry ) {
			return;
		}

		foreach ( array( new E\MemberDirectory(), new E\GroupDirectory(), new E\ProfileHeader(), new E\ActivityStream(), new E\Notifications() ) as $element ) {
			$registry->register( $element );
		}
	}

	/**
	 * @param mixed $types Rule types.
	 * @return mixed
	 */
	public static function types( mixed $types ): mixed {
		if ( ! is_array( $types ) || ! self::active() ) {
			return $types;
		}

		$types['bp_page']      = array( 'label' => __( 'Community: any BuddyPress page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 5 );
		$types['bp_directory'] = array( 'label' => __( 'Community: members or groups directory', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 );
		$types['bp_member']    = array( 'label' => __( 'Community: a member profile', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 );
		$types['bp_group']     = array( 'label' => __( 'Community: a group page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 );

		return $types;
	}

	/**
	 * @param mixed $ctx Context.
	 * @return mixed
	 */
	public static function context( mixed $ctx ): mixed {
		if ( ! is_array( $ctx ) || ! self::active() ) {
			return $ctx;
		}

		$ctx['bp_page']      = function_exists( 'is_buddypress' ) && is_buddypress();
		$ctx['bp_directory'] = function_exists( 'bp_is_directory' ) && bp_is_directory();
		$ctx['bp_member']    = function_exists( 'bp_is_user' ) && bp_is_user();
		$ctx['bp_group']     = function_exists( 'bp_is_group' ) && bp_is_group();

		return $ctx;
	}

	/**
	 * Member tags (the shown profile, else the current user in the editor).
	 *
	 * @param mixed $tags Tags.
	 * @return mixed
	 */
	public static function tags( mixed $tags ): mixed {
		if ( ! is_array( $tags ) || ! self::active() ) {
			return $tags;
		}

		$group = __( 'Member', 'wee-builder-pro' );

		$tags['bp_member_name'] = array(
			'slug'    => 'bp_member_name',
			'label'   => __( 'Member name', 'wee-builder-pro' ),
			'group'   => $group,
			'returns' => 'text',
			'args'    => array(),
			'resolve' => static function ( array $a, $p ): ?string {
				$id = E\BpElement::member_id();

				return $id > 0 ? bp_core_get_user_displayname( $id ) : null;
			},
		);
		$tags['bp_member_link'] = array(
			'slug'    => 'bp_member_link',
			'label'   => __( 'Member profile link', 'wee-builder-pro' ),
			'group'   => $group,
			'returns' => 'url',
			'args'    => array(),
			'resolve' => static function ( array $a, $p ): ?string {
				$id = E\BpElement::member_id();

				return $id > 0 ? E\BpElement::member_url( $id ) : null;
			},
		);

		return $tags;
	}
}

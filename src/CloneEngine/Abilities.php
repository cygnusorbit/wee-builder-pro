<?php
/**
 * Abilities: Clone Engine settings.
 *
 * - wee-builder/get-clone-settings
 * - wee-builder/update-clone-settings   merge; dry_run previews; saving needs confirm_live
 * - wee-builder/restore-clone-settings  undo the last update
 *
 * Needs `manage_options`, like the Clone Engine screen.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Abilities {

	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_abilities', array( self::class, 'add' ) ) ) {
			add_filter( 'wee_builder_abilities', array( self::class, 'add' ) );
		}
	}

	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * @param mixed $defs Definitions so far.
	 * @return array<string,array<string,mixed>>
	 */
	public static function add( mixed $defs ): array {
		$defs = is_array( $defs ) ? $defs : array();
		$any  = array( 'type' => 'object', 'additionalProperties' => true );
		$live = array( 'type' => 'boolean', 'description' => 'Required to save: the engine settings steer every clone.' );
		$meta = static fn( bool $readonly, bool $destructive, bool $idempotent ): array => array( 'annotations' => array( 'readonly' => $readonly, 'destructive' => $destructive, 'idempotent' => $idempotent ) );
		$perm = array( self::class, 'can_manage' );

		$defs['wee-builder/get-clone-settings']     = array(
			'label'               => __( 'Get Clone Engine settings', 'wee-builder-pro' ),
			'description'         => __( 'Returns the Clone Engine settings, their defaults and every field (tab, type, range, locked).', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'additionalProperties' => false, 'default' => array() ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'get_settings' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/update-clone-settings']  = array(
			'label'               => __( 'Update Clone Engine settings', 'wee-builder-pro' ),
			'description'         => __( 'Merges the given keys into the Clone Engine settings. Locked and unknown keys are ignored and listed in warnings. dry_run previews; saving needs confirm_live: true.', 'wee-builder-pro' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'settings' => array( 'type' => 'object', 'additionalProperties' => true ), 'dry_run' => array( 'type' => 'boolean' ), 'confirm_live' => $live ),
				'required'             => array( 'settings' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'update_settings' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, true ),
		);
		$defs['wee-builder/restore-clone-settings'] = array(
			'label'               => __( 'Restore the previous Clone Engine settings', 'wee-builder-pro' ),
			'description'         => __( 'Undoes the last update (swaps current and previous). Needs confirm_live: true.', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'properties' => array( 'confirm_live' => $live ), 'additionalProperties' => false, 'default' => array() ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'restore_settings' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, false ),
		);

		return $defs;
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function get_settings(): array {
		$fields = array();

		foreach ( Settings::fields() as $key => $def ) {
			$fields[ $key ] = array_intersect_key( $def, array_flip( array( 'tab', 'type', 'default', 'min', 'max', 'options', 'locked', 'reason' ) ) );
		}

		return array( 'settings' => Settings::get(), 'defaults' => Settings::defaults(), 'fields' => $fields, 'can_restore' => Settings::can_restore() );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function update_settings( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$req   = isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : array();

		if ( array() === $req ) {
			return new WP_Error( 'wee_clone_empty', __( 'Pass `settings` with at least one setting.', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		$fields   = Settings::fields();
		$current  = Settings::get();
		$warnings = array();
		$accepted = array();

		foreach ( $req as $key => $value ) {
			$key = (string) $key;

			if ( ! isset( $fields[ $key ] ) ) {
				$warnings[] = sprintf( 'Unknown setting "%s" was ignored.', $key );
			} elseif ( ! empty( $fields[ $key ]['locked'] ) ) {
				$warnings[] = sprintf( '"%s" is locked (%s) and was ignored.', $key, (string) $fields[ $key ]['reason'] );
			} elseif ( ! is_scalar( $value ) ) {
				$warnings[] = sprintf( '"%s" needs a single value; ignored.', $key );
			} else {
				$accepted[ $key ] = $value;
			}
		}

		$clean   = Settings::sanitize( $accepted, $current );
		$changed = array_keys( array_filter( $clean, static fn( $v, $k ) => $v !== $current[ $k ], ARRAY_FILTER_USE_BOTH ) );

		foreach ( $accepted as $key => $value ) {
			if ( 'number' === $fields[ $key ]['type'] && ( ! is_numeric( $value ) || (int) $value !== $clean[ $key ] ) ) {
				$warnings[] = sprintf( '"%s" was not an allowed number; it was set to %d.', $key, $clean[ $key ] );
			}
			if ( 'select' === $fields[ $key ]['type'] && $value !== $clean[ $key ] ) {
				$warnings[] = sprintf( '"%s" is not an allowed choice; it was set to "%s".', $key, (string) $clean[ $key ] );
			}
		}

		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true, 'settings' => $clean, 'changed' => $changed, 'warnings' => $warnings );
		}

		if ( empty( $input['confirm_live'] ) ) {
			return self::live_error();
		}

		if ( array() !== $changed ) {
			Settings::save( $clean );
		}

		return array( 'settings' => Settings::get(), 'changed' => $changed, 'warnings' => $warnings, 'can_restore' => Settings::can_restore() );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function restore_settings( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();

		if ( ! Settings::can_restore() ) {
			return new WP_Error( 'wee_clone_no_previous', __( 'There is no earlier version of the settings to restore.', 'wee-builder-pro' ), array( 'status' => 409 ) );
		}

		if ( empty( $input['confirm_live'] ) ) {
			return self::live_error();
		}

		Settings::restore();

		return array( 'settings' => Settings::get(), 'can_restore' => Settings::can_restore() );
	}

	private static function live_error(): WP_Error {
		return new WP_Error( 'wee_clone_confirm_live', __( 'Pass confirm_live: true to save. Use dry_run: true to preview.', 'wee-builder-pro' ), array( 'status' => 400 ) );
	}
}

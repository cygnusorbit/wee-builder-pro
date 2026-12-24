<?php
/**
 * Abilities: kits (sets of pages, templates and tokens). wee-patch-429.
 *
 * - wee-builder/list-kits
 * - wee-builder/export-kit        this site's builder pages and templates as a stored custom kit
 * - wee-builder/import-kit        one page as a draft (mode page), or a whole kit (mode kit, live)
 * - wee-builder/remove-kit-import remove what a kit imported
 * - wee-builder/switch-kit        make one imported kit the default one (the others are parked unless they run as their own demo, nothing is deleted)
 * - wee-builder/delete-kit        forget a stored custom kit (not while imported)
 *
 * Needs `manage_options`, like the Templates screen. Importing a whole kit publishes pages,
 * so it needs `confirm_live: true`; so does removing an import.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Abilities;

use WeeBuilderPro\Demos\Exchange;
use WeeBuilderPro\Demos\Recon;
use WeeBuilderPro\Demos\Importer;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class KitAbilities {

	/**
	 * Add the definitions to the builder's abilities filter.
	 */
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
		$slug = array( 'type' => 'string', 'minLength' => 2, 'maxLength' => 60 );
		$live = array( 'type' => 'boolean', 'description' => 'Required: importing a kit publishes pages, removing one deletes pages.' );
		$meta = static fn( bool $readonly, bool $destructive, bool $idempotent ): array => array(
			'annotations' => array(
				'readonly'    => $readonly,
				'destructive' => $destructive,
				'idempotent'  => $idempotent,
			),
		);
		$perm = array( self::class, 'can_manage' );

		$defs['wee-builder/list-kits']         = array(
			'label'               => __( 'List kits', 'wee-builder-pro' ),
			'description'         => __( 'Lists the kits on this site (built-in and custom) with slug, title, source, page and template counts and whether each is imported.', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'additionalProperties' => false, 'default' => array() ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'list_kits' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/export-kit']        = array(
			'label'               => __( 'Export this site as a kit', 'wee-builder-pro' ),
			'description'         => __( 'Stores this site\'s Wee-Builder pages, templates and tokens as a custom kit and returns its slug and counts. Published pages only, unless include_drafts is true. include_json also returns the kit file content.', 'wee-builder-pro' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'title'          => array( 'type' => 'string', 'maxLength' => 100 ),
					'include_drafts' => array( 'type' => 'boolean' ),
					'include_json'   => array( 'type' => 'boolean' ),
				),
				'additionalProperties' => false,
				'default'              => array(),
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'export_kit' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, false ),
		);
		$defs['wee-builder/import-kit']        = array(
			'label'               => __( 'Import a kit', 'wee-builder-pro' ),
			'description'         => __( 'mode "page": makes one page of the kit (pass `key`) as a draft. mode "kit": imports the whole kit and publishes its pages: needs confirm_live. set_front and apply_tokens (both default false) work only in mode "kit". dry_run reports what would be made and writes nothing.', 'wee-builder-pro' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug'         => $slug,
					'mode'         => array( 'type' => 'string', 'enum' => array( 'page', 'kit' ) ),
					'key'          => array( 'type' => 'string', 'maxLength' => 60 ),
					'set_front'    => array( 'type' => 'boolean' ),
					'apply_tokens' => array( 'type' => 'boolean' ),
					'inactive'     => array( 'type' => 'boolean', 'description' => 'Import the kit but keep the current default kit: the new kit\'s templates are parked as drafts (switch-kit puts them in use).' ),
					'dry_run'      => array( 'type' => 'boolean' ),
					'confirm_live' => $live,
				),
				'required'             => array( 'slug', 'mode' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'import_kit' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, false ),
		);
		$defs['wee-builder/remove-kit-import'] = array(
			'label'               => __( 'Remove a kit import', 'wee-builder-pro' ),
			'description'         => __( 'Deletes the pages, templates and posts a kit imported (only its own) and restores the previous homepage. Needs confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'properties' => array( 'slug' => $slug, 'confirm_live' => $live ), 'required' => array( 'slug' ), 'additionalProperties' => false ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'remove_kit_import' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, false ),
		);

		$defs['wee-builder/recon-to-kit']       = array(
			'label'               => __( 'Rebuild a captured page as a kit', 'wee-builder-pro' ),
			'description'         => __( 'Turns page captures made with scripts/recon/extract.js (views.desktop required; tablet and mobile optional, same page) into a custom kit built only from Wee-Builder elements, with per-device styles and colour tokens. Returns the kit slug and element counts; import it with import-kit. include_json also returns the kit.', 'wee-builder-pro' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'title'        => array( 'type' => 'string', 'minLength' => 2, 'maxLength' => 100 ),
					'url'          => array( 'type' => 'string', 'maxLength' => 300 ),
					'views'        => array( 'type' => 'object', 'additionalProperties' => true ),
					'include_json' => array( 'type' => 'boolean' ),
				),
				'required'             => array( 'title', 'views' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'recon_to_kit' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, false ),
		);

		$defs['wee-builder/switch-kit']        = array(
			'label'               => __( 'Switch the default kit', 'wee-builder-pro' ),
			'description'         => __( 'Makes one imported kit the default kit: its header, footer and other templates, homepage and posts page are used on the main address, and every other imported kit that does not run as its own demo is parked (its templates become drafts, nothing is deleted). Needs confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'properties' => array( 'slug' => $slug, 'confirm_live' => $live ), 'required' => array( 'slug' ), 'additionalProperties' => false ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'switch_kit' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);

		$defs['wee-builder/delete-kit']        = array(
			'label'               => __( 'Delete a custom kit', 'wee-builder-pro' ),
			'description'         => __( 'Forgets a stored custom kit (one made by export-kit or a kit file). Built-in kits and kits that are currently imported cannot be deleted: remove the import first.', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'properties' => array( 'slug' => $slug ), 'required' => array( 'slug' ), 'additionalProperties' => false ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'delete_kit' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, false ),
		);

		return $defs;
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function list_kits(): array {
		$custom = Exchange::kits();
		$out    = array();

		foreach ( Importer::packs() as $slug => $pack ) {
			$out[] = array(
				'slug'      => (string) $slug,
				'title'     => (string) ( $pack['title'] ?? $slug ),
				'source'    => isset( $custom[ $slug ] ) ? 'custom' : 'built-in',
				'pages'     => count( (array) ( $pack['pages'] ?? array() ) ),
				'templates' => count( (array) ( $pack['templates'] ?? array() ) ),
				'imported'  => null !== Importer::record( (string) $slug ),
				'live'      => Importer::live() === (string) $slug,
			);
		}

		return array( 'kits' => $out, 'live' => Importer::live() );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function export_kit( mixed $input = null ): array|WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$title    = isset( $input['title'] ) && is_string( $input['title'] ) ? $input['title'] : '';
		$statuses = ! empty( $input['include_drafts'] ) ? array( 'publish', 'draft' ) : array( 'publish' );
		$kit      = Exchange::export( $title, $statuses );
		$json     = wp_json_encode( $kit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $json ) ) {
			return new WP_Error( 'wee_builder_kit_encode', __( 'The kit could not be encoded.', 'wee-builder-pro' ), array( 'status' => 500 ) );
		}

		$stored = Exchange::import( $json );
		if ( $stored instanceof WP_Error ) {
			return self::pass( $stored );
		}

		$out = array(
			'slug'      => $stored,
			'pages'     => count( (array) $kit['pages'] ),
			'templates' => count( (array) $kit['templates'] ),
			'bytes'     => strlen( $json ),
		);
		if ( ! empty( $input['include_json'] ) ) {
			$out['kit'] = $kit;
		}

		return $out;
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function import_kit( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = isset( $input['slug'] ) && is_string( $input['slug'] ) ? sanitize_key( $input['slug'] ) : '';
		$mode  = isset( $input['mode'] ) && is_string( $input['mode'] ) ? $input['mode'] : '';
		$packs = Importer::packs();

		if ( '' === $slug || ! isset( $packs[ $slug ] ) ) {
			return new WP_Error( 'wee_pro_demo_unknown', __( 'Unknown kit.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}

		$pack = $packs[ $slug ];
		$dry  = ! empty( $input['dry_run'] );

		if ( 'page' === $mode ) {
			$key = isset( $input['key'] ) && is_string( $input['key'] ) ? $input['key'] : '';
			if ( '' === $key ) {
				return new WP_Error( 'wee_builder_kit_key', __( 'Pass the page `key` (see list-kits / the kit\'s pages).', 'wee-builder-pro' ), array( 'status' => 400 ) );
			}
			$found = false;
			foreach ( (array) ( $pack['pages'] ?? array() ) as $page ) {
				if ( is_array( $page ) && ( $page['key'] ?? '' ) === $key ) {
					$found = true;
				}
			}
			if ( $dry ) {
				return array( 'dry_run' => true, 'mode' => 'page', 'key' => $key, 'found' => $found );
			}

			$id = Importer::import_page( $slug, $key );

			return $id instanceof WP_Error ? self::pass( $id ) : array( 'page_id' => $id, 'status' => 'draft' );
		}

		if ( 'kit' !== $mode ) {
			return new WP_Error( 'wee_builder_kit_mode', __( 'mode must be "page" or "kit".', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		if ( $dry ) {
			return array(
				'dry_run'      => true,
				'mode'         => 'kit',
				'pages'        => count( (array) ( $pack['pages'] ?? array() ) ),
				'templates'    => count( (array) ( $pack['templates'] ?? array() ) ),
				'posts'        => count( (array) ( $pack['posts'] ?? array() ) ),
				'already_done' => null !== Importer::record( $slug ),
				'set_front'    => ! empty( $input['set_front'] ),
				'apply_tokens' => ! empty( $input['apply_tokens'] ),
			);
		}
		if ( empty( $input['confirm_live'] ) ) {
			return self::live_error();
		}

		$done = Importer::import( $slug, ! empty( $input['set_front'] ), ! empty( $input['apply_tokens'] ) );

		if ( $done instanceof WP_Error ) {
			return self::pass( $done );
		}

		if ( ! empty( $input['inactive'] ) ) { // wee-patch-923: the new kit must not take over the live one.
			Importer::park( $slug );
			$done['parked'] = true;
		} else { // the new kit's templates take over (as before), now with the other kits parked, not left half-hidden.
			Importer::switch_to( $slug, false );
			$done['live'] = $slug;
		}

		return $done;
	}

	/**
	 * Rebuild captured page trees as a custom kit (recon-to-kit).
	 *
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function recon_to_kit( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$kit   = Recon::build(
			isset( $input['views'] ) && is_array( $input['views'] ) ? $input['views'] : array(),
			isset( $input['title'] ) && is_string( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '',
			isset( $input['url'] ) && is_string( $input['url'] ) ? $input['url'] : ''
		);

		if ( $kit instanceof WP_Error ) {
			return $kit;
		}

		$stats = $kit['stats'];
		unset( $kit['stats'] );
		$json = wp_json_encode( $kit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $json ) ) {
			return new WP_Error( 'wee_builder_kit_encode', __( 'The kit could not be encoded.', 'wee-builder-pro' ), array( 'status' => 500 ) );
		}

		$stored = Exchange::import( $json );

		if ( $stored instanceof WP_Error ) {
			return self::pass( $stored );
		}

		$out = array( 'slug' => $stored, 'stats' => $stats, 'bytes' => strlen( $json ), 'next' => 'import-kit with mode "page" and key "home", then compare with the source.' );

		if ( ! empty( $input['include_json'] ) ) {
			$out['kit'] = $kit;
		}

		return $out;
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function switch_kit( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = isset( $input['slug'] ) && is_string( $input['slug'] ) ? sanitize_key( $input['slug'] ) : '';

		if ( '' === $slug || null === Importer::record( $slug ) ) {
			return new WP_Error( 'wee_builder_kit_not_imported', __( 'Import this kit first.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}
		if ( empty( $input['confirm_live'] ) ) {
			return self::live_error();
		}

		$done = Importer::switch_to( $slug );

		return $done instanceof WP_Error ? self::pass( $done ) : $done;
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function remove_kit_import( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = isset( $input['slug'] ) && is_string( $input['slug'] ) ? sanitize_key( $input['slug'] ) : '';

		if ( '' === $slug || null === Importer::record( $slug ) ) {
			return new WP_Error( 'wee_builder_kit_not_imported', __( 'This kit has no import to remove.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}
		if ( empty( $input['confirm_live'] ) ) {
			return self::live_error();
		}

		return Importer::remove( $slug ) ? array( 'removed' => $slug ) : new WP_Error( 'wee_builder_kit_remove', __( 'The import could not be removed.', 'wee-builder-pro' ), array( 'status' => 500 ) );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function delete_kit( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = isset( $input['slug'] ) && is_string( $input['slug'] ) ? sanitize_key( $input['slug'] ) : '';

		if ( '' === $slug || ! isset( Exchange::kits()[ $slug ] ) ) {
			return new WP_Error( 'wee_builder_kit_not_custom', __( 'Only custom kits can be deleted.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}
		if ( null !== Importer::record( $slug ) ) {
			return new WP_Error( 'wee_builder_kit_imported', __( 'This kit is imported. Remove the import first.', 'wee-builder-pro' ), array( 'status' => 409 ) );
		}

		return Exchange::delete( $slug ) ? array( 'deleted' => $slug ) : new WP_Error( 'wee_builder_kit_delete', __( 'The kit could not be deleted.', 'wee-builder-pro' ), array( 'status' => 500 ) );
	}

	/**
	 * Keep the Importer's / Exchange's error code, add an HTTP status.
	 */
	private static function pass( WP_Error $e ): WP_Error {
		$code   = (string) $e->get_error_code();
		$status = 'wee_pro_demo_done' === $code ? 409 : ( 'wee_pro_demo_unknown' === $code || 'wee_pro_demo_page' === $code ? 404 : 400 );

		return new WP_Error( $code, $e->get_error_message(), array( 'status' => $status ) );
	}

	private static function live_error(): WP_Error {
		return new WP_Error( 'wee_builder_confirm_live', __( 'This changes the live site (pages are published or deleted). Ask the site owner, then call again with confirm_live: true.', 'wee-builder-pro' ), array( 'status' => 409 ) );
	}
}

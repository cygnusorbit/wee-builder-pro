<?php
/**
 * Clone Engine settings: one option, one schema. Fields, defaults, locks and cleaning live here so the
 * admin page and the MCP abilities cannot disagree.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'wee_clone_engine';
	public const PREV   = 'wee_clone_engine_prev';

	/**
	 * Tabs: slug => label.
	 *
	 * @return array<string,string>
	 */
	public static function tabs(): array {
		return array(
			'general' => __( 'General', 'wee-builder-pro' ),
			'capture' => __( 'Capture', 'wee-builder-pro' ),
			'tokens'  => __( 'Tokens', 'wee-builder-pro' ),
			'mapping' => __( 'Mapping', 'wee-builder-pro' ),
			'gates'   => __( 'Gates', 'wee-builder-pro' ),
			'build'   => __( 'Build and publish', 'wee-builder-pro' ),
			'ledger'  => __( 'Ledger and reports', 'wee-builder-pro' ),
		);
	}

	/**
	 * Field definitions: key => tab, type (toggle|number|text|select), default, label, help, min, max, options, locked, reason.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function fields(): array {
		$lock = static fn( string $why ): array => array( 'locked' => true, 'reason' => $why );

		$f = array(
			'enabled'          => array( 'tab' => 'general', 'type' => 'toggle', 'default' => false, 'label' => __( 'Clone Engine on', 'wee-builder-pro' ), 'help' => __( 'Off until you switch it on.', 'wee-builder-pro' ) ),
			'allow_mcp'        => array( 'tab' => 'general', 'type' => 'toggle', 'default' => true, 'label' => __( 'Allow AI cloning over MCP', 'wee-builder-pro' ), 'help' => __( 'Also needs the AI & MCP switch to be on.', 'wee-builder-pro' ) ),
			'content_mode'     => array( 'tab' => 'general', 'type' => 'toggle', 'default' => true, 'label' => __( 'Dummy text and placeholder images only', 'wee-builder-pro' ) ) + $lock( __( 'The engine never copies a site\'s own text, logos or photos.', 'wee-builder-pro' ) ),
			'build_drafts'     => array( 'tab' => 'general', 'type' => 'toggle', 'default' => true, 'label' => __( 'Build as drafts', 'wee-builder-pro' ) ) + $lock( __( 'Nothing goes live without your say.', 'wee-builder-pro' ) ),
			'need_confirm'     => array( 'tab' => 'general', 'type' => 'toggle', 'default' => true, 'label' => __( 'Live changes need confirm_live', 'wee-builder-pro' ) ) + $lock( __( 'Same rule as every other MCP write.', 'wee-builder-pro' ) ),

			'theme_capture'    => array( 'tab' => 'capture', 'type' => 'toggle', 'default' => true, 'label' => __( 'Capture the theme layer first', 'wee-builder-pro' ), 'help' => __( 'Layout, header, menu, footer, typography and colour roles before page content.', 'wee-builder-pro' ) ),
			'breakpoints'      => array( 'tab' => 'capture', 'type' => 'text', 'default' => '1440,768,390', 'label' => __( 'Breakpoints (px, comma separated)', 'wee-builder-pro' ), 'help' => __( 'Up to six widths between 200 and 4000.', 'wee-builder-pro' ) ),
			'light_dark'       => array( 'tab' => 'capture', 'type' => 'toggle', 'default' => true, 'label' => __( 'Capture light and dark', 'wee-builder-pro' ) ),
			'states'           => array( 'tab' => 'capture', 'type' => 'toggle', 'default' => true, 'label' => __( 'Capture hover, focus and active states', 'wee-builder-pro' ) ),
			'settle_ms'        => array( 'tab' => 'capture', 'type' => 'number', 'default' => 800, 'min' => 0, 'max' => 10000, 'label' => __( 'Settle delay (ms)', 'wee-builder-pro' ) ),
			'max_pages'        => array( 'tab' => 'capture', 'type' => 'number', 'default' => 10, 'min' => 1, 'max' => 200, 'label' => __( 'Most pages per clone', 'wee-builder-pro' ) ),
			'browser_url'      => array( 'tab' => 'capture', 'type' => 'text', 'default' => '', 'label' => __( 'Browser service address', 'wee-builder-pro' ), 'help' => __( 'A Browserless-compatible headless browser (the address of a Browserless-compatible service, without /function). The engine captures and measures through it, so no computer is needed per clone.', 'wee-builder-pro' ) ),
			'browser_site_url' => array( 'tab' => 'capture', 'type' => 'text', 'default' => '', 'label' => __( 'This site as the browser service sees it', 'wee-builder-pro' ), 'help' => __( 'Leave empty when the service reaches this site at its own address. In Docker use the host name the container can reach, for example http://host.docker.internal:8860.', 'wee-builder-pro' ) ),
			'browser_token'    => array( 'tab' => 'capture', 'type' => 'text', 'default' => '', 'label' => __( 'Browser service token', 'wee-builder-pro' ) ),
			'images_folder'    => array( 'tab' => 'capture', 'type' => 'text', 'default' => 'clone-capture', 'label' => __( 'Capture images folder', 'wee-builder-pro' ) ),

			'tol_colour'       => array( 'tab' => 'tokens', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 10, 'label' => __( 'Colour tolerance (0 = exact)', 'wee-builder-pro' ) ),
			'tol_px'           => array( 'tab' => 'tokens', 'type' => 'number', 'default' => 1, 'min' => 0, 'max' => 10, 'label' => __( 'Size and spacing tolerance (px)', 'wee-builder-pro' ) ),
			'font_strict'      => array( 'tab' => 'tokens', 'type' => 'toggle', 'default' => true, 'label' => __( 'Font match strict', 'wee-builder-pro' ) ),
			'snap_tokens'      => array( 'tab' => 'tokens', 'type' => 'toggle', 'default' => true, 'label' => __( 'Snap to existing tokens', 'wee-builder-pro' ) ),

			'theme_first'      => array( 'tab' => 'mapping', 'type' => 'toggle', 'default' => true, 'label' => __( 'Theme first', 'wee-builder-pro' ) ) + $lock( __( 'Theme Options, then templates, then Extras, then page options, then content.', 'wee-builder-pro' ) ),
			'reuse_first'      => array( 'tab' => 'mapping', 'type' => 'toggle', 'default' => true, 'label' => __( 'Reuse first', 'wee-builder-pro' ) ) + $lock( __( 'Match the elements catalog and the ledger before building anything new.', 'wee-builder-pro' ) ),
			'block_duplicates' => array( 'tab' => 'mapping', 'type' => 'toggle', 'default' => true, 'label' => __( 'Block elements that duplicate theme features', 'wee-builder-pro' ) ) + $lock( __( 'A missing site-wide feature is a gap fixed in the theme.', 'wee-builder-pro' ) ),
			'prefer_generic'   => array( 'tab' => 'mapping', 'type' => 'toggle', 'default' => true, 'label' => __( 'Prefer one generic control over a per-element field', 'wee-builder-pro' ) ),
			'match_score'      => array( 'tab' => 'mapping', 'type' => 'number', 'default' => 80, 'min' => 50, 'max' => 100, 'label' => __( 'Catalog match score needed to reuse (%)', 'wee-builder-pro' ) ),
			'dummy_text'       => array( 'tab' => 'mapping', 'type' => 'select', 'default' => 'lorem', 'options' => array( 'lorem', 'words', 'short' ), 'label' => __( 'Dummy text style', 'wee-builder-pro' ) ),
			'placeholder'      => array( 'tab' => 'mapping', 'type' => 'select', 'default' => 'gradient', 'options' => array( 'gradient', 'grey', 'pattern' ), 'label' => __( 'Placeholder image style', 'wee-builder-pro' ) ),

			'visual_threshold' => array( 'tab' => 'gates', 'type' => 'number', 'default' => 99, 'min' => 90, 'max' => 100, 'label' => __( 'Visual match needed (%)', 'wee-builder-pro' ), 'help' => __( 'Measured per view, never averaged.', 'wee-builder-pro' ) ),
			'per_view'         => array( 'tab' => 'gates', 'type' => 'toggle', 'default' => true, 'label' => __( 'Measure every view on its own', 'wee-builder-pro' ) ) + $lock( __( 'An average could hide a failing view.', 'wee-builder-pro' ) ),
			'masks'            => array( 'tab' => 'gates', 'type' => 'text', 'default' => '', 'label' => __( 'Mask regions (selector: reason, one per line)', 'wee-builder-pro' ) ),
			'cross_browser'    => array( 'tab' => 'gates', 'type' => 'toggle', 'default' => true, 'label' => __( 'Cross-browser check required', 'wee-builder-pro' ) ),
			'owner_signoff'    => array( 'tab' => 'gates', 'type' => 'toggle', 'default' => true, 'label' => __( 'Owner sign-off required', 'wee-builder-pro' ) ) + $lock( __( 'The owner has the final word.', 'wee-builder-pro' ) ),

			'parallel_units'   => array( 'tab' => 'build', 'type' => 'toggle', 'default' => true, 'label' => __( 'Work on units in parallel', 'wee-builder-pro' ), 'help' => __( 'Read-only work only.', 'wee-builder-pro' ) ),
			'save_as_kit'      => array( 'tab' => 'build', 'type' => 'toggle', 'default' => true, 'label' => __( 'Save a finished clone as a kit', 'wee-builder-pro' ) ),
			'kit_tags'         => array( 'tab' => 'build', 'type' => 'text', 'default' => '', 'label' => __( 'Kit tags', 'wee-builder-pro' ) ),
			'kit_category'     => array( 'tab' => 'build', 'type' => 'text', 'default' => '', 'label' => __( 'Kit category', 'wee-builder-pro' ) ),

			'ledger_on'        => array( 'tab' => 'ledger', 'type' => 'toggle', 'default' => true, 'label' => __( 'Gap ledger', 'wee-builder-pro' ) ) + $lock( __( 'Every miss is recorded and closed in the builder or theme.', 'wee-builder-pro' ) ),
			'coverage_report'  => array( 'tab' => 'ledger', 'type' => 'toggle', 'default' => true, 'label' => __( 'Coverage report per clone', 'wee-builder-pro' ) ),
			'regression'       => array( 'tab' => 'ledger', 'type' => 'toggle', 'default' => true, 'label' => __( 'Re-score earlier kits after a patch', 'wee-builder-pro' ) ),
			'regression_size'  => array( 'tab' => 'ledger', 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 20, 'label' => __( 'Regression set size', 'wee-builder-pro' ) ),
		);

		return $f;
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		$out = array();

		foreach ( self::fields() as $key => $def ) {
			$out[ $key ] = $def['default'];
		}

		return $out;
	}

	/**
	 * Clean a full or partial set: unknown keys are dropped, locked fields keep their default.
	 *
	 * @param mixed               $raw  Raw values.
	 * @param array<string,mixed> $base Values missing from $raw come from here.
	 * @return array<string,mixed>
	 */
	public static function sanitize( mixed $raw, array $base = array() ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();

		foreach ( self::fields() as $key => $def ) {
			$value = array_key_exists( $key, $raw ) ? $raw[ $key ] : ( $base[ $key ] ?? $def['default'] );

			if ( ! empty( $def['locked'] ) ) {
				$out[ $key ] = $def['default'];
				continue;
			}

			switch ( $def['type'] ) {
				case 'toggle':
					$out[ $key ] = is_bool( $value ) ? $value : in_array( $value, array( 1, '1', 'true', 'on', 'yes' ), true );
					break;
				case 'number':
					$out[ $key ] = max( (int) $def['min'], min( (int) $def['max'], is_numeric( $value ) ? (int) $value : (int) $def['default'] ) );
					break;
				case 'select':
					$out[ $key ] = is_string( $value ) && in_array( $value, (array) $def['options'], true ) ? $value : $def['default'];
					break;
				default:
					$out[ $key ] = is_scalar( $value ) ? ( 'masks' === $key ? substr( sanitize_textarea_field( (string) $value ), 0, 2000 ) : substr( sanitize_text_field( (string) $value ), 0, 200 ) ) : (string) $def['default'];
			}
		}

		$out['breakpoints'] = self::clean_breakpoints( (string) $out['breakpoints'] );

		return $out;
	}

	/**
	 * Up to six widths, 200 to 4000, largest first. Falls back to the default when nothing is usable.
	 */
	public static function clean_breakpoints( string $raw ): string {
		$list = array();

		foreach ( explode( ',', $raw ) as $part ) {
			$part = trim( $part );

			if ( ctype_digit( $part ) && (int) $part >= 200 && (int) $part <= 4000 ) {
				$list[ (int) $part ] = (int) $part;
			}
		}

		if ( array() === $list ) {
			return '1440,768,390';
		}

		rsort( $list );

		return implode( ',', array_slice( $list, 0, 6 ) );
	}

	/**
	 * Saved settings over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get(): array {
		return self::sanitize( get_option( self::OPTION, array() ) );
	}

	/**
	 * Save, keeping the previous value once for restore.
	 *
	 * @param array<string,mixed> $clean Clean settings.
	 */
	public static function save( array $clean ): void {
		update_option( self::PREV, self::get(), false );
		update_option( self::OPTION, $clean, false );
	}

	public static function can_restore(): bool {
		return is_array( get_option( self::PREV, null ) );
	}

	/**
	 * Swap current and previous. False when there is nothing to restore.
	 */
	public static function restore(): bool {
		$prev = get_option( self::PREV, null );

		if ( ! is_array( $prev ) ) {
			return false;
		}

		$current = self::get();
		update_option( self::OPTION, self::sanitize( $prev ), false );
		update_option( self::PREV, $current, false );

		return true;
	}
}

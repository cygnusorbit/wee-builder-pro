<?php
/**
 * Abilities: clone runs (manifest and gap ledger).
 *
 * - wee-builder/create-clone-run     flatten a site spec into a manifest (dry_run previews)
 * - wee-builder/recon-to-spec        capture tree to site spec (reads only)
 * - wee-builder/get-clone-run        manifest, ledger, summary and coverage
 * - wee-builder/list-clone-runs
 * - wee-builder/update-clone-unit    set a unit's status (parents pass only after their children)
 * - wee-builder/add-clone-gap        add a ledger row
 * - wee-builder/update-clone-gap     change a ledger row
 *
 * Needs `manage_options`, and the engine on. Writes need confirm_live.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class RunAbilities {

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
		$live = array( 'type' => 'boolean', 'description' => 'Required to save.' );
		$run  = array( 'type' => 'string', 'minLength' => 2, 'maxLength' => 60 );
		$meta = static fn( bool $readonly, bool $destructive, bool $idempotent ): array => array( 'annotations' => array( 'readonly' => $readonly, 'destructive' => $destructive, 'idempotent' => $idempotent ) );
		$perm = array( self::class, 'can_manage' );
		$obj  = static fn( array $props, array $req ): array => array( 'type' => 'object', 'properties' => $props, 'required' => $req, 'additionalProperties' => false );

		$defs['wee-builder/create-clone-run']  = array(
			'label'               => __( 'Create a clone run', 'wee-builder-pro' ),
			'description'         => __( 'Flattens a site spec (pages, sections, elements, widgets) into the clone manifest, one queued unit each. Needs the Clone Engine on.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'site' => array( 'type' => 'string' ), 'spec' => $any, 'dry_run' => array( 'type' => 'boolean' ), 'confirm_live' => $live ), array( 'run', 'spec' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'create' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/recon-to-spec']    = array(
			'label'               => __( 'Recon capture to site spec', 'wee-builder-pro' ),
			'description'         => __( 'Turns a recon capture (output of scripts/recon/extract.js, desktop view first) into the site spec that create-clone-run takes. Reads only; saves nothing.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'capture' => array( 'type' => array( 'object', 'array' ) ), 'name' => array( 'type' => 'string' ), 'theme' => array( 'type' => 'array' ), 'states' => array( 'type' => 'array' ) ), array( 'capture' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'spec' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ), // POST: a capture is too big for a query string; nothing is saved.
		);
		$defs['wee-builder/check-clone-capture'] = array(
			'label'               => __( 'Check clone capture (G1)', 'wee-builder-pro' ),
			'description'         => __( 'Compares a site spec with the Capture settings: every breakpoint, light and dark where the site has both, states and the theme layer. Lists what is missing. Nothing is saved.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'spec' => $any ), array( 'spec' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'capture_check' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/map-clone-run']     = array(
			'label'               => __( 'Map a clone run', 'wee-builder-pro' ),
			'description'         => __( 'Maps every queued unit to a catalog element, a theme feature or a gap (theme first, duplicates blocked, fuzzy match at the Mapping score). Gaps go to the ledger once. dry_run previews; saving needs confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'dry_run' => array( 'type' => 'boolean' ), 'confirm_live' => $live ), array( 'run' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'map' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/build-clone-run']   = array(
			'label'               => __( 'Build a clone run', 'wee-builder-pro' ),
			'description'         => __( 'Rebuilds the run from its captures (views.desktop required; tablet and mobile optional) as a stored kit, after the editability scan (G2): any custom CSS, css class, raw HTML or code element fails the build. Nothing goes live: import the kit as drafts afterwards. dry_run scans and returns the stats only; saving needs confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'views' => $any, 'title' => array( 'type' => 'string' ), 'url' => array( 'type' => 'string' ), 'fix' => $any, 'dry_run' => array( 'type' => 'boolean' ), 'confirm_live' => $live ), array( 'run', 'views' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'build' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/clone-visual']      = array(
			'label'               => __( 'Compare a clone with its source visually', 'wee-builder-pro' ),
			'description'         => __( 'Takes full-page screenshots of the source url and the draft page at each breakpoint in the headless browser and returns, per view, the share of pixels within a small colour difference, the page heights and the match per 160px band. images: true also returns small pictures of both desktop shots.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'url' => array( 'type' => 'string' ), 'page_id' => array( 'type' => 'integer' ), 'images' => array( 'type' => 'boolean' ) ), array( 'url', 'page_id' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( CloneSite::class, 'visual' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/clone-site']        = array(
			'label'               => __( 'Clone a site, all in one call', 'wee-builder-pro' ),
			'description'         => __( 'Captures the page at desktop, tablet and mobile in a headless browser (Clone Engine, Capture tab), builds the kit and a draft page, measures the draft in the same browser, corrects widths and gaps and repeats until it stops improving, removes the test pages and returns the report. Nothing runs on a computer of yours. Needs the browser service address and confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'url' => array( 'type' => 'string' ), 'title' => array( 'type' => 'string' ), 'rounds' => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 8 ), 'keep' => array( 'type' => 'boolean', 'description' => 'Keep the final kit and draft page (default true).' ), 'confirm_live' => $live ), array( 'url' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( CloneSite::class, 'run' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, false ),
		);
		$defs['wee-builder/score-clone-unit'] = array(
			'label'               => __( 'Score a clone unit (G3)', 'wee-builder-pro' ),
			'description'         => __( 'Compares the reference computed values of one unit with the built ones: colours within the colour tolerance, fonts exact, sizes and spacing within the px tolerance. A pass sets the unit to scored; a miss sets it to gap and adds one ledger row per run. Saving needs confirm_live; dry_run only returns the diffs.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'unit' => array( 'type' => 'string' ), 'ref' => $any, 'built' => $any, 'dry_run' => array( 'type' => 'boolean' ), 'confirm_live' => $live ), array( 'run', 'unit', 'ref', 'built' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'score_unit' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/score-clone-views'] = array(
			'label'               => __( 'Score clone views (G4)', 'wee-builder-pro' ),
			'description'         => __( 'Judges the visual match of each view (breakpoint and scheme) against the Gates threshold. Per view, never averaged; every wanted view must be present; every mask needs a reason. Records G4 in the gate book. Saving needs confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'views' => array( 'type' => 'array' ), 'dry_run' => array( 'type' => 'boolean' ), 'confirm_live' => $live ), array( 'run', 'views' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'score_views' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/record-clone-gate'] = array(
			'label'               => __( 'Record a clone gate', 'wee-builder-pro' ),
			'description'         => __( 'Records the result of a gate (g1..g11) as pass, fail or not_run, with evidence. A pass needs evidence. Not run is never a pass. Needs confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'gate' => array( 'type' => 'string' ), 'status' => array( 'type' => 'string' ), 'evidence' => array( 'type' => 'string' ), 'confirm_live' => $live ), array( 'run', 'gate', 'status' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'gate_record' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/get-clone-gates'] = array(
			'label'               => __( 'Get the clone gate book', 'wee-builder-pro' ),
			'description'         => __( 'Returns G1..G11 with status and evidence, how many passed, which were not run, and whether the run is complete (owner sign-off is separate).', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run ), array( 'run' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'gate_get' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/get-clone-run']     = array(
			'label'               => __( 'Get a clone run', 'wee-builder-pro' ),
			'description'         => __( 'Returns the manifest, the gap ledger, a status summary and the coverage per section.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run ), array( 'run' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'get' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/list-clone-runs']   = array(
			'label'               => __( 'List clone runs', 'wee-builder-pro' ),
			'description'         => __( 'Lists the stored clone runs with their summaries.', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'additionalProperties' => false, 'default' => array() ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'list_runs' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/update-clone-unit'] = array(
			'label'               => __( 'Update a clone unit', 'wee-builder-pro' ),
			'description'         => __( 'Sets the status of one manifest unit (queued, mapped, built, scored, passed, gap) and optionally how it was mapped (via catalog or fix). A unit passes only after every child passed.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'unit' => array( 'type' => 'string' ), 'status' => array( 'type' => 'string' ), 'via' => array( 'type' => 'string' ), 'confirm_live' => $live ), array( 'run', 'unit', 'status' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'unit' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);
		$defs['wee-builder/add-clone-gap']     = array(
			'label'               => __( 'Add a gap to the ledger', 'wee-builder-pro' ),
			'description'         => __( 'Adds a gap row: gap, unit, layer it is fixed in, patch, proof, status.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'gap' => $any, 'confirm_live' => $live ), array( 'run', 'gap' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'gap_add' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, false ),
		);
		$defs['wee-builder/update-clone-gap']  = array(
			'label'               => __( 'Update a gap in the ledger', 'wee-builder-pro' ),
			'description'         => __( 'Merges changes into one ledger row by its index. Accepted and wontfix rows need a reason.', 'wee-builder-pro' ),
			'input_schema'        => $obj( array( 'run' => $run, 'index' => array( 'type' => 'integer', 'minimum' => 0 ), 'gap' => $any, 'confirm_live' => $live ), array( 'run', 'index', 'gap' ) ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'gap_update' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, false, true ),
		);

		return $defs;
	}

	private static function err( string $code, string $msg, int $status = 400 ): WP_Error {
		return new WP_Error( 'wee_clone_' . $code, $msg, array( 'status' => $status ) );
	}

	private static function gate( mixed $input ): ?WP_Error {
		if ( ! Runs::allowed() ) {
			return self::err( 'engine_off', __( 'Switch the Clone Engine on (General tab) first.', 'wee-builder-pro' ), 403 );
		}
		if ( ! is_array( $input ) || empty( $input['confirm_live'] ) ) {
			return self::err( 'confirm_live', __( 'Pass confirm_live: true to save.', 'wee-builder-pro' ) );
		}

		return null;
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function view( string $id, array $run ): array {
		$units = (array) ( $run['units'] ?? array() );

		return array(
			'run'      => $id,
			'site'     => (string) ( $run['site'] ?? '' ),
			'units'    => $units,
			'gaps'     => (array) ( $run['gaps'] ?? array() ),
			'summary'  => Manifest::summary( $units ),
			'coverage' => Manifest::coverage( $units ),
		);
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function create( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );

		if ( '' === $id ) {
			return self::err( 'run', __( 'Pass a run id.', 'wee-builder-pro' ) );
		}
		if ( ! Runs::allowed() ) {
			return self::gate( array() );
		}

		$units = Manifest::from_spec( $input['spec'] ?? null );
		if ( is_string( $units ) ) {
			return self::err( 'spec', $units );
		}

		$run = array( 'site' => substr( sanitize_text_field( (string) ( $input['site'] ?? '' ) ), 0, 200 ), 'units' => $units, 'gaps' => array(), 'updated' => time() );

		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true ) + self::view( $id, $run );
		}
		if ( null !== Runs::get( $id ) ) {
			return self::err( 'exists', __( 'A run with this id already exists.', 'wee-builder-pro' ), 409 );
		}
		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		Runs::put( $id, $run );

		return self::view( $id, $run );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function spec( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$spec  = SpecBuilder::from_capture( $input['capture'] ?? null, '' !== (string) ( $input['name'] ?? '' ) ? sanitize_text_field( (string) $input['name'] ) : 'Home' );

		if ( is_string( $spec ) ) {
			return self::err( 'capture', $spec );
		}

		$spec = SpecBuilder::with_layers( $spec, (array) ( $input['theme'] ?? array() ), (array) ( $input['states'] ?? array() ) );

		$units = Manifest::from_spec( $spec );

		return array( 'spec' => $spec, 'units' => is_array( $units ) ? count( $units ) : 0, 'error' => is_string( $units ) ? $units : '', 'capture_check' => Completeness::check( $spec, Settings::get() ) );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function capture_check( mixed $input = null ): array|WP_Error {
		$spec = is_array( $input ) && is_array( $input['spec'] ?? null ) ? $input['spec'] : null;

		if ( null === $spec ) {
			return self::err( 'spec', __( 'Pass a site spec.', 'wee-builder-pro' ) );
		}

		return Completeness::check( $spec, Settings::get() );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function map( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );

		if ( null === $run ) {
			return self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 );
		}

		$catalog = array();
		foreach ( \WeeBuilder\Elements\Registry::instance()->all() as $element ) {
			$catalog[ $element->type() ] = $element->label();
		}

		$s    = Settings::get();
		$done = Mapper::map( (array) $run['units'], $catalog, (array) ( $run['gaps'] ?? array() ), (int) $s['match_score'], ! empty( $s['block_duplicates'] ) );

		if ( empty( $input['dry_run'] ) ) {
			$no = self::gate( $input );
			if ( $no ) {
				return $no;
			}

			$run['units'] = $done['units'];
			foreach ( $done['new_gaps'] as $row ) {
				$row         = Manifest::clean_gap( $row );
				$row['date'] = gmdate( 'Y-m-d' );
				$run['gaps'][] = $row;
			}
			$run['updated'] = time();
			Runs::put( $id, $run );
		}

		return array( 'dry_run' => ! empty( $input['dry_run'] ), 'mapped' => count( $done['report'] ), 'new_gaps' => count( $done['new_gaps'] ), 'report' => $done['report'] ) + self::view( $id, array_merge( $run, array( 'units' => $done['units'] ) ) );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function build( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );

		if ( null === $run ) {
			return self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 );
		}
		if ( ! Runs::allowed() ) {
			return self::gate( array() );
		}

		$title = '' !== (string) ( $input['title'] ?? '' ) ? sanitize_text_field( (string) $input['title'] ) : ( '' !== (string) ( $run['site'] ?? '' ) ? (string) $run['site'] : $id );
		$kit   = \WeeBuilderPro\Demos\Recon::build( is_array( $input['views'] ?? null ) ? $input['views'] : array(), $title, (string) ( $input['url'] ?? '' ), is_array( $input['fix'] ?? null ) ? $input['fix'] : array() );

		if ( $kit instanceof WP_Error ) {
			return $kit;
		}

		$bad = array();
		foreach ( (array) $kit['pages'] as $page ) {
			$bad = array_merge( $bad, Editability::scan( $page['tree'] ?? array() ) );
		}
		foreach ( (array) $kit['templates'] as $tpl ) {
			$bad = array_merge( $bad, Editability::scan( $tpl['tree'] ?? array() ) );
		}

		$stats = $kit['stats'];
		unset( $stats['leaf_src'], $stats['box_src'], $stats['doc_src'] );

		if ( array() !== $bad ) {
			return new WP_Error( 'wee_clone_editability', sprintf( __( 'G2 failed: %d editability violation(s). Fix the builder or theme so a setting covers it; nothing was stored.', 'wee-builder-pro' ), count( $bad ) ), array( 'status' => 422, 'violations' => array_slice( $bad, 0, 50 ) ) );
		}
		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true, 'g2' => 'pass', 'stats' => $stats );
		}

		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		unset( $kit['stats'] );
		$json = wp_json_encode( $kit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! is_string( $json ) ) {
			return self::err( 'encode', __( 'The kit could not be encoded.', 'wee-builder-pro' ), 500 );
		}

		$slug = \WeeBuilderPro\Demos\Exchange::import( $json );
		if ( $slug instanceof WP_Error ) {
			return $slug;
		}

		foreach ( (array) $run['units'] as $i => $u ) {
			if ( 'mapped' === $u['status'] ) {
				$run['units'][ $i ]['status'] = 'built';
			}
		}
		$run['kit']     = (string) $slug;
		$g2             = Gates::record( (array) ( $run['gates'] ?? array() ), 'g2', 'pass', sprintf( 'Editability scan clean: %d section(s), %d template(s)', (int) ( $stats['sections'] ?? 0 ), (int) ( $stats['templates'] ?? 0 ) ) );
		$run['gates']   = is_array( $g2 ) ? $g2 : (array) ( $run['gates'] ?? array() );
		$run['updated'] = time();
		Runs::put( $id, $run );

		return array( 'g2' => 'pass', 'kit' => (string) $slug, 'stats' => $stats, 'next' => 'import-kit with mode "page" to review it as a draft.' ) + self::view( $id, $run );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function score_unit( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );
		$unit  = sanitize_key( (string) ( $input['unit'] ?? '' ) );

		if ( null === $run ) {
			return self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 );
		}

		$r = Scorer::g3( is_array( $input['ref'] ?? null ) ? $input['ref'] : array(), is_array( $input['built'] ?? null ) ? $input['built'] : array(), Settings::get() );

		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true, 'unit' => $unit ) + $r;
		}
		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		$units = Manifest::set_status( (array) $run['units'], $unit, $r['pass'] ? 'scored' : 'gap' );
		if ( is_string( $units ) ) {
			return self::err( 'unit', $units, 409 );
		}

		$run['units'] = $units;
		if ( ! $r['pass'] ) {
			$text = sprintf( 'Computed values differ on unit %s: %s', $unit, implode( ', ', array_column( array_slice( $r['diffs'], 0, 6 ), 'prop' ) ) );
			$have = array_filter( (array) ( $run['gaps'] ?? array() ), static fn( $g ) => ( $g['gap'] ?? '' ) === $text );
			if ( array() === $have ) {
				$row         = Manifest::clean_gap( array( 'gap' => $text, 'unit' => $unit, 'layer' => 'style-group', 'status' => 'open' ) );
				$row['date'] = gmdate( 'Y-m-d' );
				$run['gaps'][] = $row;
			}
		}
		$run['updated'] = time();
		Runs::put( $id, $run );

		return array( 'unit' => $unit ) + $r;
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function score_views( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );

		if ( null === $run ) {
			return self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 );
		}

		$s      = Settings::get();
		$wanted = array();
		foreach ( array_map( 'intval', array_filter( explode( ',', (string) $s['breakpoints'] ), 'strlen' ) ) as $w ) {
			$wanted[] = $w . ':light';
			if ( ! empty( $s['light_dark'] ) && ! empty( $input['dark'] ) ) {
				$wanted[] = $w . ':dark';
			}
		}

		$r = Scorer::g4( is_array( $input['views'] ?? null ) ? $input['views'] : array(), $s, $wanted );

		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true ) + $r;
		}
		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		$ev   = sprintf( '%d view(s), threshold %s%%, failed: %s, missing: %s', count( $r['views'] ), (string) $r['threshold'], implode( ' ', $r['failed'] ) ?: 'none', implode( ' ', $r['missing'] ) ?: 'none' );
		$book = Gates::record( (array) ( $run['gates'] ?? array() ), 'g4', $r['pass'] ? 'pass' : 'fail', $ev );
		if ( is_string( $book ) ) {
			return self::err( 'gate', $book );
		}

		$run['gates']   = $book;
		$run['updated'] = time();
		Runs::put( $id, $run );

		return $r;
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function gate_record( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );

		if ( null === $run ) {
			return self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 );
		}
		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		$book = Gates::record( (array) ( $run['gates'] ?? array() ), sanitize_key( (string) ( $input['gate'] ?? '' ) ), sanitize_key( (string) ( $input['status'] ?? '' ) ), (string) ( $input['evidence'] ?? '' ) );
		if ( is_string( $book ) ) {
			return self::err( 'gate', $book );
		}

		$run['gates']   = $book;
		$run['updated'] = time();
		Runs::put( $id, $run );

		return Gates::summary( $book );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function gate_get( mixed $input = null ): array|WP_Error {
		$id  = sanitize_key( (string) ( is_array( $input ) ? ( $input['run'] ?? '' ) : '' ) );
		$run = Runs::get( $id );

		return null === $run ? self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 ) : Gates::summary( (array) ( $run['gates'] ?? array() ) );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function get( mixed $input = null ): array|WP_Error {
		$id  = sanitize_key( (string) ( is_array( $input ) ? ( $input['run'] ?? '' ) : '' ) );
		$run = Runs::get( $id );

		return null === $run ? self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 ) : self::view( $id, $run );
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function list_runs(): array {
		$out = array();

		foreach ( Runs::all() as $id => $run ) {
			$out[] = array( 'run' => (string) $id, 'site' => (string) ( $run['site'] ?? '' ), 'summary' => Manifest::summary( (array) ( $run['units'] ?? array() ) ), 'gaps' => count( (array) ( $run['gaps'] ?? array() ) ) );
		}

		return array( 'runs' => $out );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function unit( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );

		if ( null === $run ) {
			return self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 );
		}
		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		$new = Manifest::set_status( (array) $run['units'], sanitize_key( (string) ( $input['unit'] ?? '' ) ), sanitize_key( (string) ( $input['status'] ?? '' ) ), sanitize_key( (string) ( $input['via'] ?? '' ) ) );
		if ( is_string( $new ) ) {
			return self::err( 'unit', $new, 409 );
		}

		$run['units']   = $new;
		$run['updated'] = time();
		Runs::put( $id, $run );

		return self::view( $id, $run );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function gap_add( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );

		if ( null === $run ) {
			return self::err( 'missing', __( 'No such run.', 'wee-builder-pro' ), 404 );
		}
		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		$row = Manifest::clean_gap( $input['gap'] ?? array() );
		if ( '' === $row['gap'] ) {
			return self::err( 'gap', __( 'A gap needs a description.', 'wee-builder-pro' ) );
		}
		if ( in_array( $row['status'], array( 'accepted', 'wontfix' ), true ) && '' === $row['reason'] ) {
			return self::err( 'reason', __( 'Accepted and wontfix gaps need a reason.', 'wee-builder-pro' ) );
		}

		$row['date']    = gmdate( 'Y-m-d' );
		$run['gaps'][]  = $row;
		$run['updated'] = time();
		Runs::put( $id, $run );

		return self::view( $id, $run );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function gap_update( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_key( (string) ( $input['run'] ?? '' ) );
		$run   = Runs::get( $id );
		$i     = (int) ( $input['index'] ?? -1 );

		if ( null === $run || ! isset( $run['gaps'][ $i ] ) ) {
			return self::err( 'missing', __( 'No such run or gap.', 'wee-builder-pro' ), 404 );
		}
		$no = self::gate( $input );
		if ( $no ) {
			return $no;
		}

		$old = (array) $run['gaps'][ $i ];
		$row = Manifest::clean_gap( array_merge( $old, is_array( $input['gap'] ?? null ) ? $input['gap'] : array() ) );
		if ( in_array( $row['status'], array( 'accepted', 'wontfix' ), true ) && '' === $row['reason'] ) {
			return self::err( 'reason', __( 'Accepted and wontfix gaps need a reason.', 'wee-builder-pro' ) );
		}

		$row['date']       = (string) ( $old['date'] ?? gmdate( 'Y-m-d' ) );
		$run['gaps'][ $i ] = $row;
		$run['updated']    = time();
		Runs::put( $id, $run );

		return self::view( $id, $run );
	}
}

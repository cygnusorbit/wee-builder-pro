<?php
/**
 * Clone a site from one call: capture with the headless browser, build the kit and a draft page, measure the draft in the same
 * browser, correct widths and gaps, repeat until it stops improving, clean up the test pages and return a report.
 * Nothing runs on the owner's computer; everything goes over HTTP from WordPress.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

use WP_Error;
use WeeBuilderPro\Demos\Exchange;
use WeeBuilderPro\Demos\Importer;
use WeeBuilderPro\Demos\Recon;

defined( 'ABSPATH' ) || exit;

final class CloneSite {

	private const TOL = 4;

	/** Meta on a preview header or footer: the draft page it belongs to. */
	private const PREVIEW_META = 'wee_clone_preview';

	/**
	 * Only when a request arrives on the browser service's own address for this site: the site's home and site address become that address.
	 */
	public static function hooks(): void {
		add_filter( 'option_home', array( self::class, 'host_url' ) );
		add_filter( 'option_siteurl', array( self::class, 'host_url' ) );
		add_action( 'template_redirect', array( self::class, 'start_buffer' ), -999 );
		add_action( 'wp_trash_post', array( self::class, 'forget_preview' ) );
		add_filter( 'show_admin_bar', array( self::class, 'no_admin_bar' ), 99 );
		add_action( 'before_delete_post', array( self::class, 'forget_preview' ) );
	}

	/**
	 * Front page output for the browser service: this site's own address becomes the one the service uses.
	 */
	public static function start_buffer(): void {
		if ( empty( $_SERVER['HTTP_HOST'] ) ) {
			return;
		}
		$p = wp_parse_url( trim( (string) ( Settings::get()['browser_site_url'] ?? '' ) ) );
		if ( ! is_array( $p ) || empty( $p['host'] ) ) {
			return;
		}
		$to = ( $p['scheme'] ?? 'http' ) . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
		if ( strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) !== strtolower( $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' ) ) ) {
			return;
		}
		$c    = wp_parse_url( WP_CONTENT_URL );
		$from = ( $c['scheme'] ?? 'http' ) . '://' . ( $c['host'] ?? '' ) . ( isset( $c['port'] ) ? ':' . $c['port'] : '' );
		if ( $from === $to || '://' === substr( $from, 0, 3 ) ) {
			return;
		}
		ob_start(
			static fn( string $html ): string => str_replace(
				array( $from, str_replace( '/', '\\/', $from ) ),
				array( $to, str_replace( '/', '\\/', $to ) ),
				$html
			)
		);
	}

	/**
	 * @param mixed $url The stored address.
	 * @return mixed
	 */
	public static function host_url( mixed $url ): mixed {
		static $cfg = null;

		if ( ! is_string( $url ) || empty( $_SERVER['HTTP_HOST'] ) ) {
			return $url;
		}
		if ( null === $cfg ) {
			$cfg = array( 'host' => '', 'scheme' => 'http' );
			$bs  = trim( (string) ( Settings::get()['browser_site_url'] ?? '' ) );
			$p   = wp_parse_url( $bs );
			if ( is_array( $p ) && ! empty( $p['host'] ) ) {
				$cfg = array( 'host' => $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' ), 'scheme' => (string) ( $p['scheme'] ?? 'http' ) );
			}
		}
		if ( '' === $cfg['host'] || strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) !== strtolower( $cfg['host'] ) ) {
			return $url;
		}

		return $cfg['scheme'] . '://' . $cfg['host'] . (string) wp_parse_url( $url, PHP_URL_PATH );
	}

	/**
	 * @param mixed $input url, title, rounds (0 to 8), keep (default true), confirm_live.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function run( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();

		if ( ! Runs::allowed() ) {
			return new WP_Error( 'wee_clone_engine_off', __( 'Switch the Clone Engine on (General tab) first.', 'wee-builder-pro' ), array( 'status' => 403 ) );
		}
		if ( empty( $input['confirm_live'] ) ) {
			return new WP_Error( 'wee_clone_confirm_live', __( 'Pass confirm_live: true. The clone is stored as a kit and a draft page.', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		$url = esc_url_raw( (string) ( $input['url'] ?? '' ) );
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return new WP_Error( 'wee_clone_url', __( 'Pass the page address to clone (http or https).', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}
		if ( ! Browser::ready() ) {
			return new WP_Error( 'wee_clone_browser_off', __( 'No browser service is set. Enter its address on the Clone Engine page (Capture tab).', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 900 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}

		$s      = Settings::get();
		$rounds = max( 0, min( 8, (int) ( $input['rounds'] ?? 4 ) ) );
		$keep   = ! array_key_exists( 'keep', $input ) || ! empty( $input['keep'] );
		$host   = (string) wp_parse_url( $url, PHP_URL_HOST );
		$title  = '' !== (string) ( $input['title'] ?? '' ) ? sanitize_text_field( (string) $input['title'] ) : $host;
		$names  = array( 'desktop', 'tablet', 'mobile' );
		$widths = array();
		foreach ( array_slice( array_map( 'intval', explode( ',', (string) $s['breakpoints'] ) ), 0, 3 ) as $i => $w ) {
			$widths[] = array( $names[ $i ], $w );
		}

		$cap = Browser::run( Browser::CAPTURE, array( 'url' => $url, 'widths' => $widths, 'settle' => (int) $s['settle_ms'], 'extract' => Browser::extract_js() ), 300 );
		if ( $cap instanceof WP_Error ) {
			return $cap;
		}
		$views = isset( $cap['views'] ) && is_array( $cap['views'] ) ? $cap['views'] : array();
		if ( empty( $views['desktop']['root'] ) ) {
			$seen = substr( (string) wp_json_encode( $cap ), 0, 400 );

			return new WP_Error( 'wee_clone_capture_empty', sprintf( /* translators: %s: start of the reply */ __( 'The browser service answered, but the desktop capture has no page tree. It returned: %s', 'wee-builder-pro' ), $seen ), array( 'status' => 502 ) );
		}

		$fix     = array();
		$history = array();
		$best    = null;
		$cur     = null;
		$stats   = array();

		for ( $r = 0; $r <= $rounds; $r++ ) {
			$built = self::build_draft( $views, $title, $url, $fix );
			if ( $built instanceof WP_Error ) {
				self::drop( $cur );
				return $built;
			}
			$m = self::measure( (int) $built['page'], $widths );
			if ( $m instanceof WP_Error ) {
				self::drop( $built );
				self::drop( $cur );
				return $m;
			}

			$next  = $fix;
			$score = self::compare( $built['src'], $m, $next, (array) $built['boxes'] );
			self::drop( $cur );
			$cur   = $built;
			$stats = $built['stats'];

			$history[] = array( 'round' => $r, 'match' => $score['pct'], 'views' => $score['views'], 'order_ok' => $score['order_ok'] );

			if ( null === $best || $score['pct'] > $best['pct'] ) {
				$best = array( 'pct' => $score['pct'], 'fix' => $fix, 'round' => $r );
			} elseif ( $score['pct'] < $best['pct'] ) {
				break; // got worse: go back to the best set of corrections
			}
			if ( 0 === $score['changed'] || $r === $rounds || ! $score['order_ok'] ) {
				break;
			}
			$fix = $next;
		}

		if ( null !== $best && $best['round'] !== (int) $history[ count( $history ) - 1 ]['round'] ) {
			self::drop( $cur );
			$cur = self::build_draft( $views, $title, $url, $best['fix'] );
			if ( $cur instanceof WP_Error ) {
				return $cur;
			}
			$stats = $cur['stats'];
		}

		$visual = $keep ? self::shots( $url, (int) $cur['page'], $widths, false ) : array();
		$report = array(
			'url'      => $url,
			'title'    => $title,
			'rounds'   => $history,
			'visual'   => $visual instanceof WP_Error ? array( 'error' => $visual->get_error_message() ) : $visual,
			'best'     => $best,
			'stats'    => $stats,
			'kept'     => $keep,
			'kit'      => $keep ? (string) $cur['slug'] : '',
			'page_id'  => $keep ? (int) $cur['page'] : 0,
			'edit_url' => $keep ? (string) get_edit_post_link( (int) $cur['page'], 'raw' ) : '',
			'note'     => 'Match is the share of text, heading and button widths and vertical gaps within ' . self::TOL . 'px of the source, per view. The theme header and footer are not part of it.',
		);

		if ( ! $keep ) {
			self::drop( $cur );
		}

		return $report;
	}

	/**
	 * Visual comparison of a source page and a draft page: share of pixels within a small colour difference, per view and per band of the page.
	 *
	 * @param mixed $input url, page_id, images (bool: return small pictures of both desktop shots).
	 * @return array<string,mixed>|WP_Error
	 */
	public static function visual( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$url   = esc_url_raw( (string) ( $input['url'] ?? '' ) );
		$page  = (int) ( $input['page_id'] ?? 0 );

		if ( ! Runs::allowed() ) {
			return new WP_Error( 'wee_clone_engine_off', __( 'Switch the Clone Engine on (General tab) first.', 'wee-builder-pro' ), array( 'status' => 403 ) );
		}
		if ( ! preg_match( '#^https?://#i', $url ) || $page < 1 || null === get_post( $page ) ) {
			return new WP_Error( 'wee_clone_visual_input', __( 'Pass the source url and the draft page_id.', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}

		$s      = Settings::get();
		$names  = array( 'desktop', 'tablet', 'mobile' );
		$widths = array();
		foreach ( array_slice( array_map( 'intval', explode( ',', (string) $s['breakpoints'] ) ), 0, 3 ) as $i => $w ) {
			$widths[] = array( $names[ $i ], $w );
		}

		return self::shots( $url, $page, $widths, ! empty( $input['images'] ) );
	}

	/**
	 * @param array<int,array{0:string,1:int}> $widths Views.
	 * @return array<string,mixed>|WP_Error
	 */
	private static function shots( string $url, int $page, array $widths, bool $images ): array|WP_Error {
		$s    = Settings::get();
		$home = untrailingslashit( home_url() );
		$draft = add_query_arg( array( 'page_id' => $page, 'preview' => 'true', 'wee_clone' => 1 ), $home . '/' );
		$bs   = rtrim( trim( (string) ( $s['browser_site_url'] ?? '' ) ), '/' );
		if ( '' !== $bs ) {
			$draft = $bs . substr( $draft, strlen( $home ) );
		}

		$cookie = wp_generate_auth_cookie( get_current_user_id(), time() + 900, 'logged_in' );
		$ctx    = array(
			'src'     => $url,
			'draft'   => $draft,
			'widths'  => $widths,
			'settle'  => (int) $s['settle_ms'],
			'images'  => $images,
			'cookies' => array( array( 'name' => LOGGED_IN_COOKIE, 'value' => $cookie, 'url' => $draft ) ),
		);

		return Browser::run( Browser::SHOT, $ctx, 420 );
	}

	/**
	 * @param array<string,mixed> $views Captures per view.
	 * @param array<string,mixed> $fix   Corrections.
	 * @return array<string,mixed>|WP_Error slug, page, src, stats.
	 */
	private static function build_draft( array $views, string $title, string $url, array $fix ): array|WP_Error {
		$kit = Recon::build( $views, $title, $url, $fix );
		if ( $kit instanceof WP_Error ) {
			return $kit;
		}

		$bad = array();
		foreach ( array_merge( (array) $kit['pages'], (array) $kit['templates'] ) as $part ) {
			$bad = array_merge( $bad, Editability::scan( $part['tree'] ?? array() ) );
		}
		if ( array() !== $bad ) {
			return new WP_Error( 'wee_clone_editability', sprintf( /* translators: %d: count */ __( 'G2 failed: %d editability violation(s). Nothing was stored.', 'wee-builder-pro' ), count( $bad ) ), array( 'status' => 422, 'violations' => array_slice( $bad, 0, 50 ) ) );
		}

		$stats = (array) $kit['stats'];
		$src   = (array) ( $stats['leaf_src'] ?? array() );
		$boxes = array( 'boxes' => (array) ( $stats['box_src'] ?? array() ), 'doc' => (array) ( $stats['doc_src'] ?? array() ) );
		unset( $stats['leaf_src'], $stats['box_src'], $stats['doc_src'], $kit['stats'] );

		$json = wp_json_encode( $kit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! is_string( $json ) ) {
			return new WP_Error( 'wee_clone_encode', __( 'The kit could not be encoded.', 'wee-builder-pro' ), array( 'status' => 500 ) );
		}
		$slug = Exchange::import( $json );
		if ( $slug instanceof WP_Error ) {
			return $slug;
		}
		$page = Importer::import_page( (string) $slug, 'home' );
		if ( $page instanceof WP_Error ) {
			Exchange::delete( (string) $slug );
			return $page;
		}

		self::preview_parts( (array) ( $kit['templates'] ?? array() ), (int) $page );

		return array( 'slug' => (string) $slug, 'page' => (int) $page, 'src' => $src, 'boxes' => $boxes, 'stats' => $stats );
	}

	/**
	 * The engine's own page requests (they carry wee_clone) show no admin bar: the page being cloned has none.
	 *
	 * @param mixed $show Whether the bar shows.
	 */
	public static function no_admin_bar( mixed $show ): mixed {
		return isset( $_GET['wee_clone'] ) ? false : $show; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/**
	 * A draft page's preview header and footer go with the page.
	 *
	 * @param mixed $post_id Page being trashed or deleted.
	 */
	public static function forget_preview( mixed $post_id ): void {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || 'page' !== get_post_type( $post_id ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'     => \WeeBuilderPro\Templates\PostType::NAME,
				'post_status'   => 'any',
				'numberposts'   => 10,
				'fields'        => 'ids',
				'no_found_rows' => true,
				'meta_key'      => self::PREVIEW_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'    => $post_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}

	/**
	 * The kit's header and footer as templates for this one draft page (the page being cloned has its own, not the theme's).
	 * The condition is the page's id, so no other page on the site changes; the page's options choose them.
	 *
	 * @param array<int,mixed> $templates Kit templates.
	 * @param int              $page      Draft page id.
	 * @return array<int,int> Template ids made.
	 */
	private static function preview_parts( array $templates, int $page ): array {
		$made   = array();
		$choice = array();
		foreach ( $templates as $tpl ) {
			$type = is_array( $tpl ) ? (string) ( $tpl['type'] ?? '' ) : '';
			if ( ! in_array( $type, array( 'header', 'footer' ), true ) || isset( $choice[ $type . '_tpl' ] ) || empty( $tpl['tree'] ) ) {
				continue;
			}
			$id = \WeeBuilderPro\Templates\PostType::create( 'Clone preview ' . $type, $type );
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( (int) $id, self::PREVIEW_META, $page );
			update_post_meta( (int) $id, \WeeBuilderPro\Templates\PostType::META_CONDITIONS, wp_slash( (string) wp_json_encode( array( array( 'mode' => 'include', 'type' => 'post', 'value' => (string) $page ) ) ) ) );
			$saved = \WeeBuilder\Document::save( (int) $id, (array) $tpl['tree'] );
			if ( is_wp_error( $saved ) ) {
				wp_delete_post( (int) $id, true );
				continue;
			}
			wp_update_post( array( 'ID' => (int) $id, 'post_status' => 'publish' ) );
			$choice[ $type . '_tpl' ] = (string) $id;
			$made[]                   = (int) $id;
		}
		if ( array() !== $choice ) {
			update_post_meta( $page, 'weelloow_page_options', $choice );
		}

		return $made;
	}

	/**
	 * Remove a test page and its kit.
	 *
	 * @param array<string,mixed>|WP_Error|null $built Result of build_draft.
	 */
	private static function drop( mixed $built ): void {
		if ( ! is_array( $built ) ) {
			return;
		}
		if ( ! empty( $built['page'] ) ) {
			wp_delete_post( (int) $built['page'], true );
		}
		if ( ! empty( $built['slug'] ) ) {
			if ( null !== Importer::record( (string) $built['slug'] ) ) {
				Importer::remove( (string) $built['slug'] );
			}
			Exchange::delete( (string) $built['slug'] );
		}
	}

	/**
	 * Measure the draft page at every width through the browser service.
	 *
	 * @param array<int,array{0:string,1:int}> $widths Views.
	 * @return array<string,mixed>|WP_Error
	 */
	private static function measure( int $page, array $widths ): array|WP_Error {
		$s    = Settings::get();
		$home = untrailingslashit( home_url() );
		$url  = add_query_arg( array( 'page_id' => $page, 'preview' => 'true', 'wee_clone' => 1 ), $home . '/' );
		$bs   = rtrim( trim( (string) ( $s['browser_site_url'] ?? '' ) ), '/' );
		if ( '' !== $bs ) {
			$url = $bs . substr( $url, strlen( $home ) );
		}

		$user   = get_current_user_id();
		$cookie = wp_generate_auth_cookie( $user, time() + 900, 'logged_in' );
		$ctx    = array(
			'url'     => $url,
			'widths'  => $widths,
			'settle'  => (int) $s['settle_ms'],
			'leaves'  => Browser::LEAVES,
			'boxes'   => Browser::BOXES,
			'cookies' => array( array( 'name' => LOGGED_IN_COOKIE, 'value' => $cookie, 'url' => $url ) ),
		);

		return Browser::run( Browser::MEASURE, $ctx, 240 );
	}

	/**
	 * Compare source and clone containers and columns (same document order). Adds wrap corrections, and minimum-height corrections for top-level sections, to $fix.
	 * Safety: nothing is scored or corrected unless the two lists line up (same count and order of containers and columns); a box is corrected only when it holds
	 * the same number of texts, headings and buttons as its source; a correction is checked on the next round and undone (and never tried again) if its box got worse.
	 *
	 * @param array<int,array<string,mixed>> $src  Source boxes in kit order.
	 * @param array<int,array<string,mixed>> $cb   Clone boxes in document order.
	 * @param string                         $view desktop, tablet or mobile.
	 * @param string                         $k    d, tb or mb.
	 * @param array<string,mixed>            $fix  Corrections (changed here).
	 * @return array<string,mixed>
	 */
	private static function boxes( array $src, array $cb, string $view, string $k, array &$fix ): array {
		$res = array(
			'ok'        => 0,
			'total'     => 0,
			'top_ok'    => 0,
			'top_total' => 0,
			'changed'   => 0,
			'reverted'  => 0,
			'skipped'   => 0,
			'aligned'   => true,
			'count'     => count( $cb ) . '/' . count( $src ),
			'sections'  => array(),
		);
		if ( array() === $src || array() === $cb || count( $src ) !== count( $cb ) ) {
			$res['aligned'] = false;

			return $res;
		}
		foreach ( $src as $i => $b ) {
			if ( ( $b['t'] ?? '' ) !== ( $cb[ $i ]['t'] ?? '' ) ) {
				$res['aligned'] = false;

				return $res;
			}
		}

		foreach ( $src as $i => $b ) {
			$c    = (array) $cb[ $i ];
			$real = (array) ( $b[ $k ] ?? array() );
			if ( count( $real ) < 4 || ! isset( $c['h'] ) ) {
				continue;
			}
			$key  = 'b' . $i;
			$rh   = (float) $real[3];
			$ch   = (float) $c['h'];
			$err  = abs( $rh - $ch );
			$h_ok = $err <= max( (float) self::TOL, 0.02 * $rh );
			$top  = ! empty( $b['top'] );
			++$res['total'];
			if ( $h_ok ) {
				++$res['ok'];
			}
			if ( $top ) {
				++$res['top_total'];
				if ( $h_ok ) {
					++$res['top_ok'];
				}
				$res['sections'][] = array( 'i' => (int) $i, 'source' => (int) round( $rh ), 'clone' => (int) round( $ch ), 'ok' => $h_ok );
			}

			if ( ! isset( $b['n'], $c['n'] ) || (int) $b['n'] !== (int) $c['n'] ) {
				++$res['skipped'];
				continue;
			}

			// Check last round's corrections for this box: keep one that brought it closer, undo one that did not.
			foreach ( array( 'wr', 'mh' ) as $kind ) {
				$was = $fix[ $key ][ $view ][ $kind . '_e' ] ?? null;
				if ( null === $was || ! isset( $fix[ $key ][ $view ][ $kind ] ) ) {
					continue;
				}
				if ( $err > (float) $was + 2.0 ) {
					unset( $fix[ $key ][ $view ][ $kind ], $fix[ $key ][ $view ][ $kind . '_e' ] );
					$fix[ $key ][ $view ][ $kind . '_x' ] = 1;
					++$res['changed'];
					++$res['reverted'];
				} else {
					unset( $fix[ $key ][ $view ][ $kind . '_e' ] );
				}
			}

			$wrapped = false;
			$sl      = isset( $b['l'][ $k ] ) ? (int) $b['l'][ $k ] : 0;
			if ( $sl > 0 && isset( $c['l'] ) && empty( $fix[ $key ][ $view ]['wr_x'] ) && str_contains( (string) ( $c['dp'] ?? '' ), 'flex' ) && ! in_array( (string) ( $c['dr'] ?? 'row' ), array( 'column', 'column-reverse' ), true ) ) {
				$cl      = (int) $c['l'];
				$is_no   = 'nowrap' === (string) ( $c['wr'] ?? '' );
				$want    = $cl > $sl ? 'nowrap' : 'wrap';
				if ( ( $cl > $sl && ! $is_no ) || ( $cl < $sl && $is_no ) ) {
					$wrapped = true;
					if ( ( $fix[ $key ][ $view ]['wr'] ?? '' ) !== $want ) {
						$fix[ $key ][ $view ]['wr']   = $want;
						$fix[ $key ][ $view ]['wr_e'] = $err;
						++$res['changed'];
					}
				}
			}

			// A top-level section that is too short keeps at least the source height (content-box: without the padding).
			if ( $top && ! $h_ok && ! $wrapped && $ch < $rh && $rh - $ch <= 900 && empty( $fix[ $key ][ $view ]['mh_x'] ) ) {
				$target = 'border-box' === (string) ( $c['bs'] ?? '' ) ? $rh : max( 0.0, $rh - (float) ( $b['pb'] ?? 0 ) );
				$target = (float) round( $target );
				if ( $target > 0 && (float) ( $fix[ $key ][ $view ]['mh'] ?? 0 ) !== $target ) {
					$fix[ $key ][ $view ]['mh']   = $target;
					$fix[ $key ][ $view ]['mh_e'] = $err;
					++$res['changed'];
				}
			}
		}

		return $res;
	}

	/**
	 * Compare source and clone leaves, add corrections to $fix.
	 *
	 * @param array<int,array<string,mixed>> $src Source leaves in kit order.
	 * @param array<string,mixed>            $m   Clone leaves per view.
	 * @param array<string,mixed>            $fix Corrections (changed here).
	 * @return array{pct:float,changed:int,order_ok:bool,views:array<string,mixed>}
	 */
	private static function compare( array $src, array $m, array &$fix, array $bx = array() ): array {
		$keys    = array( 'desktop' => 'd', 'tablet' => 'tb', 'mobile' => 'mb' );
		$ok      = 0;
		$total   = 0;
		$changed = 0;
		$views   = array();
		$order   = true;

		foreach ( $keys as $view => $k ) {
			$cl = isset( $m[ $view ] ) && is_array( $m[ $view ] ) ? array_values( $m[ $view ] ) : array();
			if ( array() === $cl ) {
				continue;
			}
			// Guard: leaves must line up by text, or corrections would land on the wrong element.
			$agree = 0;
			$seen  = 0;
			foreach ( $src as $i => $leaf ) {
				if ( empty( $leaf[ $k ] ) || ! isset( $cl[ $i ] ) ) {
					continue;
				}
				++$seen;
				if ( strtolower( substr( (string) ( $leaf['s'] ?? '' ), 0, 12 ) ) === strtolower( substr( (string) $cl[ $i ]['s'], 0, 12 ) ) ) {
					++$agree;
				}
			}
			if ( $seen > 0 && $agree / $seen < 0.6 ) {
				$order = false;
				$views[ $view ] = array( 'aligned' => round( 100 * $agree / $seen ) );
				continue;
			}

			$vw  = 0;
			$vo  = 0;
			$led = array(); // 1097: leaves whose width is far off.
			$gl  = array(); // 1098: gaps that were corrected.
			$gw = 0;
			$go = 0;
			foreach ( $src as $i => $leaf ) {
				$real = $leaf[ $k ] ?? array();
				if ( count( $real ) < 4 || ! isset( $cl[ $i ] ) ) {
					continue;
				}
				++$vw;
				if ( abs( (float) $real[2] - (float) $cl[ $i ]['w'] ) > 40 && count( $led ) < 12 ) {
					$led[] = array( 'i' => $i, 'src' => substr( (string) ( $leaf['s'] ?? '' ), 0, 24 ), 'clone' => substr( (string) ( $cl[ $i ]['s'] ?? '' ), 0, 24 ), 'real' => array_map( 'round', array_slice( $real, 0, 4 ) ), 'got' => array( round( (float) $cl[ $i ]['y'] ), round( (float) $cl[ $i ]['w'] ), round( (float) $cl[ $i ]['h'] ) ) );
				}
				if ( abs( (float) $real[2] - (float) $cl[ $i ]['w'] ) <= self::TOL ) {
					++$vo;
				} elseif ( (float) $real[2] > 0 ) {
					$new = (int) round( (float) $real[2] );
					if ( ( $fix[ $i ][ $view ]['w'] ?? null ) !== $new ) {
						$fix[ $i ][ $view ]['w'] = $new;
						++$changed;
					}
				}

				$pr = $src[ $i - 1 ][ $k ] ?? array();
				if ( $i < 1 || count( $pr ) < 4 || ! isset( $cl[ $i - 1 ] ) ) {
					continue;
				}
				$gr = (float) $real[1] - ( (float) $pr[1] + (float) $pr[3] );
				// 1094: a line-height difference is not a gap: centre the clone box on the source height when only the height differs a little.
				$cy  = (float) $cl[ $i ]['y'];
				$ch  = (float) $cl[ $i ]['h'];
				if ( (float) $real[3] < 40 && abs( $ch - (float) $real[3] ) <= 12 ) {
					$cy += ( $ch - (float) $real[3] ) / 2;
				}
				$py = (float) $cl[ $i - 1 ]['y'];
				$ph = (float) $cl[ $i - 1 ]['h'];
				if ( (float) $pr[3] < 40 && abs( $ph - (float) $pr[3] ) <= 12 ) {
					$py += ( $ph - (float) $pr[3] ) / 2;
					$ph  = (float) $pr[3];
				}
				$gc = $cy - ( $py + $ph );
				// 1099: boxes of very different heights are not the same thing; their gap says nothing about spacing.
				if ( abs( (float) $pr[3] - (float) $cl[ $i - 1 ]['h'] ) > 40 || abs( (float) $real[3] - (float) $cl[ $i ]['h'] ) > 40 ) {
					continue;
				}
				if ( $gr < -2 || $gc < -2 || $gr > 160 || $gc > 260 ) {
					continue;
				}
				++$gw;
				$d = $gr - $gc;
				if ( abs( $d ) > self::TOL && count( $gl ) < 40 ) {
					$gl[] = array( 'i' => $i, 'prev' => substr( (string) ( $src[ $i - 1 ]['s'] ?? '' ), 0, 16 ), 'leaf' => substr( (string) ( $leaf['s'] ?? '' ), 0, 16 ), 'src_gap' => round( $gr ), 'clone_gap' => round( $gc ), 'prev_h' => array( round( (float) $pr[3] ), round( (float) $cl[ $i - 1 ]['h'] ) ), 'leaf_h' => array( round( (float) $real[3] ), round( $ch ) ) );
				}
				if ( abs( $d ) <= self::TOL ) {
					++$go;
					continue;
				}
				$old = (float) ( $fix[ $i ][ $view ]['mt'] ?? 0 );
				$new = max( -80.0, min( 80.0, $old + max( -40.0, min( 40.0, $d ) ) ) );
				if ( $new !== $old ) {
					$fix[ $i ][ $view ]['mt'] = $new;
					++$changed;
				}
			}

			$mb = isset( $m[ $view . ':boxes' ] ) && is_array( $m[ $view . ':boxes' ] ) ? $m[ $view . ':boxes' ] : array();
			$bs = self::boxes( (array) ( $bx['boxes'] ?? array() ), array_values( (array) ( $mb['boxes'] ?? array() ) ), $view, $k, $fix );
			$ds = (float) ( $bx['doc'][ $k ] ?? 0 );
			$dc = (float) ( $mb['doc'] ?? 0 );
			$dw = 0;
			$do = 0;
			if ( $ds > 0 && $dc > 0 ) {
				$dw = 40; // the page height is what the eye sees first.
				$do = abs( $ds - $dc ) <= max( 8.0, 0.01 * $ds ) ? 40 : 0;
			}

			// Score: every text width and gap counts 1, every top-level section height 10, the page height 40. Small boxes are corrected but not scored.
			$ok      += $vo + $go + 10 * $bs['top_ok'] + $do;
			$total   += $vw + $gw + 10 * $bs['top_total'] + $dw;
			$changed += $bs['changed'];
			$views[ $view ] = array(
				'widths'        => $vo . '/' . $vw,
				'gaps'          => $go . '/' . $gw,
				'sections_ok'   => $bs['aligned'] ? $bs['top_ok'] . '/' . $bs['top_total'] : 'not aligned (clone/source ' . $bs['count'] . ')',
				'boxes'         => $bs['aligned'] ? $bs['ok'] . '/' . $bs['total'] . ' (skipped ' . $bs['skipped'] . ', undone ' . $bs['reverted'] . ')' : 'not aligned',
				'page_height'   => array( 'source' => (int) round( $ds ), 'clone' => (int) round( $dc ) ),
				'sections'      => $bs['sections'],
				'ledger'        => $led,
				'gap_ledger'    => $gl,
				'leaves_source' => count( $src ),
				'leaves_clone'  => count( $cl ),
			);
		}

		return array( 'pct' => $total > 0 ? round( 100 * $ok / $total, 1 ) : 0.0, 'changed' => $changed, 'order_ok' => $order, 'views' => $views );
	}
}

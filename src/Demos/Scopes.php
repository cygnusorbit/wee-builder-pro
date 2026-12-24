<?php
/**
 * Demo scopes: a kit shown under its own address (/demo-1/), with its own header, footer and templates,
 * its own front page and its own colour tokens, while the site's default kit keeps working at the root.
 *
 * - The first path segment decides the demo; it is removed before WordPress parses the request.
 * - Links made with home_url() keep the demo prefix, so menus, search and breadcrumbs stay inside it.
 * - Templates of a scoped kit (not the default kit) are used only inside that demo.
 * - Posts and products are shared with the rest of the site.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

defined( 'ABSPATH' ) || exit;

final class Scopes {

	public const OPTION = 'wee_pro_demo_scopes';

	public const RESERVED = array( 'wp-admin', 'wp-json', 'wp-content', 'wp-includes', 'wp-login-php', 'feed', 'embed', 'page', 'xmlrpc-php' );

	private static string $active = '';

	/** @var array<int,string>|null */
	private static ?array $owners = null;

	/** @var array<string,array<string,string>>|null Theme Options the active demo's kit sets (wee-patch-1183). */
	private static ?array $overlay = null;

	/**
	 * Scopes: slug => kit slug.
	 *
	 * @return array<string,string>
	 */
	public static function all(): array {
		$raw = get_option( self::OPTION, array() );
		$out = array();

		foreach ( is_array( $raw ) ? $raw : array() as $slug => $kit ) {
			if ( is_string( $slug ) && is_string( $kit ) && '' !== $slug && '' !== $kit ) {
				$out[ $slug ] = $kit;
			}
		}

		return $out;
	}

	/**
	 * Replace the scopes.
	 *
	 * @param array<string,string> $scopes slug => kit.
	 */
	public static function save( array $scopes ): void {
		update_option( self::OPTION, $scopes, false );
		self::$owners  = null;
		self::$overlay = null;
		\WeeBuilderPro\Templates\Resolver::flush();
	}

	/**
	 * Bring templates in line with a changed scope list: a newly scoped kit gets its parked templates
	 * published; a kit whose demo was switched off is parked again unless it is the default kit.
	 *
	 * @param array<string,string> $before Scopes before (slug => kit).
	 * @param array<string,string> $after  Scopes after.
	 */
	public static function sync( array $before, array $after ): void {
		$default = (string) get_option( Importer::LIVE, '' );

		foreach ( array_diff( array_values( $after ), array_values( $before ) ) as $kit ) {
			if ( (string) $kit !== $default ) {
				Importer::release_globals( (string) $kit ); // wee-patch-1183: its options and colours now apply only inside the demo.
			}

			$rec = Importer::record( (string) $kit );

			foreach ( (array) ( $rec['live'] ?? array() ) as $id ) {
				if ( \WeeBuilderPro\Templates\PostType::NAME === get_post_type( (int) $id ) ) {
					wp_update_post( array( 'ID' => (int) $id, 'post_status' => 'publish' ) );
				}
			}
		}

		foreach ( array_diff( array_values( $before ), array_values( $after ) ) as $kit ) {
			if ( (string) $kit !== $default ) {
				Importer::park( (string) $kit );
			}
		}

		self::$owners = null;
		\WeeBuilderPro\Templates\Resolver::flush();
	}

	/**
	 * Whether a kit runs as its own demo.
	 *
	 * @param string $kit Kit slug.
	 */
	public static function has_scope( string $kit ): bool {
		return in_array( $kit, self::all(), true );
	}

	/**
	 * Scope slug the request is in, '' on the main site.
	 */
	public static function active(): string {
		return self::$active;
	}

	/**
	 * Choices for the "Demo" display condition.
	 *
	 * @return array<int,array{value:string,label:string}>
	 */
	public static function options(): array {
		$out = array();

		foreach ( array_keys( self::all() ) as $slug ) {
			$out[] = array( 'value' => $slug, 'label' => $slug );
		}

		return $out;
	}

	public static function hooks(): void {
		if ( false !== has_filter( 'do_parse_request', array( self::class, 'route' ) ) ) {
			return;
		}

		add_filter( 'do_parse_request', array( self::class, 'route' ), 1 );
		add_filter( 'wee_builder_pro_condition_context', array( self::class, 'context' ) );
	}

	/**
	 * Pure routing: which scope a path is in and the path WordPress should see.
	 *
	 * @param string            $path      Request path.
	 * @param string            $home_path Path of the site address ('' or '/blog').
	 * @param array<int,string> $slugs     Scope slugs.
	 * @return array{slug:string,path:string}
	 */
	public static function split_path( string $path, string $home_path, array $slugs ): array {
		$home = rtrim( $home_path, '/' );

		if ( '' !== $home && 0 !== strpos( $path, $home . '/' ) && $path !== $home ) {
			return array( 'slug' => '', 'path' => $path );
		}

		$rest = (string) substr( $path, strlen( $home ) );

		if ( 1 !== preg_match( '#^/([^/]+)(/.*)?$#', $rest, $m ) || ! in_array( $m[1], $slugs, true ) ) {
			return array( 'slug' => '', 'path' => $path );
		}

		$tail = isset( $m[2] ) && '' !== $m[2] ? $m[2] : '/';

		return array( 'slug' => $m[1], 'path' => $home . $tail );
	}

	/**
	 * `do_parse_request`: find the scope, strip its prefix, switch on the scoped behaviour.
	 *
	 * @param mixed $continue Whether WordPress parses the request.
	 * @return mixed
	 */
	public static function route( $continue ) {
		$scopes = self::all();

		if ( array() === $scopes || is_admin() || ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
			return $continue;
		}

		$uri   = wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- parsed, not output.
		$path  = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
		$home  = (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH );
		$found = self::split_path( $path, $home, array_keys( $scopes ) );

		if ( '' === $found['slug'] ) {
			return $continue;
		}

		self::$active = $found['slug'];
		$_SERVER['REQUEST_URI'] = $found['path'] . ( '' !== $query ? '?' . $query : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		add_filter( 'home_url', array( self::class, 'prefix_home' ), 10, 2 );
		add_filter( 'redirect_canonical', '__return_false' );
		add_filter( 'pre_option_show_on_front', array( self::class, 'pre_show_on_front' ) );
		add_filter( 'pre_option_page_on_front', array( self::class, 'pre_front' ) );
		add_filter( 'pre_option_page_for_posts', array( self::class, 'pre_posts' ) );
		add_filter( 'option_' . \WeeBuilder\Style\GlobalStyles::OPTION, array( self::class, 'tokens' ) );
		add_filter( 'option_weelloow_options', array( self::class, 'theme_options' ) ); // wee-patch-1183
		add_filter( 'wee_builder_local_url', array( self::class, 'local_url' ) ); // wee-patch-1185
		add_filter( 'body_class', static fn( $c ) => array_merge( (array) $c, array( 'wee-demo', 'wee-demo-' . self::$active ) ) );

		return $continue;
	}

	/**
	 * Keep the demo prefix on site links.
	 *
	 * @param mixed $url  Link.
	 * @param mixed $path Path asked for.
	 * @return mixed
	 */
	public static function prefix_home( $url, $path = '' ) {
		if ( '' === self::$active || ! is_string( $url ) ) {
			return $url;
		}

		$home = rtrim( (string) get_option( 'home' ), '/' );

		if ( 0 !== strpos( $url, $home ) ) {
			return $url;
		}

		$rest = (string) substr( $url, strlen( $home ) );

		if ( 1 === preg_match( '#^/(wp-admin|wp-json|wp-content|wp-includes|wp-login\.php)#', $rest ) ) {
			return $url;
		}

		if ( 0 === strpos( $rest, '/' . self::$active . '/' ) || '/' . self::$active === $rest ) {
			return $url;
		}

		if ( '' === $rest || '?' === $rest[0] ) {
			$rest = '/' . $rest;
		}

		return $home . '/' . self::$active . $rest;
	}

	/**
	 * The kit record of the active scope.
	 *
	 * @return array<string,mixed>
	 */
	private static function kit_record(): array {
		$kit = self::all()[ self::$active ] ?? '';
		$rec = '' !== $kit ? Importer::record( $kit ) : null;

		return is_array( $rec ) ? $rec : array();
	}

	public static function pre_show_on_front( $value ) {
		return (int) ( self::kit_record()['front'] ?? 0 ) > 0 ? 'page' : $value;
	}

	public static function pre_front( $value ) {
		$front = (int) ( self::kit_record()['front'] ?? 0 );

		return $front > 0 ? $front : $value;
	}

	public static function pre_posts( $value ) {
		$posts = (int) ( self::kit_record()['posts_page'] ?? 0 );

		return $posts > 0 ? $posts : $value;
	}

	/**
	 * Colour and font tokens of the kit, over the site's, only inside the demo.
	 *
	 * @param mixed $current Site tokens.
	 * @return mixed
	 */
	public static function tokens( $current ) {
		$kit  = self::all()[ self::$active ] ?? '';
		$pack = '' !== $kit ? ( Importer::packs()[ $kit ] ?? array() ) : array();

		if ( ! is_array( $current ) || empty( $pack['tokens'] ) || ! is_array( $pack['tokens'] ) ) {
			return $current;
		}

		return Importer::merge_tokens( $current, $pack['tokens'] );
	}

	/**
	 * Pure (wee-patch-1185): a site-root path moved inside a demo. `/about` becomes `/pop/about`; a path already inside the
	 * demo, a `//host` link, a relative link and WordPress's own paths stay as they are. A site in a subfolder keeps its folder first.
	 *
	 * @param string $url       Path (and query, fragment).
	 * @param string $home_path Path of the site address ('' or '/site').
	 * @param string $slug      Demo slug ('' = none).
	 */
	public static function prefix_path( string $url, string $home_path, string $slug ): string {
		if ( '' === $slug || '' === $url || '/' !== $url[0] || ( isset( $url[1] ) && '/' === $url[1] ) ) {
			return $url;
		}

		$home = rtrim( $home_path, '/' );
		$rest = '' !== $home && ( $url === $home || 0 === strpos( $url, $home . '/' ) ) ? (string) substr( $url, strlen( $home ) ) : $url;

		if ( '' === $rest || '?' === $rest[0] || '#' === $rest[0] ) {
			$rest = '/' . $rest;
		}

		if ( 1 === preg_match( '#^/(wp-admin|wp-json|wp-content|wp-includes|wp-login\.php)#', $rest ) ) {
			return $url;
		}

		if ( 1 === preg_match( '#^/' . preg_quote( $slug, '#' ) . '(/|\?|\#|$)#', $rest ) ) {
			return $url;
		}

		return $home . '/' . $slug . $rest;
	}

	/**
	 * Filter `wee_builder_local_url`: keep a site-root link inside the active demo.
	 *
	 * @param mixed $url Link.
	 * @return mixed
	 */
	public static function local_url( $url ) {
		if ( '' === self::$active || ! is_string( $url ) ) {
			return $url;
		}

		return self::prefix_path( $url, (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH ), self::$active );
	}

	/**
	 * wee-patch-1183: Theme Options (options and colours) of the demo's kit over the site's, only inside the demo.
	 * The default kit is site-wide already, so it adds nothing here.
	 *
	 * @param mixed $current Saved Theme Options.
	 * @return mixed
	 */
	public static function theme_options( $current ) {
		static $busy = false;

		$kit = self::all()[ self::$active ] ?? '';

		if ( $busy || '' === $kit || ! is_array( $current ) || $kit === (string) get_option( Importer::LIVE, '' ) || ! class_exists( '\\WeeCore\\Options\\Registry' ) ) {
			return $current;
		}

		if ( null === self::$overlay ) {
			$busy  = true; // reading the field list must not run this filter again.
			$pack  = Importer::packs()[ $kit ] ?? array();
			$known = array();

			foreach ( \WeeCore\Options\Registry::sections() as $sid => $section ) {
				$known[ $sid ] = isset( $section['fields'] ) && is_array( $section['fields'] ) ? array_fill_keys( array_keys( $section['fields'] ), '' ) : array();
			}

			self::$overlay = Importer::overlay_values( is_array( $pack ) ? $pack : array(), $known );
			$busy          = false;
		}

		return self::merge_options( $current, self::$overlay );
	}

	/**
	 * Pure: overlay values over saved Theme Options; only the listed fields change.
	 *
	 * @param array<string,mixed>                $current Saved Theme Options.
	 * @param array<string,array<string,string>> $overlay Values to put over them.
	 * @return array<string,mixed>
	 */
	public static function merge_options( array $current, array $overlay ): array {
		foreach ( $overlay as $section => $fields ) {
			if ( ! isset( $current[ $section ] ) || ! is_array( $current[ $section ] ) ) {
				$current[ $section ] = array();
			}

			foreach ( $fields as $id => $value ) {
				$current[ $section ][ $id ] = $value;
			}
		}

		return $current;
	}

	/**
	 * @param mixed $ctx Condition context.
	 * @return mixed
	 */
	public static function context( $ctx ) {
		if ( is_array( $ctx ) ) {
			$ctx['demo'] = self::$active;
		}

		return $ctx;
	}

	/**
	 * Template id => scope slug, for kits that have a scope and are not the default kit.
	 *
	 * @return array<int,string>
	 */
	private static function owners(): array {
		if ( null !== self::$owners ) {
			return self::$owners;
		}

		self::$owners = array();
		$default      = (string) get_option( Importer::LIVE, '' );

		foreach ( self::all() as $slug => $kit ) {
			$rec = Importer::record( $kit );

			if ( $kit === $default || null === $rec ) {
				continue;
			}

			foreach ( array_merge( (array) ( $rec['templates'] ?? array() ), (array) ( $rec['live'] ?? array() ) ) as $id ) {
				self::$owners[ (int) $id ] = $slug;
			}
		}

		return self::$owners;
	}

	/**
	 * Pure: templates usable in a scope. Inside a demo its own kit's templates win; otherwise
	 * only templates no scoped kit owns.
	 *
	 * @param array<int,array{id:int}> $active Active templates of a type.
	 * @param array<int,string>        $owners Template id => scope slug.
	 * @param string                   $scope  Active scope ('' on the main site).
	 * @return array<int,array{id:int}>
	 */
	public static function narrow_with( array $active, array $owners, string $scope ): array {
		if ( array() === $owners ) {
			return $active;
		}

		$mine = array();
		$free = array();

		foreach ( $active as $item ) {
			$owner = $owners[ (int) $item['id'] ] ?? '';

			if ( '' === $owner ) {
				$free[] = $item;
			} elseif ( $owner === $scope ) {
				$mine[] = $item;
			}
		}

		return ( '' !== $scope && array() !== $mine ) ? $mine : $free;
	}

	/**
	 * @param array<int,array{id:int}> $active Active templates of a type.
	 * @return array<int,array{id:int}>
	 */
	public static function narrow( array $active ): array {
		return self::narrow_with( $active, self::owners(), self::$active );
	}
}

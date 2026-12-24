<?php
/**
 * What a kit file needs beyond the trees so an import looks like the export (wee-patch-1205):
 * the picture files, the menus the Nav Menu elements use, the theme options and links to the site itself.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

defined( 'ABSPATH' ) || exit;

final class Bundle {

	/** Stands for the exporting site's address inside a kit file. */
	public const HOME = '{{wee_home}}';

	/** Most picture bytes a kit file carries. */
	public const MAX_FILE_BYTES = 41943040;

	/**
	 * Add menus, options and picture files to an exported kit.
	 *
	 * @param array<string,mixed> $kit  Kit.
	 * @param array<int,string>   $keys Page id => page key.
	 * @return array<string,mixed>
	 */
	public static function pack( array $kit, array $keys ): array {
		$menus = array();

		foreach ( array( 'pages', 'templates' ) as $group ) {
			foreach ( $kit[ $group ] as $i => $item ) {
				$kit[ $group ][ $i ]['tree'] = self::take_menus( $item['tree'], $keys, $menus );
			}
		}

		$kit['menus'] = array_values( $menus );

		if ( class_exists( '\\WeeCore\\Options\\Store' ) ) {
			$kit['options'] = \WeeCore\Options\Store::values();
		}

		$files = array();
		$total = 0;
		$base  = wp_get_upload_dir();

		foreach ( self::upload_urls( $kit, (string) $base['baseurl'] ) as $url ) {
			$path = (string) $base['basedir'] . rawurldecode( substr( $url, strlen( (string) $base['baseurl'] ) ) );

			if ( false !== strpos( $path, '..' ) || ! is_file( $path ) || $total + (int) filesize( $path ) > self::MAX_FILE_BYTES ) {
				continue;
			}

			$total  += (int) filesize( $path );
			$files[] = array(
				'url'  => $url,
				'name' => basename( $path ),
				'data' => base64_encode( (string) file_get_contents( $path ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions, WordPress.WP.AlternativeFunctions
			);
		}

		$kit          = self::replace( $kit, array( untrailingslashit( (string) $base['baseurl'] ) => self::HOME . '/wee-uploads' ) );
		$kit          = self::replace( $kit, array( untrailingslashit( home_url() ) . '/' => self::HOME . '/' ) );
		$kit['files'] = array_map(
			static function ( array $file ) use ( $base ): array {
				$file['url'] = self::HOME . '/wee-uploads' . substr( $file['url'], strlen( (string) $base['baseurl'] ) );

				return $file;
			},
			$files
		);

		return $kit;
	}

	/**
	 * Store a kit file's pictures in this site and point every link at this site.
	 *
	 * @param array<string,mixed> $data Decoded kit file.
	 * @return array<string,mixed>
	 */
	public static function unpack( array $data ): array {
		$files = isset( $data['files'] ) && is_array( $data['files'] ) ? $data['files'] : array();
		unset( $data['files'] );
		$urls = array();
		$ids  = array();

		foreach ( $files as $file ) {
			if ( ! is_array( $file ) || ! isset( $file['url'], $file['name'], $file['data'] ) || ! is_string( $file['url'] ) ) {
				continue;
			}

			$stored = self::store( (string) $file['name'], (string) base64_decode( (string) $file['data'], true ), substr( $file['url'], strlen( self::HOME . '/wee-uploads' ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

			if ( null !== $stored ) {
				$urls[ $file['url'] ] = $stored['url'];

				if ( $stored['id'] > 0 ) {
					$ids[ $stored['url'] ] = $stored['id'];
				}
			}
		}

		$base = wp_get_upload_dir();
		$data = self::replace( $data, $urls );
		$data = self::replace( $data, array( self::HOME . '/wee-uploads' => untrailingslashit( (string) $base['baseurl'] ) ) );
		$data = self::replace( $data, array( self::HOME . '/' => untrailingslashit( home_url() ) . '/' ) );

		return self::relink( $data, $ids );
	}

	/**
	 * One picture: the file already here when it is the same, else a new upload.
	 *
	 * @return array{id:int,url:string}|null
	 */
	private static function store( string $name, string $bytes, string $relative ): ?array {
		if ( '' === $bytes ) {
			return null;
		}

		$base = wp_get_upload_dir();
		$path = (string) $base['basedir'] . rawurldecode( $relative );

		if ( false === strpos( $path, '..' ) && is_file( $path ) && md5_file( $path ) === md5( $bytes ) ) {
			$url = (string) $base['baseurl'] . $relative;

			return array( 'id' => (int) attachment_url_to_postid( $url ), 'url' => $url );
		}

		// WordPress refuses types this site does not allow (for example SVG without SVG support).
		$upload = wp_upload_bits( sanitize_file_name( $name ), null, $bytes );

		if ( ! empty( $upload['error'] ) ) {
			return null;
		}

		$type = wp_check_filetype( $upload['file'] );
		$id   = wp_insert_attachment(
			array(
				'post_mime_type' => (string) $type['type'],
				'post_title'     => sanitize_text_field( pathinfo( $name, PATHINFO_FILENAME ) ),
				'post_status'    => 'inherit',
			),
			$upload['file']
		);

		if ( $id > 0 ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		}

		return array( 'id' => (int) $id, 'url' => (string) $upload['url'] );
	}

	/**
	 * Upload URLs found anywhere in a value.
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public static function upload_urls( $value, string $baseurl ): array {
		$found = array();

		if ( is_array( $value ) ) {
			foreach ( $value as $child ) {
				$found = array_merge( $found, self::upload_urls( $child, $baseurl ) );
			}
		} elseif ( is_string( $value ) && '' !== $baseurl ) {
			preg_match_all( '#' . preg_quote( $baseurl, '#' ) . '/[^\s"\'()<>?\#]+\.(?:png|jpe?g|gif|webp|avif|svg|mp4|webm|woff2?)#i', $value, $matches );
			$found = $matches[0];
		}

		return array_values( array_unique( $found ) );
	}

	/**
	 * Replace text in every string of a value.
	 *
	 * @param mixed                $value Value.
	 * @param array<string,string> $map   Old => new.
	 * @return mixed
	 */
	public static function replace( $value, array $map ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $child ) {
				$value[ $key ] = self::replace( $child, $map );
			}

			return $value;
		}

		return is_string( $value ) && array() !== $map ? strtr( $value, $map ) : $value;
	}

	/**
	 * Give each picture value the id it has on this site (0 when it has none).
	 *
	 * @param mixed             $value Value.
	 * @param array<string,int> $ids   Url => attachment id.
	 * @return mixed
	 */
	private static function relink( $value, array $ids ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}

		if ( isset( $value['id'], $value['url'] ) && is_int( $value['id'] ) && is_string( $value['url'] ) ) {
			$value['id'] = $ids[ $value['url'] ] ?? 0;
		}

		foreach ( $value as $key => $child ) {
			$value[ $key ] = self::relink( $child, $ids );
		}

		return $value;
	}

	/**
	 * Turn menu ids in Nav Menu elements into kit menus.
	 *
	 * @param mixed                             $node  Tree or node.
	 * @param array<int,string>                 $keys  Page id => key.
	 * @param array<int,array<string,mixed>>    $menus Menus found.
	 * @return mixed
	 */
	private static function take_menus( $node, array $keys, array &$menus ) {
		if ( ! is_array( $node ) ) {
			return $node;
		}

		$current = $node['content']['menu'] ?? '';

		// A Loop Grid names its card template by title: the other site gives it another id.
		$template = $node['content']['template'] ?? '';

		if ( in_array( $node['type'] ?? '', array( 'loop-grid', 'product-loop' ), true ) && ctype_digit( (string) $template ) && (int) $template > 0 && get_post( (int) $template ) ) {
			$node['content']['template'] = 'kit:' . sanitize_text_field( get_post( (int) $template )->post_title );
		}

		if ( in_array( $node['type'] ?? '', array( 'nav-menu', 'off-canvas' ), true ) && is_string( $current ) && ctype_digit( $current ) && is_nav_menu( (int) $current ) ) {
			$id           = (int) $current;
			$menus[ $id ] = array(
				'key'   => 'm' . $id,
				'title' => (string) wp_get_nav_menu_object( $id )->name,
				'items' => self::menu_items( (array) wp_get_nav_menu_items( $id ), $keys, 0 ),
			);

			$node['content']['menu'] = 'kit:m' . $id;
		}

		foreach ( $node as $key => $value ) {
			if ( is_array( $value ) ) {
				$node[ $key ] = self::take_menus( $value, $keys, $menus );
			}
		}

		return $node;
	}

	/**
	 * Menu items as kit items, with their sub-items.
	 *
	 * @param object[]          $all  Menu items.
	 * @param array<int,string> $keys Page id => key.
	 * @return array<int,array<string,mixed>>
	 */
	private static function menu_items( array $all, array $keys, int $parent ): array {
		$out = array();

		foreach ( $all as $item ) {
			if ( (int) $item->menu_item_parent !== $parent ) {
				continue;
			}

			$entry = array( 'label' => (string) $item->title );

			if ( 'page' === $item->object && isset( $keys[ (int) $item->object_id ] ) ) {
				$entry['page'] = $keys[ (int) $item->object_id ];
			} else {
				$entry['url'] = (string) $item->url;
			}

			$children = self::menu_items( $all, $keys, (int) $item->ID );

			if ( array() !== $children ) {
				$entry['children'] = $children;
			}

			$out[] = $entry;
		}

		return $out;
	}
}

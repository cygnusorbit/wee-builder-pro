<?php
/**
 * Helpers that build demo trees, so a pack stays readable.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

defined( 'ABSPATH' ) || exit;

final class Pack {

	private static int $n = 0;

	/**
	 * Stable, unique node id.
	 *
	 * @param string $seed Pack slug.
	 */
	private static function id( string $seed ): string {
		++self::$n;

		return 'n_' . substr( md5( $seed . self::$n ), 0, 8 );
	}

	/**
	 * A node.
	 *
	 * @param array<string,mixed> $content  Content.
	 * @param array<string,mixed> $advanced Advanced.
	 * @return array<string,mixed>
	 */
	public static function el( string $type, array $content = array(), array $advanced = array() ): array {
		$node = array( 'id' => self::id( $type ), 'type' => $type, 'content' => $content );

		if ( array() !== $advanced ) {
			$node['advanced'] = $advanced;
		}

		return $node;
	}

	/**
	 * A container with columns; each column is a list of nodes.
	 *
	 * @param array<int,array<int,array<string,mixed>>> $columns Columns.
	 * @param array<string,mixed>                       $content Container content.
	 * @return array<string,mixed>
	 */
	public static function row( array $columns, array $content = array(), array $advanced = array() ): array {
		$kids = array();

		foreach ( $columns as $children ) {
			$kids[] = array( 'id' => self::id( 'column' ), 'type' => 'column', 'content' => array(), 'children' => $children );
		}

		$node             = self::el( 'container', $content, $advanced );
		$node['children'] = $kids;

		return $node;
	}

	/**
	 * A document tree.
	 *
	 * @param array<int,array<string,mixed>> $rows Containers.
	 * @return array<string,mixed>
	 */
	public static function tree( array $rows ): array {
		return array( 'version' => 1, 'root' => $rows );
	}
}

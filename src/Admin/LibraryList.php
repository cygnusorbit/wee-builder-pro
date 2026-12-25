<?php
/**
 * The Library screen, laid out as on the reference: type filters, bulk actions,
 * sortable Title and Date, type badges and a trash view.
 *
 * Templates and Containers are the editor's own saved templates (`wee_template`,
 * what "Save as template" writes). The other kinds are `wee_library_item`.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

defined( 'ABSPATH' ) || exit;

final class LibraryList {

	public const SLUG      = 'wee-library';
	public const ITEM      = 'wee_library_item';
	public const TEMPLATE  = 'wee_template';
	public const META_TPL  = '_wee_template_kind';
	public const PER_PAGE  = 15;
	private const MAX_LIST = 500;

	public static function hooks(): void {
		if ( false === has_action( 'admin_post_wee_lib_bulk', array( self::class, 'bulk' ) ) ) {
			add_action( 'admin_post_wee_lib_bulk', array( self::class, 'bulk' ) );
			add_action( 'admin_post_wee_lib_row', array( self::class, 'row' ) );
			add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		}
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) || ! str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			return;
		}
		$dir = dirname( WEE_BUILDER_PRO_FILE ) . '/';
		foreach ( array( 'off-canvas', 'library' ) as $css ) {
			wp_enqueue_style( 'wee-' . $css . '-list', plugins_url( 'assets/' . $css . '.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( $dir . 'assets/' . $css . '.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		wp_enqueue_script( 'wee-off-canvas-list', plugins_url( 'assets/off-canvas.js', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( $dir . 'assets/off-canvas.js' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/**
	 * Post type that stores a new item of this kind.
	 */
	public static function post_type_for( string $kind ): string {
		return in_array( $kind, array( 'template', 'container' ), true ) ? self::TEMPLATE : self::ITEM;
	}

	/**
	 * Store the kind of a new item.
	 */
	public static function set_kind( int $id, string $kind ): void {
		if ( self::TEMPLATE === get_post_type( $id ) ) {
			update_post_meta( $id, self::META_TPL, 'template' === $kind ? 'page' : 'section' );
			return;
		}
		update_post_meta( $id, Collections::META_KIND, $kind );
	}

	public static function kind_of( \WP_Post $post ): string {
		if ( self::TEMPLATE === $post->post_type ) {
			return 'page' === get_post_meta( $post->ID, self::META_TPL, true ) ? 'template' : 'container';
		}
		$kind = (string) get_post_meta( $post->ID, Collections::META_KIND, true );

		return array_key_exists( $kind, Collections::library_kinds() ) ? $kind : 'element';
	}

	private static function owns( int $id ): bool {
		return in_array( get_post_type( $id ), array( self::ITEM, self::TEMPLATE ), true );
	}

	/**
	 * @return \WP_Post[]
	 */
	private static function query( array $status, string $orderby, string $order ): array {
		return get_posts(
			array(
				'post_type'        => array( self::ITEM, self::TEMPLATE ),
				'post_status'      => $status,
				'posts_per_page'   => self::MAX_LIST,
				'orderby'          => $orderby,
				'order'            => $order,
				'suppress_filters' => true,
			)
		);
	}

	private static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	/**
	 * Trash, restore or delete one item the user may delete.
	 */
	public static function apply( string $action, int $id ): bool {
		if ( ! self::owns( $id ) || ! current_user_can( 'delete_post', $id ) ) {
			return false;
		}
		if ( 'trash' === $action ) {
			return (bool) wp_trash_post( $id );
		}
		if ( 'trash' !== get_post_status( $id ) ) {
			return false;
		}
		if ( 'restore' === $action ) {
			if ( ! wp_untrash_post( $id ) ) {
				return false;
			}
			// WordPress restores as a draft: the editor's library lists published items only.
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			return true;
		}

		return 'delete' === $action && (bool) wp_delete_post( $id, true );
	}

	private static function done( string $action, int $count ): void {
		$notices = array( 'trash' => 'trashed', 'restore' => 'restored', 'delete' => 'deleted' );
		$args    = $count && isset( $notices[ $action ] ) ? array( 'wee_notice' => $notices[ $action ] ) : array();

		// Stay in the trash while something is left there.
		if ( 'trash' !== $action && self::query( array( 'trash' ), 'date', 'DESC' ) ) {
			$args['status'] = 'trash';
		}
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	private static function guard(): void {
		if ( ! current_user_can( Collections::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
	}

	public static function bulk(): void {
		self::guard();
		check_admin_referer( 'wee_lib_bulk' );

		$action = sanitize_key( wp_unslash( (string) ( $_POST['bulk'] ?? '' ) ) );
		if ( '' === $action ) {
			$action = sanitize_key( wp_unslash( (string) ( $_POST['bulk2'] ?? '' ) ) );
		}
		$count = 0;
		foreach ( array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ) as $id ) {
			$count += '' !== $action && self::apply( $action, $id ) ? 1 : 0;
		}
		self::done( $action, $count );
	}

	public static function row(): void {
		self::guard();
		$id     = absint( wp_unslash( (string) ( $_GET['id'] ?? 0 ) ) );
		$action = sanitize_key( wp_unslash( (string) ( $_GET['do'] ?? '' ) ) );
		check_admin_referer( 'wee_lib_row_' . $id );

		self::done( $action, self::apply( $action, $id ) ? 1 : 0 );
	}

	private static function row_link( string $action, int $id, string $label, string $class = '' ): string {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=wee_lib_row&do=' . $action . '&id=' . $id ), 'wee_lib_row_' . $id );

		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}

	private static function badge( string $kind ): string {
		$icons = array(
			'template'  => 'dashicons-layout',
			'container' => 'dashicons-align-wide',
			'column'    => 'dashicons-columns',
			'element'   => 'dashicons-screenoptions',
			'post-card' => 'dashicons-id-alt',
			'mega-menu' => 'dashicons-menu-alt3',
		);

		return '<a class="wee-lib__badge" href="' . esc_url( self::url( array( 'type' => $kind ) ) ) . '"><span class="dashicons ' . esc_attr( $icons[ $kind ] ) . '" aria-hidden="true"></span>' . esc_html( Collections::library_kinds()[ $kind ] ) . '</a>';
	}

	/**
	 * Filter links: All, one per kind in use, Trash.
	 */
	private static function views( array $counts, int $all, int $trash, string $current ): void {
		$labels = array(
			'template'  => __( 'Template', 'wee-builder-pro' ),
			'container' => __( 'Containers', 'wee-builder-pro' ),
			'column'    => __( 'Columns', 'wee-builder-pro' ),
			'element'   => __( 'Elements', 'wee-builder-pro' ),
			'post-card' => __( 'Post Cards', 'wee-builder-pro' ),
			'mega-menu' => __( 'Mega Menus', 'wee-builder-pro' ),
		);
		$link   = static fn( string $key, string $label, int $count, array $args ): string => '<li><a href="' . esc_url( self::url( $args ) ) . '"' . ( $current === $key ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label . ' (' . number_format_i18n( $count ) . ')' ) . '</a></li>';
		$items  = array( $link( 'all', __( 'All', 'wee-builder-pro' ), $all, array() ) );

		foreach ( $labels as $kind => $label ) {
			if ( ! empty( $counts[ $kind ] ) ) {
				$items[] = $link( $kind, $label, $counts[ $kind ], array( 'type' => $kind ) );
			}
		}
		if ( $trash ) {
			$items[] = $link( 'trash', __( 'Trash', 'wee-builder-pro' ), $trash, array( 'status' => 'trash' ) );
		}

		echo '<ul class="subsubsub wee-col__views wee-lib__views">' . implode( '<li class="wee-lib__sep" aria-hidden="true">|</li>', $items ) . '</ul><div class="clear"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	}

	private static function nav( string $name, array $actions, int $count, int $page, int $pages, array $args ): void {
		echo '<div class="wee-oc__nav"><select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr__( 'Select bulk action', 'wee-builder-pro' ) . '"><option value="">' . esc_html__( 'Bulk actions', 'wee-builder-pro' ) . '</option>';
		foreach ( $actions as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select><button type="submit" class="button">' . esc_html__( 'Apply', 'wee-builder-pro' ) . '</button><span class="wee-oc__count">';
		/* translators: %s: number of items. */
		echo esc_html( sprintf( _n( '%s item', '%s items', $count, 'wee-builder-pro' ), number_format_i18n( $count ) ) ) . '</span>';

		if ( $pages > 1 ) {
			echo '<span class="wee-lib__pages">';
			echo $page > 1 ? '<a class="button" href="' . esc_url( self::url( $args + array( 'paged' => $page - 1 ) ) ) . '" aria-label="' . esc_attr__( 'Previous page', 'wee-builder-pro' ) . '">&lsaquo;</a>' : '<span class="button disabled" aria-hidden="true">&lsaquo;</span>';
			/* translators: 1: page, 2: pages. */
			echo '<span>' . esc_html( sprintf( __( '%1$d of %2$d', 'wee-builder-pro' ), $page, $pages ) ) . '</span>';
			echo $page < $pages ? '<a class="button" href="' . esc_url( self::url( $args + array( 'paged' => $page + 1 ) ) ) . '" aria-label="' . esc_attr__( 'Next page', 'wee-builder-pro' ) . '">&rsaquo;</a>' : '<span class="button disabled" aria-hidden="true">&rsaquo;</span>';
			echo '</span>';
		}
		echo '</div>';
	}

	public static function render( array $screen ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$in_trash = 'trash' === ( $_GET['status'] ?? '' );
		$type     = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( (string) $_GET['type'] ) ) : '';
		$type     = ! $in_trash && array_key_exists( $type, Collections::library_kinds() ) ? $type : '';
		$orderby  = 'date' === ( $_GET['orderby'] ?? '' ) ? 'date' : 'title';
		$order    = 'desc' === ( $_GET['order'] ?? '' ) ? 'desc' : 'asc';
		$paged    = max( 1, absint( wp_unslash( (string) ( $_GET['paged'] ?? 1 ) ) ) );
		// phpcs:enable

		$live   = self::query( array( 'publish', 'draft', 'private' ), $orderby, strtoupper( $order ) );
		$binned = self::query( array( 'trash' ), $orderby, strtoupper( $order ) );
		$counts = array_count_values( array_map( array( self::class, 'kind_of' ), $live ) );
		$items  = $in_trash ? $binned : $live;

		if ( '' !== $type ) {
			$items = array_values( array_filter( $items, static fn( \WP_Post $p ): bool => self::kind_of( $p ) === $type ) );
		}

		$count = count( $items );
		$pages = max( 1, (int) ceil( $count / self::PER_PAGE ) );
		$paged = min( $paged, $pages );
		$items = array_slice( $items, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE );

		$filter  = $in_trash ? array( 'status' => 'trash' ) : ( '' !== $type ? array( 'type' => $type ) : array() );
		$sorted  = array( 'orderby' => $orderby, 'order' => $order );
		$actions = $in_trash
			? array( 'restore' => __( 'Restore', 'wee-builder-pro' ), 'delete' => __( 'Delete Permanently', 'wee-builder-pro' ) )
			: array( 'trash' => __( 'Move To Trash', 'wee-builder-pro' ) );
		$sort    = static function ( string $key, string $label ) use ( $filter, $orderby, $order ): string {
			$active = $key === $orderby;
			$next   = $active && 'asc' === $order ? 'desc' : 'asc';

			return '<a href="' . esc_url( self::url( $filter + array( 'orderby' => $key, 'order' => $next ) ) ) . '">' . esc_html( $label ) . ' <span class="dashicons ' . ( $active && 'desc' === $order ? 'dashicons-arrow-down' : ( $active ? 'dashicons-arrow-up' : 'dashicons-sort' ) ) . '" aria-hidden="true"></span></a>';
		};
		$head    = '<tr><td class="wee-oc__cb">' . OffCanvasList::toggle( 'all', __( 'Select All', 'wee-builder-pro' ) ) . '</td><th scope="col" class="wee-oc__title">' . $sort( 'title', __( 'Title', 'wee-builder-pro' ) ) . '</th><th scope="col">' . esc_html__( 'Type', 'wee-builder-pro' ) . '</th><th scope="col">' . esc_html__( 'Global', 'wee-builder-pro' ) . '</th><th scope="col" class="wee-lib__date">' . $sort( 'date', __( 'Date', 'wee-builder-pro' ) ) . '</th></tr>';

		self::views( $counts, count( $live ), count( $binned ), $in_trash ? 'trash' : ( '' !== $type ? $type : 'all' ) );
		echo '<form class="wee-oc wee-lib" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_lib_bulk">';
		wp_nonce_field( 'wee_lib_bulk' );
		self::nav( 'bulk', $actions, $count, $paged, $pages, $filter + $sorted );
		echo '<table class="wp-list-table widefat fixed striped wee-oc__table"><thead>' . $head . '</thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.

		if ( array() === $items ) {
			echo '<tr class="no-items"><td colspan="5">' . esc_html( $screen['empty'] ) . '</td></tr>';
		}

		foreach ( $items as $item ) {
			$id    = (int) $item->ID;
			$title = '' !== $item->post_title ? $item->post_title : __( '(no title)', 'wee-builder-pro' );
			$edit  = ! $in_trash && class_exists( '\WeeBuilder\Admin\EditorPage' ) ? \WeeBuilder\Admin\EditorPage::url( $id ) : '';
			$acts  = array();

			if ( $in_trash ) {
				$acts[] = self::row_link( 'restore', $id, __( 'Restore', 'wee-builder-pro' ) );
				$acts[] = self::row_link( 'delete', $id, __( 'Delete Permanently', 'wee-builder-pro' ), 'submitdelete' );
			} else {
				if ( '' !== $edit ) {
					$acts[] = '<a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'wee-builder-pro' ) . '</a>';
				}
				$acts[] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wee_col_clone&id=' . $id ), 'wee_col_clone_' . $id ) ) . '">' . esc_html__( 'Clone', 'wee-builder-pro' ) . '</a>';
				$acts[] = self::row_link( 'trash', $id, __( 'Trash', 'wee-builder-pro' ), 'submitdelete' );
			}

			$badge = self::badge( self::kind_of( $item ) );
			$stamp = $in_trash ? $item->post_modified : $item->post_date;
			$date  = esc_html( $in_trash ? __( 'Last Modified', 'wee-builder-pro' ) : __( 'Published', 'wee-builder-pro' ) ) . '<br><abbr title="' . esc_attr( mysql2date( 'm/d/Y g:i:s A', $stamp ) ) . '">' . esc_html( mysql2date( 'm/d/Y', $stamp ) ) . '</abbr>';

			echo '<tr><td class="wee-oc__cb">' . OffCanvasList::toggle( (string) $id, $title ) . '</td><td class="wee-oc__title"><strong>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
			echo '' !== $edit ? '<a class="row-title" href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title );
			echo '</strong><div class="row-actions">' . implode( ' | ', $acts ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			echo '<div class="wee-oc__more"><div><b>' . esc_html__( 'Type', 'wee-builder-pro' ) . '</b>' . $badge . '</div><div><b>' . esc_html__( 'Global', 'wee-builder-pro' ) . '</b></div><div><b>' . esc_html__( 'Date', 'wee-builder-pro' ) . '</b><span>' . $date . '</span></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			echo '<button type="button" class="wee-oc__expand" aria-expanded="false" aria-label="' . esc_attr__( 'Show more details', 'wee-builder-pro' ) . '"></button></td>';
			echo '<td>' . $badge . '</td><td></td><td class="wee-lib__date">' . $date . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}

		echo '</tbody><tfoot>' . $head . '</tfoot></table>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		self::nav( 'bulk2', $actions, $count, $paged, $pages, $filter + $sorted );
		echo '</form>';
	}
}

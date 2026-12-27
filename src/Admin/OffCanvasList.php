<?php
/**
 * The Off Canvas list, laid out as on the reference: row selectors, bulk actions,
 * title sorting, a Conditions column and row actions on hover.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

defined( 'ABSPATH' ) || exit;

final class OffCanvasList {

	public const CPT  = 'wee_off_canvas';
	public const SLUG = 'wee-off-canvas';

	public static function hooks(): void {
		if ( false === has_action( 'admin_post_wee_oc_bulk', array( self::class, 'bulk' ) ) ) {
			add_action( 'admin_post_wee_oc_bulk', array( self::class, 'bulk' ) );
			add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		}
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) || ! str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			return;
		}
		$dir = dirname( WEE_BUILDER_PRO_FILE ) . '/';
		wp_enqueue_style( 'wee-off-canvas-list', plugins_url( 'assets/off-canvas.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( $dir . 'assets/off-canvas.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_enqueue_script( 'wee-off-canvas-list', plugins_url( 'assets/off-canvas.js', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( $dir . 'assets/off-canvas.js' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	private static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	/** Move the selected items to the trash. */
	public static function bulk(): void {
		if ( ! current_user_can( Collections::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wee_oc_bulk' );

		$action = sanitize_key( wp_unslash( (string) ( $_POST['bulk'] ?? '' ) ) );
		if ( '' === $action ) {
			$action = sanitize_key( wp_unslash( (string) ( $_POST['bulk2'] ?? '' ) ) );
		}
		$done = 0;
		if ( 'trash' === $action ) {
			foreach ( array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ) as $id ) {
				if ( self::CPT === get_post_type( $id ) && wp_trash_post( $id ) ) {
					++$done;
				}
			}
		}
		wp_safe_redirect( self::url( $done ? array( 'wee_notice' => 'trashed' ) : array() ) );
		exit;
	}

	public static function toggle( string $id, string $label ): string {
		return '<input type="checkbox" data-select="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $label ) . '">';
	}

	/** Bulk select, Apply and the item count, above and below the table. */
	public static function nav( string $name, int $count ): void {
		echo '<div class="wee-oc__nav"><select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr__( 'Select bulk action', 'wee-builder-pro' ) . '"><option value="">' . esc_html__( 'Bulk actions', 'wee-builder-pro' ) . '</option><option value="trash">' . esc_html__( 'Move to Trash', 'wee-builder-pro' ) . '</option></select><button type="submit" class="button">' . esc_html__( 'Apply', 'wee-builder-pro' ) . '</button><span class="wee-oc__count">';
		/* translators: %s: number of items. */
		echo esc_html( sprintf( _n( '%s item', '%s items', $count, 'wee-builder-pro' ), number_format_i18n( $count ) ) ) . '</span></div>';
	}

	public static function render( array $screen ): void {
		$order = 'desc' === ( $_GET['order'] ?? '' ) ? 'desc' : 'asc'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$items = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => strtoupper( $order ),
			)
		);
		$count = count( $items );
		$head  = '<tr><td class="wee-oc__cb">' . self::toggle( 'all', __( 'Select All', 'wee-builder-pro' ) ) . '</td><th scope="col" class="wee-oc__title"><a href="' . esc_url( self::url( array( 'orderby' => 'title', 'order' => 'asc' === $order ? 'desc' : 'asc' ) ) ) . '">' . esc_html__( 'Title', 'wee-builder-pro' ) . ' <span class="dashicons dashicons-sort" aria-hidden="true"></span></a></th><th scope="col">' . esc_html__( 'Conditions', 'wee-builder-pro' ) . '</th></tr>';

		echo '<ul class="subsubsub wee-col__views"><li><strong>' . esc_html__( 'All', 'wee-builder-pro' ) . '</strong> <span class="count">(' . (int) $count . ')</span></li></ul><div class="clear"></div>';
		echo '<form class="wee-oc" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_oc_bulk">';
		wp_nonce_field( 'wee_oc_bulk' );
		self::nav( 'bulk', $count );
		echo '<table class="wp-list-table widefat fixed striped wee-oc__table"><thead>' . $head . '</thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.

		if ( 0 === $count ) {
			echo '<tr class="no-items"><td colspan="3">' . esc_html( $screen['empty'] ) . '</td></tr>';
		}

		foreach ( $items as $item ) {
			$id    = (int) $item->ID;
			$title = '' !== $item->post_title ? $item->post_title : __( '(no title)', 'wee-builder-pro' );
			$live  = class_exists( '\WeeBuilder\Admin\EditorPage' ) ? \WeeBuilder\Admin\EditorPage::url( $id ) : '';
			$edit  = admin_url( 'post.php?post=' . $id . '&action=edit' ); // wee-patch-1422: settings screen.
			$set   = \WeeBuilderPro\OffCanvas\Settings::values( $id );
			$cond  = 'yes' === $set['conditions_enabled'] ? ThemeBuilderPage::summary( $set['conditions'] ) : __( 'Conditions Disabled', 'wee-builder-pro' );
			$acts  = array();

			if ( '' !== $edit ) {
				$acts[] = '<a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'wee-builder-pro' ) . '</a>';
			}
			if ( '' !== $live ) {
				$acts[] = '<a href="' . esc_url( $live ) . '">' . esc_html__( 'Live Builder', 'wee-builder-pro' ) . '</a>';
			}
			$acts[] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wee_col_clone&id=' . $id ), 'wee_col_clone_' . $id ) ) . '">' . esc_html__( 'Clone', 'wee-builder-pro' ) . '</a>';
			$acts[] = '<a class="submitdelete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wee_col_trash&id=' . $id ), 'wee_col_trash_' . $id ) ) . '">' . esc_html__( 'Trash', 'wee-builder-pro' ) . '</a>';

			echo '<tr><td class="wee-oc__cb">' . self::toggle( (string) $id, $title ) . '</td><td class="wee-oc__title"><strong>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
			echo '' !== $edit ? '<a class="row-title" href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title );
			echo '</strong><div class="row-actions">' . implode( ' | ', $acts ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			echo '<div class="wee-oc__more"><b>' . esc_html__( 'Conditions', 'wee-builder-pro' ) . '</b><span class="wee-oc__cond">' . esc_html( $cond ) . '</span></div>';
			echo '<button type="button" class="wee-oc__expand" aria-expanded="false" aria-label="' . esc_attr__( 'Show more details', 'wee-builder-pro' ) . '"></button></td>';
			echo '<td><span class="wee-oc__cond">' . esc_html( $cond ) . '</span></td></tr>';
		}

		echo '</tbody><tfoot>' . $head . '</tfoot></table>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		self::nav( 'bulk2', $count );
		echo '</form>';
	}
}

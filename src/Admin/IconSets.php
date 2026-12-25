<?php
/**
 * Custom icon sets: the list and the "Edit Icon Set" screen, laid out as on the reference.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

defined( 'ABSPATH' ) || exit;

final class IconSets {

	public const CPT    = 'wee_icon_set';
	public const SLUG   = 'wee-icons';
	public const PREFIX = '_wee_icon_prefix';

	public static function hooks(): void {
		if ( false !== has_action( 'wp_ajax_wee_icon_upload', array( self::class, 'upload' ) ) ) {
			return;
		}
		add_filter( 'register_post_type_args', array( self::class, 'type_args' ), 10, 2 );
		add_action( 'add_meta_boxes_' . self::CPT, array( self::class, 'boxes' ) );
		add_action( 'load-edit.php', array( self::class, 'leave_native_list' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_post_wee_ico_bulk', array( self::class, 'bulk' ) );
		add_action( 'wp_ajax_wee_icon_upload', array( self::class, 'upload' ) );
	}

	/** The WordPress edit screen is the "Edit Icon Set" screen: title, publish box, upload box. */
	public static function type_args( array $args, string $type ): array {
		if ( self::CPT !== $type ) {
			return $args;
		}
		$args['show_ui']      = true;
		$args['show_in_menu'] = false;
		$args['supports']     = array( 'title' );
		$args['labels']       = array(
			'name'          => __( 'Icon Sets', 'wee-builder-pro' ),
			'singular_name' => __( 'Icon Set', 'wee-builder-pro' ),
			'add_new'       => __( 'Add New Icon Set', 'wee-builder-pro' ),
			'add_new_item'  => __( 'Add New Icon Set', 'wee-builder-pro' ),
			'edit_item'     => __( 'Edit Icon Set', 'wee-builder-pro' ),
		);
		return $args;
	}

	private static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	public static function edit_url( int $id ): string {
		return admin_url( 'post.php?post=' . $id . '&action=edit' );
	}

	public static function leave_native_list(): void {
		if ( self::CPT === ( $_GET['post_type'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url( isset( $_GET['trashed'] ) ? array( 'wee_notice' => 'trashed' ) : array() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			exit;
		}
	}

	private static function enqueue( string $handle, string $file, array $deps = array() ): void {
		$url = plugins_url( 'assets/' . $file, WEE_BUILDER_PRO_FILE );
		$ver = WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( dirname( WEE_BUILDER_PRO_FILE ) . '/assets/' . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( str_ends_with( $file, '.css' ) ) {
			wp_enqueue_style( $handle, $url, $deps, $ver );
		} else {
			wp_enqueue_script( $handle, $url, $deps, $ver, true );
		}
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) ) {
			return;
		}
		if ( str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			self::enqueue( 'wee-off-canvas-list', 'off-canvas.css' );
			self::enqueue( 'wee-off-canvas-list', 'off-canvas.js' );
			self::enqueue( 'wee-icon-sets', 'icon-sets.css' );
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::CPT === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			self::enqueue( 'wee-icon-sets', 'icon-sets.css' );
			self::enqueue( 'wee-icon-sets', 'icon-sets.js' );
		}
	}

	public static function boxes(): void {
		add_meta_box( 'wee-icon-upload', '&nbsp;', array( self::class, 'box' ), self::CPT, 'normal', 'high' );
	}

	public static function box( \WP_Post $post ): void {
		$icons  = Collections::icons_of( (int) $post->ID );
		$prefix = (string) get_post_meta( $post->ID, self::PREFIX, true );

		if ( array() !== $icons ) {
			/* translators: 1: number of icons, 2: CSS prefix. */
			echo '<p class="wee-ico__info">' . esc_html( sprintf( __( '%1$s icons. CSS Prefix: %2$s', 'wee-builder-pro' ), number_format_i18n( count( $icons ) ), $prefix ) ) . '</p><ul class="wee-ico__grid">';
			foreach ( $icons as $icon ) {
				$w = max( 1, (int) ( $icon['width'] ?? 1024 ) );
				echo '<li title="' . esc_attr( $icon['name'] ) . '"><svg viewBox="0 0 ' . (int) $w . ' 1024" aria-hidden="true">';
				foreach ( (array) $icon['paths'] as $d ) {
					echo '<path d="' . esc_attr( $d ) . '"></path>';
				}
				echo '</svg><span>' . esc_html( $icon['name'] ) . '</span></li>';
			}
			echo '</ul>';
		}

		echo '<div class="wee-ico__drop" data-id="' . (int) $post->ID . '" data-nonce="' . esc_attr( wp_create_nonce( 'wee_icon_upload_' . $post->ID ) ) . '">';
		echo '<span class="dashicons dashicons-upload" aria-hidden="true"></span><h3>' . esc_html__( 'Drop zip file to upload', 'wee-builder-pro' ) . '</h3>';
		echo '<p>' . esc_html__( 'Supported Icon Tool -', 'wee-builder-pro' ) . ' <a href="https://icomoon.io/app/" target="_blank" rel="noreferrer">Icomoon</a><br><strong>' . esc_html__( 'NOTE:', 'wee-builder-pro' ) . '</strong> ' . esc_html__( 'Every uploaded custom icon set needs a unique font name and CSS class prefix.', 'wee-builder-pro' ) . '</p>';
		echo '<button type="button" class="button wee-ico__pick">' . esc_html__( 'Select File', 'wee-builder-pro' ) . '</button><input type="file" class="wee-ico__file" accept=".zip,application/zip" hidden>';
		echo '<p class="wee-ico__msg" role="status"></p></div>';
	}

	/** Read selection.json out of an Icomoon zip. */
	public static function read_zip( string $path ): array {
		if ( ! class_exists( '\ZipArchive' ) ) {
			return array( 'icons' => array(), 'prefix' => '' );
		}
		$zip  = new \ZipArchive();
		$json = '';
		if ( true === $zip->open( $path ) ) {
			$i = $zip->locateName( 'selection.json', \ZipArchive::FL_NODIR );
			if ( false !== $i && (int) ( $zip->statIndex( $i )['size'] ?? 0 ) <= 2 * MB_IN_BYTES ) {
				$json = (string) $zip->getFromIndex( $i );
			}
			$zip->close();
		}
		$data   = json_decode( $json, true );
		$prefix = is_array( $data ) ? (string) ( $data['preferences']['fontPref']['prefix'] ?? '' ) : '';
		return array( 'icons' => Collections::parse_icomoon( $json ), 'prefix' => sanitize_html_class( $prefix ) );
	}

	public static function upload(): void {
		$id = absint( wp_unslash( (string) ( $_POST['id'] ?? 0 ) ) );
		check_ajax_referer( 'wee_icon_upload_' . $id );
		if ( ! current_user_can( Collections::CAP ) || self::CPT !== get_post_type( $id ) ) {
			wp_send_json_error( __( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), 403 );
		}
		$tmp = isset( $_FILES['zip']['tmp_name'] ) && is_string( $_FILES['zip']['tmp_name'] ) ? $_FILES['zip']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- path only read.
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || filesize( $tmp ) > 10 * MB_IN_BYTES ) {
			wp_send_json_error( __( 'Choose an Icomoon zip file (10 MB at most).', 'wee-builder-pro' ) );
		}
		$set = self::read_zip( $tmp );
		if ( array() === $set['icons'] ) {
			wp_send_json_error( __( 'No icons found. Use the zip downloaded from Icomoon.', 'wee-builder-pro' ) );
		}
		wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( (string) wp_json_encode( $set['icons'] ) ) ) );
		update_post_meta( $id, self::PREFIX, $set['prefix'] );
		wp_send_json_success( count( $set['icons'] ) );
	}

	public static function bulk(): void {
		if ( ! current_user_can( Collections::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wee_ico_bulk' );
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
		$label = __( 'CSS Prefix', 'wee-builder-pro' );
		$head  = '<tr><td class="wee-oc__cb">' . OffCanvasList::toggle( 'all', __( 'Select All', 'wee-builder-pro' ) ) . '</td><th scope="col" class="wee-oc__title"><a href="' . esc_url( self::url( array( 'orderby' => 'title', 'order' => 'asc' === $order ? 'desc' : 'asc' ) ) ) . '">' . esc_html__( 'Title', 'wee-builder-pro' ) . ' <span class="dashicons dashicons-sort" aria-hidden="true"></span></a></th><th scope="col">' . esc_html( $label ) . '</th></tr>';

		echo '<ul class="subsubsub wee-col__views"><li><strong>' . esc_html__( 'All', 'wee-builder-pro' ) . '</strong> <span class="count">(' . (int) $count . ')</span></li></ul><div class="clear"></div>';
		echo '<form class="wee-oc wee-ico" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_ico_bulk">';
		wp_nonce_field( 'wee_ico_bulk' );
		OffCanvasList::nav( 'bulk', $count );
		echo '<table class="wp-list-table widefat fixed striped wee-oc__table"><thead>' . $head . '</thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.

		if ( 0 === $count ) {
			echo '<tr class="no-items"><td colspan="3">' . esc_html( $screen['empty'] ) . '</td></tr>';
		}

		foreach ( $items as $item ) {
			$id     = (int) $item->ID;
			$title  = '' !== $item->post_title ? $item->post_title : __( '(no title)', 'wee-builder-pro' );
			$prefix = (string) get_post_meta( $id, self::PREFIX, true );
			$trash  = wp_nonce_url( admin_url( 'admin-post.php?action=wee_col_trash&id=' . $id ), 'wee_col_trash_' . $id );

			echo '<tr><td class="wee-oc__cb">' . OffCanvasList::toggle( (string) $id, $title ) . '</td><td class="wee-oc__title"><strong><a class="row-title" href="' . esc_url( self::edit_url( $id ) ) . '">' . esc_html( $title ) . '</a></strong>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
			echo '<div class="row-actions"><a href="' . esc_url( self::edit_url( $id ) ) . '">' . esc_html__( 'Edit', 'wee-builder-pro' ) . '</a> | <a class="submitdelete" href="' . esc_url( $trash ) . '">' . esc_html__( 'Trash', 'wee-builder-pro' ) . '</a></div>';
			echo '<div class="wee-oc__more"><b>' . esc_html( $label ) . '</b><span>' . esc_html( $prefix ) . '</span></div>';
			echo '<button type="button" class="wee-oc__expand" aria-expanded="false" aria-label="' . esc_attr__( 'Show more details', 'wee-builder-pro' ) . '"></button></td>';
			echo '<td>' . esc_html( $prefix ) . '</td></tr>';
		}

		echo '</tbody><tfoot>' . $head . '</tfoot></table>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		OffCanvasList::nav( 'bulk2', $count );
		echo '</form>';
	}
}

<?php
/**
 * Form Entries: every validated form submission is kept (private post type) and listed here.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

defined( 'ABSPATH' ) || exit;

final class Entries {

	public const CPT  = 'wee_form_entry';
	public const PAGE = 'wee-form-entries';

	public static function hooks(): void {
		if ( false !== has_action( 'init', array( self::class, 'register' ) ) ) {
			return;
		}

		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'wee_builder_pro_form_submitted', array( self::class, 'store' ), 10, 2 );
		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_post_wee_entry_delete', array( self::class, 'handle_delete' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function register(): void {
		if ( post_type_exists( self::CPT ) ) {
			return;
		}

		$cap = Collections::CAP;

		register_post_type(
			self::CPT,
			array(
				'labels'          => array( 'name' => __( 'Form Entries', 'wee-builder-pro' ), 'singular_name' => __( 'Form Entry', 'wee-builder-pro' ) ),
				'public'          => false,
				'show_ui'         => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'edit_posts' => $cap, 'edit_others_posts' => $cap, 'delete_posts' => $cap, 'publish_posts' => $cap,
					'read_private_posts' => $cap, 'delete_private_posts' => $cap, 'delete_published_posts' => $cap,
					'delete_others_posts' => $cap, 'edit_private_posts' => $cap, 'edit_published_posts' => $cap, 'create_posts' => $cap,
				),
			)
		);
	}

	/**
	 * Keep a submission.
	 *
	 * @param mixed $values Rows of label and value.
	 * @param mixed $sent   Whether the mail went out.
	 */
	public static function store( $values, $sent = true ): void {
		if ( ! is_array( $values ) || array() === $values ) {
			return;
		}

		$rows = array();

		foreach ( $values as $row ) {
			if ( is_array( $row ) && isset( $row['label'], $row['value'] ) ) {
				$rows[] = array( 'label' => sanitize_text_field( (string) $row['label'] ), 'value' => sanitize_textarea_field( (string) $row['value'] ) );
			}
		}

		if ( array() === $rows ) {
			return;
		}

		$id = wp_insert_post(
			array(
				'post_type'    => self::CPT,
				'post_status'  => 'private',
				'post_title'   => wp_trim_words( $rows[0]['value'], 8, '...' ),
				'post_content' => wp_slash( (string) wp_json_encode( $rows ) ),
			)
		);

		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( (int) $id, '_wee_mail_sent', $sent ? '1' : '0' );
		}
	}

	/**
	 * @param mixed $pages Shell screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( is_array( $pages ) ) {
			$pages[ self::PAGE ] = array(
				'title'      => __( 'Form Entries', 'wee-builder-pro' ),
				'capability' => Collections::CAP,
				'callback'   => array( self::class, 'render' ),
				'group'      => 'secondary',
				'order'      => 37,
				'icon'       => 'dashicons-email-alt',
			);
		}

		return $pages;
	}

	public static function assets( mixed $hook ): void {
		if ( is_string( $hook ) && str_ends_with( $hook, '_page_' . self::PAGE ) ) {
			wp_enqueue_style( 'wee-builder-pro-collections', plugins_url( 'assets/collections.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		}
	}

	public static function handle_delete(): void {
		$id = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked below.

		if ( ! current_user_can( Collections::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_entry_delete_' . $id );

		if ( self::CPT === get_post_type( $id ) ) {
			wp_trash_post( $id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function render(): void {
		if ( ! current_user_can( Collections::CAP ) ) {
			return;
		}

		$items = get_posts( array( 'post_type' => self::CPT, 'post_status' => 'private', 'posts_per_page' => 200, 'orderby' => 'date', 'order' => 'DESC' ) );

		echo '<div class="wrap wee-col"><section class="wee-col__box"><h1>' . esc_html__( 'Form Entries', 'wee-builder-pro' ) . '</h1><p>' . esc_html__( 'Every message sent through a Wee-Builder form is kept here as well as emailed.', 'wee-builder-pro' ) . '</p></section>';
		echo '<table class="wp-list-table widefat fixed striped wee-col__list"><thead><tr><th>' . esc_html__( 'Entry', 'wee-builder-pro' ) . '</th><th class="wee-col__type">' . esc_html__( 'Date', 'wee-builder-pro' ) . '</th></tr></thead><tbody>';

		if ( array() === $items ) {
			echo '<tr class="no-items"><td colspan="2">' . esc_html__( 'No form entries yet.', 'wee-builder-pro' ) . '</td></tr>';
		}

		foreach ( $items as $item ) {
			$rows = json_decode( $item->post_content, true );
			$del  = wp_nonce_url( admin_url( 'admin-post.php?action=wee_entry_delete&id=' . (int) $item->ID ), 'wee_entry_delete_' . (int) $item->ID );

			echo '<tr><td>';

			foreach ( is_array( $rows ) ? $rows : array() as $row ) {
				if ( is_array( $row ) && isset( $row['label'], $row['value'] ) ) {
					echo '<div><strong>' . esc_html( (string) $row['label'] ) . ':</strong> ' . esc_html( (string) $row['value'] ) . '</div>';
				}
			}

			echo '<div class="row-actions visible"><a class="submitdelete" href="' . esc_url( $del ) . '">' . esc_html__( 'Trash', 'wee-builder-pro' ) . '</a></div></td>';
			echo '<td>' . esc_html( get_the_date( 'Y-m-d H:i', $item ) ) . '</td></tr>';
		}

		echo '</tbody></table></div>';
	}
}

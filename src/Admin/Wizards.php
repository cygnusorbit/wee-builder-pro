<?php
/**
 * Performance Wizard (checks and advice) and Setup Wizard (site name, template, options).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

defined( 'ABSPATH' ) || exit;

final class Wizards {

	public const PERF  = 'wee-performance-wizard';
	public const SETUP = 'wee-setup-wizard';

	public static function hooks(): void {
		if ( false !== has_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) ) ) {
			return;
		}

		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_post_wee_setup_save', array( self::class, 'handle_setup' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/**
	 * @param mixed $pages Shell screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		$pages[ self::PERF ]  = array( 'title' => __( 'Performance Wizard', 'wee-builder-pro' ), 'capability' => 'manage_options', 'callback' => array( self::class, 'render_perf' ), 'group' => 'secondary', 'order' => 60, 'icon' => 'dashicons-performance' );
		$pages[ self::SETUP ] = array( 'title' => __( 'Setup Wizard', 'wee-builder-pro' ), 'capability' => 'manage_options', 'callback' => array( self::class, 'render_setup' ), 'group' => 'secondary', 'order' => 62, 'icon' => 'dashicons-admin-tools' );

		return $pages;
	}

	public static function assets( mixed $hook ): void {
		if ( is_string( $hook ) && ( str_ends_with( $hook, '_page_' . self::PERF ) || str_ends_with( $hook, '_page_' . self::SETUP ) ) ) {
			wp_enqueue_style( 'wee-builder-pro-collections', plugins_url( 'assets/collections.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		}
	}

	/**
	 * Performance checks: label, state (good, warn), advice.
	 *
	 * @return array<int,array{label:string,state:string,note:string}>
	 */
	public static function checks(): array {
		$mem    = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		$cached = (bool) wp_using_ext_object_cache();
		$page   = defined( 'WP_CACHE' ) && WP_CACHE;
		$rows   = array();

		$rows[] = array( 'label' => __( 'PHP version', 'wee-builder-pro' ), 'state' => version_compare( PHP_VERSION, '8.1', '>=' ) ? 'good' : 'warn', 'note' => PHP_VERSION . ' ' . __( '(8.1 or newer is recommended)', 'wee-builder-pro' ) );
		$rows[] = array( 'label' => __( 'Memory limit', 'wee-builder-pro' ), 'state' => ( -1 === $mem || $mem >= 256 * MB_IN_BYTES ) ? 'good' : 'warn', 'note' => (string) ini_get( 'memory_limit' ) . ' ' . __( '(256M or more is recommended)', 'wee-builder-pro' ) );
		$rows[] = array( 'label' => __( 'Persistent object cache', 'wee-builder-pro' ), 'state' => $cached ? 'good' : 'warn', 'note' => $cached ? __( 'Active.', 'wee-builder-pro' ) : __( 'Not active. Redis or Memcached speeds up the admin and dynamic pages.', 'wee-builder-pro' ) );
		$rows[] = array( 'label' => __( 'Page cache', 'wee-builder-pro' ), 'state' => $page ? 'good' : 'warn', 'note' => $page ? __( 'WP_CACHE is on.', 'wee-builder-pro' ) : __( 'No page cache detected. A caching plugin or host cache is recommended.', 'wee-builder-pro' ) );
		$rows[] = array( 'label' => __( 'Debug mode', 'wee-builder-pro' ), 'state' => ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 'warn' : 'good', 'note' => ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? __( 'On. Turn it off on a live site.', 'wee-builder-pro' ) : __( 'Off.', 'wee-builder-pro' ) );
		$rows[] = array( 'label' => __( 'Pretty permalinks', 'wee-builder-pro' ), 'state' => '' !== (string) get_option( 'permalink_structure', '' ) ? 'good' : 'warn', 'note' => '' !== (string) get_option( 'permalink_structure', '' ) ? (string) get_option( 'permalink_structure' ) : __( 'Plain permalinks are slower to route and worse for search.', 'wee-builder-pro' ) );
		$rows[] = array( 'label' => __( 'Active plugins', 'wee-builder-pro' ), 'state' => count( (array) get_option( 'active_plugins', array() ) ) <= 25 ? 'good' : 'warn', 'note' => (string) count( (array) get_option( 'active_plugins', array() ) ) . ' ' . __( '(fewer than 25 is recommended)', 'wee-builder-pro' ) );
		$rows[] = array( 'label' => __( 'Autoloaded options', 'wee-builder-pro' ), 'state' => self::autoload_bytes() <= 1000000 ? 'good' : 'warn', 'note' => size_format( self::autoload_bytes() ) . ' ' . __( '(under 1 MB is recommended)', 'wee-builder-pro' ) );

		return $rows;
	}

	private static function autoload_bytes(): int {
		global $wpdb;

		if ( ! is_object( $wpdb ) ) {
			return 0;
		}

		return (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public static function render_perf(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$rows = self::checks();
		$warn = count( array_filter( $rows, static fn( array $r ): bool => 'warn' === $r['state'] ) );

		echo '<div class="wrap wee-col"><section class="wee-col__box"><h1>' . esc_html__( 'Performance Wizard', 'wee-builder-pro' ) . '</h1><p>';
		echo esc_html( 0 === $warn ? __( 'Your site passes every check.', 'wee-builder-pro' ) : sprintf( /* translators: %d: number of checks */ _n( '%d check needs attention.', '%d checks need attention.', $warn, 'wee-builder-pro' ), $warn ) );
		echo '</p></section><table class="wp-list-table widefat fixed striped wee-col__list"><thead><tr><th>' . esc_html__( 'Check', 'wee-builder-pro' ) . '</th><th>' . esc_html__( 'Result', 'wee-builder-pro' ) . '</th><th class="wee-col__type">' . esc_html__( 'Status', 'wee-builder-pro' ) . '</th></tr></thead><tbody>';

		foreach ( $rows as $r ) {
			echo '<tr><td><strong>' . esc_html( $r['label'] ) . '</strong></td><td>' . esc_html( $r['note'] ) . '</td><td><span class="wee-col__pill wee-col__pill--' . esc_attr( $r['state'] ) . '">' . esc_html( 'good' === $r['state'] ? __( 'Good', 'wee-builder-pro' ) : __( 'Needs attention', 'wee-builder-pro' ) ) . '</span></td></tr>';
		}

		echo '</tbody></table></div>';
	}

	public static function handle_setup(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_setup_save' );

		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		if ( isset( $_POST['blogname'] ) ) {
			update_option( 'blogname', sanitize_text_field( wp_unslash( (string) $_POST['blogname'] ) ) );
		}
		if ( isset( $_POST['blogdescription'] ) ) {
			update_option( 'blogdescription', sanitize_text_field( wp_unslash( (string) $_POST['blogdescription'] ) ) );
		}
		// phpcs:enable

		wp_safe_redirect( add_query_arg( array( 'step' => 2, 'saved' => 1 ), admin_url( 'admin.php?page=' . self::SETUP ) ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function render_setup(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$step = isset( $_GET['step'] ) ? max( 1, min( 3, absint( wp_unslash( (string) $_GET['step'] ) ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base = admin_url( 'admin.php?page=' . self::SETUP );
		$labs = array( 1 => __( 'Site identity', 'wee-builder-pro' ), 2 => __( 'Choose a template', 'wee-builder-pro' ), 3 => __( 'Fine tune', 'wee-builder-pro' ) );

		echo '<div class="wrap wee-col"><nav class="wee-col__nav"><ul>';
		foreach ( $labs as $n => $label ) {
			echo '<li><a href="' . esc_url( add_query_arg( 'step', $n, $base ) ) . '"' . ( $n === $step ? ' class="is-active" aria-current="step"' : '' ) . '>' . esc_html( $n . '. ' . $label ) . '</a></li>';
		}
		echo '</ul></nav><section class="wee-col__box"><h1>' . esc_html__( 'Setup Wizard', 'wee-builder-pro' ) . '</h1>';

		if ( 1 === $step ) {
			echo '<p>' . esc_html__( 'Start with your site name and tagline.', 'wee-builder-pro' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wee-col__create">';
			wp_nonce_field( 'wee_setup_save' );
			echo '<input type="hidden" name="action" value="wee_setup_save">';
			echo '<label class="screen-reader-text" for="wee-blogname">' . esc_html__( 'Site title', 'wee-builder-pro' ) . '</label><input type="text" id="wee-blogname" name="blogname" class="wee-col__name" value="' . esc_attr( (string) get_option( 'blogname' ) ) . '" placeholder="' . esc_attr__( 'Site title', 'wee-builder-pro' ) . '">';
			echo '<label class="screen-reader-text" for="wee-blogdesc">' . esc_html__( 'Tagline', 'wee-builder-pro' ) . '</label><input type="text" id="wee-blogdesc" name="blogdescription" class="wee-col__name" value="' . esc_attr( (string) get_option( 'blogdescription' ) ) . '" placeholder="' . esc_attr__( 'Tagline', 'wee-builder-pro' ) . '">';
			echo '<button type="submit" class="button button-primary wee-col__btn">' . esc_html__( 'Save and continue', 'wee-builder-pro' ) . '</button></form>';
		} elseif ( 2 === $step ) {
			echo '<p>' . esc_html__( 'Import a ready-made template. Your own content is never changed.', 'wee-builder-pro' ) . '</p><p><a class="button button-primary wee-col__btn" href="' . esc_url( admin_url( 'admin.php?page=wee-demo-import' ) ) . '">' . esc_html__( 'Open Templates', 'wee-builder-pro' ) . '</a> <a class="button" href="' . esc_url( add_query_arg( 'step', 3, $base ) ) . '">' . esc_html__( 'Skip', 'wee-builder-pro' ) . '</a></p>';
		} elseif ( 'weelloow' === get_template() ) {
			echo '<p>' . esc_html__( 'Fine tune colours, fonts and layout in the Options, then check speed with the Performance Wizard.', 'wee-builder-pro' ) . '</p><p><a class="button button-primary wee-col__btn" href="' . esc_url( admin_url( 'admin.php?page=weelloow-options' ) ) . '">' . esc_html__( 'Open Options', 'wee-builder-pro' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . self::PERF ) ) . '">' . esc_html__( 'Performance Wizard', 'wee-builder-pro' ) . '</a></p>';
		} else {
			echo '<p>' . esc_html__( 'Check speed with the Performance Wizard.', 'wee-builder-pro' ) . '</p><p><a class="button button-primary wee-col__btn" href="' . esc_url( admin_url( 'admin.php?page=' . self::PERF ) ) . '">' . esc_html__( 'Performance Wizard', 'wee-builder-pro' ) . '</a></p>';
		}

		echo '</section></div>';
	}
}

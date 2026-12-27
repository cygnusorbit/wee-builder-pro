<?php
/**
 * The Theme Builder admin screen: list, create, set conditions, activate, trash.
 *
 * Menu: Appearance > Theme Builder (needs `edit_theme_options` and the
 * `theme_builder` feature). All changes are admin-post forms with a nonce.
 * Editing the design opens the template in the Wee-Builder editor. The
 * "Active" control is a slide switch (never a checkbox).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

use WeeBuilder\Admin\EditorPage;
use WeeBuilderPro\Conditions\Rules;
use WeeBuilderPro\Templates\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class ThemeBuilderPage {

	public const PAGE = 'wee-theme-builder';

	public const ROWS = 6;

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'admin_menu', array( self::class, 'menu' ) ) ) {
			add_action( 'admin_menu', array( self::class, 'menu' ) );
			add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
			add_action( 'admin_post_wee_tb_create', array( self::class, 'handle_create' ) );
			add_action( 'admin_post_wee_tb_save', array( self::class, 'handle_save' ) );
			add_action( 'admin_post_wee_tb_trash', array( self::class, 'handle_trash' ) );
			add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		}
	}

	/**
	 * Add the menu item.
	 */
	public static function menu(): void {
		// The WeellooW menu owns this screen when it is available.
		if ( apply_filters( 'wee_builder_admin_shell_active', false ) ) {
			return;
		}

		add_theme_page(
			__( 'Layouts', 'wee-builder-pro' ),
			__( 'Layouts', 'wee-builder-pro' ),
			'edit_theme_options',
			self::PAGE,
			array( LayoutsPage::class, 'render_layouts' )
		);
	}

	/**
	 * Register the screen with the WeellooW menu (secondary tab).
	 *
	 * @param mixed $pages Registered screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		$pages[ self::PAGE ] = array(
			'title'         => __( 'Layouts', 'wee-builder-pro' ), // wee-patch-1209
			'capability'    => 'edit_theme_options',
			'callback'      => array( LayoutsPage::class, 'render_layouts' ),
			'group'         => 'secondary',
			'order'         => 30,
			'icon'          => 'dashicons-layout',
			'legacy_parent' => 'themes.php',
		);

		return $pages;
	}

	/**
	 * Address of the screen.
	 */
	public static function url(): string {
		return (string) apply_filters( 'wee_builder_admin_page_url', admin_url( 'themes.php?page=' . self::PAGE ), self::PAGE );
	}

	/**
	 * Styles and script of the screen (only there).
	 *
	 * @param mixed $hook Hook suffix.
	 */
	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) || ( ! str_ends_with( $hook, '_page_' . self::PAGE ) && ! str_ends_with( $hook, '_page_wee-layout-sections' ) ) ) { // wee-patch-1209
			return;
		}

		ConditionAssets::register();
		wp_enqueue_style( ConditionAssets::STYLE );
		wp_enqueue_style( 'wee-builder-pro-admin', plugins_url( 'assets/admin.css', WEE_BUILDER_PRO_FILE ), array( ConditionAssets::STYLE ), WEE_BUILDER_PRO_VERSION );
		wp_enqueue_script( 'wee-builder-pro-admin', plugins_url( 'assets/admin.js', WEE_BUILDER_PRO_FILE ), array( ConditionAssets::PICKER ), WEE_BUILDER_PRO_VERSION, true );
	}

	/**
	 * Stop unless the user may manage theme templates.
	 */
	private static function authorize( string $nonce_action ): void {
		if ( ! current_user_can( 'edit_theme_options' ) || ! \WeeBuilder\Features\Gate::allows( 'theme_builder' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage theme templates.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( $nonce_action );
	}

	/**
	 * Back to the screen with a notice code.
	 */
	private static function back( string $notice ): void {
		$args = array( 'wee_notice' => $notice );
		$tab  = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- checked in authorize().

		if ( '' !== $tab && array_key_exists( $tab, PostType::types() ) ) {
			$args['tab'] = $tab;
		}

		$from = (string) wp_get_referer(); // wee-patch-1209: go back to the list the change was made in.
		wp_safe_redirect( add_query_arg( $args, str_contains( $from, LayoutsPage::SECTIONS ) ? remove_query_arg( array( 'wee_notice', 'edit' ), $from ) : self::url() ) ); // wee-patch-1414: saving closes the popup.

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	/**
	 * Tab label: the type name without the explanation in brackets.
	 */
	private static function tab_label( string $label ): string {
		return trim( (string) preg_replace( '/\s*\(.*\)\s*$/', '', $label ) );
	}

	/**
	 * admin-post: create a template and open it in the editor.
	 */
	public static function handle_create(): void {
		self::authorize( 'wee_tb_create' );

		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['title'] ) ) : '';
		$type  = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( (string) $_POST['type'] ) ) : '';
		$id    = PostType::create( $title, $type );

		if ( is_wp_error( $id ) ) {
			self::back( 'error' );
			return;
		}

		wp_safe_redirect( EditorPage::url( $id ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	/**
	 * admin-post: save type, priority, conditions and the active state.
	 */
	public static function handle_save(): void {
		self::authorize( 'wee_tb_save' );

		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$post = get_post( $id );

		if ( ! $post instanceof WP_Post || PostType::NAME !== $post->post_type ) {
			self::back( 'error' );
			return;
		}

		$type     = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( (string) $_POST['type'] ) ) : '';
		$priority = isset( $_POST['priority'] ) ? (int) $_POST['priority'] : PostType::DEFAULT_PRIORITY;
		$rows     = isset( $_POST['rules'] ) && is_array( $_POST['rules'] ) ? wp_unslash( $_POST['rules'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Rules::sanitize().
		$active   = isset( $_POST['active'] ) && '1' === $_POST['active'];

		PostType::save_settings( $id, $type, $priority, array_values( $rows ) );
		wp_update_post( array( 'ID' => $id, 'post_status' => $active ? 'publish' : 'draft' ) );
		self::back( 'saved' );
	}

	/**
	 * admin-post: move a template to the trash.
	 */
	public static function handle_trash(): void {
		self::authorize( 'wee_tb_trash' );

		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$post = get_post( $id );

		if ( $post instanceof WP_Post && PostType::NAME === $post->post_type ) {
			wp_trash_post( $id );
			self::back( 'trashed' );
			return;
		}

		self::back( 'error' );
	}

	/**
	 * All templates (not trashed), newest first.
	 *
	 * @return WP_Post[]
	 */
	public static function templates(): array {
		return get_posts(
			array(
				'post_type'   => PostType::NAME,
				'post_status' => array( 'publish', 'draft' ),
				'numberposts' => 100,
				'orderby'     => 'ID',
				'order'       => 'DESC',
			)
		);
	}

	/**
	 * One-line summary of the rules.
	 *
	 * @param array<int,array<string,string>> $rules Clean rules.
	 */
	public static function summary( array $rules ): string {
		$types = Rules::types();
		$parts = array();

		foreach ( $rules as $rule ) {
			$label   = $types[ $rule['type'] ]['label'] ?? $rule['type'];
			$parts[] = ( 'exclude' === $rule['mode'] ? __( 'Not', 'wee-builder-pro' ) . ': ' : '' ) . $label . ( '' !== $rule['value'] ? ' ' . $rule['value'] : '' );
		}

		return array() === $parts ? __( 'Nowhere', 'wee-builder-pro' ) : implode( ', ', $parts );
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		$post_url = admin_url( 'admin-post.php' );
		$notice   = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		echo '<div class="wrap wee-tb"><h1>' . esc_html__( 'Theme Builder', 'wee-builder-pro' ) . '</h1>';

		if ( 'saved' === $notice || 'trashed' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( 'saved' === $notice ? __( 'Saved.', 'wee-builder-pro' ) : __( 'Moved to the trash.', 'wee-builder-pro' ) ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'That did not work. Please try again.', 'wee-builder-pro' ) . '</p></div>';
		}

		echo '<p>' . esc_html__( 'Build a header or footer in the Wee-Builder editor and choose where it shows. An active template replaces the theme\'s own header or footer on the pages that match its conditions. Block themes only.', 'wee-builder-pro' ) . '</p>';

		$templates = self::templates();
		$types     = PostType::types();
		$tab       = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$tab       = array_key_exists( $tab, $types ) ? $tab : '';
		$counts    = array();

		foreach ( $templates as $template ) {
			$kind            = PostType::type_of( (int) $template->ID );
			$counts[ $kind ] = ( $counts[ $kind ] ?? 0 ) + 1;
		}

		echo '<style>.wee-tb .nav-tab-wrapper{margin:0 0 12px}.wee-tb .nav-tab .count{color:#787c82;font-weight:400;margin-left:4px}</style>';
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Template categories', 'wee-builder-pro' ) . '">';
		echo '<a class="nav-tab' . ( '' === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url() ) . '">' . esc_html__( 'All', 'wee-builder-pro' ) . '<span class="count">' . count( $templates ) . '</span></a>';
		foreach ( $types as $slug => $label ) {
			echo '<a class="nav-tab' . ( $slug === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( 'tab', $slug, self::url() ) ) . '">' . esc_html( self::tab_label( $label ) ) . '<span class="count">' . (int) ( $counts[ $slug ] ?? 0 ) . '</span></a>';
		}
		echo '</nav>';

		echo '<form class="wee-tb__new" method="post" action="' . esc_url( $post_url ) . '">';
		echo '<input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
		echo '<input type="hidden" name="action" value="wee_tb_create">';
		wp_nonce_field( 'wee_tb_create' );
		echo '<input type="text" name="title" placeholder="' . esc_attr__( 'Template name', 'wee-builder-pro' ) . '" aria-label="' . esc_attr__( 'Template name', 'wee-builder-pro' ) . '"> ';
		echo '<select name="type" aria-label="' . esc_attr__( 'Template type', 'wee-builder-pro' ) . '">';
		foreach ( PostType::types() as $slug => $label ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $tab, $slug, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <button type="submit" class="button button-primary">' . esc_html__( 'Add template and open the editor', 'wee-builder-pro' ) . '</button></form>';

		$shown = array_values(
			array_filter(
				$templates,
				static fn( WP_Post $template ): bool => '' === $tab || PostType::type_of( (int) $template->ID ) === $tab
			)
		);

		if ( array() === $shown ) {
			echo '<p class="wee-tb__empty">' . esc_html__( 'No templates in this category yet.', 'wee-builder-pro' ) . '</p>';
		}

		foreach ( $shown as $post ) {
			self::render_card( $post, $post_url, $tab );
		}

		echo '</div>';
	}

	/**
	 * One condition row.
	 *
	 * @param array<string,string> $rule Rule.
	 */
	public static function rule_row( string $i, array $rule ): void {
		echo '<p class="wee-tb__rule"><select name="rules[' . esc_attr( (string) $i ) . '][mode]" aria-label="' . esc_attr__( 'Include or exclude', 'wee-builder-pro' ) . '"><option value="include"' . selected( $rule['mode'], 'include', false ) . '>' . esc_html__( 'Include', 'wee-builder-pro' ) . '</option><option value="exclude"' . selected( $rule['mode'], 'exclude', false ) . '>' . esc_html__( 'Exclude', 'wee-builder-pro' ) . '</option></select> ';
		echo '<select name="rules[' . esc_attr( (string) $i ) . '][type]" aria-label="' . esc_attr__( 'Condition', 'wee-builder-pro' ) . '"><option value="">' . esc_html__( '(none)', 'wee-builder-pro' ) . '</option>';
		foreach ( Rules::types() as $slug => $def ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $rule['type'], $slug, false ) . '>' . esc_html( $def['label'] ) . '</option>';
		}
		echo '</select> <input type="text" name="rules[' . esc_attr( (string) $i ) . '][value]" value="' . esc_attr( $rule['value'] ) . '" aria-label="' . esc_attr__( 'Value', 'wee-builder-pro' ) . '" placeholder="' . esc_attr__( 'Value (post type, ID, taxonomy:id, role)', 'wee-builder-pro' ) . '">';
		// wee-patch-1417: remove this row, or add one under it.
		echo '<span class="wee-tb__btns"><button type="button" class="button wee-tb__del" aria-label="' . esc_attr__( 'Remove condition', 'wee-builder-pro' ) . '" title="' . esc_attr__( 'Remove condition', 'wee-builder-pro' ) . '">&minus;</button><button type="button" class="button wee-tb__add" data-max="' . (int) Rules::MAX_RULES . '" aria-label="' . esc_attr__( 'Add condition', 'wee-builder-pro' ) . '" title="' . esc_attr__( 'Add condition', 'wee-builder-pro' ) . '">+</button></span></p>';
	}

	/**
	 * One template: settings form, edit and trash.
	 *
	 * @param WP_Post $post     Template.
	 * @param string  $post_url admin-post address.
	 * @param string  $tab      Category tab to return to.
	 */
	public static function render_card( WP_Post $post, string $post_url, string $tab = '' ): void { // wee-patch-1209
		$id     = (int) $post->ID;
		$rules  = PostType::rules_of( $id );
		$active = 'publish' === $post->post_status;

		echo '<section class="wee-tb__card"><h2>' . esc_html( get_the_title( $post ) ) . '</h2>';
		echo '<p class="wee-tb__summary">' . esc_html( self::summary( $rules ) ) . '</p>';
		echo '<form method="post" action="' . esc_url( $post_url ) . '">';
		echo '<input type="hidden" name="action" value="wee_tb_save"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '"><input type="hidden" name="id" value="' . esc_attr( (string) $id ) . '">';
		wp_nonce_field( 'wee_tb_save' );

		echo '<p><label>' . esc_html__( 'Type', 'wee-builder-pro' ) . ' <select name="type">';
		foreach ( PostType::types() as $slug => $label ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( PostType::type_of( $id ), $slug, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label>';
		$conditions = PostType::uses_conditions( PostType::type_of( $id ) );
		if ( $conditions ) {
			echo ' <label>' . esc_html__( 'Priority (lower wins)', 'wee-builder-pro' ) . ' <input type="number" name="priority" min="0" max="1000" value="' . esc_attr( (string) PostType::priority_of( $id ) ) . '" class="small-text"></label>';
		}
		echo '</p>';

		echo '<div class="wee-switch-row"><button type="button" class="wee-switch" role="switch" aria-checked="' . ( $active ? 'true' : 'false' ) . '" data-target="wee-active-' . esc_attr( (string) $id ) . '"><span class="wee-switch__thumb"></span></button> <span>' . esc_html__( 'Active', 'wee-builder-pro' ) . '</span>';
		echo '<input type="hidden" id="wee-active-' . esc_attr( (string) $id ) . '" name="active" value="' . ( $active ? '1' : '0' ) . '"></div>';

		// wee-patch-1415: every saved condition and one empty row; a shorter list was cut off on Save.
		$rows = $conditions ? array_pad( $rules, max( 1, count( $rules ) ), array( 'mode' => 'include', 'type' => '', 'value' => '' ) ) : array();
		if ( $conditions ) {
			echo '<p><strong>' . esc_html__( 'Show on', 'wee-builder-pro' ) . '</strong></p>';
		} else {
			echo '<p class="description">' . esc_html__( 'Pick this template in a Loop Grid element. It has no display conditions.', 'wee-builder-pro' ) . '</p>';
		}
		foreach ( $rows as $i => $rule ) {
			self::rule_row( (string) $i, $rule );
		}
		// wee-patch-1416: the empty row that [+] copies.
		if ( $conditions ) {
			echo '<template class="wee-tb__tpl">';
			self::rule_row( '__i__', array( 'mode' => 'include', 'type' => '', 'value' => '' ) );
			echo '</template>';
		}

		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save', 'wee-builder-pro' ) . '</button> <a class="button" href="' . esc_url( EditorPage::url( $id ) ) . '">' . esc_html__( 'Edit with Wee-Builder', 'wee-builder-pro' ) . '</a></p></form>';

		echo '<form method="post" action="' . esc_url( $post_url ) . '"><input type="hidden" name="action" value="wee_tb_trash"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '"><input type="hidden" name="id" value="' . esc_attr( (string) $id ) . '">';
		wp_nonce_field( 'wee_tb_trash' );
		echo '<button type="submit" class="button-link button-link-delete">' . esc_html__( 'Move to the trash', 'wee-builder-pro' ) . '</button></form></section>';
	}
}

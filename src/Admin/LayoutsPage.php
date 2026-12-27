<?php
/**
 * The Layouts and Layout Sections screens, laid out as on the reference.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

use WeeBuilder\Admin\EditorPage;
use WeeBuilderPro\Conditions\Rules;
use WeeBuilderPro\Templates\Layouts;
use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

final class LayoutsPage {

	public const SECTIONS = 'wee-layout-sections';

	public const ACTION = 'wee_layouts';

	/**
	 * "Exit" in the editor returns a theme template to Layout Sections.
	 *
	 * @param mixed $url  Default URL.
	 * @param mixed $post Post.
	 */
	public static function exit_url( mixed $url, mixed $post = null ): string {
		return $post instanceof \WP_Post && PostType::NAME === $post->post_type ? self::sections_url() : (string) $url;
	}

	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_exit_url', array( self::class, 'exit_url' ) ) ) {
			add_filter( 'wee_builder_exit_url', array( self::class, 'exit_url' ), 10, 2 ); // wee-patch-1232
		}
		if ( false === has_action( 'wp_ajax_' . self::ACTION, array( self::class, 'ajax' ) ) ) {
			add_action( 'wp_ajax_' . self::ACTION, array( self::class, 'ajax' ) );
			add_action( 'admin_menu', array( self::class, 'menu' ) );
			add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ), 20 );
			add_action( 'admin_post_wee_section_create', array( self::class, 'create_section' ) );
			add_action( 'admin_post_wee_section_bulk', array( self::class, 'bulk_sections' ) );
			add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		}
	}

	public static function menu(): void {
		if ( ! apply_filters( 'wee_builder_admin_shell_active', false ) ) {
			add_theme_page( __( 'Layout Sections', 'wee-builder-pro' ), __( 'Layout Sections', 'wee-builder-pro' ), 'edit_theme_options', self::SECTIONS, array( self::class, 'render_sections' ) );
		}
	}

	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}
		$pages[ self::SECTIONS ] = array(
			'title'         => __( 'Layout Sections', 'wee-builder-pro' ),
			'capability'    => 'edit_theme_options',
			'callback'      => array( self::class, 'render_sections' ),
			'group'         => 'secondary',
			'order'         => 31,
			'icon'          => 'dashicons-text-page', // wee-patch-1215
			'legacy_parent' => 'themes.php',
		);

		return $pages;
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) || ( ! str_ends_with( $hook, '_page_' . ThemeBuilderPage::PAGE ) && ! str_ends_with( $hook, '_page_' . self::SECTIONS ) ) ) {
			return;
		}
		wp_enqueue_style( 'wee-layouts', plugins_url( 'assets/layouts.css', WEE_BUILDER_PRO_FILE ), array( 'dashicons' ), self::version( 'assets/layouts.css' ) );
		wp_enqueue_script( 'wee-layouts', plugins_url( 'assets/layouts.js', WEE_BUILDER_PRO_FILE ), array(), self::version( 'assets/layouts.js' ), true );
		wp_localize_script( 'wee-layouts', 'weeLayouts', array( 'url' => admin_url( 'admin-ajax.php' ), 'action' => self::ACTION, 'nonce' => wp_create_nonce( self::ACTION ), 'error' => __( 'That did not work. Please try again.', 'wee-builder-pro' ) ) );
	}

	private static function version( string $file ): string {
		return WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( dirname( WEE_BUILDER_PRO_FILE ) . '/' . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	private static function sections_url(): string {
		return (string) apply_filters( 'wee_builder_admin_page_url', admin_url( 'themes.php?page=' . self::SECTIONS ), self::SECTIONS );
	}

	private static function slot_names(): array {
		return array(
			'header'    => array( __( 'Header', 'wee-builder-pro' ), 'dashicons-table-row-before' ),
			'title_bar' => array( __( 'Page Title Bar', 'wee-builder-pro' ), 'dashicons-heading' ),
			'content'   => array( __( 'Content', 'wee-builder-pro' ), 'dashicons-text-page' ),
			'footer'    => array( __( 'Footer', 'wee-builder-pro' ), 'dashicons-table-row-after' ),
		);
	}

	private static function type_label( string $type ): string {
		$slot = Layouts::slot_of( $type );

		return '' !== $slot ? self::slot_names()[ $slot ][0] : trim( (string) preg_replace( '/\s*\(.*\)\s*$/', '', PostType::types()[ $type ] ?? $type ) );
	}

	/** Both screens open with the three steps and a create box. */
	private static function intro( string $title, string $text, string $form ): void {
		echo '<div class="wee-ly-top"><div class="wee-ly-card wee-ly-steps">'; // wee-patch-1217: no close button.
		$steps = array(
			__( 'Use the <strong>Global Layout</strong> to replace <strong>Layout Sections</strong> on every page of your site, or create a new <strong>Layout</strong> to replace them on specific pages, based on the conditions you choose.', 'wee-builder-pro' ),
			__( 'Create and assign custom <strong>Layout Sections</strong> to any layout by clicking on the corresponding area you wish to change.', 'wee-builder-pro' ),
			__( 'Choose which pages of your site will be affected by a <strong>Layout</strong> by clicking on the cog icon to specify the conditions.', 'wee-builder-pro' ),
		);
		foreach ( $steps as $i => $step ) {
			echo '<p><span class="wee-ly-num">' . (int) ( $i + 1 ) . '</span>' . wp_kses( $step, array( 'strong' => array() ) ) . '</p>';
		}
		echo '</div><div class="wee-ly-card wee-ly-build"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p>' . $form . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $form is built from escaped parts.
	}

	/** Layouts screen. */
	public static function render_layouts(): void {
		echo '<div class="wrap wee-tb wee-ly">';
		self::intro(
			__( 'Layout Builder', 'wee-builder-pro' ),
			__( 'Create a new layout which you can then assign layout sections to and set layout conditions.', 'wee-builder-pro' ),
			'<form class="wee-ly-new"><input type="text" name="title" required placeholder="' . esc_attr__( 'Enter Layout Name', 'wee-builder-pro' ) . '" aria-label="' . esc_attr__( 'Enter Layout Name', 'wee-builder-pro' ) . '"><button type="submit" class="wee-ly-btn">' . esc_html__( 'Create New Layout', 'wee-builder-pro' ) . '</button></form>'
		);
		echo '<div class="wee-ly-grid">' . self::grid() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<button type="button" class="wee-ly-btn wee-ly-order">' . esc_html__( 'Save Layout Order', 'wee-builder-pro' ) . '</button>';
		self::condition_modal();
		echo '</div>';
	}

	private static function grid(): string {
		$data = Layouts::data();

		ob_start();
		self::card( 'global', __( 'Global Layout', 'wee-builder-pro' ), $data['global'], array() );
		foreach ( $data['items'] as $item ) {
			self::card( $item['id'], $item['title'], $item['slots'], $item['rules'] );
		}

		return (string) ob_get_clean();
	}

	private static function icon_button( string $class, string $icon, string $label ): void {
		echo '<button type="button" class="wee-ly-ic ' . esc_attr( $class ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span></button>';
	}

	private static function card( string $id, string $title, array $slots, array $rules ): void {
		$global = 'global' === $id;

		echo '<div class="wee-ly-box" data-id="' . esc_attr( $id ) . '"' . ( $global ? '' : ' data-rules="' . esc_attr( (string) wp_json_encode( $rules ) ) . '"' ) . '><div class="wee-ly-head">';
		if ( $global ) {
			echo '<span class="wee-ly-title">' . esc_html( $title ) . '</span>';
		} else {
			echo '<input type="text" class="wee-ly-title" value="' . esc_attr( $title ) . '" aria-label="' . esc_attr__( 'Layout name', 'wee-builder-pro' ) . '">';
			self::icon_button( 'wee-ly-cog', 'dashicons-admin-generic', __( 'Layout Options', 'wee-builder-pro' ) );
			self::icon_button( 'wee-ly-remove', 'dashicons-trash', __( 'Delete Layout', 'wee-builder-pro' ) );
			self::icon_button( 'wee-ly-drag', 'dashicons-move', __( 'Drag Layout', 'wee-builder-pro' ) );
		}
		echo '</div><div class="wee-ly-slots">';
		foreach ( self::slot_names() as $slot => $def ) {
			$section = (int) ( $slots[ $slot ] ?? 0 );
			$active  = $section > 0 && PostType::NAME === get_post_type( $section ) && 'trash' !== get_post_status( $section );
			/* translators: %s: section type. */
			$label = $active ? get_the_title( $section ) : sprintf( __( 'Select %s', 'wee-builder-pro' ), $def[0] );

			echo '<div class="wee-ly-slot' . ( $active ? ' is-active' : '' ) . '" data-slot="' . esc_attr( $slot ) . '" data-name="' . esc_attr( $def[0] ) . '"><span class="wee-ly-slot__icon"><span class="dashicons ' . esc_attr( $def[1] ) . '" aria-hidden="true"></span></span><span class="wee-ly-slot__label">' . esc_html( $label ) . '</span><span class="wee-ly-slot__tools">';
			if ( $active ) {
				echo '<a class="wee-ly-ic" href="' . esc_url( EditorPage::url( $section ) ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Edit Section', 'wee-builder-pro' ) . '"><span class="dashicons dashicons-edit" aria-hidden="true"></span></a>';
				self::icon_button( 'wee-ly-unlink', 'dashicons-editor-unlink', __( 'Deselect Section', 'wee-builder-pro' ) );
			} else {
				self::icon_button( 'wee-ly-add', 'dashicons-plus-alt2', __( 'Select Section', 'wee-builder-pro' ) );
			}
			echo '</span></div>';
		}
		echo '</div><div class="wee-ly-foot">';
		if ( $global ) {
			echo '<span>' . esc_html__( 'Sections here appear globally.', 'wee-builder-pro' ) . '</span>';
		} elseif ( array() === $rules ) {
			echo '<button type="button" class="wee-ly-cond">' . esc_html__( 'No condition selected', 'wee-builder-pro' ) . '</button>';
		} else {
			echo '<button type="button" class="wee-ly-cond">';
			$types = Rules::types();
			foreach ( array_slice( $rules, 0, 6 ) as $rule ) {
				echo '<span class="is-' . esc_attr( $rule['mode'] ) . '">' . esc_html( self::rule_label( $rule, $types ) ) . '</span>';
			}
			if ( count( $rules ) > 6 ) {
				echo '<span>+' . (int) ( count( $rules ) - 6 ) . '</span>';
			}
			echo '</button>';
		}
		echo '</div>';

		// The picker that covers the card.
		echo '<div class="wee-ly-pick" hidden><div class="wee-ly-tabs"><button type="button" class="is-current" data-tab="new">' . esc_html__( 'New Section', 'wee-builder-pro' ) . '</button><button type="button" data-tab="old">' . esc_html__( 'Existing Section', 'wee-builder-pro' ) . '</button></div>';
		echo '<form class="wee-ly-create" data-pane="new"><label>' . esc_html__( 'Section Name', 'wee-builder-pro' ) . '<input type="text" name="title" required></label><button type="submit" class="wee-ly-btn">' . esc_html__( 'Create New Section', 'wee-builder-pro' ) . '</button></form>';
		echo '<div data-pane="old" hidden></div></div>';

		if ( ! $global ) {
			echo '<div class="wee-ly-confirm" hidden><button type="button" class="wee-ly-x wee-ly-no" aria-label="' . esc_attr__( 'Cancel', 'wee-builder-pro' ) . '">&times;</button><h3>' . esc_html__( 'Remove Layout', 'wee-builder-pro' ) . '</h3><p>' . esc_html__( 'Are you sure you want to delete this layout?', 'wee-builder-pro' ) . '</p><button type="button" class="wee-ly-yes">' . esc_html__( 'Delete Layout', 'wee-builder-pro' ) . '</button></div>';
		}
		echo '</div>';
	}

	private static function rule_label( array $rule, array $types ): string {
		$value = (string) $rule['value'];
		$label = $types[ $rule['type'] ]['label'] ?? $rule['type'];

		if ( 'post' === $rule['type'] ) {
			return (string) get_the_title( (int) $value );
		}
		if ( in_array( $rule['type'], array( 'post_type', 'singular_type', 'archive_type' ), true ) ) {
			$object = get_post_type_object( $value );
			$name   = $object ? $object->labels->name : $value;
			/* translators: %s: post type name. */
			return sprintf( 'archive_type' === $rule['type'] ? __( '%s Archive Types', 'wee-builder-pro' ) : __( 'All %s', 'wee-builder-pro' ), $name );
		}
		if ( 'term' === $rule['type'] ) {
			list( $tax, $term_id ) = array_pad( explode( ':', $value, 2 ), 2, 0 );
			$term = get_term( (int) $term_id, $tax );

			return $term instanceof \WP_Term ? $term->name : $value;
		}
		if ( 'tax_archive' === $rule['type'] ) {
			$object = get_taxonomy( $value );
			/* translators: %s: taxonomy name. */
			return sprintf( __( 'All %s', 'wee-builder-pro' ), $object ? $object->labels->name : $value );
		}

		return '' === $value ? $label : $label . ' ' . $value;
	}

	/** The choices of the conditions window, one tab each: label => [type, value, label]. */
	public static function condition_tabs(): array {
		$tabs       = array();
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );

		$items = static function ( string $type ): array {
			$out = array();
			foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
				$out[] = array( 'post', (string) $post->ID, '' !== $post->post_title ? $post->post_title : '#' . $post->ID );
			}
			return $out;
		};

		$archives = array( array( 'archive', '', __( 'All Archives Pages', 'wee-builder-pro' ) ) );

		foreach ( array( 'page', 'post' ) as $first ) {
			if ( ! isset( $post_types[ $first ] ) ) {
				continue;
			}
			/* translators: %s: post type name. */
			$rows = array( array( 'singular_type', $first, sprintf( __( 'All %s', 'wee-builder-pro' ), $post_types[ $first ]->labels->name ) ) );
			if ( 'page' === $first ) {
				$rows[] = array( 'front_page', '', __( 'Front Page', 'wee-builder-pro' ) );
			}
			$tabs[ $post_types[ $first ]->labels->name ] = array_merge( $rows, $items( $first ) );
		}

		foreach ( $post_types as $slug => $object ) {
			if ( 'post' === $slug || $object->has_archive ) {
				/* translators: %s: post type name. */
				$archives[] = array( 'archive_type', $slug, sprintf( __( '%s Archive Types', 'wee-builder-pro' ), $object->labels->name ) );
			}
		}
		$archives[] = array( 'date', '', __( 'All Date Pages', 'wee-builder-pro' ) );
		$archives[] = array( 'author', '', __( 'All Author Pages', 'wee-builder-pro' ) );
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $tax ) {
			if ( 'post_format' === $slug ) {
				continue;
			}
			/* translators: %s: taxonomy name. */
			$archives[] = array( 'tax_archive', $slug, sprintf( __( 'All %s', 'wee-builder-pro' ), $tax->labels->name ) );
			$terms      = get_terms( array( 'taxonomy' => $slug, 'hide_empty' => false, 'number' => 100 ) );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$archives[] = array( 'term', $slug . ':' . $term->term_id, $term->name );
			}
		}
		$tabs[ __( 'Archives', 'wee-builder-pro' ) ] = $archives;

		foreach ( $post_types as $slug => $object ) {
			if ( 'page' === $slug || 'post' === $slug ) {
				continue;
			}
			/* translators: %s: post type name. */
			$tabs[ $object->labels->name ] = array_merge( array( array( 'singular_type', $slug, sprintf( __( 'All %s', 'wee-builder-pro' ), $object->labels->name ) ) ), $items( $slug ) );
		}

		$tabs[ __( 'Other', 'wee-builder-pro' ) ] = array(
			array( 'search', '', __( 'Search Results', 'wee-builder-pro' ) ),
			array( 'not_found', '', __( '404 Page', 'wee-builder-pro' ) ),
		);

		return $tabs;
	}

	private static function condition_modal(): void {
		echo '<div class="wee-ly-modal" hidden><div class="wee-ly-modal__box" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Layout Conditions', 'wee-builder-pro' ) . '"><div class="wee-ly-head"><span class="wee-ly-title">' . esc_html__( 'Layout Conditions', 'wee-builder-pro' ) . '</span><span class="wee-ly-saving" hidden>' . esc_html__( 'Saving conditions', 'wee-builder-pro' ) . '</span>';
		self::icon_button( 'wee-ly-close', 'dashicons-no-alt', __( 'Close Modal', 'wee-builder-pro' ) );
		echo '</div><div class="wee-ly-modal__tabs">';
		$tabs = self::condition_tabs();
		$i    = 0;
		foreach ( array_keys( $tabs ) as $name ) {
			echo '<button type="button" data-tab="' . (int) $i . '"' . ( 0 === $i ? ' class="is-current"' : '' ) . '>' . esc_html( $name ) . '</button>';
			++$i;
		}
		echo '</div>';
		$i = 0;
		foreach ( $tabs as $rows ) {
			echo '<div class="wee-ly-modal__pane" data-pane="' . (int) $i . '"' . ( 0 === $i ? '' : ' hidden' ) . '>';
			foreach ( $rows as $row ) {
				echo '<div class="wee-ly-opt" data-type="' . esc_attr( $row[0] ) . '" data-value="' . esc_attr( $row[1] ) . '"><button type="button" data-mode="include" aria-pressed="false" aria-label="' . esc_attr__( 'Include', 'wee-builder-pro' ) . '">&#10003;</button><button type="button" data-mode="exclude" aria-pressed="false" aria-label="' . esc_attr__( 'Exclude', 'wee-builder-pro' ) . '">&#10005;</button><span>' . esc_html( $row[2] ) . '</span></div>';
			}
			echo '</div>';
			++$i;
		}
		echo '</div></div>';
	}

	/** Every change of the Layouts screen. Answers with the redrawn cards. */
	public static function ajax(): void {
		check_ajax_referer( self::ACTION, 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) || ! \WeeBuilder\Features\Gate::allows( 'theme_builder' ) ) {
			wp_send_json_error( null, 403 );
		}

		$in   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each field is cleaned below.
		$op   = sanitize_key( (string) ( $in['op'] ?? '' ) );
		$id   = sanitize_key( (string) ( $in['id'] ?? '' ) );
		$slot = sanitize_key( (string) ( $in['slot'] ?? '' ) );
		$data = Layouts::data();
		$at   = null;

		foreach ( $data['items'] as $i => $item ) {
			if ( $item['id'] === $id ) {
				$at = $i;
			}
		}

		$set = static function ( int $section ) use ( &$data, $id, $at, $slot ): bool {
			if ( ! in_array( $slot, Layouts::SLOTS, true ) ) {
				return false;
			}
			if ( 'global' === $id ) {
				$data['global'][ $slot ] = $section;
				return true;
			}
			if ( null === $at ) {
				return false;
			}
			$data['items'][ $at ]['slots'][ $slot ] = $section;
			return true;
		};

		$ok   = true;
		$edit = '';

		switch ( $op ) {
			case 'create':
				$title           = sanitize_text_field( (string) ( $in['title'] ?? '' ) );
				$data['items'][] = array( 'id' => strtolower( wp_generate_password( 8, false ) ), 'title' => '' === $title ? __( 'Layout', 'wee-builder-pro' ) : $title, 'rules' => array(), 'slots' => array() );
				break;
			case 'rename':
				$ok = null !== $at;
				if ( $ok ) {
					$data['items'][ $at ]['title'] = sanitize_text_field( (string) ( $in['title'] ?? '' ) );
				}
				break;
			case 'delete':
				$ok = null !== $at;
				if ( $ok ) {
					array_splice( $data['items'], $at, 1 );
				}
				break;
			case 'order':
				$order = array_map( 'sanitize_key', (array) ( $in['order'] ?? array() ) );
				usort( $data['items'], static fn( array $a, array $b ): int => (int) array_search( $a['id'], $order, true ) <=> (int) array_search( $b['id'], $order, true ) );
				break;
			case 'rules':
				$ok = null !== $at;
				if ( $ok ) {
					$data['items'][ $at ]['rules'] = Layouts::rules( json_decode( (string) ( $in['rules'] ?? '[]' ), true ) );
				}
				break;
			case 'assign':
				$section = absint( $in['section'] ?? 0 );
				$ok      = PostType::NAME === get_post_type( $section ) && Layouts::slot_of( PostType::type_of( $section ) ) === $slot && $set( $section );
				break;
			case 'unassign':
				$ok = $set( 0 );
				break;
			case 'new_section':
				$section = self::new_section( (string) ( $in['title'] ?? '' ), 'content' === $slot ? 'single' : $slot );
				$ok      = $section > 0 && $set( $section );
				$edit    = $ok ? EditorPage::url( $section ) : '';
				break;
			case 'sections':
				$list = array();
				foreach ( ThemeBuilderPage::templates() as $post ) {
					if ( Layouts::slot_of( PostType::type_of( (int) $post->ID ) ) === $slot ) {
						$list[] = array( 'id' => (int) $post->ID, 'title' => get_the_title( $post ) );
					}
				}
				wp_send_json_success( array( 'sections' => $list, 'none' => __( 'No section available', 'wee-builder-pro' ) ) );
				break;
			default:
				$ok = false;
		}

		if ( ! $ok ) {
			wp_send_json_error( null, 400 );
		}

		Layouts::save( $data );
		wp_send_json_success( array( 'grid' => self::grid(), 'edit' => $edit ) );
	}

	/** A section for layouts: published, with no conditions of its own. */
	public static function new_section( string $title, string $type ): int {
		$id = PostType::create( sanitize_text_field( $title ), $type );

		if ( is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, PostType::META_CONDITIONS, '[]' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );

		return (int) $id;
	}

	public static function create_section(): void {
		check_admin_referer( 'wee_section_create' );
		if ( ! current_user_can( 'edit_theme_options' ) || ! \WeeBuilder\Features\Gate::allows( 'theme_builder' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage theme templates.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
		$type  = sanitize_key( wp_unslash( (string) ( $_POST['type'] ?? '' ) ) );
		$title = sanitize_text_field( wp_unslash( (string) ( $_POST['title'] ?? '' ) ) );
		$id    = self::new_section( $title, 'content' === $type ? 'single' : $type );

		wp_safe_redirect( $id > 0 ? EditorPage::url( $id ) : add_query_arg( 'wee_notice', 'error', self::sections_url() ) );
		exit;
	}

	/** Move the selected sections to the trash. */
	public static function bulk_sections(): void {
		check_admin_referer( 'wee_section_bulk' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage theme templates.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
		$done = 0;
		if ( 'trash' === ( $_POST['bulk'] ?? '' ) ) {
			foreach ( array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ) as $id ) {
				if ( PostType::NAME === get_post_type( $id ) && wp_trash_post( $id ) ) {
					++$done;
				}
			}
		}
		wp_safe_redirect( $done ? add_query_arg( 'wee_notice', 'trashed', self::sections_url() ) : self::sections_url() );
		exit;
	}

	/** A row selector. */
	private static function selector( string $id, string $label ): string {
		return '<input type="checkbox" data-select="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $label ) . '">';
	}

	/** Layout Sections screen. */
	public static function render_sections(): void {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
		// phpcs:disable WordPress.Security.NonceVerification
		$edit    = absint( $_GET['edit'] ?? 0 );
		$orderby = 'title' === ( $_GET['orderby'] ?? '' ) ? 'title' : 'date';
		$order   = 'asc' === ( $_GET['order'] ?? '' ) ? 'asc' : 'desc';
		// phpcs:enable

		echo '<div class="wrap wee-tb wee-ly">';

		$notice = sanitize_key( wp_unslash( (string) ( $_GET['wee_notice'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'saved' === $notice || 'trashed' === $notice ) {
			echo '<div class="notice notice-success is-dismissible inline"><p>' . esc_html( 'saved' === $notice ? __( 'Saved.', 'wee-builder-pro' ) : __( 'Moved to the trash.', 'wee-builder-pro' ) ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'That did not work. Please try again.', 'wee-builder-pro' ) . '</p></div>';
		}

		$choices = array( 'header' => __( 'Header', 'wee-builder-pro' ), 'title_bar' => __( 'Page Title Bar', 'wee-builder-pro' ), 'content' => __( 'Content', 'wee-builder-pro' ), 'footer' => __( 'Footer', 'wee-builder-pro' ), 'loop_item' => __( 'Loop Item', 'wee-builder-pro' ) );
		$form    = '<form class="wee-ly-new wee-ly-new--section" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_section_create">' . wp_nonce_field( 'wee_section_create', '_wpnonce', true, false ) . '<select name="type" required aria-label="' . esc_attr__( 'Layout Section Type', 'wee-builder-pro' ) . '"><option value="">' . esc_html__( 'Layout Section Type', 'wee-builder-pro' ) . '</option>';
		foreach ( $choices as $slug => $label ) {
			$form .= '<option value="' . esc_attr( $slug ) . '">' . esc_html( $label ) . '</option>';
		}
		$form .= '</select><input type="text" name="title" required placeholder="' . esc_attr__( 'Enter Section Name', 'wee-builder-pro' ) . '" aria-label="' . esc_attr__( 'Enter Section Name', 'wee-builder-pro' ) . '"><button type="submit" class="wee-ly-btn">' . esc_html__( 'Create New Layout Section', 'wee-builder-pro' ) . '</button></form>';

		self::intro( __( 'Layout Section Builder', 'wee-builder-pro' ), __( 'Create layout sections to customize the different sections of your site.', 'wee-builder-pro' ), $form );

		// wee-patch-1414: the settings open in a popup over the list.
		if ( $edit && PostType::NAME === get_post_type( $edit ) && 'trash' !== get_post_status( $edit ) ) {
			echo '<div class="wee-ly-modal wee-ly-settings"><div class="wee-ly-modal__box" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Settings', 'wee-builder-pro' ) . '"><div class="wee-ly-head"><span class="wee-ly-title">' . esc_html__( 'Settings', 'wee-builder-pro' ) . '</span><a class="wee-ly-ic wee-ly-settings-close" href="' . esc_url( self::sections_url() ) . '" aria-label="' . esc_attr__( 'Close Modal', 'wee-builder-pro' ) . '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></a></div><div class="wee-ly-settings__body">';
			ThemeBuilderPage::render_card( get_post( $edit ), admin_url( 'admin-post.php' ) );
			echo '</div></div></div>';
		}

		// wee-patch-1413: every section, filtered by type and split into pages.
		$posts  = get_posts( array( 'post_type' => PostType::NAME, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'DESC' ) );
		$counts = array();
		foreach ( $posts as $post ) {
			$label                            = self::type_label( PostType::type_of( (int) $post->ID ) );
			$counts[ sanitize_title( $label ) ] = array( $label, ( $counts[ sanitize_title( $label ) ][1] ?? 0 ) + 1 );
		}
		$rank = array_flip( array_map( 'sanitize_title', array_values( $choices ) ) );
		uksort( $counts, static fn( $a, $b ): int => ( $rank[ $a ] ?? 99 ) <=> ( $rank[ $b ] ?? 99 ) );
		$total_all = count( $posts );
		$current   = sanitize_title( wp_unslash( (string) ( $_GET['section_type'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$current   = isset( $counts[ $current ] ) ? $current : '';
		if ( '' !== $current ) {
			$posts = array_values( array_filter( $posts, static fn( $p ): bool => sanitize_title( self::type_label( PostType::type_of( (int) $p->ID ) ) ) === $current ) );
		}
		usort(
			$posts,
			static function ( $a, $b ) use ( $orderby, $order ): int {
				$diff = 'title' === $orderby ? strcasecmp( $a->post_title, $b->post_title ) : strcmp( $a->post_date, $b->post_date );
				return 'asc' === $order ? $diff : -$diff;
			}
		);

		$total = count( $posts );
		$per   = 20;
		$pages = max( 1, (int) ceil( $total / $per ) );
		$paged = max( 1, min( $pages, absint( $_GET['paged'] ?? 1 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$posts = array_slice( $posts, ( $paged - 1 ) * $per, $per );

		$head = static function ( string $key, string $label ) use ( $orderby, $order, $current ): string {
			$next = $orderby === $key && 'asc' === $order ? 'desc' : 'asc';
			$args = array_filter( array( 'section_type' => $current, 'orderby' => $key, 'order' => $next ) );
			return '<a href="' . esc_url( add_query_arg( $args, self::sections_url() ) ) . '">' . esc_html( $label ) . ' <span class="dashicons dashicons-sort" aria-hidden="true"></span></a>';
		};
		$row  = '<tr><th class="wee-ly-sel">' . self::selector( 'all', __( 'Select All', 'wee-builder-pro' ) ) . '</th><th>' . $head( 'title', __( 'Title', 'wee-builder-pro' ) ) . '</th><th>' . esc_html__( 'Type', 'wee-builder-pro' ) . '</th><th>' . $head( 'date', __( 'Date', 'wee-builder-pro' ) ) . '</th></tr>';

		if ( $total_all ) {
			$tab  = static function ( string $slug, string $label, int $n ) use ( $current ): string {
				$url = '' === $slug ? self::sections_url() : add_query_arg( 'section_type', $slug, self::sections_url() );
				return '<li><a href="' . esc_url( $url ) . '"' . ( $slug === $current ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . (int) $n . ')</span></a>';
			};
			$tabs = array( $tab( '', __( 'All', 'wee-builder-pro' ), $total_all ) );
			foreach ( $counts as $slug => $data ) {
				$tabs[] = $tab( (string) $slug, $data[0], $data[1] );
			}
			echo '<ul class="subsubsub wee-ly-filters">' . implode( ' |</li>', $tabs ) . '</li></ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		$nav = static function ( string $where ) use ( $total, $pages, $paged, $current, $orderby, $order ): void {
			echo '<div class="tablenav ' . esc_attr( $where ) . '">';
			if ( $total ) {
				echo '<form class="wee-ly-bulk" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_section_bulk">';
				wp_nonce_field( 'wee_section_bulk' );
				echo '<select name="bulk" aria-label="' . esc_attr__( 'Bulk actions', 'wee-builder-pro' ) . '"><option value="">' . esc_html__( 'Bulk actions', 'wee-builder-pro' ) . '</option><option value="trash">' . esc_html__( 'Move to Trash', 'wee-builder-pro' ) . '</option></select><button type="submit" class="button">' . esc_html__( 'Apply', 'wee-builder-pro' ) . '</button></form>';
			}
			$args = array_filter( array( 'section_type' => $current, 'orderby' => $orderby, 'order' => $order ) );
			$link = static function ( int $to, string $sign, string $label, bool $off ) use ( $args ): string {
				return $off
					? '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">' . $sign . '</span>'
					: '<a class="button" href="' . esc_url( add_query_arg( $args + array( 'paged' => $to ), self::sections_url() ) ) . '"><span class="screen-reader-text">' . esc_html( $label ) . '</span><span aria-hidden="true">' . $sign . '</span></a>';
			};
			/* translators: %s: number of items. */
			echo '<div class="tablenav-pages' . ( $pages < 2 ? ' one-page' : '' ) . '"><span class="displaying-num">' . esc_html( sprintf( _n( '%s item', '%s items', $total, 'wee-builder-pro' ), number_format_i18n( $total ) ) ) . '</span><span class="pagination-links">';
			echo $link( 1, '&laquo;', __( 'First page', 'wee-builder-pro' ), $paged < 2 ) . ' ' . $link( $paged - 1, '&lsaquo;', __( 'Previous page', 'wee-builder-pro' ), $paged < 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			/* translators: 1: current page, 2: page count. */
			echo ' <span class="paging-input">' . esc_html( sprintf( __( '%1$d of %2$d', 'wee-builder-pro' ), $paged, $pages ) ) . '</span> ';
			echo $link( $paged + 1, '&rsaquo;', __( 'Next page', 'wee-builder-pro' ), $paged >= $pages ) . ' ' . $link( $pages, '&raquo;', __( 'Last page', 'wee-builder-pro' ), $paged >= $pages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</span></div><br class="clear"></div>';
		};
		$nav( 'top' );

		echo '<table class="widefat striped wee-ly-table"><thead>' . $row . '</thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( array() === $posts ) {
			echo '<tr><td colspan="4">' . esc_html__( 'No custom templates have been created yet.', 'wee-builder-pro' ) . '</td></tr>';
		}
		foreach ( $posts as $post ) {
			$id    = (int) $post->ID;
			$rules = PostType::rules_of( $id );

			echo '<tr><td class="wee-ly-sel">' . self::selector( (string) $id, get_the_title( $post ) ) . '</td><td><a class="row-title" href="' . esc_url( EditorPage::url( $id ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>';
			if ( 'publish' === $post->post_status && array() !== $rules && 'loop_item' !== PostType::type_of( $id ) ) {
				/* translators: %s: where the section shows. */
				echo '<div class="wee-ly-own">' . esc_html( sprintf( __( 'Own conditions: %s', 'wee-builder-pro' ), ThemeBuilderPage::summary( $rules ) ) ) . '</div>';
			}
			echo '<div class="row-actions"><a href="' . esc_url( EditorPage::url( $id ) ) . '">' . esc_html__( 'Edit', 'wee-builder-pro' ) . '</a> | <a class="wee-ly-settings-link" href="' . esc_url( add_query_arg( 'edit', $id, self::sections_url() ) ) . '">' . esc_html__( 'Settings', 'wee-builder-pro' ) . '</a> | ';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_tb_trash"><input type="hidden" name="id" value="' . (int) $id . '">';
			wp_nonce_field( 'wee_tb_trash' );
			echo '<button type="submit" class="button-link button-link-delete">' . esc_html__( 'Trash', 'wee-builder-pro' ) . '</button></form></div></td><td>' . esc_html( self::type_label( PostType::type_of( $id ) ) ) . '</td><td>' . esc_html( get_the_date( '', $post ) ) . '</td></tr>';
		}
		echo '</tbody><tfoot>' . $row . '</tfoot></table>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$nav( 'bottom' );
		echo '</div>';
	}
}

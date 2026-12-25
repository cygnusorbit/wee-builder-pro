<?php
/**
 * Sliders like Avada's: slides are posts, a slider is a term holding its settings.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Sliders;

defined( 'ABSPATH' ) || exit;

final class Sliders {

	public const CPT   = 'wee_slide';
	public const TAX   = 'wee_slider';
	public const PAGE  = 'wee-sliders';
	public const CAP   = 'edit_theme_options';
	public const META  = '_wee_slider';
	public const SLIDE = '_wee_slide';

	public static function hooks(): void {
		if ( false !== has_action( 'init', array( self::class, 'register' ) ) ) {
			return;
		}
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'load-edit.php', array( self::class, 'leave_slide_list' ) );
		add_action( 'load-edit-tags.php', array( self::class, 'leave_term_list' ) );
		add_filter( 'wee_builder_admin_screen', array( self::class, 'header_screen' ) );
		add_filter( 'parent_file', array( self::class, 'menu_parent' ) );
		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ), 30 ); // wee-patch-1239
		Transfer::hooks();
		SliderScreen::hooks();
		SlideBox::hooks();
		Front::hooks(); // wee-patch-1249
	}

	public static function brand(): string {
		return class_exists( '\WeeBuilder\Admin\Shell' ) ? (string) \WeeBuilder\Admin\Shell::brand()['name'] : 'WeellooW';
	}

	public static function register(): void {
		$caps = array();
		foreach ( array( 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $cap ) {
			$caps[ $cap ] = self::CAP;
		}
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Slides', 'wee-builder-pro' ),
					'singular_name' => __( 'Slide', 'wee-builder-pro' ),
					'add_new_item'  => __( 'Add New Slide', 'wee-builder-pro' ),
					'edit_item'     => __( 'Edit Slide', 'wee-builder-pro' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title', 'thumbnail' ),
				'capabilities'    => $caps,
				'map_meta_cap'    => true,
			)
		);
		register_taxonomy(
			self::TAX,
			self::CPT,
			array(
				/* translators: %s: brand name. */
				'labels'       => array( 'name' => sprintf( __( '%s Sliders', 'wee-builder-pro' ), self::brand() ), 'singular_name' => __( 'Slider', 'wee-builder-pro' ), 'all_items' => __( 'All Sliders', 'wee-builder-pro' ), 'add_new_item' => __( 'Add Slider', 'wee-builder-pro' ) ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'hierarchical' => true,
				'rewrite'      => false,
				'capabilities' => array( 'manage_terms' => self::CAP, 'edit_terms' => self::CAP, 'delete_terms' => self::CAP, 'assign_terms' => self::CAP ),
			)
		);
		add_post_type_support( self::CPT, 'thumbnail' );
	}

	/** Slides and Export / Import get their own screens, listed in the Sliders dropdown. */
	public static function shell_pages( mixed $pages ): array {
		$pages = (array) $pages;
		foreach ( array(
			'wee-slides'   => array( __( 'Slides', 'wee-builder-pro' ), array( SliderScreen::class, 'render' ) ),
			Transfer::PAGE => array( __( 'Export / Import Sliders', 'wee-builder-pro' ), array( Transfer::class, 'render' ) ),
		) as $slug => $page ) {
			$pages[ $slug ] = array( 'title' => $page[0], 'capability' => self::CAP, 'callback' => $page[1], 'group' => 'secondary', 'order' => 60, 'icon' => 'dashicons-format-gallery' );
		}
		return $pages;
	}

	public static function url( array $args = array() ): string {
		if ( 'slides' === ( $args['view'] ?? '' ) ) {
			unset( $args['view'] );
			$args = array( 'page' => 'wee-slides' ) + $args;
		}
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE ) );
	}

	/** A slider's settings, defaults filled in. */
	public static function settings( int $term ): array {
		$saved = $term > 0 ? (array) get_term_meta( $term, self::META, true ) : array();
		$out   = array();
		foreach ( Schema::slider() as $key => $field ) {
			$out[ $key ] = $saved[ $key ] ?? $field[3];
		}
		return $out;
	}

	public static function leave_slide_list(): void {
		// wee-patch-1237: WordPress keeps its own Trash view and the actions posted from it.
		$trash  = 'trash' === ( $_GET['post_status'] ?? '' ) && ( isset( $_GET['delete_all'] ) || ! empty( wp_count_posts( self::CPT )->trash ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- wee-patch-1238.
		$native = $trash || ! in_array( $_GET['action'] ?? '-1', array( '-1', '' ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $native && self::CPT === ( $_GET['post_type'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url( array( 'view' => 'slides' ) + ( isset( $_GET['trashed'] ) ? array( 'wee_notice' => 'trashed' ) : array() ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			exit;
		}
	}

	public static function leave_term_list(): void {
		if ( self::TAX === ( $_GET['taxonomy'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url() );
			exit;
		}
	}

	private static function on_slide_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type && in_array( $screen->base, array( 'post', 'edit' ), true );
	}

	/** Show the WeellooW header on Add/Edit Slide, with Sliders active. */
	public static function header_screen( mixed $slug ): string {
		return self::on_slide_screen() ? 'wee-slides' : (string) $slug;
	}

	public static function menu_parent( mixed $parent ): mixed {
		return self::on_slide_screen() && class_exists( '\WeeBuilder\Admin\Shell' ) ? \WeeBuilder\Admin\Shell::SLUG : $parent;
	}
}

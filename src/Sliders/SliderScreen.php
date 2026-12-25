<?php
/**
 * WeellooW > Sliders: the Sliders list with Add Slider, Edit Slider, and the Slides list.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Sliders;

defined( 'ABSPATH' ) || exit;

final class SliderScreen {

	public static function hooks(): void {
		add_action( 'admin_post_wee_slider_save', array( self::class, 'save' ) );
		add_action( 'admin_post_wee_slider_delete', array( self::class, 'delete' ) );
		add_action( 'admin_post_wee_slide_trash', array( self::class, 'trash_slides' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$slide  = $screen && Sliders::CPT === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true );

		$extra = str_ends_with( $hook, '_page_wee-slides' ) || str_ends_with( $hook, '_page_' . Transfer::PAGE ); // wee-patch-1239
		if ( ! str_ends_with( $hook, '_page_' . Sliders::PAGE ) && ! $extra && ! $slide ) {
			return;
		}
		if ( $extra ) {
			wp_enqueue_style( 'wee-collections', plugins_url( 'assets/collections.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		}
		$files = $slide ? array( 'sliders.css', 'sliders.js' ) : array( 'off-canvas.css', 'off-canvas.js', 'sliders.css', 'sliders.js' );
		foreach ( $files as $file ) {
			$url    = plugins_url( 'assets/' . $file, WEE_BUILDER_PRO_FILE );
			$ver    = WEE_BUILDER_PRO_VERSION . '.' . (int) @filemtime( dirname( WEE_BUILDER_PRO_FILE ) . '/assets/' . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$handle = 'wee-' . basename( $file, '.' . pathinfo( $file, PATHINFO_EXTENSION ) );
			if ( str_ends_with( $file, '.css' ) ) {
				wp_enqueue_style( $handle, $url, array(), $ver );
			} else {
				wp_enqueue_script( $handle, $url, 'sliders.js' === $file ? array( 'jquery', 'wp-color-picker' ) : array(), $ver, true );
			}
		}
		if ( $slide ) {
			wp_enqueue_media();
			wp_enqueue_style( 'wp-color-picker' );
		}
	}

	public static function render(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$view   = 'wee-slides' === ( $_GET['page'] ?? '' ) ? 'slides' : sanitize_key( wp_unslash( (string) ( $_GET['view'] ?? '' ) ) ); // wee-patch-1239
		$edit   = absint( $_GET['edit'] ?? 0 );
		$notice = sanitize_key( wp_unslash( (string) ( $_GET['wee_notice'] ?? '' ) ) );
		// phpcs:enable
		$term = $edit ? get_term( $edit, Sliders::TAX ) : null;
		$term = $term instanceof \WP_Term ? $term : null;

		echo '<div class="wrap wee-col wee-tb wee-sld">';
		$notices = array(
			'saved'   => __( 'Saved.', 'wee-builder-pro' ),
			'trashed' => __( 'Moved to the trash.', 'wee-builder-pro' ),
			'deleted' => __( 'Deleted.', 'wee-builder-pro' ),
			'error'   => __( 'That did not work. The name or shortcode may already be in use.', 'wee-builder-pro' ),
		);
		if ( isset( $notices[ $notice ] ) ) {
			echo '<div class="notice notice-' . ( 'error' === $notice ? 'error' : 'success' ) . ' is-dismissible inline"><p>' . esc_html( $notices[ $notice ] ) . '</p></div>';
		}

		$slides = 'slides' === $view;
		$link   = '<a href="' . esc_url( $slides ? Sliders::url() : Sliders::url( array( 'view' => 'slides' ) ) ) . '">' . esc_html( $slides ? __( 'Sliders Page', 'wee-builder-pro' ) : __( 'Slides Page', 'wee-builder-pro' ) ) . '</a>';
		/* translators: %s: link. */
		$note  = sprintf( $slides ? esc_html__( 'To edit sliders, please go to the %s.', 'wee-builder-pro' ) : esc_html__( 'To edit single slides, please go to the %s.', 'wee-builder-pro' ), $link );
		$brand = Sliders::brand();
		/* translators: %s: brand name. */
		$title = sprintf( $slides ? __( '%s Slides', 'wee-builder-pro' ) : __( '%s Sliders', 'wee-builder-pro' ), $brand );
		/* translators: %s: brand name. */
		$intro = sprintf( __( 'Create stunning sliders that seamlessly integrate with your pages built with the %s Website Builder.', 'wee-builder-pro' ), $brand );

		echo '<section class="wee-sld-intro"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $intro ) . '</p><div class="wee-sld-note"><span class="dashicons dashicons-info" aria-hidden="true"></span><p>' . $note . '</p></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.

		if ( $slides ) {
			self::slide_list();
		} elseif ( $term ) {
			echo '<section class="wee-sld-card"><h2>' . esc_html__( 'Edit Slider', 'wee-builder-pro' ) . '</h2>';
			self::form( $term );
			echo '</section>';
		} else {
			echo '<section class="wee-sld-card">';
			self::slider_list();
			/* wee-patch-1248: the form stays closed until + is clicked; a failed save reopens it. */
			$open = 'error' === $notice;
			echo '<h2 class="wee-sld-addhead">' . esc_html__( 'Add Slider', 'wee-builder-pro' ) . ' <button type="button" class="wee-sld-toggle" aria-controls="wee-sld-new" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-label="' . esc_attr__( 'Show the Add Slider form', 'wee-builder-pro' ) . '"></button></h2><div id="wee-sld-new"' . ( $open ? '' : ' hidden' ) . '>';
			self::form( null );
			echo '</div>';
			echo '</section>';
		}
		echo '</div>';
	}

	private static function sort_link( string $key, string $label, array $base, string $orderby, string $order ): string {
		$next = $orderby === $key && 'asc' === $order ? 'desc' : 'asc';
		return '<a href="' . esc_url( Sliders::url( $base + array( 'orderby' => $key, 'order' => $next ) ) ) . '">' . esc_html( $label ) . ' <span class="dashicons dashicons-sort" aria-hidden="true"></span></a>';
	}

	private static function check( string $value, string $label ): string {
		return '<input type="checkbox" data-select="' . esc_attr( $value ) . '"' . ' aria-label="' . esc_attr( $label ) . '">';
	}

	/* wee-patch-1244: item count, and the same actions under the table. */
	private static function bulk( string $action, string $label, int $count, string $where = 'top' ): void {
		/* translators: %s: number of items. */
		$items = sprintf( _n( '%s item', '%s items', $count, 'wee-builder-pro' ), number_format_i18n( $count ) );
		echo '<div class="tablenav ' . esc_attr( $where ) . '"><select name="' . ( 'top' === $where ? 'bulk' : 'bulk2' ) . '" aria-label="' . esc_attr__( 'Bulk actions', 'wee-builder-pro' ) . '"><option value="">' . esc_html__( 'Bulk actions', 'wee-builder-pro' ) . '</option><option value="' . esc_attr( $action ) . '">' . esc_html( $label ) . '</option></select> <button type="submit" class="button">' . esc_html__( 'Apply', 'wee-builder-pro' ) . '</button><span class="wee-sld-count">' . esc_html( $items ) . '</span></div>';
	}

	/* wee-patch-1249: the working shortcode, ready to copy. */
	private static function code( string $slug ): string {
		return '<span class="wee-sld-code"><code>' . esc_html( Front::code( $slug ) ) . '</code> <button type="button" class="wee-sld-copy" data-done="' . esc_attr__( 'Copied', 'wee-builder-pro' ) . '">' . esc_html__( 'Copy', 'wee-builder-pro' ) . '</button></span>';
	}

	private static function slider_list(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$orderby = in_array( $_GET['orderby'] ?? '', array( 'slug', 'count' ), true ) ? (string) $_GET['orderby'] : 'name';
		$order   = 'desc' === ( $_GET['order'] ?? '' ) ? 'desc' : 'asc';
		$search = sanitize_text_field( wp_unslash( (string) ( $_GET['s'] ?? '' ) ) );
		// phpcs:enable
		$terms = get_terms( array( 'taxonomy' => Sliders::TAX, 'hide_empty' => false, 'orderby' => $orderby, 'order' => strtoupper( $order ), 'search' => $search ) );
		$terms = is_array( $terms ) ? $terms : array();
		$base  = '' !== $search ? array( 's' => $search ) : array();
		$head  = '<tr><td class="wee-oc__cb">' . self::check( 'all', __( 'Select All', 'wee-builder-pro' ) ) . '</td><th scope="col" class="wee-oc__title">' . self::sort_link( 'name', __( 'Name', 'wee-builder-pro' ), $base, $orderby, $order ) . '</th><th scope="col">' . self::sort_link( 'slug', __( 'Shortcode', 'wee-builder-pro' ), $base, $orderby, $order ) . '</th><th scope="col">' . self::sort_link( 'count', __( 'Count', 'wee-builder-pro' ), $base, $orderby, $order ) . '</th></tr>';

		echo '<form class="wee-sld-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="wee-sliders"><input type="search" name="s" value="' . esc_attr( $search ) . '" aria-label="' . esc_attr__( 'Search Sliders', 'wee-builder-pro' ) . '"><button type="submit" class="button">' . esc_html__( 'Search Sliders', 'wee-builder-pro' ) . '</button></form>';
		echo '<form class="wee-oc wee-sld-list" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_slider_delete">';
		wp_nonce_field( 'wee_slider_delete' );
		if ( $terms ) {
			self::bulk( 'delete', __( 'Delete', 'wee-builder-pro' ), count( $terms ) );
		}
		echo '<table class="wp-list-table widefat fixed striped wee-oc__table"><thead>' . $head . '</thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		if ( ! $terms ) {
			echo '<tr class="no-items"><td colspan="4">' . esc_html__( 'Not Found', 'wee-builder-pro' ) . '</td></tr>';
		}
		foreach ( $terms as $term ) {
			$edit   = Sliders::url( array( 'edit' => $term->term_id ) );
			$delete = wp_nonce_url( admin_url( 'admin-post.php?action=wee_slider_delete&id=' . $term->term_id ), 'wee_slider_delete' );
			echo '<tr><td class="wee-oc__cb">' . self::check( (string) $term->term_id, $term->name ) . '</td><td class="wee-oc__title"><strong><a class="row-title" href="' . esc_url( $edit ) . '">' . esc_html( $term->name ) . '</a></strong>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<div class="row-actions"><a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'wee-builder-pro' ) . '</a> | <a class="submitdelete wee-sld-confirm" data-confirm="' . esc_attr__( 'Delete this slider? Its slides are kept.', 'wee-builder-pro' ) . '" href="' . esc_url( $delete ) . '">' . esc_html__( 'Delete', 'wee-builder-pro' ) . '</a></div>';
			echo '<button type="button" class="wee-oc__expand" aria-expanded="false" aria-label="' . esc_attr__( 'Show more details', 'wee-builder-pro' ) . '"></button><span class="wee-oc__more">' . esc_html__( 'Shortcode', 'wee-builder-pro' ) . ': ' . self::code( $term->slug ) . '<br>' . esc_html__( 'Count', 'wee-builder-pro' ) . ': ' . (int) $term->count . '</span></td><td>' . self::code( $term->slug ) . '</td><td>' . (int) $term->count . '</td></tr>';
		}
		echo '</tbody><tfoot>' . $head . '</tfoot></table>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $terms ) {
			self::bulk( 'delete', __( 'Delete', 'wee-builder-pro' ), count( $terms ), 'bottom' );
		}
		echo '</form>';
	}

	private static function cell( string $label, string $control, string $help, string $for = '' ): void {
		echo '<div class="wee-sld-f"><label' . ( '' !== $for ? ' for="' . esc_attr( $for ) . '"' : '' ) . '>' . esc_html( $label ) . '</label>' . $control . '<p>' . esc_html( $help ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- control is built from escaped parts.
	}

	private static function input( string $id, string $name, string $value, string $extra = '' ): string {
		return '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $extra . '>';
	}

	private static function form( ?\WP_Term $term ): void {
		$values = Sliders::settings( $term ? (int) $term->term_id : 0 );

		echo '<form class="wee-sld-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_slider_save"><input type="hidden" name="id" value="' . (int) ( $term->term_id ?? 0 ) . '">';
		wp_nonce_field( 'wee_slider_save' );
		echo '<div class="wee-sld-grid">';
		self::cell( __( 'Name', 'wee-builder-pro' ), self::input( 'wee-sld-name', 'name', (string) ( $term->name ?? '' ), ' required' ), __( 'The name of your slider.', 'wee-builder-pro' ), 'wee-sld-name' );
		self::cell( __( 'Shortcode', 'wee-builder-pro' ), self::input( 'wee-sld-slug', 'slug', (string) ( $term->slug ?? '' ), ' pattern="[a-z0-9\-]*"' ), __( 'This is the shortcode name that can be used in the post content area. Use only lowercase letters, numbers, and hyphens.', 'wee-builder-pro' ), 'wee-sld-slug' );

		foreach ( Schema::slider() as $key => $field ) {
			list( $type, $label, $help ) = $field;
			$id    = 'wee-sld-' . $key;
			$name  = 'set[' . $key . ']';
			$value = $values[ $key ];

			if ( 'pair' === $type ) {
				$control = '<span class="wee-sld-pair"><span><span class="dashicons dashicons-leftright" aria-hidden="true"></span>' . self::input( $id, $name . '[0]', (string) $value[0] ) . '</span><span><span class="dashicons dashicons-sort" aria-hidden="true"></span>' . self::input( $id . '-h', $name . '[1]', (string) $value[1], ' aria-label="' . esc_attr( $label ) . '"' ) . '</span></span>';
			} elseif ( 'toggle' === $type ) {
				$control = '<input type="checkbox" role="switch" class="wee-sld-switch" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (int) $value, 1, false ) . '>';
			} elseif ( 'select' === $type ) {
				$control = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $field[4] as $choice => $text ) {
					$control .= '<option value="' . esc_attr( $choice ) . '"' . selected( (string) $value, (string) $choice, false ) . '>' . esc_html( $text ) . '</option>';
				}
				$control .= '</select>';
			} else {
				$control = self::input( $id, $name, (string) $value );
			}
			self::cell( $label, $control, $help, $id );
		}
		echo '</div><button type="submit" class="wee-sld-btn">' . esc_html( $term ? __( 'Update', 'wee-builder-pro' ) : __( 'Add Slider', 'wee-builder-pro' ) ) . '</button></form>';
	}

	private static function slide_list(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$orderby = 'title' === ( $_GET['orderby'] ?? '' ) ? 'title' : 'date';
		$order   = 'asc' === ( $_GET['order'] ?? '' ) ? 'asc' : 'desc';
		// phpcs:enable
		$posts = get_posts( array( 'post_type' => Sliders::CPT, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => -1, 'orderby' => $orderby, 'order' => strtoupper( $order ) ) );
		$base  = array( 'view' => 'slides' );
		$head  = '<tr><td class="wee-oc__cb">' . self::check( 'all', __( 'Select All', 'wee-builder-pro' ) ) . '</td><th scope="col" class="wee-sld-img"><span class="dashicons dashicons-format-image" aria-hidden="true"></span></th><th scope="col" class="wee-oc__title">' . self::sort_link( 'title', __( 'Title', 'wee-builder-pro' ), $base, $orderby, $order ) . '</th><th scope="col" class="wee-sld-date">' . self::sort_link( 'date', __( 'Date', 'wee-builder-pro' ), $base, $orderby, $order ) . '</th></tr>';

		echo '<div class="wee-sld-views"><span><strong>' . esc_html__( 'All', 'wee-builder-pro' ) . '</strong> (' . (int) count( $posts ) . ')</span>' . self::trash_link() . ' <a class="button wee-sld-add" href="' . esc_url( admin_url( 'post-new.php?post_type=' . Sliders::CPT ) ) . '">' . esc_html__( 'Add New Slide', 'wee-builder-pro' ) . '</a></div>';
		echo '<form class="wee-oc wee-sld-slides" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_slide_trash">';
		wp_nonce_field( 'wee_slide_trash' );
		if ( $posts ) {
			self::bulk( 'trash', __( 'Move to Trash', 'wee-builder-pro' ), count( $posts ) );
		}
		echo '<table class="wp-list-table widefat fixed striped wee-oc__table"><thead>' . $head . '</thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! $posts ) {
			echo '<tr class="no-items"><td colspan="4">' . esc_html__( 'Not found', 'wee-builder-pro' ) . '</td></tr>';
		}
		foreach ( $posts as $post ) {
			$id    = (int) $post->ID;
			$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'wee-builder-pro' );
			$edit  = (string) get_edit_post_link( $id, 'raw' );
			echo '<tr><td class="wee-oc__cb">' . self::check( (string) $id, $title ) . '</td><td class="wee-sld-img">' . get_the_post_thumbnail( $id, array( 40, 40 ) ) . '</td><td class="wee-oc__title"><strong><a class="row-title" href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a>' . ( 'publish' !== $post->post_status ? ' — ' . esc_html( get_post_status_object( $post->post_status )->label ?? '' ) : '' ) . '</strong>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<div class="row-actions"><a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'wee-builder-pro' ) . '</a> | <a class="submitdelete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wee_slide_trash&id=' . $id ), 'wee_slide_trash' ) ) . '">' . esc_html__( 'Trash', 'wee-builder-pro' ) . '</a></div>';
			echo '<button type="button" class="wee-oc__expand" aria-expanded="false" aria-label="' . esc_attr__( 'Show more details', 'wee-builder-pro' ) . '"></button><span class="wee-oc__more">' . esc_html__( 'Date', 'wee-builder-pro' ) . ': ' . esc_html( get_the_date( '', $post ) ) . '</span></td><td class="wee-sld-date">' . esc_html( get_the_date( '', $post ) ) . '</td></tr>';
		}
		echo '</tbody><tfoot>' . $head . '</tfoot></table>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $posts ) {
			self::bulk( 'trash', __( 'Move to Trash', 'wee-builder-pro' ), count( $posts ), 'bottom' );
		}
		echo '</form>';
	}

	private static function trash_link(): string {
		$count = (int) ( wp_count_posts( Sliders::CPT )->trash ?? 0 );
		return $count ? ' <a href="' . esc_url( admin_url( 'edit.php?post_status=trash&post_type=' . Sliders::CPT ) ) . '">' . esc_html__( 'Trash', 'wee-builder-pro' ) . ' (' . $count . ')</a>' : '';
	}

	private static function authorize( string $action ): void {
		if ( ! current_user_can( Sliders::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	private static function done( array $args ): void {
		wp_safe_redirect( Sliders::url( $args ) );
		exit;
	}

	/** Ids from a row link or the bulk form; bulk needs its action chosen. */
	private static function ids( string $bulk ): array {
		// phpcs:disable WordPress.Security.NonceVerification -- checked by authorize().
		if ( isset( $_GET['id'] ) ) {
			return array( absint( $_GET['id'] ) );
		}
		return in_array( $bulk, array( $_POST['bulk'] ?? '', $_POST['bulk2'] ?? '' ), true ) ? array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ) : array();
		// phpcs:enable
	}

	public static function save(): void {
		self::authorize( 'wee_slider_save' );
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$id   = absint( $_POST['id'] ?? 0 );
		$name = trim( sanitize_text_field( wp_unslash( (string) ( $_POST['name'] ?? '' ) ) ) );
		$slug = sanitize_title( wp_unslash( (string) ( $_POST['slug'] ?? '' ) ) );
		$raw  = (array) wp_unslash( $_POST['set'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned per field.
		// phpcs:enable
		$args = array( 'slug' => '' !== $slug ? $slug : sanitize_title( $name ) );

		$result = '' === $name ? new \WP_Error( 'name' ) : ( $id ? wp_update_term( $id, Sliders::TAX, array( 'name' => $name ) + $args ) : wp_insert_term( $name, Sliders::TAX, $args ) );
		if ( is_wp_error( $result ) ) {
			self::done( ( $id ? array( 'edit' => $id ) : array() ) + array( 'wee_notice' => 'error' ) );
		}
		$set = array();
		foreach ( Schema::slider() as $key => $field ) {
			$set[ $key ] = Schema::clean( $field, $raw[ $key ] ?? ( 'toggle' === $field[0] ? 0 : $field[3] ) );
		}
		update_term_meta( (int) $result['term_id'], Sliders::META, $set );
		self::done( ( $id ? array( 'edit' => $id ) : array() ) + array( 'wee_notice' => 'saved' ) );
	}

	public static function delete(): void {
		self::authorize( 'wee_slider_delete' );
		$ids = self::ids( 'delete' );
		foreach ( $ids as $id ) {
			wp_delete_term( $id, Sliders::TAX );
		}
		self::done( $ids ? array( 'wee_notice' => 'deleted' ) : array() );
	}

	public static function trash_slides(): void {
		self::authorize( 'wee_slide_trash' );
		$ids = self::ids( 'trash' );
		foreach ( $ids as $id ) {
			if ( Sliders::CPT === get_post_type( $id ) ) {
				wp_trash_post( $id );
			}
		}
		self::done( array( 'view' => 'slides' ) + ( $ids ? array( 'wee_notice' => 'trashed' ) : array() ) );
	}
}

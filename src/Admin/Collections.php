<?php
/**
 * Off Canvas, Library, Forms, Icons and Sliders: five collection screens in the WeellooW menu,
 * laid out like Avada's (sub-navigation, short intro, name field, create button, list).
 * Each collection is a private post type (edit_theme_options). Off Canvas, Library, Forms and
 * Sliders items open in the Wee-Builder editor; an Icons set takes an Icomoon selection.json.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

defined( 'ABSPATH' ) || exit;

final class Collections {

	public const CAP = 'edit_theme_options';

	public const META_KIND = '_wee_col_kind';

	/**
	 * Screens: key => config.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function screens(): array {
		return array(
			'off-canvas' => array(
				'slug'  => 'wee-off-canvas',
				'cpt'   => 'wee_off_canvas',
				'title' => __( 'Off Canvas', 'wee-builder-pro' ),
				'icon'  => 'dashicons-align-pull-right',
				'intro' => __( 'The Off Canvas Builder allows you to create a wide range of popups and sliding bars. Here, you can create Off Canvas items and manage existing ones.', 'wee-builder-pro' ),
				'ph'    => __( 'Enter Off Canvas Name', 'wee-builder-pro' ),
				'btn'   => __( 'Create New Off Canvas', 'wee-builder-pro' ),
				'empty' => __( 'No Off Canvas have been created yet.', 'wee-builder-pro' ),
				'order' => '32',
			),
			'icons'      => array(
				'slug'  => 'wee-icons',
				'cpt'   => 'wee_icon_set',
				'title' => __( 'Icons', 'wee-builder-pro' ),
				'heading' => __( 'Custom Icons', 'wee-builder-pro' ),
				'icon'  => 'dashicons-star-filled',
				'intro' => __( 'Add a name for your Custom Icon Set. You will be redirected to the Edit Icon Set Page, where you can upload your custom Icomoon icon set.', 'wee-builder-pro' ),
				'ph'    => __( 'Enter Icon Set Name', 'wee-builder-pro' ),
				'btn'   => __( 'Create New Icon Set', 'wee-builder-pro' ),
				'empty' => __( 'No icon sets have been created yet.', 'wee-builder-pro' ),
				'order' => '34',
			),
			'forms'      => array(
				'slug'  => 'wee-forms',
				'cpt'   => 'wee_form_doc',
				'title' => __( 'Forms', 'wee-builder-pro' ),
				'heading' => __( 'Form Builder', 'wee-builder-pro' ),
				'icon'  => 'dashicons-feedback',
				'intro' => __( 'Add a name for your form. You will be redirected to the editor, where you build the form.', 'wee-builder-pro' ),
				'ph'    => __( 'Enter form name', 'wee-builder-pro' ),
				'btn'   => __( 'Create Form', 'wee-builder-pro' ),
				'empty' => __( 'No forms have been created yet.', 'wee-builder-pro' ),
				'order' => '36',
			),
			'sliders'    => array(
				'slug'  => 'wee-sliders',
				'cpt'   => 'wee_slider_doc',
				'title' => __( 'Sliders', 'wee-builder-pro' ),
				'icon'  => 'dashicons-images-alt2',
				'intro' => __( 'Add a name for your slider. You will be redirected to the editor, where you add the slides.', 'wee-builder-pro' ),
				'ph'    => __( 'Enter slider name', 'wee-builder-pro' ),
				'btn'   => __( 'Create Slider', 'wee-builder-pro' ),
				'empty' => __( 'No sliders have been created yet.', 'wee-builder-pro' ),
				'order' => '38',
			),
			'library'    => array(
				'slug'  => 'wee-library',
				'cpt'   => 'wee_library_item',
				'title' => __( 'Library', 'wee-builder-pro' ),
				/* translators: %s: product name. */
				'heading' => sprintf( __( '%s Library', 'wee-builder-pro' ), \WeeBuilderPro\Sliders\Sliders::brand() ),
				'icon'  => 'dashicons-book',
				/* translators: %s: product name. */
				'intro' => sprintf( __( 'The %s Library contains your saved Page Templates, Containers, Columns, Elements and Post Cards. Here, you can create and manage your library content.', 'wee-builder-pro' ), \WeeBuilderPro\Sliders\Sliders::brand() ),
				'ph'    => __( 'Enter Element Name', 'wee-builder-pro' ),
				'btn'   => __( 'Create Library Element', 'wee-builder-pro' ),
				'empty' => __( 'The Library is empty.', 'wee-builder-pro' ),
				'order' => '40',
			),
		);
	}

	/**
	 * Library element types.
	 *
	 * @return array<string,string>
	 */
	public static function library_kinds(): array {
		return array(
			'template'  => __( 'Template', 'wee-builder-pro' ),
			'container' => __( 'Container', 'wee-builder-pro' ),
			'column'    => __( 'Column', 'wee-builder-pro' ),
			'element'   => __( 'Element', 'wee-builder-pro' ),
			'post-card' => __( 'Post Card', 'wee-builder-pro' ),
			'mega-menu' => __( 'Mega Menu', 'wee-builder-pro' ),
		);
	}

	public static function hooks(): void {
		if ( false !== has_action( 'init', array( self::class, 'register' ) ) ) {
			return;
		}

		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'wee_builder_supports_post', array( self::class, 'supports_post' ), 10, 2 );
		add_filter( 'wee_builder_exit_url', array( self::class, 'exit_url' ), 10, 2 ); // wee-patch-1232
		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_post_wee_col_create', array( self::class, 'handle_create' ) );
		add_action( 'admin_post_wee_col_trash', array( self::class, 'handle_trash' ) );
		add_action( 'admin_post_wee_col_clone', array( self::class, 'handle_clone' ) );
		add_action( 'admin_post_wee_col_icons', array( self::class, 'handle_icons' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		OffCanvasList::hooks(); // wee-patch-1218
		\WeeBuilderPro\OffCanvas\Box::hooks(); // wee-patch-1422
		\WeeBuilderPro\OffCanvas\Menu::hooks();
		\WeeBuilderPro\OffCanvas\Front::hooks();
		LibraryList::hooks(); // wee-patch-1241
		IconSets::hooks(); // wee-patch-1230
		\WeeBuilderPro\Sliders\Sliders::hooks(); // wee-patch-1235
	}

	public static function register(): void {
		foreach ( self::screens() as $s ) {
			if ( post_type_exists( $s['cpt'] ) ) {
				continue;
			}

			register_post_type(
				$s['cpt'],
				array(
					'labels'          => array(
						'name'          => $s['title'],
						'singular_name' => $s['title'],
					),
					'public'          => false,
					'show_ui'         => OffCanvasList::CPT === $s['cpt'], // wee-patch-1422: its settings live on the edit screen.
					'show_in_menu'    => false,
					'show_in_rest'    => false,
					'rewrite'         => false,
					'query_var'       => false,
					'supports'        => array( 'title', 'editor', 'revisions' ),
					'capability_type' => 'post',
					'map_meta_cap'    => true,
					'capabilities'    => array(
						'edit_posts'             => self::CAP,
						'edit_others_posts'      => self::CAP,
						'delete_posts'           => self::CAP,
						'publish_posts'          => self::CAP,
						'read_private_posts'     => self::CAP,
						'delete_private_posts'   => self::CAP,
						'delete_published_posts' => self::CAP,
						'delete_others_posts'    => self::CAP,
						'edit_private_posts'     => self::CAP,
						'edit_published_posts'   => self::CAP,
						'create_posts'           => self::CAP,
					),
				)
			);
		}
	}

	/**
	 * The editor may open these types (they are private, which Core's check refuses).
	 *
	 * @param mixed $supports Default.
	 * @param mixed $post     Post.
	 */
	public static function supports_post( mixed $supports, mixed $post = null ): bool {
		if ( $post instanceof \WP_Post && 'trash' !== $post->post_status && 'wee_icon_set' !== $post->post_type ) {
			if ( LibraryList::TEMPLATE === $post->post_type ) {
				return true; // wee-patch-1241
			}
			foreach ( self::screens() as $s ) {
				if ( $s['cpt'] === $post->post_type ) {
					return true;
				}
			}
		}

		return (bool) $supports;
	}

	/**
	 * "Exit" in the editor returns to the item's own screen.
	 *
	 * @param mixed $url  Default URL.
	 * @param mixed $post Post.
	 */
	public static function exit_url( mixed $url, mixed $post = null ): string {
		if ( $post instanceof \WP_Post ) {
			if ( LibraryList::TEMPLATE === $post->post_type ) {
				return admin_url( 'admin.php?page=' . LibraryList::SLUG ); // wee-patch-1241
			}
			foreach ( self::screens() as $s ) {
				if ( $s['cpt'] === $post->post_type ) {
					return admin_url( 'admin.php?page=' . $s['slug'] );
				}
			}
		}

		return (string) $url;
	}

	/**
	 * @param mixed $pages Registered shell screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		foreach ( self::screens() as $s ) {
			$pages[ $s['slug'] ] = array(
				'title'      => $s['title'],
				'capability' => self::CAP,
				'callback'   => array( self::class, 'render' ),
				'group'      => 'secondary',
				'order'      => (int) $s['order'],
				'icon'       => $s['icon'],
			);
		}

		return $pages;
	}

	/**
	 * Screen config for a slug, or null.
	 *
	 * @param string $slug Page slug.
	 * @return array<string,string>|null
	 */
	private static function by_slug( string $slug ): ?array {
		foreach ( self::screens() as $s ) {
			if ( $s['slug'] === $slug ) {
				return $s;
			}
		}

		return null;
	}

	private static function by_cpt( string $cpt ): ?array {
		foreach ( self::screens() as $s ) {
			if ( $s['cpt'] === $cpt ) {
				return $s;
			}
		}

		return null;
	}

	private static function url( array $s, array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . $s['slug'] ) );
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) ) {
			return;
		}

		foreach ( self::screens() as $s ) {
			if ( str_ends_with( $hook, '_page_' . $s['slug'] ) ) {
				$css_ver = WEE_BUILDER_PRO_VERSION . '.' . (string) @filemtime( plugin_dir_path( WEE_BUILDER_PRO_FILE ) . 'assets/collections.css' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				wp_enqueue_style( 'wee-builder-pro-collections', plugins_url( 'assets/collections.css', WEE_BUILDER_PRO_FILE ), array(), $css_ver );
				return;
			}
		}
	}

	private static function authorize( string $action ): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( $action );
	}

	private static function back( array $s, string $notice ): void {
		wp_safe_redirect( self::url( $s, array( 'wee_notice' => $notice ) ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	private static function screen_from_post(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification -- checked in authorize().
		$cpt = isset( $_REQUEST['cpt'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['cpt'] ) ) : '';

		return self::by_cpt( $cpt );
	}

	public static function handle_create(): void {
		self::authorize( 'wee_col_create' );

		$s = self::screen_from_post();

		if ( null === $s ) {
			wp_die( esc_html__( 'Unknown collection.', 'wee-builder-pro' ), '', array( 'response' => 400 ) );
		}

		$name = isset( $_POST['name'] ) ? trim( wp_strip_all_tags( wp_unslash( (string) $_POST['name'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- checked.

		if ( '' === $name ) {
			self::back( $s, 'name' );
			return;
		}

		$type = $s['cpt'];
		$kind = '';

		if ( LibraryList::ITEM === $s['cpt'] ) {
			$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( (string) $_POST['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- checked.
			if ( ! array_key_exists( $kind, self::library_kinds() ) ) {
				self::back( $s, 'kind' );
				return;
			}
			$type = LibraryList::post_type_for( $kind );
		}

		$id = wp_insert_post(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
				'post_title'  => $name,
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			self::back( $s, 'error' );
			return;
		}

		if ( '' !== $kind ) {
			LibraryList::set_kind( (int) $id, $kind );
		}

		if ( IconSets::CPT === $s['cpt'] ) {
			wp_safe_redirect( IconSets::edit_url( (int) $id ) ); // wee-patch-1230: upload there.
			if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
				exit;
			}
			return;
		}

		// The rest open the editor.
		if ( 'wee_icon_set' === $s['cpt'] || ! class_exists( '\WeeBuilder\Admin\EditorPage' ) ) {
			self::back( $s, 'created' );
			return;
		}

		wp_safe_redirect( \WeeBuilder\Admin\EditorPage::url( (int) $id ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	private static function owned( int $id ): ?array {
		$post = get_post( $id );

		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		// Saved templates belong to the Library screen.
		return self::by_cpt( LibraryList::TEMPLATE === $post->post_type ? LibraryList::ITEM : $post->post_type );
	}

	public static function handle_trash(): void {
		$id = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked below.
		self::authorize( 'wee_col_trash_' . $id );

		$s = self::owned( $id );

		if ( null === $s ) {
			wp_die( esc_html__( 'Unknown item.', 'wee-builder-pro' ), '', array( 'response' => 404 ) );
		}

		wp_trash_post( $id );
		self::back( $s, 'trashed' );
	}

	public static function handle_clone(): void {
		$id = isset( $_GET['id'] ) ? absint( wp_unslash( (string) $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked below.
		self::authorize( 'wee_col_clone_' . $id );

		$s    = self::owned( $id );
		$post = get_post( $id );

		if ( null === $s || ! $post instanceof \WP_Post ) {
			wp_die( esc_html__( 'Unknown item.', 'wee-builder-pro' ), '', array( 'response' => 404 ) );
		}

		$new = wp_insert_post(
			array(
				'post_type'    => $post->post_type,
				'post_status'  => 'publish',
				/* translators: %s: item title */
				'post_title'   => sprintf( __( '%s (copy)', 'wee-builder-pro' ), $post->post_title ),
				'post_content' => wp_slash( $post->post_content ),
			),
			true
		);

		if ( ! is_wp_error( $new ) ) {
			foreach ( get_post_meta( $id ) as $key => $values ) {
				if ( 0 === strpos( (string) $key, '_edit_' ) ) {
					continue;
				}
				foreach ( (array) $values as $value ) {
					add_post_meta( (int) $new, (string) $key, wp_slash( maybe_unserialize( $value ) ) );
				}
			}
		}

		self::back( $s, is_wp_error( $new ) ? 'error' : 'cloned' );
	}

	/**
	 * Read an Icomoon selection.json: names and SVG path data only.
	 *
	 * @param string $json Raw file.
	 * @return array<int,array{name:string,paths:array<int,string>,width:int}>
	 */
	public static function parse_icomoon( string $json ): array {
		$data = json_decode( $json, true );
		$out  = array();

		if ( ! is_array( $data ) || empty( $data['icons'] ) || ! is_array( $data['icons'] ) ) {
			return $out;
		}

		foreach ( $data['icons'] as $icon ) {
			if ( ! is_array( $icon ) || empty( $icon['icon']['paths'] ) || ! is_array( $icon['icon']['paths'] ) ) {
				continue;
			}

			$name = isset( $icon['properties']['name'] ) ? sanitize_key( (string) $icon['properties']['name'] ) : '';
			$grid = isset( $icon['icon']['width'] ) ? (int) $icon['icon']['width'] : 1024;
			$set  = array();

			foreach ( $icon['icon']['paths'] as $path ) {
				if ( is_string( $path ) && preg_match( '/^[MmLlHhVvCcSsQqTtAaZz0-9eE\s,.\-]+$/', $path ) ) {
					$set[] = $path;
				}
			}

			if ( '' !== $name && array() !== $set ) {
				$out[] = array(
					'name'  => $name,
					'paths' => $set,
					'width' => $grid > 0 ? $grid : 1024,
				);
			}
		}

		return $out;
	}

	public static function handle_icons(): void {
		self::authorize( 'wee_col_icons' );

		$s  = self::by_slug( 'wee-icons' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( (string) $_POST['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked.

		if ( null === $s || 'wee_icon_set' !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'Unknown icon set.', 'wee-builder-pro' ), '', array( 'response' => 400 ) );
		}

		$tmp = isset( $_FILES['selection']['tmp_name'] ) && is_string( $_FILES['selection']['tmp_name'] ) ? $_FILES['selection']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- checked, path only read.

		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || filesize( $tmp ) > 2 * MB_IN_BYTES ) {
			self::back( $s, 'upload' );
			return;
		}

		$icons = self::parse_icomoon( (string) file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( array() === $icons ) {
			self::back( $s, 'icons' );
			return;
		}

		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( (string) wp_json_encode( $icons ) ),
			)
		);
		self::back( $s, 'uploaded' );
	}

	/**
	 * Icons of a set, as stored.
	 *
	 * @param int $id Set id.
	 * @return array<int,array{name:string,paths:array<int,string>,width:int}>
	 */
	public static function icons_of( int $id ): array {
		$post = get_post( $id );
		$raw  = $post instanceof \WP_Post ? json_decode( $post->post_content, true ) : null;

		return is_array( $raw ) ? $raw : array();
	}

	private static function notice( string $code ): string {
		$map = array(
			'created'  => array( 'success', __( 'Created.', 'wee-builder-pro' ) ),
			'trashed'  => array( 'success', __( 'Moved to the trash.', 'wee-builder-pro' ) ),
			'cloned'   => array( 'success', __( 'Cloned.', 'wee-builder-pro' ) ),
			'uploaded' => array( 'success', __( 'Icons added.', 'wee-builder-pro' ) ),
			'name'     => array( 'error', __( 'Please enter a name.', 'wee-builder-pro' ) ),
			'kind'     => array( 'error', __( 'Select a library element type.', 'wee-builder-pro' ) ),
			'restored' => array( 'success', __( 'Restored.', 'wee-builder-pro' ) ),
			'deleted'  => array( 'success', __( 'Deleted permanently.', 'wee-builder-pro' ) ),
			'upload'   => array( 'error', __( 'Choose a selection.json file (2 MB at most).', 'wee-builder-pro' ) ),
			'icons'    => array( 'error', __( 'No icons found in that file. Use the selection.json from Icomoon.', 'wee-builder-pro' ) ),
			'error'    => array( 'error', __( 'Something went wrong. Please try again.', 'wee-builder-pro' ) ),
		);

		if ( ! isset( $map[ $code ] ) ) {
			return '';
		}

		return '<div class="notice notice-' . esc_attr( $map[ $code ][0] ) . ' is-dismissible inline"><p>' . esc_html( $map[ $code ][1] ) . '</p></div>';
	}

	public static function render(): void {
		$slug = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$s    = self::by_slug( $slug );

		if ( null === $s || ! current_user_can( self::CAP ) ) {
			return;
		}

		if ( 'wee_slider_doc' === $s['cpt'] ) {
			\WeeBuilderPro\Sliders\SliderScreen::render(); // wee-patch-1235
			return;
		}

		$code = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap wee-col wee-tb">'; // wee-patch-1218: as wide as the header.
		echo self::notice( $code ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.

		$note = 'wee_form_doc' === $s['cpt'] && class_exists( '\WeeBuilderPro\Admin\Entries' )
			? '<div class="wee-col__note"><span class="dashicons dashicons-info" aria-hidden="true"></span><p>' . sprintf(
				/* translators: %s: link to the Form Entries screen. */
				esc_html__( 'Submissions are listed in %s.', 'wee-builder-pro' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=' . \WeeBuilderPro\Admin\Entries::PAGE ) ) . '">' . esc_html__( 'Form Entries', 'wee-builder-pro' ) . '</a>'
			) . '</p></div>'
			: '';

		echo '<section class="wee-col__box"><div class="wee-col__intro"><h1>' . esc_html( $s['heading'] ?? $s['title'] ) . '</h1><p>' . esc_html( $s['intro'] ) . '</p>' . $note . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		echo '<form class="wee-col__create" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_col_create' );
		echo '<input type="hidden" name="action" value="wee_col_create"><input type="hidden" name="cpt" value="' . esc_attr( $s['cpt'] ) . '">';

		if ( 'wee_library_item' === $s['cpt'] ) {
			echo '<label class="screen-reader-text" for="wee-col-kind">' . esc_html__( 'Library element type', 'wee-builder-pro' ) . '</label><select id="wee-col-kind" name="kind" required><option value="" disabled selected>' . esc_html__( 'Select Library Element Type', 'wee-builder-pro' ) . '</option>';
			foreach ( self::library_kinds() as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		}

		echo '<label class="screen-reader-text" for="wee-col-name">' . esc_html( $s['ph'] ) . '</label>';
		echo '<input type="text" id="wee-col-name" name="name" class="wee-col__name" placeholder="' . esc_attr( $s['ph'] ) . '" required>';
		echo '<button type="submit" class="button button-primary wee-col__btn">' . esc_html( $s['btn'] ) . '</button></form></section>';

		self::render_list( $s );
		echo '</div>';
	}

	private static function render_list( array $s ): void {
		if ( OffCanvasList::CPT === $s['cpt'] ) {
			OffCanvasList::render( $s ); // wee-patch-1218
			return;
		}
		if ( IconSets::CPT === $s['cpt'] ) {
			IconSets::render( $s ); // wee-patch-1230
			return;
		}
		if ( LibraryList::ITEM === $s['cpt'] ) {
			LibraryList::render( $s ); // wee-patch-1241
			return;
		}

		$items = get_posts(
			array(
				'post_type'      => $s['cpt'],
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$counts = wp_count_posts( $s['cpt'] );
		$pub    = (int) ( $counts->publish ?? 0 );
		$all    = $pub + (int) ( $counts->draft ?? 0 ) + (int) ( $counts->private ?? 0 );

		echo '<ul class="subsubsub wee-col__views"><li><strong>' . esc_html__( 'All', 'wee-builder-pro' ) . '</strong> <span class="count">(' . esc_html( (string) $all ) . ')</span> | </li><li>' . esc_html__( 'Published', 'wee-builder-pro' ) . ' <span class="count">(' . esc_html( (string) $pub ) . ')</span></li></ul>';
		echo '<table class="wp-list-table widefat fixed striped wee-col__list"><thead><tr><th>' . esc_html__( 'Title', 'wee-builder-pro' ) . '</th>';
		echo 'wee_library_item' === $s['cpt'] ? '<th class="wee-col__type">' . esc_html__( 'Type', 'wee-builder-pro' ) . '</th>' : '';
		echo 'wee_icon_set' === $s['cpt'] ? '<th class="wee-col__type">' . esc_html__( 'Icons', 'wee-builder-pro' ) . '</th>' : '';
		echo '</tr></thead><tbody>';

		if ( array() === $items ) {
			echo '<tr class="no-items"><td colspan="2">' . esc_html( $s['empty'] ) . '</td></tr>';
		}

		foreach ( $items as $item ) {
			$id    = (int) $item->ID;
			$acts  = array();
			$trash = wp_nonce_url( admin_url( 'admin-post.php?action=wee_col_trash&id=' . $id ), 'wee_col_trash_' . $id );
			$clone = wp_nonce_url( admin_url( 'admin-post.php?action=wee_col_clone&id=' . $id ), 'wee_col_clone_' . $id );

			if ( 'wee_icon_set' !== $s['cpt'] && class_exists( '\WeeBuilder\Admin\EditorPage' ) ) {
				$acts[] = '<a href="' . esc_url( \WeeBuilder\Admin\EditorPage::url( $id ) ) . '">' . esc_html__( 'Edit', 'wee-builder-pro' ) . '</a>';
			}
			if ( 'wee_icon_set' !== $s['cpt'] ) {
				$acts[] = '<a href="' . esc_url( $clone ) . '">' . esc_html__( 'Clone', 'wee-builder-pro' ) . '</a>';
			}
			$acts[] = '<a class="submitdelete" href="' . esc_url( $trash ) . '">' . esc_html__( 'Trash', 'wee-builder-pro' ) . '</a>';

			echo '<tr><td><strong>' . esc_html( '' !== $item->post_title ? $item->post_title : __( '(no title)', 'wee-builder-pro' ) ) . '</strong>';
			echo '<div class="row-actions visible">' . implode( ' | ', $acts ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.

			if ( 'wee_icon_set' === $s['cpt'] ) {
				echo '<form class="wee-col__upload" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				wp_nonce_field( 'wee_col_icons' );
				echo '<input type="hidden" name="action" value="wee_col_icons"><input type="hidden" name="id" value="' . esc_attr( (string) $id ) . '">';
				echo '<label class="screen-reader-text" for="wee-sel-' . esc_attr( (string) $id ) . '">' . esc_html__( 'Icomoon selection.json', 'wee-builder-pro' ) . '</label>';
				echo '<input type="file" id="wee-sel-' . esc_attr( (string) $id ) . '" name="selection" accept=".json,application/json">';
				echo '<button type="submit" class="button">' . esc_html__( 'Upload icons', 'wee-builder-pro' ) . '</button></form>';
			}

			echo '</td>';

			if ( 'wee_library_item' === $s['cpt'] ) {
				$kinds = self::library_kinds();
				$kind  = (string) get_post_meta( $id, self::META_KIND, true );
				echo '<td>' . esc_html( $kinds[ $kind ] ?? $kinds['element'] ) . '</td>';
			}

			if ( 'wee_icon_set' === $s['cpt'] ) {
				echo '<td>' . esc_html( (string) count( self::icons_of( $id ) ) ) . '</td>';
			}

			echo '</tr>';
		}

		echo '</tbody></table>';
	}
}

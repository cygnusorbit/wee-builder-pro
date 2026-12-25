<?php
/**
 * Export / Import Sliders, after Avada's screen: one zip with the sliders, slides and their media.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Sliders;

defined( 'ABSPATH' ) || exit;

final class Transfer {

	public const PAGE   = 'wee-slider-export';
	private const DATA  = 'sliders.json';
	private const TOKEN = 'wee-media:';
	private const MAX   = 67108864; // 64 MB per media file.
	private const MEDIA = array( 'mp4', 'webm', 'ogv', 'preview_image' );

	public static function hooks(): void {
		add_action( 'admin_post_wee_sliders_export', array( self::class, 'export' ) );
		add_action( 'admin_post_wee_sliders_import', array( self::class, 'import' ) );
	}

	public static function render(): void {
		$brand = Sliders::brand();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$notice = sanitize_key( wp_unslash( (string) ( $_GET['wee_notice'] ?? '' ) ) );
		$count  = absint( $_GET['count'] ?? 0 );
		$slides = absint( $_GET['slides'] ?? 0 );
		// phpcs:enable

		echo '<div class="wrap wee-col wee-tb wee-sld">';
		if ( 'imported' === $notice ) {
			/* translators: 1: number of sliders, 2: number of slides. */
			echo '<div class="notice notice-success is-dismissible inline"><p>' . esc_html( sprintf( __( 'Imported sliders: %1$d. Imported slides: %2$d.', 'wee-builder-pro' ), $count, $slides ) ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error is-dismissible inline"><p>' . esc_html__( 'Choose a slider zip made by Export All Sliders.', 'wee-builder-pro' ) . '</p></div>';
		}

		/* translators: %s: brand name. */
		echo '<section class="wee-sld-intro wee-sld-transfer"><h1>' . esc_html( sprintf( __( 'Export and Import %s Sliders', 'wee-builder-pro' ), $brand ) ) . '</h1>';
		/* translators: %s: brand name. */
		echo '<p>' . esc_html( sprintf( __( 'Export your %s Sliders to use them on a different install or import the slider zip to add sliders to this install.', 'wee-builder-pro' ), $brand ) ) . '</p><div class="wee-sld-boxes">';

		echo '<div class="wee-sld-box"><h3><span class="dashicons dashicons-upload" aria-hidden="true"></span>' . esc_html__( 'Export', 'wee-builder-pro' ) . '</h3><p>' . esc_html__( 'Sliders will be exported in zip format.', 'wee-builder-pro' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_sliders_export">';
		wp_nonce_field( 'wee_sliders_export' );
		echo '<button type="submit" class="wee-sld-btn">' . esc_html__( 'Export All Sliders', 'wee-builder-pro' ) . '</button></form></div>';

		echo '<div class="wee-sld-box"><h3><span class="dashicons dashicons-migrate" aria-hidden="true"></span>' . esc_html__( 'Import', 'wee-builder-pro' ) . '</h3>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wee_sliders_import">';
		wp_nonce_field( 'wee_sliders_import' );
		echo '<input type="file" name="slider_zip" accept=".zip" required aria-label="' . esc_attr__( 'Slider zip', 'wee-builder-pro' ) . '"><br><button type="submit" class="wee-sld-btn wee-sld-btn--plain">' . esc_html__( 'Upload And Import', 'wee-builder-pro' ) . '</button></form></div>';

		echo '</div></section></div>';
	}

	private static function authorize( string $action ): void {
		if ( ! current_user_can( Sliders::CAP ) || ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
		if ( ! class_exists( '\ZipArchive' ) ) {
			wp_die( esc_html__( 'The server has no zip support.', 'wee-builder-pro' ) );
		}
	}

	/** Put a local upload into the zip; returns a token, or the address when it is not local. */
	private static function pack( \ZipArchive $zip, string $url ): string {
		$uploads = wp_get_upload_dir();
		$base    = trailingslashit( $uploads['baseurl'] );
		if ( '' === $url || ! str_starts_with( $url, $base ) ) {
			return $url;
		}
		$relative = substr( $url, strlen( $base ) );
		$file     = trailingslashit( $uploads['basedir'] ) . $relative;
		if ( 0 !== validate_file( $relative ) || ! is_file( $file ) ) {
			return $url;
		}
		$name = 'media/' . substr( md5( $relative ), 0, 8 ) . '-' . wp_basename( $file );
		$zip->addFile( $file, $name );
		return self::TOKEN . $name;
	}

	public static function export(): void {
		self::authorize( 'wee_sliders_export' );
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$path = wp_tempnam( 'wee-sliders' );
		$zip  = new \ZipArchive();
		if ( true !== $zip->open( $path, \ZipArchive::OVERWRITE ) ) {
			wp_die( esc_html__( 'The zip could not be made.', 'wee-builder-pro' ) );
		}

		$data  = array( 'format' => 'wee-sliders', 'version' => 1, 'sliders' => array(), 'slides' => array() );
		$terms = get_terms( array( 'taxonomy' => Sliders::TAX, 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$data['sliders'][] = array( 'name' => $term->name, 'slug' => $term->slug, 'settings' => Sliders::settings( (int) $term->term_id ) );
		}
		foreach ( get_posts( array( 'post_type' => Sliders::CPT, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'ASC' ) ) as $post ) {
			$options = (array) get_post_meta( $post->ID, Sliders::SLIDE, true );
			foreach ( self::MEDIA as $key ) {
				if ( ! empty( $options[ $key ] ) ) {
					$options[ $key ] = self::pack( $zip, (string) $options[ $key ] );
				}
			}
			$thumb             = (string) wp_get_attachment_url( (int) get_post_thumbnail_id( $post->ID ) );
			$slugs             = wp_get_object_terms( $post->ID, Sliders::TAX, array( 'fields' => 'slugs' ) );
			$data['slides'][] = array(
				'title'   => $post->post_title,
				'status'  => $post->post_status,
				'date'    => $post->post_date,
				'sliders' => is_array( $slugs ) ? $slugs : array(),
				'image'   => self::pack( $zip, $thumb ),
				'options' => $options,
			);
		}
		$zip->addFromString( self::DATA, (string) wp_json_encode( $data ) );
		$zip->close();

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="wee-sliders-' . gmdate( 'Y-m-d' ) . '.zip"' );
		header( 'Content-Length: ' . (int) filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_delete_file( $path );
		exit;
	}

	/** Add one media file from the zip to the Media Library; 0 when it is missing or not allowed. */
	private static function unpack( \ZipArchive $zip, string $token, array &$done ): int {
		if ( ! str_starts_with( $token, self::TOKEN ) ) {
			return 0;
		}
		$name = substr( $token, strlen( self::TOKEN ) );
		if ( isset( $done[ $name ] ) ) {
			return $done[ $name ];
		}
		$done[ $name ] = 0;
		$stat          = str_starts_with( $name, 'media/' ) ? $zip->statName( $name ) : false;
		$file          = sanitize_file_name( preg_replace( '/^[0-9a-f]{8}-/', '', wp_basename( $name ) ) );
		$type          = wp_check_filetype( $file );
		if ( ! $stat || $stat['size'] > self::MAX || ! preg_match( '#^(image|video)/#', (string) $type['type'] ) ) {
			return 0;
		}
		$upload = wp_upload_bits( $file, null, (string) $zip->getFromName( $name ) );
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$real = wp_check_filetype_and_ext( $upload['file'], wp_basename( $upload['file'] ) );
		if ( empty( $real['type'] ) ) {
			wp_delete_file( $upload['file'] );
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$id = (int) wp_insert_attachment( array( 'post_title' => pathinfo( $file, PATHINFO_FILENAME ), 'post_mime_type' => $real['type'], 'post_status' => 'inherit' ), $upload['file'] );
		if ( $id ) {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		}
		$done[ $name ] = $id;
		return $id;
	}

	private static function fail(): void {
		wp_safe_redirect( Sliders::url( array( 'page' => self::PAGE, 'wee_notice' => 'error' ) ) );
		exit;
	}

	/** Add a slider without touching one that exists: a taken name or slug gets a number. */
	private static function add_slider( string $name, string $slug ): int {
		for ( $i = 1; $i <= 50; $i++ ) {
			$try_name = 1 === $i ? $name : $name . ' (' . $i . ')';
			$try_slug = 1 === $i ? $slug : $slug . '-' . $i;
			if ( term_exists( $try_slug, Sliders::TAX ) || term_exists( $try_name, Sliders::TAX ) ) {
				continue;
			}
			$term = wp_insert_term( $try_name, Sliders::TAX, array( 'slug' => $try_slug ) );
			return is_wp_error( $term ) ? 0 : (int) $term['term_id'];
		}
		return 0;
	}

	public static function import(): void {
		self::authorize( 'wee_sliders_import' );
		$tmp = isset( $_FILES['slider_zip']['tmp_name'] ) ? (string) $_FILES['slider_zip']['tmp_name'] : ''; // phpcs:ignore WordPress.Security
		$zip = new \ZipArchive();
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || true !== $zip->open( $tmp ) ) {
			self::fail();
		}
		$stat = $zip->statName( self::DATA );
		$data = $stat && $stat['size'] < 5242880 ? json_decode( (string) $zip->getFromName( self::DATA ), true ) : null;
		if ( ! is_array( $data ) || 'wee-sliders' !== ( $data['format'] ?? '' ) ) {
			self::fail();
		}

		$terms = array();
		foreach ( (array) ( $data['sliders'] ?? array() ) as $slider ) {
			$name = sanitize_text_field( (string) ( $slider['name'] ?? '' ) );
			$slug = sanitize_title( (string) ( $slider['slug'] ?? $name ) );
			$id   = '' === $name ? 0 : self::add_slider( $name, $slug );
			if ( ! $id ) {
				continue;
			}
			$set = array();
			foreach ( Schema::slider() as $key => $field ) {
				$set[ $key ] = Schema::clean( $field, $slider['settings'][ $key ] ?? $field[3] );
			}
			update_term_meta( $id, Sliders::META, $set );
			$terms[ (string) ( $slider['slug'] ?? '' ) ] = $id;
		}

		$media  = array();
		$slides = 0;
		foreach ( (array) ( $data['slides'] ?? array() ) as $slide ) {
			$status = (string) ( $slide['status'] ?? '' );
			$post   = wp_insert_post(
				wp_slash(
					array(
						'post_type'   => Sliders::CPT,
						'post_title'  => sanitize_text_field( (string) ( $slide['title'] ?? '' ) ),
						'post_status' => in_array( $status, array( 'publish', 'draft', 'pending', 'private', 'future' ), true ) ? $status : 'draft',
						'post_date'   => sanitize_text_field( (string) ( $slide['date'] ?? '' ) ),
					)
				)
			);
			if ( ! $post ) {
				continue;
			}
			++$slides;
			$options = array();
			foreach ( Schema::slide() as $key => $field ) {
				if ( 'heading' === $field[0] ) {
					continue;
				}
				$value = $slide['options'][ $key ] ?? $field[3];
				if ( in_array( $key, self::MEDIA, true ) && is_string( $value ) && str_starts_with( $value, self::TOKEN ) ) {
					$value = (string) wp_get_attachment_url( self::unpack( $zip, $value, $media ) );
				}
				$options[ $key ] = Schema::clean( $field, $value );
			}
			update_post_meta( $post, Sliders::SLIDE, wp_slash( $options ) );
			$image = self::unpack( $zip, (string) ( $slide['image'] ?? '' ), $media );
			if ( $image ) {
				set_post_thumbnail( $post, $image );
			}
			$mine = array_values( array_intersect_key( $terms, array_flip( array_map( 'strval', (array) ( $slide['sliders'] ?? array() ) ) ) ) );
			if ( $mine ) {
				wp_set_object_terms( $post, $mine, Sliders::TAX );
			}
		}
		$zip->close();
		wp_safe_redirect( Sliders::url( array( 'page' => self::PAGE, 'wee_notice' => 'imported', 'count' => count( $terms ), 'slides' => $slides ) ) );
		exit;
	}
}

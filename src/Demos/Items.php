<?php
/**
 * Items: a general content type for collections (apps, tools, team, press…),
 * to list with the Loop Grid and fill with dynamic tags. Kits can ship sample items.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

defined( 'ABSPATH' ) || exit;

final class Items {

	public const TYPE  = 'wee_item';
	public const GROUP = 'wee_item_group';
	public const FLUSH = 'wee_pro_items_flushed';

	public static function hooks(): void {
		add_action( 'init', array( self::class, 'register' ), 9 );
		add_action( 'init', array( self::class, 'flush_once' ), 99 );
		add_action( 'wp_head', array( self::class, 'accent_style' ), 20 );
	}

	/**
	 * Register the type and its group taxonomy.
	 */
	public static function register(): void {
		if ( ! post_type_exists( self::TYPE ) ) {
			register_post_type(
				self::TYPE,
				array(
					'labels'       => array(
						'name'          => __( 'Items', 'wee-builder-pro' ),
						'singular_name' => __( 'Item', 'wee-builder-pro' ),
						'add_new_item'  => __( 'Add new item', 'wee-builder-pro' ),
						'edit_item'     => __( 'Edit item', 'wee-builder-pro' ),
					),
					'public'       => true,
					'has_archive'  => false,
					'show_in_rest' => true,
					'menu_icon'    => 'dashicons-screenoptions',
					'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields', 'revisions' ),
					'rewrite'      => array( 'slug' => 'item', 'with_front' => false ),
				)
			);
		}

		register_post_meta(
			self::TYPE,
			'accent',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => '',
				'sanitize_callback' => array( \WeeBuilderPro\Elements\LoopGrid::class, 'safe_color' ),
				'auth_callback'     => static fn(): bool => current_user_can( 'edit_posts' ),
			)
		);

		register_post_meta(
			self::TYPE,
			'tags',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => static fn(): bool => current_user_can( 'edit_posts' ),
			)
		);

		if ( ! taxonomy_exists( self::GROUP ) ) {
			register_taxonomy(
				self::GROUP,
				self::TYPE,
				array(
					'labels'            => array(
						'name'          => __( 'Item groups', 'wee-builder-pro' ),
						'singular_name' => __( 'Item group', 'wee-builder-pro' ),
					),
					'public'            => true,
					'hierarchical'      => true,
					'show_in_rest'      => true,
					'show_admin_column' => true,
					'rewrite'           => array( 'slug' => 'item-group', 'with_front' => false ),
				)
			);
		}
	}

	/**
	 * On a single item, the item's accent colour becomes --wee-accent for the whole page.
	 */
	public static function accent_style(): void {
		if ( ! is_singular( self::TYPE ) ) {
			return;
		}

		$color = \WeeBuilderPro\Elements\LoopGrid::safe_color( get_post_meta( (int) get_queried_object_id(), 'accent', true ) );

		if ( '' !== $color ) {
			echo '<style id="wee-item-accent">body{--wee-accent:' . esc_html( $color ) . '}</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/**
	 * Flush the permalinks once, so the new type's addresses work straight away.
	 */
	public static function flush_once(): void {
		if ( '1' === (string) get_option( self::FLUSH, '' ) ) {
			return;
		}

		update_option( self::FLUSH, '1', false );
		flush_rewrite_rules( false );
	}
}

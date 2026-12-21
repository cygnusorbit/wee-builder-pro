<?php
/**
 * Abilities: Items (the wee_item content type). wee-patch-428.
 *
 * - wee-builder/list-items
 * - wee-builder/save-item      create (always a draft unless confirmed) or update one item
 * - wee-builder/restore-item   undo the last save-item of an item
 *
 * wee-patch-436: save-item also takes `thumbnail_id` (0 removes) and `excerpt`.
 *
 * Creating needs the type's create capability, changing an item needs edit_post on it,
 * publishing needs publish_posts. A published item is live: publishing, changing or
 * unpublishing it needs `confirm_live: true`. One earlier state is kept in post meta.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Abilities;

use WeeBuilderPro\Demos\Items;
use WeeBuilderPro\Elements\LoopGrid;
use WP_Error;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class ItemAbilities {

	public const PREV      = '_wee_item_prev';
	public const MAX_TAGS  = 200;
	public const MAX_GROUP = 10;

	/**
	 * Add the definitions to the builder's abilities filter.
	 */
	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_abilities', array( self::class, 'add' ) ) ) {
			add_filter( 'wee_builder_abilities', array( self::class, 'add' ) );
		}
	}

	public static function can_manage(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * @param mixed $defs Definitions so far.
	 * @return array<string,array<string,mixed>>
	 */
	public static function add( mixed $defs ): array {
		$defs = is_array( $defs ) ? $defs : array();
		$any  = array( 'type' => 'object', 'additionalProperties' => true );
		$id   = array( 'type' => 'integer', 'minimum' => 1 );
		$live = array( 'type' => 'boolean', 'description' => 'Required to publish, or to change or unpublish a published item (it is live on the site).' );
		$meta = static fn( bool $readonly, bool $destructive, bool $idempotent ): array => array(
			'annotations' => array(
				'readonly'    => $readonly,
				'destructive' => $destructive,
				'idempotent'  => $idempotent,
			),
		);
		$perm = array( self::class, 'can_manage' );

		$defs['wee-builder/list-items']   = array(
			'label'               => __( 'List items', 'wee-builder-pro' ),
			'description'         => __( 'Lists Items (apps, tools, team, press...) with title, status, order, accent colour, tags and group slugs. Filter by group slug or status.', 'wee-builder-pro' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'group'  => array( 'type' => 'string' ),
					'status' => array( 'type' => 'string', 'enum' => array( 'any', 'draft', 'publish', 'pending', 'private' ) ),
					'limit'  => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100 ),
				),
				'additionalProperties' => false,
				'default'              => array(),
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'list_items' ),
			'permission_callback' => $perm,
			'meta'                => $meta( true, false, true ),
		);
		$defs['wee-builder/save-item']    = array(
			'label'               => __( 'Save an item', 'wee-builder-pro' ),
			'description'         => __( 'Creates an item (draft by default) or updates one (pass `id`). A colour that is not allowed, tags over 200 characters, or a thumbnail_id that is not an image in the Media Library are dropped or cut with a warning (thumbnail_id 0 removes the featured image). Publishing, or changing or unpublishing a published item, needs confirm_live. The previous state is kept once (restore-item).', 'wee-builder-pro' ),
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'           => $id,
					'title'        => array( 'type' => 'string', 'maxLength' => 200 ),
					'content'      => array( 'type' => 'string' ),
					'menu_order'   => array( 'type' => 'integer' ),
					'accent'       => array( 'type' => 'string' ),
					'tags'         => array( 'type' => 'string' ),
					'excerpt'      => array( 'type' => 'string', 'maxLength' => 500 ),
					'thumbnail_id' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'Media Library image id for the featured image; 0 removes it.' ),
					'groups'       => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
					'status'       => array( 'type' => 'string', 'enum' => array( 'draft', 'publish' ) ),
					'confirm_live' => $live,
				),
				'required'             => array( 'title' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'save_item' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, false ),
		);
		$defs['wee-builder/restore-item'] = array(
			'label'               => __( 'Restore the previous item', 'wee-builder-pro' ),
			'description'         => __( 'Undoes the last save-item of an item. A published item needs confirm_live.', 'wee-builder-pro' ),
			'input_schema'        => array( 'type' => 'object', 'properties' => array( 'id' => $id, 'confirm_live' => $live ), 'required' => array( 'id' ), 'additionalProperties' => false ),
			'output_schema'       => $any,
			'execute_callback'    => array( self::class, 'restore_item' ),
			'permission_callback' => $perm,
			'meta'                => $meta( false, true, false ),
		);

		return $defs;
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>
	 */
	public static function list_items( mixed $input = null ): array {
		$input  = is_array( $input ) ? $input : array();
		$status = isset( $input['status'] ) && is_string( $input['status'] ) ? $input['status'] : 'any';
		$limit  = isset( $input['limit'] ) ? max( 1, min( 100, (int) $input['limit'] ) ) : 50;
		$args   = array(
			'post_type'      => Items::TYPE,
			'post_status'    => $status,
			'posts_per_page' => $limit,
			'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
			'no_found_rows'  => true,
		);

		if ( ! empty( $input['group'] ) && is_string( $input['group'] ) ) {
			$args['tax_query'] = array( array( 'taxonomy' => Items::GROUP, 'field' => 'slug', 'terms' => sanitize_title( $input['group'] ) ) );
		}

		$out = array();
		foreach ( get_posts( $args ) as $post ) {
			if ( $post instanceof WP_Post && current_user_can( 'edit_post', $post->ID ) ) {
				$out[] = self::summary( $post );
			}
		}

		return array( 'items' => $out );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function save_item( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$title = isset( $input['title'] ) && is_string( $input['title'] ) ? trim( sanitize_text_field( $input['title'] ) ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'wee_builder_item_title', __( 'An item needs a title.', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		$existing = null;
		if ( isset( $input['id'] ) ) {
			$existing = self::item( (int) $input['id'] );
			if ( $existing instanceof WP_Error ) {
				return $existing;
			}
		} else {
			$type = get_post_type_object( Items::TYPE );
			if ( null === $type || ! current_user_can( $type->cap->create_posts ) ) {
				return self::forbidden();
			}
		}

		$was    = null === $existing ? '' : $existing->post_status;
		$target = isset( $input['status'] ) && 'publish' === $input['status'] ? 'publish' : ( isset( $input['status'] ) ? 'draft' : ( '' === $was ? 'draft' : $was ) );

		if ( 'publish' === $target && ! current_user_can( 'publish_posts' ) ) {
			return self::forbidden();
		}
		if ( ( 'publish' === $target || 'publish' === $was ) && empty( $input['confirm_live'] ) ) {
			return self::live_error();
		}

		$warnings = array();
		$accent   = '';
		if ( isset( $input['accent'] ) && is_string( $input['accent'] ) && '' !== trim( $input['accent'] ) ) {
			$accent = LoopGrid::safe_color( trim( $input['accent'] ) );
			if ( '' === $accent ) {
				$warnings[] = 'The accent colour is not allowed and was dropped.';
			}
		}

		$tags = isset( $input['tags'] ) && is_string( $input['tags'] ) ? sanitize_text_field( $input['tags'] ) : null;
		if ( null !== $tags && strlen( $tags ) > self::MAX_TAGS ) {
			$tags       = substr( $tags, 0, self::MAX_TAGS );
			$warnings[] = sprintf( 'The tags were cut to %d characters.', self::MAX_TAGS );
		}

		$groups = null;
		if ( isset( $input['groups'] ) && is_array( $input['groups'] ) ) {
			$groups = array();
			foreach ( $input['groups'] as $name ) {
				$name = is_string( $name ) ? trim( sanitize_text_field( $name ) ) : '';
				if ( '' !== $name ) {
					$groups[] = $name;
				}
			}
			if ( count( $groups ) > self::MAX_GROUP ) {
				$groups     = array_slice( $groups, 0, self::MAX_GROUP );
				$warnings[] = sprintf( 'Only the first %d groups were kept.', self::MAX_GROUP );
			}
		}

		$thumb = null;
		if ( isset( $input['thumbnail_id'] ) ) {
			$want = is_numeric( $input['thumbnail_id'] ) ? (int) $input['thumbnail_id'] : -1;
			if ( 0 === $want ) {
				$thumb = 0;
			} elseif ( $want > 0 && wp_attachment_is_image( $want ) ) {
				$thumb = $want;
			} else {
				$warnings[] = 'thumbnail_id is not an image in the Media Library and was ignored.';
			}
		}

		$post = array(
			'post_type'   => Items::TYPE,
			'post_title'  => $title,
			'post_status' => $target,
		);
		if ( isset( $input['content'] ) && is_string( $input['content'] ) ) {
			$post['post_content'] = wp_kses_post( $input['content'] );
		}
		if ( isset( $input['menu_order'] ) ) {
			$post['menu_order'] = (int) $input['menu_order'];
		}
		if ( isset( $input['excerpt'] ) && is_string( $input['excerpt'] ) ) {
			$post['post_excerpt'] = substr( sanitize_textarea_field( $input['excerpt'] ), 0, 500 );
		}

		if ( null !== $existing ) {
			update_post_meta( $existing->ID, self::PREV, self::snapshot( $existing ) );
			$post['ID'] = $existing->ID;
			$id         = wp_update_post( wp_slash( $post ), true );
		} else {
			$id = wp_insert_post( wp_slash( $post ), true );
		}
		if ( $id instanceof WP_Error ) {
			return $id;
		}

		$id = (int) $id;
		if ( isset( $input['accent'] ) ) {
			update_post_meta( $id, 'accent', $accent );
		}
		if ( null !== $tags ) {
			update_post_meta( $id, 'tags', $tags );
		}
		if ( null !== $groups ) {
			wp_set_object_terms( $id, $groups, Items::GROUP );
		}
		if ( 0 === $thumb ) {
			delete_post_thumbnail( $id );
		} elseif ( null !== $thumb ) {
			set_post_thumbnail( $id, $thumb );
		}

		return array(
			'id'          => $id,
			'status'      => get_post_status( $id ),
			'thumbnail_id' => (int) get_post_thumbnail_id( $id ),
			'warnings'    => $warnings,
			'can_restore' => is_array( get_post_meta( $id, self::PREV, true ) ),
		);
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function restore_item( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$post  = self::item( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( $post instanceof WP_Error ) {
			return $post;
		}

		$prev = get_post_meta( $post->ID, self::PREV, true );
		if ( ! is_array( $prev ) || array() === $prev ) {
			return new WP_Error( 'wee_builder_no_previous', __( 'There is no earlier version of this item to restore.', 'wee-builder-pro' ), array( 'status' => 409 ) );
		}
		if ( ( 'publish' === $post->post_status || 'publish' === ( $prev['status'] ?? '' ) ) && empty( $input['confirm_live'] ) ) {
			return self::live_error();
		}
		if ( 'publish' === ( $prev['status'] ?? '' ) && ! current_user_can( 'publish_posts' ) ) {
			return self::forbidden();
		}

		$current = self::snapshot( $post );
		$made    = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_title'   => (string) ( $prev['title'] ?? $post->post_title ),
					'post_content' => (string) ( $prev['content'] ?? '' ),
					'post_excerpt' => (string) ( $prev['excerpt'] ?? '' ),
					'menu_order'   => (int) ( $prev['menu_order'] ?? 0 ),
					'post_status'  => (string) ( $prev['status'] ?? 'draft' ),
				)
			),
			true
		);
		if ( $made instanceof WP_Error ) {
			return $made;
		}

		update_post_meta( $post->ID, 'accent', (string) ( $prev['accent'] ?? '' ) );
		update_post_meta( $post->ID, 'tags', (string) ( $prev['tags'] ?? '' ) );
		if ( array_key_exists( 'thumbnail_id', $prev ) ) {
			$pt = (int) $prev['thumbnail_id'];
			if ( $pt > 0 && wp_attachment_is_image( $pt ) ) {
				set_post_thumbnail( $post->ID, $pt );
			} else {
				delete_post_thumbnail( $post->ID );
			}
		}
		wp_set_object_terms( $post->ID, array_map( 'strval', (array) ( $prev['groups'] ?? array() ) ), Items::GROUP );
		update_post_meta( $post->ID, self::PREV, $current );

		return array( 'id' => $post->ID, 'status' => get_post_status( $post->ID ), 'can_restore' => true );
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function summary( WP_Post $post ): array {
		$groups = wp_get_object_terms( $post->ID, Items::GROUP, array( 'fields' => 'slugs' ) );

		return array(
			'id'         => $post->ID,
			'excerpt'    => $post->post_excerpt,
			'thumbnail_id' => (int) get_post_thumbnail_id( $post->ID ),
			'title'      => $post->post_title,
			'status'     => $post->post_status,
			'menu_order' => (int) $post->menu_order,
			'accent'     => (string) get_post_meta( $post->ID, 'accent', true ),
			'tags'       => (string) get_post_meta( $post->ID, 'tags', true ),
			'groups'     => is_array( $groups ) ? array_values( $groups ) : array(),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function snapshot( WP_Post $post ): array {
		$groups = wp_get_object_terms( $post->ID, Items::GROUP, array( 'fields' => 'names' ) );

		return array(
			'title'      => $post->post_title,
			'content'    => $post->post_content,
			'excerpt'    => $post->post_excerpt,
			'thumbnail_id' => (int) get_post_thumbnail_id( $post->ID ),
			'menu_order' => (int) $post->menu_order,
			'status'     => $post->post_status,
			'accent'     => (string) get_post_meta( $post->ID, 'accent', true ),
			'tags'       => (string) get_post_meta( $post->ID, 'tags', true ),
			'groups'     => is_array( $groups ) ? array_values( $groups ) : array(),
		);
	}

	private static function item( int $id ): WP_Post|WP_Error {
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post instanceof WP_Post || Items::TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return new WP_Error( 'wee_builder_item_not_found', __( 'Item not found.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}

		return current_user_can( 'edit_post', $post->ID ) ? $post : self::forbidden();
	}

	private static function forbidden(): WP_Error {
		return new WP_Error( 'wee_builder_forbidden', __( 'You are not allowed to do this with items.', 'wee-builder-pro' ), array( 'status' => 403 ) );
	}

	private static function live_error(): WP_Error {
		return new WP_Error( 'wee_builder_confirm_live', __( 'This item is or will be live on the site. Ask the site owner, then call again with confirm_live: true.', 'wee-builder-pro' ), array( 'status' => 409 ) );
	}
}

<?php
/**
 * Post Meta: author, date, last update, categories and comment count of the
 * post in scope, each one switchable.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class PostMeta extends ThemeElement {

	public function type(): string {
		return 'post-meta';
	}

	public function label(): string {
		return __( 'Post Meta', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'author',
				'label'   => __( 'Show author', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'date',
				'label'   => __( 'Show date', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'modified',
				'label'   => __( 'Show last update', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'categories',
				'label'   => __( 'Show categories', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'comments',
				'label'   => __( 'Show comment count', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'dateFormat',
				'label'   => __( 'Date format', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '',
				'help'    => __( 'PHP date format, for example F j, Y. Empty uses the site setting.', 'wee-builder-pro' ),
			),
			array(
				'key'     => 'separator',
				'label'   => __( 'Separator', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '·',
			),
		);
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post ) {
			return '';
		}

		$format = $this->string( $node, 'dateFormat' );
		$parts  = array();

		if ( true === $this->content( $node, 'author' ) ) {
			$name = get_the_author_meta( 'display_name', (int) $post->post_author );

			if ( '' !== $name ) {
				$parts[] = '<span class="wee-post-meta__author">' . esc_html( $name ) . '</span>';
			}
		}

		if ( true === $this->content( $node, 'date' ) ) {
			$parts[] = '<time class="wee-post-meta__date" datetime="' . esc_attr( (string) get_the_date( 'c', $post ) ) . '">' . esc_html( (string) get_the_date( $format, $post ) ) . '</time>';
		}

		if ( true === $this->content( $node, 'modified' ) ) {
			$parts[] = '<time class="wee-post-meta__modified" datetime="' . esc_attr( (string) get_the_modified_date( 'c', $post ) ) . '">' . esc_html( sprintf( /* translators: %s: date */ __( 'Updated %s', 'wee-builder-pro' ), (string) get_the_modified_date( $format, $post ) ) ) . '</time>';
		}

		if ( true === $this->content( $node, 'categories' ) ) {
			$terms = get_the_terms( $post, 'category' );

			if ( is_array( $terms ) && array() !== $terms ) {
				$parts[] = '<span class="wee-post-meta__categories">' . esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) . '</span>';
			}
		}

		if ( true === $this->content( $node, 'comments' ) ) {
			$parts[] = '<span class="wee-post-meta__comments">' . esc_html( sprintf( /* translators: %s: number of comments */ _n( '%s comment', '%s comments', (int) get_comments_number( $post ), 'wee-builder-pro' ), number_format_i18n( (int) get_comments_number( $post ) ) ) ) . '</span>';
		}

		if ( array() === $parts ) {
			return '';
		}

		$sep = '<span class="wee-post-meta__sep" aria-hidden="true">' . esc_html( $this->string( $node, 'separator' ) ) . '</span>';

		return '<div class="wee-post-meta">' . implode( $sep, $parts ) . '</div>';
	}
}

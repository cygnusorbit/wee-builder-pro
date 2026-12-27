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
		$fields = array(
			array(
				'key'     => 'author',
				'label'   => __( 'Author', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'date',
				'label'   => __( 'Date', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'modified',
				'label'   => __( 'Last update', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'categories',
				'label'   => __( 'Categories', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'comments',
				'label'   => __( 'Comments', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'avatar',
				'label'   => __( 'Avatar', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'avatarSize',
				'label'   => __( 'Avatar size', 'wee-builder-pro' ),
				'type'    => 'number',
				'unit'    => 'px',
				'default' => 60,
			),
			array(
				'key'     => 'readingTime',
				'label'   => __( 'Reading time', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'layout',
				'label'   => __( 'Layout', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'inline'  => __( 'One line', 'wee-builder-pro' ),
					'stacked' => __( 'Stacked', 'wee-builder-pro' ),
				),
				'default' => 'inline',
			),
			array(
				'key'     => 'modifiedLabel',
				'label'   => __( 'Last update label', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => 'Updated %s',
				'help'    => __( '%s is the date.', 'wee-builder-pro' ),
			),
			array(
				'key'     => 'dateLabel',
				'label'   => __( 'Date label', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '%s',
				'help'    => __( '%s is the date.', 'wee-builder-pro' ),
			),
			array(
				'key'     => 'tags',
				'label'   => __( 'Tags', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
			array(
				'key'     => 'dateFormat',
				'label'   => __( 'Date format', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '',
				'help'    => __( 'PHP format, e.g. F j, Y. Empty = site setting.', 'wee-builder-pro' ),
			),
			array(
				'key'     => 'separator',
				'label'   => __( 'Separator', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => '·',
			),
		);

		// wee-patch-1457: panel groups.
		if ( ! method_exists( self::class, 'panel_layout' ) ) {
			return $fields;
		}

		foreach ( $fields as $i => $field ) {
			if ( 'layout' === $field['key'] ) {
				$fields[ $i ]['help'] = __( 'Stacked: avatar on top, last update below.', 'wee-builder-pro' );
			}
		}

		return self::panel_layout(
			$fields,
			array(
				__( 'Meta elements', 'wee-builder-pro' ) => array(
					'author' => array( 2, '' ),
					'date' => array( 2, '' ),
					'modified' => array( 2, '' ),
					'categories' => array( 2, '' ),
					'tags' => array( 2, '' ),
					'comments' => array( 2, '' ),
					'readingTime' => array( 2, '' ),
					'avatar' => array( 2, '' ),
				),
				__( 'Layout', 'wee-builder-pro' ) => array(
					'layout' => array( 1, '' ),
					'separator' => array( 1, '' ),
				),
				__( 'Labels and date', 'wee-builder-pro' ) => array(
					'dateLabel' => array( 2, '' ),
					'modifiedLabel' => array( 2, '' ),
					'dateFormat' => array( 1, '' ),
				),
				__( 'Avatar', 'wee-builder-pro' ) => array(
					'avatarSize' => array( 1, '' ),
				),
			)
		);
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post ) {
			return '';
		}

		$format  = $this->string( $node, 'dateFormat' );
		$parts   = array();
		$stacked = 'stacked' === $this->string( $node, 'layout' );
		$avatar  = '';
		$second  = '';

		if ( true === $this->content( $node, 'avatar' ) ) {
			$size   = $this->content( $node, 'avatarSize' );
			$size   = is_int( $size ) ? max( 16, min( 200, $size ) ) : 60;
			$url    = get_avatar_url( (int) $post->post_author, array( 'size' => $size * 2 ) );
			$avatar = is_string( $url ) && '' !== $url ? '<img class="wee-post-meta__avatar" src="' . esc_url( $url ) . '" width="' . $size . '" height="' . $size . '" alt="" loading="lazy">' : '';
		}

		if ( true === $this->content( $node, 'author' ) ) {
			$name = get_the_author_meta( 'display_name', (int) $post->post_author );

			if ( '' !== $name ) {
				$parts[] = '<span class="wee-post-meta__author">' . esc_html( $name ) . '</span>';
			}
		}

		if ( true === $this->content( $node, 'date' ) ) {
			$parts[] = '<time class="wee-post-meta__date" datetime="' . esc_attr( (string) get_the_date( 'c', $post ) ) . '">' . esc_html( self::modified_text( '' === $this->string( $node, 'dateLabel' ) ? '%s' : $this->string( $node, 'dateLabel' ), (string) get_the_date( $format, $post ) ) ) . '</time>';
		}

		if ( true === $this->content( $node, 'readingTime' ) ) {
			$minutes = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ) / 200 ) );
			$parts[] = '<span class="wee-post-meta__reading">' . esc_html( sprintf( /* translators: %d: minutes */ __( '%d min read', 'wee-builder-pro' ), $minutes ) ) . '</span>';
		}

		if ( true === $this->content( $node, 'modified' ) ) {
			$mod = '<time class="wee-post-meta__modified" datetime="' . esc_attr( (string) get_the_modified_date( 'c', $post ) ) . '">' . esc_html( self::modified_text( $this->string( $node, 'modifiedLabel' ), (string) get_the_modified_date( $format, $post ) ) ) . '</time>';

			if ( $stacked ) {
				$second = '<div class="wee-post-meta__line2">' . $mod . '</div>';
			} else {
				$parts[] = $mod;
			}
		}

		if ( true === $this->content( $node, 'categories' ) ) {
			$terms = get_the_terms( $post, 'category' );

			if ( is_array( $terms ) && array() !== $terms ) {
				$parts[] = '<span class="wee-post-meta__categories">' . esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) . '</span>';
			}
		}

		if ( true === $this->content( $node, 'tags' ) ) {
			$tags = get_the_tags( $post->ID );

			if ( is_array( $tags ) && array() !== $tags ) {
				$links = array();

				foreach ( $tags as $tag ) {
					$links[] = '<a href="' . esc_url( (string) get_tag_link( $tag ) ) . '">' . esc_html( $tag->name ) . '</a>';
				}

				$parts[] = '<span class="wee-post-meta__tags"><strong class="wee-post-meta__tags-label">' . esc_html__( 'Tags:', 'wee-builder-pro' ) . '</strong> ' . implode( ', ', $links ) . '</span>';
			}
		}

		if ( true === $this->content( $node, 'comments' ) ) {
			$parts[] = '<span class="wee-post-meta__comments">' . esc_html( sprintf( /* translators: %s: number of comments */ _n( '%s comment', '%s comments', (int) get_comments_number( $post ), 'wee-builder-pro' ), number_format_i18n( (int) get_comments_number( $post ) ) ) ) . '</span>';
		}

		if ( array() === $parts && '' === $second && '' === $avatar ) {
			return '';
		}

		$sep = '<span class="wee-post-meta__sep" aria-hidden="true">' . esc_html( $this->string( $node, 'separator' ) ) . '</span>';

		if ( $stacked ) {
			return self::base_css() . '<div class="wee-post-meta wee-post-meta--stacked">' . $avatar . ( array() !== $parts ? '<div class="wee-post-meta__row">' . implode( $sep, $parts ) . '</div>' : '' ) . $second . '</div>';
		}

		return self::base_css() . '<div class="wee-post-meta">' . $avatar . implode( $sep, $parts ) . '</div>';
	}

	/**
	 * The last-update text: the label with %s replaced by the date.
	 *
	 * @param string $label Label, for example "Last Updated: %s".
	 * @param string $date  Formatted date.
	 */
	private static function modified_text( string $label, string $date ): string {
		$label = '' === $label ? 'Updated %s' : $label;

		return false === strpos( $label, '%s' ) ? $label . ' ' . $date : str_replace( '%s', $date, $label );
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'avatarSize' );
	}
}

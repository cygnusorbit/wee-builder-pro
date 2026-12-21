<?php
/**
 * Author Box: avatar, name, biography and a link to the author's posts for the post in scope.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class AuthorBox extends ThemeElement {

	public function type(): string {
		return 'author-box';
	}

	public function label(): string {
		return __( 'Author Box', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'avatar', 'label' => __( 'Show avatar', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'bio', 'label' => __( 'Show biography', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'button', 'label' => __( 'Button text', 'wee-builder-pro' ), 'type' => 'text', 'default' => 'View posts from this author', 'help' => __( 'Empty hides the button.', 'wee-builder-pro' ) ),
			array( 'key' => 'accent', 'label' => __( 'Avatar border colour', 'wee-builder-pro' ), 'type' => 'color', 'default' => '' ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post ) {
			return '';
		}

		$author = (int) $post->post_author;
		$name   = (string) get_the_author_meta( 'display_name', $author );
		$bio    = (string) get_the_author_meta( 'description', $author );
		$accent = trim( (string) $this->content( $node, 'accent' ) );
		$style  = '' !== $accent && preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9., %]+\)|var\(--[a-z0-9-]+\))$/i', $accent ) ? ' style="--wee-ab-accent:' . esc_attr( $accent ) . '"' : '';
		$html   = '';

		if ( true === $this->content( $node, 'avatar' ) ) {
			$url   = get_avatar_url( $author, array( 'size' => 320 ) );
			$html .= is_string( $url ) && '' !== $url ? '<img class="wee-author-box__avatar" src="' . esc_url( $url ) . '" width="140" height="160" alt="" loading="lazy">' : '';
		}

		$body = '<h4 class="wee-author-box__name">' . esc_html( $name ) . '</h4>';

		if ( true === $this->content( $node, 'bio' ) && '' !== trim( $bio ) ) {
			$body .= '<p class="wee-author-box__bio">' . esc_html( $bio ) . '</p>';
		}

		$label = $this->string( $node, 'button' );

		if ( '' !== $label ) {
			$body .= '<a class="wee-author-box__btn" href="' . esc_url( get_author_posts_url( $author ) ) . '">' . esc_html( $label ) . '</a>';
		}

		return self::base_css() . '<div class="wee-author-box"' . $style . '>' . $html . '<div class="wee-author-box__body">' . $body . '</div></div>';
	}
}

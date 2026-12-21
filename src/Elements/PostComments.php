<?php
/**
 * Post Comments: the approved comments of the post in scope and the comment form.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class PostComments extends ThemeElement {

	public function type(): string {
		return 'post-comments';
	}

	public function label(): string {
		return __( 'Post Comments', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'list', 'label' => __( 'Show existing comments', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
			array( 'key' => 'title', 'label' => __( 'Form title', 'wee-builder-pro' ), 'type' => 'text', 'default' => 'Leave a comment' ),
			array( 'key' => 'submit', 'label' => __( 'Submit button text', 'wee-builder-pro' ), 'type' => 'text', 'default' => 'Submit Comment' ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post ) {
			return '';
		}

		$title  = $this->string( $node, 'title' );
		$submit = $this->string( $node, 'submit' );
		$html   = '';

		if ( true === $this->content( $node, 'list' ) ) {
			$comments = get_comments( array( 'post_id' => $post->ID, 'status' => 'approve', 'order' => 'ASC' ) );

			if ( array() !== $comments ) {
				$html .= '<h3 class="wee-comments__title">' . esc_html( sprintf( /* translators: %s: number */ _n( '%s comment', '%s comments', count( $comments ), 'wee-builder-pro' ), number_format_i18n( count( $comments ) ) ) ) . '</h3><ol class="wee-comments__list">'
					. wp_list_comments( array( 'echo' => false, 'style' => 'ol', 'avatar_size' => 42 ), $comments ) . '</ol>';
			}
		}

		if ( comments_open( $post ) ) {
			$commenter = wp_get_current_commenter(); // wee-patch-875
			$fields    = array(
				'author' => '<p class="comment-form-author"><label for="author">' . esc_html__( 'Name *', 'wee-builder-pro' ) . '</label><input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" size="30" maxlength="245" autocomplete="name" required></p>',
				'email'  => '<p class="comment-form-email"><label for="email">' . esc_html__( 'Email *', 'wee-builder-pro' ) . '</label><input id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" size="30" maxlength="100" autocomplete="email" required></p>',
				'url'    => '<p class="comment-form-url"><label for="url">' . esc_html__( 'Website', 'wee-builder-pro' ) . '</label><input id="url" name="url" type="url" value="' . esc_attr( $commenter['comment_author_url'] ) . '" size="30" maxlength="200" autocomplete="url"></p>',
			);
			$reorder   = static function ( $all ) {
				if ( is_array( $all ) && isset( $all['comment'] ) ) {
					$comment = $all['comment'];
					unset( $all['comment'] );
					$all['comment'] = $comment;
				}

				return $all;
			};
			add_filter( 'comment_form_fields', $reorder );
			ob_start();
			comment_form(
				array(
					'fields'               => $fields,
					'logged_in_as'         => '',
					'title_reply'          => '' === $title ? __( 'Leave a comment', 'wee-builder-pro' ) : $title,
					'label_submit'         => '' === $submit ? __( 'Submit Comment', 'wee-builder-pro' ) : $submit,
					'comment_notes_before' => '',
					'comment_notes_after'  => '',
					'class_submit'         => 'submit',
					'submit_field'         => '<p class="form-submit">%1$s %2$s</p>',
					'cancel_reply_before'  => ' ',
					'cancel_reply_after'   => '',
				),
				$post->ID
			);
			$html .= (string) ob_get_clean();
			remove_filter( 'comment_form_fields', $reorder );
		}

		return '' === $html ? '' : self::base_css() . '<section class="wee-comments" id="comments">' . $html . '</section>';
	}
}

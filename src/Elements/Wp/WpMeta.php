<?php
/**
 * Meta: register / log in / feed / WordPress.org links.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpMeta extends WpElement {

	public function type(): string {
		return 'wp-meta';
	}

	public function label(): string {
		return __( 'Meta', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			$this->head_fields(),
			array(
				$this->f_toggle( 'showRegister', __( 'Site Admin / Register link', 'wee-builder-pro' ), true ),
				$this->f_toggle( 'showLogin', __( 'Log in / out link', 'wee-builder-pro' ), true ),
				$this->f_toggle( 'showEntriesFeed', __( 'Entries feed', 'wee-builder-pro' ), true ),
				$this->f_toggle( 'showCommentsFeed', __( 'Comments feed', 'wee-builder-pro' ), true ),
				$this->f_toggle( 'showWpOrg', __( 'WordPress.org link', 'wee-builder-pro' ), false ),
			),
			$this->list_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$html = '';

		if ( $this->flag( $node, 'showRegister' ) ) {
			$html .= (string) wp_register( '<li>', '</li>', false );
		}

		if ( $this->flag( $node, 'showLogin' ) ) {
			$html .= '<li>' . wp_loginout( '', false ) . '</li>';
		}

		if ( $this->flag( $node, 'showEntriesFeed' ) ) {
			$html .= '<li><a href="' . esc_url( get_bloginfo( 'rss2_url' ) ) . '">' . esc_html__( 'Entries feed', 'wee-builder-pro' ) . '</a></li>';
		}

		if ( $this->flag( $node, 'showCommentsFeed' ) ) {
			$html .= '<li><a href="' . esc_url( get_bloginfo( 'comments_rss2_url' ) ) . '">' . esc_html__( 'Comments feed', 'wee-builder-pro' ) . '</a></li>';
		}

		if ( $this->flag( $node, 'showWpOrg' ) ) {
			$html .= '<li><a href="https://wordpress.org/">WordPress.org</a></li>';
		}

		return $this->shell( $node, 'meta', $html );
	}
}

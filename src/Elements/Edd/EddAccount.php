<?php
/**
 * EDD Account: purchase history, downloads, profile editor or login/register.
 * History, downloads and profile show to logged-in customers only.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Edd;

use WeeBuilderPro\Elements\Scope;

defined( 'ABSPATH' ) || exit;

final class EddAccount extends EddElement {

	/**
	 * Mode => [ shortcode, needs login ].
	 */
	private const MODES = array(
		'history'  => array( 'purchase_history', true ),
		'downloads' => array( 'download_history', true ),
		'profile'  => array( 'edd_profile_editor', true ),
		'login'    => array( 'edd_login', false ),
		'register' => array( 'edd_register', false ),
	);

	public function type(): string {
		return 'edd-account';
	}

	public function label(): string {
		return __( 'Downloads Account', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'mode',
				'label'   => __( 'Show', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'history'   => __( 'Purchase history', 'wee-builder-pro' ),
					'downloads' => __( 'Download history', 'wee-builder-pro' ),
					'profile'   => __( 'Profile editor', 'wee-builder-pro' ),
					'login'     => __( 'Login form', 'wee-builder-pro' ),
					'register'  => __( 'Registration form', 'wee-builder-pro' ),
				),
				'default' => 'history',
			),
		);
	}

	public function render( array $node, string $children_html ): string {
		if ( Scope::is_preview() ) {
			return self::note( __( 'Downloads Account: the store shows it here on the live page.', 'wee-builder-pro' ) );
		}

		$mode = $this->string( $node, 'mode' );
		$mode = isset( self::MODES[ $mode ] ) ? $mode : 'history';

		[ $tag, $needs_login ] = self::MODES[ $mode ];

		if ( $needs_login && ! is_user_logged_in() ) {
			return '<p class="wee-edd-login-note">' . esc_html__( 'Please log in to see this.', 'wee-builder-pro' ) . '</p>';
		}

		if ( ! $needs_login && is_user_logged_in() ) {
			return '';
		}

		self::enqueue_style();

		return '<div class="wee-edd-account">' . self::shortcode( $tag ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Downloads Account', 'wee-builder-pro' );
	}
}

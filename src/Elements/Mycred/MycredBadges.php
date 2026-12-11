<?php
/**
 * My Badges (myCRED).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Mycred;

defined( 'ABSPATH' ) || exit;

final class MycredBadges extends MycredElement {

	public function type(): string {
		return 'mycred-badges';
	}

	public function label(): string {
		return __( 'My Badges', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array();
	}

	protected function tags(): array {
		return array( 'mycred_my_badges' );
	}
}

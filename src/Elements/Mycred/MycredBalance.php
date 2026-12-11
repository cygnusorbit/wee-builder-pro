<?php
/**
 * My Points Balance (myCRED).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Mycred;

defined( 'ABSPATH' ) || exit;

final class MycredBalance extends MycredElement {

	public function type(): string {
		return 'mycred-balance';
	}

	public function label(): string {
		return __( 'My Points Balance', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array();
	}

	protected function tags(): array {
		return array( 'mycred_my_balance' );
	}
}

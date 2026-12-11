<?php
/**
 * Buy Points (myCRED).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Mycred;

defined( 'ABSPATH' ) || exit;

final class MycredBuyPoints extends MycredElement {

	public function type(): string {
		return 'mycred-buy';
	}

	public function label(): string {
		return __( 'Buy Points', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array();
	}

	protected function tags(): array {
		return array( 'mycred_buy_form', 'mycred_buy' );
	}
}

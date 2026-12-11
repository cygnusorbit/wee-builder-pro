<?php
/**
 * My Rank (myCRED).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Mycred;

defined( 'ABSPATH' ) || exit;

final class MycredRanks extends MycredElement {

	public function type(): string {
		return 'mycred-ranks';
	}

	public function label(): string {
		return __( 'My Rank', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array();
	}

	protected function tags(): array {
		return array( 'mycred_my_rank', 'mycred_my_ranks' );
	}
}

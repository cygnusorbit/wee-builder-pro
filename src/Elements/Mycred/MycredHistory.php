<?php
/**
 * Points History (myCRED).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Mycred;

defined( 'ABSPATH' ) || exit;

final class MycredHistory extends MycredElement {

	public function type(): string {
		return 'mycred-history';
	}

	public function label(): string {
		return __( 'Points History', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array( self::count_field( 10 ) );
	}

	protected function tags(): array {
		return array( 'mycred_history' );
	}

	protected function atts( array $node ): array {
		return array( 'user_id' => 'current', 'number' => $this->count( $node, 10 ) );
	}
}

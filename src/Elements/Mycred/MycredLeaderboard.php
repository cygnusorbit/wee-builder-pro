<?php
/**
 * Points Leaderboard (myCRED).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Mycred;

defined( 'ABSPATH' ) || exit;

final class MycredLeaderboard extends MycredElement {

	public function type(): string {
		return 'mycred-leaderboard';
	}

	public function label(): string {
		return __( 'Points Leaderboard', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array( self::count_field( 10 ) );
	}

	protected function tags(): array {
		return array( 'mycred_leaderboard' );
	}

	protected function private_data(): bool {
		return false;
	}

	protected function atts( array $node ): array {
		return array( 'number' => $this->count( $node, 10 ) );
	}
}

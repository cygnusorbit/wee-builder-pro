<?php
/**
 * Calendar: the WordPress post calendar.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpCalendar extends WpElement {

	public function type(): string {
		return 'wp-calendar';
	}

	public function label(): string {
		return __( 'Calendar', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			$this->head_fields(),
			array(
				$this->f_toggle( 'initial', __( 'One-letter weekday names', 'wee-builder-pro' ), true ),
				array( 'key' => 'linkColor', 'label' => __( 'Link colour', 'wee-builder-pro' ), 'type' => 'color', 'default' => '' ),
			)
		);
	}

	public function render( array $node, string $children_html ): string {
		$html = get_calendar( $this->flag( $node, 'initial' ), false );

		return $this->shell( $node, 'calendar', is_string( $html ) ? $html : '', false );
	}
}

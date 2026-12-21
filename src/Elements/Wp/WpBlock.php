<?php
/**
 * Block: any registered Gutenberg block (dynamic ones by name + JSON attributes) or pasted block markup.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpBlock extends WpElement {

	public function type(): string {
		return 'wp-block';
	}

	public function label(): string {
		return __( 'WordPress Block', 'wee-builder-pro' );
	}

	/**
	 * Registered server-rendered blocks, name => title.
	 *
	 * @return array<string,string>
	 */
	private function blocks(): array {
		$out = array( '' => __( '— Use the markup below —', 'wee-builder-pro' ) );

		foreach ( \WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
			if ( $type instanceof \WP_Block_Type && $type->is_dynamic() ) {
				$out[ (string) $name ] = '' !== (string) $type->title ? (string) $type->title . ' (' . $name . ')' : (string) $name;
			}
		}

		asort( $out );

		return $out;
	}

	public function schema(): array {
		return array(
			$this->f_select( 'block', __( 'Dynamic block', 'wee-builder-pro' ), $this->blocks(), '' ),
			$this->f_area( 'attrs', __( 'Block attributes (JSON)', 'wee-builder-pro' ), '' ),
			$this->f_area( 'markup', __( 'Block markup (when no block is chosen)', 'wee-builder-pro' ), '' ),
		);
	}

	public function placeholder( array $node ): string {
		return __( 'WordPress Block: choose a block or paste block markup in the settings.', 'wee-builder-pro' );
	}

	public function render( array $node, string $children_html ): string {
		$name = $this->string( $node, 'block' );

		if ( '' !== $name ) {
			if ( ! isset( $this->blocks()[ $name ] ) ) {
				return '';
			}

			$attrs = json_decode( $this->string( $node, 'attrs' ), true );
			$html  = render_block(
				array(
					'blockName'    => $name,
					'attrs'        => is_array( $attrs ) ? $attrs : array(),
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			);

			return '' === trim( $html ) ? '' : '<div class="wee-wp wee-wp--block">' . $html . '</div>';
		}

		$markup = $this->string( $node, 'markup' );

		return '' === trim( $markup ) ? '' : '<div class="wee-wp wee-wp--block">' . wp_kses_post( do_blocks( $markup ) ) . '</div>';
	}
}

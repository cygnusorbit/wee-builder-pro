<?php
/**
 * WooCommerce module: logic that needs no WooCommerce, and live checks that
 * skip when WooCommerce is not installed.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Elements\Registry;
use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;
use WeeBuilderPro\Conditions\Rules;
use WeeBuilderPro\Elements\Woo\CatalogOrdering;
use WeeBuilderPro\Elements\Woo\ProductLoop;
use WeeBuilderPro\Elements\Woo\ResultCount;
use WeeBuilderPro\Elements\Woo\WooElement;
use WeeBuilderPro\Woo\Module;
use WeeBuilderPro\Woo\Tags;

class WooTest extends WP_UnitTestCase {

	private function woo(): bool {
		return Module::active();
	}

	public function test_result_count_sentence(): void {
		$this->assertSame( '', ResultCount::sentence( 0, 12, 1 ) );
		$this->assertSame( 'Showing the single result', ResultCount::sentence( 1, 12, 1 ) );
		$this->assertSame( 'Showing all 4 results', ResultCount::sentence( 4, 12, 1 ) );
		$this->assertSame( 'Showing 13 to 24 of 40 results', ResultCount::sentence( 40, 12, 2 ) );
		$this->assertSame( 'Showing 37 to 40 of 40 results', ResultCount::sentence( 40, 12, 4 ) );
		$this->assertSame( 'Showing all 40 results', ResultCount::sentence( 40, -1, 1 ) );
	}

	public function test_presets_and_orderings_are_stable(): void {
		$this->assertSame( array( 'default', 'minimal', 'bordered', 'card' ), array_keys( WooElement::presets() ) );
		$this->assertContains( 'price-desc', array_keys( ProductLoop::orderings() ) );
	}

	public function test_preset_field_is_a_select(): void {
		$field = WooElement::preset_field();
		$this->assertSame( 'select', $field['type'] );
		$this->assertSame( 'default', $field['default'] );
	}

	public function test_context_has_shop_flags_that_are_false_off_a_shop(): void {
		$ctx = Context::blank();

		foreach ( array( 'woo_archive', 'woo_product', 'woo_shop', 'woo_cart', 'woo_checkout', 'woo_account', 'woo_on_sale' ) as $flag ) {
			$this->assertArrayHasKey( $flag, $ctx );
			$this->assertFalse( $ctx[ $flag ] );
		}
	}

	public function test_shop_rules_match_their_flag_only(): void {
		$ctx = array_merge( Context::blank(), array( 'woo_cart' => true ) );

		$this->assertTrue( Evaluator::rule_matches( array( 'type' => 'woo_cart', 'value' => '' ), $ctx ) );
		$this->assertFalse( Evaluator::rule_matches( array( 'type' => 'woo_checkout', 'value' => '' ), $ctx ) );
		$this->assertFalse( Evaluator::rule_matches( array( 'type' => 'woo_product', 'value' => '' ), Context::blank() ) );
	}

	public function test_shop_rule_types_exist_only_with_woocommerce(): void {
		$has = isset( Rules::types()['woo_product'] );

		$this->assertSame( $this->woo(), $has );
		$this->assertSame( array(), $this->woo() ? array() : Rules::sanitize( array( array( 'mode' => 'include', 'type' => 'woo_product' ) ) ) );
	}

	public function test_tags_left_alone_without_woocommerce(): void {
		if ( $this->woo() ) {
			$this->markTestSkipped( 'WooCommerce is active.' );
		}

		$this->assertSame( array( 'x' => 1 ), Tags::add( array( 'x' => 1 ) ) );
		$this->assertSame( 'text', Tags::add( 'text' ) );
		$this->assertNull( Registry::instance()->get( 'product-price' ) );
	}

	public function test_hpos_declaration_is_hooked_early(): void {
		$this->assertNotFalse( has_action( 'before_woocommerce_init' ) );
		$this->assertStringContainsString( 'custom_order_tables', (string) file_get_contents( WEE_BUILDER_PRO_FILE ) );
	}

	public function test_elements_registered_in_shop_category_when_woo_active(): void {
		if ( ! $this->woo() ) {
			$this->markTestSkipped( 'WooCommerce is not installed.' );
		}

		foreach ( array( 'product-price', 'product-images', 'add-to-cart', 'product-rating', 'product-description', 'product-meta', 'product-stock', 'sale-badge', 'product-loop', 'result-count', 'catalog-ordering', 'mini-cart', 'cart', 'checkout', 'my-account' ) as $type ) {
			$el = Registry::instance()->get( $type );
			$this->assertNotNull( $el, $type );
			$this->assertSame( 'shop', $el->category(), $type );
		}
	}

	public function test_cart_and_checkout_offer_block_toggle_off_by_default(): void {
		foreach ( array( new \WeeBuilderPro\Elements\Woo\CartPage(), new \WeeBuilderPro\Elements\Woo\CheckoutPage() ) as $el ) {
			$field = $el->schema()[0];
			$this->assertSame( 'useBlocks', $field['key'] );
			$this->assertSame( 'toggle', $field['type'] );
			$this->assertFalse( $field['default'] );
		}
	}

	public function test_woo_blocks_unknown_page_is_empty(): void {
		$this->assertSame( '', \WeeBuilderPro\Elements\Woo\WooBlocks::markup( 'nope' ) );
	}

	public function test_catalog_ordering_form_when_woo_active(): void {
		if ( ! $this->woo() ) {
			$this->markTestSkipped( 'WooCommerce is not installed.' );
		}

		$html = Registry::instance()->get( 'catalog-ordering' )->render( array( 'id' => 'n', 'type' => 'catalog-ordering', 'content' => array() ), '' );

		$this->assertStringContainsString( 'name="orderby"', $html );
		$this->assertStringContainsString( 'value="price-desc"', $html );
	}

	public function test_product_loop_query_args_when_woo_active(): void {
		if ( ! $this->woo() ) {
			$this->markTestSkipped( 'WooCommerce is not installed.' );
		}

		$loop = new ProductLoop();
		$args = $loop->query_args( array( 'content' => array( 'orderby' => 'price-desc', 'number' => 99, 'category' => 'gadgets', 'hideOutOfStock' => true ) ) );

		$this->assertSame( 'product', $args['post_type'] );
		$this->assertSame( '_price', $args['meta_key'] );
		$this->assertSame( 'DESC', $args['order'] );
		$this->assertSame( ProductLoop::MAX_POSTS, $args['posts_per_page'] );
		$this->assertContains( 'outofstock', $args['tax_query'][1]['terms'] );
	}
}

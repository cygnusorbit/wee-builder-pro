<?php
/**
 * Off Canvas holds page output only when there is something to open.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Admin\OffCanvasList;
use WeeBuilderPro\OffCanvas\Front;

class OffCanvasBufferTest extends WP_UnitTestCase {

	public function test_no_item_opens_no_buffer(): void {
		$level = ob_get_level();
		Front::start();
		$this->assertSame( $level, ob_get_level() );
	}

	public function test_an_item_opens_a_buffer_that_the_footer_closes(): void {
		self::factory()->post->create( array( 'post_type' => OffCanvasList::CPT, 'post_status' => 'publish' ) );
		$level = ob_get_level();
		Front::start();
		$this->assertSame( $level + 1, ob_get_level() );
		Front::stop();
		$this->assertSame( $level, ob_get_level() );
	}
}

<?php
/**
 * Extended elements: forms, popup, slider, off-canvas, motion assets.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Elements\Registry;
use WeeBuilderPro\Elements\Extended\FormElement;
use WeeBuilderPro\Elements\Extended\OffCanvas;
use WeeBuilderPro\Elements\Extended\Popup;
use WeeBuilderPro\Elements\Extended\Slider;
use WeeBuilderPro\Extended\Forms;
use WeeBuilderPro\Extended\Module;

class ExtendedTest extends WP_UnitTestCase {

	private function def( array $over = array() ): array {
		return array_merge(
			array(
				'fields'  => array(
					array( 'label' => 'Name', 'type' => 'text', 'required' => true, 'options' => array() ),
					array( 'label' => 'Email', 'type' => 'email', 'required' => true, 'options' => array() ),
					array( 'label' => 'Topic', 'type' => 'select', 'required' => false, 'options' => array( 'A', 'B' ) ),
				),
				'to'      => 'owner@example.org',
				'subject' => 'Hi',
				'success' => 'Thanks',
				'button'  => 'Send',
			),
			$over
		);
	}

	private function tk(): string {
		$past = time() - 10;

		return $past . '.' . hash_hmac( 'sha256', (string) $past, wp_salt( 'nonce' ) );
	}

	public function set_up(): void {
		parent::set_up();
		reset_phpmailer_instance();

		// PHPMailer rejects the default sender on a dotless host such as localhost (wp-env).
		add_filter( 'wp_mail_from', static fn(): string => 'wordpress@example.org' );
	}

	public function test_elements_register(): void {
		$registry = new Registry();
		Module::register_elements( $registry );

		foreach ( array( 'form', 'popup', 'slider', 'off-canvas' ) as $type ) {
			$this->assertNotNull( $registry->get( $type ), $type );
		}
	}

	public function test_form_sends_mail_with_valid_submission(): void {
		$r = Forms::process( $this->def(), array( 'tk' => $this->tk(), 'f0' => 'Ann', 'f1' => 'ann@example.org', 'f2' => 'A' ), 'ip1' );

		$this->assertTrue( $r['ok'] );
		$mail = tests_retrieve_phpmailer_instance()->get_sent();
		$this->assertSame( 'owner@example.org', $mail->to[0][0] );
		$this->assertStringContainsString( 'Name: Ann', $mail->body );
	}

	public function test_form_rejects_missing_required_invalid_email_and_bad_option(): void {
		$base = array( 'tk' => $this->tk() );

		$this->assertFalse( Forms::process( $this->def(), $base + array( 'f0' => '', 'f1' => 'a@b.co' ), 'ip2' )['ok'] );
		$this->assertFalse( Forms::process( $this->def(), $base + array( 'f0' => 'A', 'f1' => 'nope' ), 'ip3' )['ok'] );
		$this->assertFalse( Forms::process( $this->def(), $base + array( 'f0' => 'A', 'f1' => 'a@b.co', 'f2' => 'Z' ), 'ip4' )['ok'] );
		$this->assertFalse( tests_retrieve_phpmailer_instance()->get_sent() );
	}

	public function test_honeypot_fakes_success_without_mail(): void {
		$r = Forms::process( $this->def(), array( 'tk' => $this->tk(), 'website_url' => 'http://spam', 'f0' => 'A', 'f1' => 'a@b.co' ), 'ip5' );

		$this->assertTrue( $r['ok'] );
		$this->assertFalse( tests_retrieve_phpmailer_instance()->get_sent() );
	}

	public function test_token_must_be_signed_and_old_enough(): void {
		$this->assertFalse( Forms::token_ok( '' ) );
		$this->assertFalse( Forms::token_ok( time() . '.bad' ) );
		$this->assertFalse( Forms::token_ok( Forms::token() ), 'too fresh' );
		$this->assertTrue( Forms::token_ok( $this->tk() ) );
	}

	public function test_rate_limit_blocks_after_max(): void {
		$post = array( 'tk' => $this->tk(), 'f0' => 'A', 'f1' => 'a@b.co' );

		for ( $i = 0; $i < Forms::MAX_RATE; $i++ ) {
			$this->assertTrue( Forms::process( $this->def(), $post, 'ip-rate' )['ok'] );
		}

		$this->assertFalse( Forms::process( $this->def(), $post, 'ip-rate' )['ok'] );
	}

	public function test_unknown_form_is_refused(): void {
		$this->assertFalse( Forms::process( null, array(), 'x' )['ok'] );
	}

	public function test_form_render_stores_definition_and_never_exposes_recipient(): void {
		$node = array( 'id' => 'n_1', 'type' => 'form', 'content' => array( 'to' => 'secret@example.org', 'fields' => array( array( 'label' => 'Name', 'type' => 'text', 'required' => true, 'options' => '' ) ) ) );
		$html = ( new FormElement() )->render( $node, '' );

		$this->assertStringContainsString( 'data-wee-form', $html );
		$this->assertStringContainsString( 'name="website_url"', $html );
		$this->assertStringNotContainsString( 'secret@example.org', $html );
		preg_match( '/name="form" value="([a-f0-9]+)"/', $html, $m );
		$this->assertSame( 'secret@example.org', get_option( 'wee_pro_form_' . $m[1] )['to'] );
		$this->assertTrue( wp_script_is( 'wee-pro-ext', 'enqueued' ) );
	}

	public function test_popup_escapes_and_clamps(): void {
		$node = array( 'id' => 'n_p', 'type' => 'popup', 'content' => array( 'title' => '<b>x</b>', 'body' => '<p>ok</p><script>1</script>', 'trigger' => 'evil', 'delay' => 9999, 'again' => 'zzz' ) );
		$html = ( new Popup() )->render( $node, '' );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( 'data-trigger="delay"', $html );
		$this->assertStringContainsString( 'data-delay="120"', $html );
		$this->assertStringContainsString( 'data-again="session"', $html );
		$this->assertStringContainsString( 'role="dialog"', $html );
		$this->assertStringContainsString( 'aria-modal="true"', $html );
	}

	public function test_slider_renders_accessible_slides_and_caps_count(): void {
		$slides = array();

		for ( $i = 0; $i < 30; $i++ ) {
			$slides[] = array( 'title' => 'S' . $i, 'image' => array( 'url' => 'https://example.org/a.jpg', 'alt' => 'A' ), 'caption' => 'c' );
		}

		$html = ( new Slider() )->render( array( 'id' => 'n_s', 'type' => 'slider', 'content' => array( 'slides' => $slides, 'autoplay' => true, 'interval' => 3 ) ), '' );

		$this->assertSame( Slider::MAX_SLIDES, substr_count( $html, 'wee-slider__slide"' ) );
		$this->assertStringContainsString( 'data-autoplay="3000"', $html );
		$this->assertStringContainsString( 'aria-roledescription="carousel"', $html );
		$this->assertStringContainsString( 'aria-label="Previous slide"', $html );
	}

	public function test_offcanvas_side_is_whitelisted(): void {
		$html = ( new OffCanvas() )->render( array( 'id' => 'n_o', 'type' => 'off-canvas', 'content' => array( 'side' => 'top', 'label' => 'Open' ) ), '' );

		$this->assertStringContainsString( 'wee-offcanvas--right', $html );
		$this->assertStringContainsString( 'aria-expanded="false"', $html );
	}

	public function test_assets_load_only_when_used(): void {
		wp_deregister_style( 'wee-pro-ext' );
		wp_dequeue_style( 'wee-pro-ext' );
		wp_dequeue_script( 'wee-pro-ext' );

		Module::motion( array( 'advanced' => array( 'cssClass' => 'plain' ) ), false );
		$this->assertFalse( wp_style_is( 'wee-pro-ext', 'enqueued' ) );

		Module::motion( array( 'advanced' => array( 'cssClass' => 'a wee-fx-fade-up' ) ), true );
		$this->assertFalse( wp_style_is( 'wee-pro-ext', 'enqueued' ), 'not in the editor canvas' );

		Module::motion( array( 'advanced' => array( 'cssClass' => 'a wee-fx-fade-up' ) ), false );
		$this->assertTrue( wp_style_is( 'wee-pro-ext', 'enqueued' ) );
	}
}

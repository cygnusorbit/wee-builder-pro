<?php
/**
 * Pro licensing client (server mocked through pre_http_request).
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Licensing\License;
use WeeBuilderPro\Licensing\Updates;
use WeeBuilderPro\Plugin;

class LicenseTest extends WP_UnitTestCase {

	/** @var array<int,array<string,mixed>> Requests the fake server saw. */
	private array $seen = array();

	/** @var array<string,mixed>|int Next answer (array = 200 JSON, int = HTTP status). */
	private $answer = array();

	public function set_up(): void {
		parent::set_up();
		delete_option( License::OPTION );
		$this->seen   = array();
		$this->answer = array( 'success' => true, 'status' => 'active', 'expires' => '2030-01-31' );

		add_filter( 'wee_builder_pro_license_url', array( $this, 'url' ) );
		add_filter( 'pre_http_request', array( $this, 'fake' ), 10, 3 );
	}

	public function tear_down(): void {
		remove_filter( 'wee_builder_pro_license_url', array( $this, 'url' ) );
		remove_filter( 'pre_http_request', array( $this, 'fake' ), 10 );
		parent::tear_down();
	}

	public function url(): string {
		return 'https://license.example.test/api';
	}

	/**
	 * @param mixed               $pre  Short-circuit value.
	 * @param array<string,mixed> $args Request args.
	 * @return mixed
	 */
	public function fake( $pre, $args, $url ) {
		$this->seen[] = array( 'url' => $url, 'body' => json_decode( (string) $args['body'], true ) );

		if ( is_int( $this->answer ) ) {
			return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => $this->answer, 'message' => '' ), 'cookies' => array(), 'filename' => null );
		}

		return array( 'headers' => array(), 'body' => (string) wp_json_encode( $this->answer ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
	}

	public function test_without_a_server_pro_stays_on(): void {
		remove_filter( 'wee_builder_pro_license_url', array( $this, 'url' ) );

		$this->assertFalse( License::enabled() );
		$this->assertTrue( License::allows_pro() );
		$this->assertSame( 'pro', Plugin::tier( 'free' ) );
		$this->assertWPError( License::activate( 'ABCD-1234-EFGH' ) );
	}

	public function test_only_https_or_localhost_servers_count(): void {
		remove_filter( 'wee_builder_pro_license_url', array( $this, 'url' ) );
		add_filter( 'wee_builder_pro_license_url', static fn() => 'http://evil.example/api' );

		$this->assertFalse( License::enabled() );
	}

	public function test_licensed_site_is_free_until_activated(): void {
		$this->assertTrue( License::enabled() );
		$this->assertFalse( License::allows_pro() );
		$this->assertSame( 'free', Plugin::tier( 'pro' ) );
	}

	public function test_activate_stores_the_answer_and_unlocks_pro(): void {
		$result = License::activate( ' ABCD-1234-EFGH ' );

		$this->assertSame( 'active', $result['status'] );
		$this->assertSame( '2030-01-31', License::data()['expires'] );
		$this->assertTrue( License::allows_pro() );
		$this->assertSame( 'pro', Plugin::tier( 'free' ) );
		$this->assertSame( 'activate', $this->seen[0]['body']['action'] );
		$this->assertSame( 'ABCD-1234-EFGH', $this->seen[0]['body']['key'] );
		$this->assertSame( home_url(), $this->seen[0]['body']['site'] );
		$this->assertSame( 'wee-builder-pro', $this->seen[0]['body']['product'] );
	}

	public function test_bad_keys_never_reach_the_server(): void {
		foreach ( array( '', 'short', 'has spaces in it', str_repeat( 'a', 80 ) ) as $key ) {
			$this->assertWPError( License::activate( $key ), $key );
		}

		$this->assertSame( array(), $this->seen );
	}

	public function test_refused_key_does_not_unlock(): void {
		$this->answer = array( 'success' => false, 'status' => 'invalid', 'message' => 'Key not found' );

		$result = License::activate( 'ABCD-1234-EFGH' );

		$this->assertSame( 'invalid', $result['status'] );
		$this->assertSame( 'Key not found', $result['message'] );
		$this->assertFalse( License::allows_pro() );
	}

	public function test_server_errors_are_errors_and_change_nothing(): void {
		License::activate( 'ABCD-1234-EFGH' );

		$this->answer = 500;
		$this->assertWPError( License::check() );
		$this->assertSame( 'active', License::data()['status'], 'a server outage does not cancel a licence' );
		$this->assertTrue( License::allows_pro() );
	}

	public function test_grace_period_ends(): void {
		License::activate( 'ABCD-1234-EFGH' );
		$data            = License::data();
		$data['checked'] = time() - License::GRACE - 60;
		update_option( License::OPTION, $data );

		$this->assertFalse( License::allows_pro(), 'last confirmed too long ago' );

		$this->assertSame( 'active', License::check()['status'] );
		$this->assertTrue( License::allows_pro() );
	}

	public function test_expired_licence_turns_pro_off(): void {
		License::activate( 'ABCD-1234-EFGH' );
		$this->answer = array( 'success' => true, 'status' => 'expired', 'expires' => '2020-01-01' );

		License::check();

		$this->assertSame( 'expired', License::data()['status'] );
		$this->assertFalse( License::allows_pro() );
	}

	public function test_deactivate_forgets_the_key_even_when_the_server_is_down(): void {
		License::activate( 'ABCD-1234-EFGH' );
		$this->answer = 500;

		License::deactivate();

		$this->assertSame( '', License::data()['key'] );
		$this->assertSame( 'deactivate', end( $this->seen )['body']['action'] );
	}

	public function test_update_is_offered_only_with_an_active_licence_and_a_newer_version(): void {
		$transient           = new stdClass();
		$transient->response = array();

		$this->answer = array( 'version' => '9.9.9', 'package' => 'https://license.example.test/pro-9.9.9.zip' );
		$this->assertSame( array(), Updates::inject( clone $transient )->response, 'no licence yet' );

		$this->answer = array( 'success' => true, 'status' => 'active', 'expires' => '2030-01-31' );
		License::activate( 'ABCD-1234-EFGH' );
		$this->answer = array( 'version' => '9.9.9', 'package' => 'https://license.example.test/pro-9.9.9.zip', 'tested' => '7.1' );
		$out          = Updates::inject( clone $transient );

		$this->assertCount( 1, $out->response );
		$this->assertSame( '9.9.9', array_values( $out->response )[0]->new_version );

		$this->answer = array( 'version' => '0.0.1', 'package' => 'https://license.example.test/old.zip' );
		$this->assertSame( array(), Updates::inject( clone $transient )->response, 'not newer' );

		$this->answer = array( 'version' => '9.9.9', 'package' => 'http://license.example.test/plain.zip' );
		$this->assertSame( array(), Updates::inject( clone $transient )->response, 'package must be https' );
	}
}

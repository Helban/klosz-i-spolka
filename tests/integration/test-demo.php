<?php
/**
 * What differs on the public demo.
 *
 * @package Klosz
 */

/**
 * The must-use plugins of the demo.
 */
class Test_Demo extends WP_UnitTestCase {

	/**
	 * Recipients, and whether the mail leaves.
	 *
	 * @return array<string, array{0: string|array<string>, 1: bool}>
	 */
	public static function recipients(): array {
		return array(
			'made-up company'         => array( 'pracownia@kloszispolka.example', false ),
			'made-up, with a name'    => array( 'Pracownia <pracownia@kloszispolka.example>', false ),
			'real person'             => array( 'owner@example.com', true ),
			'made-up and real person' => array( array( 'pracownia@kloszispolka.example', 'owner@example.com' ), true ),
		);
	}

	/**
	 * Checks one set of recipients.
	 *
	 * @dataProvider recipients
	 *
	 * @param string|array<string> $to        Recipients.
	 * @param bool                 $is_mailed Whether the mail leaves.
	 */
	public function test_mail_to_made_up_addresses_never_leaves( string|array $to, bool $is_mailed ): void {
		reset_phpmailer_instance();
		add_filter( 'wp_mail_from', static fn (): string => 'site@example.com' );

		$this->assertTrue( wp_mail( $to, 'Subject', 'Text' ) );
		$this->assertSame( $is_mailed, (bool) tests_retrieve_phpmailer_instance()->get_sent() );
	}

	public function test_pages_load_nothing_from_other_servers(): void {
		$headers = apply_filters( 'wp_headers', array( 'X-Other' => '1' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		$this->assertStringStartsWith( "default-src 'self'; ", $headers['Content-Security-Policy'] );
		$this->assertSame( '1', $headers['X-Other'] );
	}
}

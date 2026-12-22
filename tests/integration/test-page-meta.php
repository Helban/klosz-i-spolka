<?php
/**
 * What search engines and messengers read.
 *
 * @package Klosz
 */

use Klosz\Lamps;

/**
 * Tags in the page head.
 */
class Test_Page_Meta extends Catalogue_Test_Case {

	/**
	 * The page head at an address.
	 *
	 * @param string $address Full address.
	 */
	private function head_at( string $address ): string {
		$this->go_to( $address );

		return get_echo( 'wp_head' );
	}

	public function test_filtered_catalogue_points_to_the_catalogue_itself(): void {
		$this->create_lamp( 'Dome', array( Lamps::POWER => 9 ) );
		$head = $this->head_at( home_url( '/lampy/?moc=do-10' ) );

		$this->assertStringContainsString( '<link rel="canonical" href="' . home_url( '/lampy/' ) . '">', $head );
	}

	public function test_lamp_is_described_as_a_product_with_its_price(): void {
		$lamp_id = $this->create_lamp( 'Dome', array( Lamps::PRICE => 1290 ) );
		wp_update_post(
			array(
				'ID'           => $lamp_id,
				'post_excerpt' => 'A wide "shade" over the table.',
			)
		);
		$head = $this->head_at( get_permalink( $lamp_id ) );
		preg_match( '~<script type="application/ld\+json">(.*?)</script>~s', $head, $script );
		$product = json_decode( $script[1], true );

		$this->assertSame( 'Dome', $product['name'] );
		$this->assertSame( 1290, $product['offers']['lowPrice'] );
		$this->assertStringContainsString( 'content="A wide &quot;shade&quot; over the table."', $head );
		$this->assertSame( 1, substr_count( $head, 'rel="canonical"' ) );
	}

	public function test_page_is_described_by_its_first_paragraph(): void {
		$page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_excerpt' => '',
				'post_content' => '<h2>Workshop</h2><p>We spin <b>shades</b>.</p><p>And ship them.</p>',
			)
		);

		$this->assertStringContainsString( '<meta name="description" content="We spin shades.">', $this->head_at( get_permalink( $page_id ) ) );
	}

	public function test_lamp_without_a_price_makes_no_offer(): void {
		$head = $this->head_at( get_permalink( $this->create_lamp( 'Dome' ) ) );

		$this->assertStringContainsString( '"@type":"Product"', $head );
		$this->assertStringNotContainsString( 'offers', $head );
	}

	public function test_account_names_stay_private(): void {
		$author_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		self::factory()->post->create( array( 'post_author' => $author_id ) );
		$this->go_to( home_url( '/?author=' . $author_id ) );
		do_action( 'template_redirect' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		$this->assertTrue( is_404() );
		$this->assertFalse( apply_filters( 'wp_sitemaps_add_provider', new WP_Sitemaps_Users(), 'users' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}

	public function test_password_protected_lamp_tells_nothing(): void {
		$lamp_id = $this->create_lamp( 'Prototype', array( Lamps::PRICE => 4321 ) );
		wp_update_post(
			array(
				'ID'            => $lamp_id,
				'post_excerpt'  => '',
				'post_content'  => '<p>Wholesale price inside.</p>',
				'post_password' => 'secret',
			)
		);
		$head = $this->head_at( get_permalink( $lamp_id ) );
		$GLOBALS['wp_query']->the_post();
		$body = do_blocks( '<!-- wp:klosz/lamp-details /--><!-- wp:klosz/lamp-details {"display":"price"} /-->' );

		$this->assertStringNotContainsString( 'Wholesale', $head );
		$this->assertStringNotContainsString( '4321', $head );
		$this->assertSame( '', trim( $body ) );
	}

	public function test_visitor_cannot_list_accounts_but_the_editor_can(): void {
		$this->assertArrayNotHasKey( '/wp/v2/users', apply_filters( 'rest_endpoints', array( '/wp/v2/users' => array() ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertArrayHasKey( '/wp/v2/users', apply_filters( 'rest_endpoints', array( '/wp/v2/users' => array() ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}
}

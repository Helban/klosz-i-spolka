<?php
/**
 * What search engines and messengers read.
 *
 * @package Klosz
 */

use Klosz\Lamps;
use Klosz\Projects;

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

	public function test_previews_and_feeds_are_signed_by_the_company(): void {
		$author_id = self::factory()->user->create( array( 'display_name' => 'owner-login' ) );
		$lamp_id   = $this->create_lamp( 'Dome' );
		wp_update_post(
			array(
				'ID'          => $lamp_id,
				'post_author' => $author_id,
			)
		);
		$preview = get_oembed_response_data( $lamp_id, 600 );

		$this->assertSame( get_bloginfo( 'name' ), $preview['author_name'] );
		$this->assertSame( home_url( '/' ), $preview['author_url'] );

		$this->go_to( home_url( '/?feed=rss2&post_type=' . Lamps::POST_TYPE ) );
		$GLOBALS['wp_query']->the_post();
		$this->assertSame( get_bloginfo( 'name' ), get_the_author() );

		$this->go_to( home_url( '/?feed=rss2&author=' . $author_id ) );
		do_action( 'template_redirect' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$this->assertFalse( is_feed() );
		$this->assertFalse( have_posts() );
	}

	public function test_page_is_described_by_its_excerpt_when_the_owner_wrote_one(): void {
		$page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_excerpt' => 'Write to the workshop.',
				'post_content' => '<p>Thank you.</p>',
			)
		);

		$this->assertTrue( post_type_supports( 'page', 'excerpt' ) );
		$this->assertStringContainsString( '<meta name="description" content="Write to the workshop.">', $this->head_at( get_permalink( $page_id ) ) );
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

	public function test_fields_of_a_protected_lamp_are_not_in_the_public_api(): void {
		$lamp_id = $this->create_lamp( 'Prototype', array( Lamps::PRICE => 4321 ) );
		$request = new WP_REST_Request( 'GET', '/wp/v2/' . Lamps::POST_TYPE . '/' . $lamp_id );
		$this->assertSame( 4321, rest_do_request( $request )->get_data()['meta'][ Lamps::PRICE ] );

		wp_update_post(
			array(
				'ID'            => $lamp_id,
				'post_password' => 'secret',
			)
		);
		$this->assertArrayNotHasKey( 'meta', rest_do_request( $request )->get_data() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 4321, rest_do_request( $request )->get_data()['meta'][ Lamps::PRICE ] );
	}

	public function test_protected_project_hides_its_place_lamps_and_photos(): void {
		$photo_id   = self::factory()->attachment->create_object( 'a.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );
		$project_id = self::factory()->post->create(
			array(
				'post_type'     => Projects::POST_TYPE,
				'post_password' => 'secret',
				'post_content'  => '<!-- wp:image {"id":' . $photo_id . '} --><figure></figure><!-- /wp:image -->',
				'meta_input'    => array( Projects::PLACE => 'Hidden Town' ),
			)
		);
		add_post_meta( $project_id, Projects::LAMP, $this->create_lamp( 'Dome' ) );
		$this->go_to( get_permalink( $project_id ) );
		$GLOBALS['wp_query']->the_post();

		$this->assertSame( '', trim( do_blocks( '<!-- wp:klosz/project-place /--><!-- wp:klosz/project-lamps /-->' ) ) );
		$this->assertSame( 0, get_post_thumbnail_id( $project_id ) );
	}

	public function test_visitor_cannot_list_accounts_but_the_editor_can(): void {
		$this->assertArrayNotHasKey( '/wp/v2/users', apply_filters( 'rest_endpoints', array( '/wp/v2/users' => array() ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertArrayHasKey( '/wp/v2/users', apply_filters( 'rest_endpoints', array( '/wp/v2/users' => array() ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}
}

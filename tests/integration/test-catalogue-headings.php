<?php
/**
 * What the catalogue says above the list.
 *
 * @package Klosz
 */

use Klosz\Lamps;

/**
 * Heading, title and number of lamps for a given address.
 */
class Test_Catalogue_Headings extends Catalogue_Test_Case {

	public function set_up(): void {
		parent::set_up();
		wp_insert_term(
			'Pendant',
			Lamps::KIND,
			array(
				'slug'        => 'wiszace',
				'description' => 'Pendant lamps',
			)
		);
		$this->create_lamp( 'Dome', array(), array(), 'wiszace' );
		$this->create_lamp( 'Globe', array( Lamps::POWER => 9 ), array(), 'wiszace' );
		$this->create_lamp( 'Sconce', array(), array(), 'kinkiety' );
	}

	/**
	 * Addresses with the heading and the number of lamps they show.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public static function addresses(): array {
		return array(
			'no filters'                 => array( '/lampy/', '>Lamps</h1>', '3 lamps' ),
			'kind chosen in the filters' => array( '/lampy/?rodzaj=wiszace', '>Pendant lamps</h1>', '2 lamps' ),
			'kind without a description' => array( '/lampy/?rodzaj=kinkiety', '>kinkiety</h1>', '1 lamp<' ),
			'nothing found'              => array( '/lampy/?moc=ponad-20', '>Lamps</h1>', '></p>' ),
		);
	}

	/**
	 * Checks one address.
	 *
	 * @dataProvider addresses
	 *
	 * @param string $address Path with a query string.
	 * @param string $heading Expected end of the heading.
	 * @param string $count   Expected number of lamps.
	 */
	public function test_heading_and_count_follow_the_filters( string $address, string $heading, string $count ): void {
		$this->go_to( home_url( $address ) );

		$title = do_blocks( '<!-- wp:query-title {"type":"archive","showPrefix":false} /-->' );
		$total = do_blocks( '<!-- wp:query {"query":{"inherit":true}} --><div class="wp-block-query"><!-- wp:query-total /--></div><!-- /wp:query -->' );

		$this->assertStringContainsString( $heading, $title );
		$this->assertStringContainsString( 'data-wp-router-region="klosz/heading"', $title );
		$this->assertStringContainsString( $count, $total );
	}

	public function test_page_of_a_kind_has_the_full_name_in_its_title(): void {
		$this->go_to( get_term_link( 'wiszace', Lamps::KIND ) );

		$this->assertStringStartsWith( 'Pendant lamps', wp_get_document_title() );
	}

	public function test_heading_keeps_signs_that_mean_something_in_patterns(): void {
		wp_insert_term(
			'Cheap',
			Lamps::KIND,
			array(
				'slug'        => 'tanie',
				'description' => 'Up to $100 or \\\\1',
			)
		);
		$this->go_to( home_url( '/lampy/?rodzaj=tanie' ) );

		$this->assertStringContainsString( '>Up to $100 or \\1</h1>', do_blocks( '<!-- wp:query-title {"type":"archive","showPrefix":false} /-->' ) );
	}
}

<?php
/**
 * Corrections the theme makes to texts, menu and the room.
 *
 * @package Klosz
 */

/**
 * The theme's own functions.
 */
class Test_Theme extends Catalogue_Test_Case {

	private const MENU = '<!-- wp:navigation --><!-- wp:navigation-link {"label":"Lampy","url":"/lampy/","kind":"custom"} /--><!-- wp:navigation-link {"label":"Kontakt","url":"/kontakt/","kind":"custom"} /--><!-- /wp:navigation -->';

	/**
	 * Texts before and after; "~" stands for a no-break space, "|" for a word joiner.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function texts(): array {
		return array(
			'one-letter words'       => array( '<p>Fotel i lampa w domu</p>', '<p>Fotel i~lampa w~domu</p>' ),
			'two in a row'           => array( '<p>Lampa i w domu, i w pracy</p>', '<p>Lampa i~w~domu, i~w~pracy</p>' ),
			'number with a unit'     => array( '<p>Waży 6 kg, ma 70 cm</p>', '<p>Waży 6~kg, ma 70~cm</p>' ),
			'range and postcode'     => array( '<p>9–16, 90-000 Łódź</p>', '<p>9|–|16, 90|-|000 Łódź</p>' ),
			'English units'          => array( '<p>3 weeks, 9 am, from PLN 1,290</p>', '<p>3~weeks, 9~am, from PLN~1,290</p>' ),
			'thousands'              => array( '<p>od 1 290 zł</p>', '<p>od 1~290~zł</p>' ),
			'attributes stay as are' => array( '<a href="?a b" title="5 cm i w">x</a>', '<a href="?a b" title="5 cm i w">x</a>' ),
		);
	}

	/**
	 * Checks one text.
	 *
	 * @dataProvider texts
	 *
	 * @param string $before Block markup.
	 * @param string $after  Expected markup.
	 */
	public function test_words_that_belong_together_stay_in_one_line( string $before, string $after ): void {
		$this->assertSame( str_replace( array( '~', '|' ), array( "\u{00A0}", "\u{2060}" ), $after ), klosz_tie_words( $before ) );
	}

	public function test_menu_marks_the_section_also_on_the_page_of_one_lamp(): void {
		$lamp_id = $this->create_lamp( 'Dome' );
		$this->go_to( get_permalink( $lamp_id ) );
		$menu = do_blocks( self::MENU );

		$this->assertSame( 1, substr_count( $menu, 'aria-current="true"' ) );
		$this->assertMatchesRegularExpression( '~<a[^>]*aria-current="true"[^>]*href="/lampy/"|<a[^>]*href="/lampy/"[^>]*aria-current="true"~', $menu );
	}

	public function test_room_names_a_lamp_the_way_the_owner_does(): void {
		$lamp_id = $this->create_lamp( 'Kopuła 60' );
		wp_update_post(
			array(
				'ID'         => $lamp_id,
				'post_name'  => 'kopula-60',
				'post_title' => 'Dzwon 60',
			)
		);
		$lamps = klosz_room_lamps();

		$this->assertSame( 'Dzwon 60', $lamps['kopula']['name'] );
		$this->assertSame( get_permalink( $lamp_id ), $lamps['kopula']['url'] );
		$this->assertSame( '', $lamps['zuraw']['url'] );
	}

	public function test_menu_marks_the_catalogue_on_the_page_of_a_kind(): void {
		$this->create_lamp( 'Dome', array(), array(), 'wiszace' );
		$this->go_to( get_term_link( 'wiszace', Klosz\Lamps::KIND ) );

		$this->assertStringContainsString( 'aria-current="true"', do_blocks( self::MENU ) );
	}

	public function test_links_follow_the_site_into_a_subdirectory(): void {
		$this->create_lamp( 'Dome' );
		$home                   = static fn (): string => 'http://example.org/sklep';
		add_filter( 'pre_option_home', $home );
		$_SERVER['REQUEST_URI'] = '/sklep/lampy/';
		$menu                   = do_blocks( self::MENU . '<!-- wp:navigation --><!-- wp:navigation-link {"label":"Start","url":"http://example.org/sklep/","kind":"custom"} /--><!-- /wp:navigation -->' );
		$button                 = do_blocks( '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link" href="/kontakt/">x</a></div><!-- /wp:button -->' );
		remove_filter( 'pre_option_home', $home );

		$this->assertStringContainsString( 'href="/sklep/lampy/"', $menu );
		$this->assertSame( 1, substr_count( $menu, 'aria-current' ) );
		$this->assertStringContainsString( 'href="/sklep/kontakt/"', $button );
	}

	public function test_text_in_a_broken_encoding_stays_on_the_page(): void {
		$this->assertStringContainsString( 'Lampa', klosz_tie_words( "<p>Lampa i \xB3 w domu</p>" ) );
	}
}

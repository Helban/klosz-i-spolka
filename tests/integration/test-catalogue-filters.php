<?php
/**
 * What a visitor sees in the catalogue for a given address.
 *
 * @package Klosz
 */

use Klosz\Catalogue;
use Klosz\Lamp_Filters;
use Klosz\Lamps;
use Klosz\Offered_Choices;

/**
 * Filters read from the address.
 */
class Test_Catalogue_Filters extends Catalogue_Test_Case {

	public function set_up(): void {
		parent::set_up();
		$this->create_lamp( 'Dome', array( Lamps::POWER => 20, Lamps::DIAMETER => 60 ), array( 2700, 3000 ), 'wiszace' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One lamp per line reads as a table.
		$this->create_lamp( 'Globe', array( Lamps::POWER => 10, Lamps::DIAMETER => 20 ), array( 2700 ), 'wiszace' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- As above.
		$this->create_lamp( 'Sconce', array( Lamps::POWER => 10.1, Lamps::DIAMETER => 20.5 ), array( 4000 ), 'kinkiety' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- As above.
		$this->create_lamp( 'Unmeasured' );
	}

	public function test_everything_is_shown_without_filters(): void {
		$this->assertSame( array( 'Dome', 'Globe', 'Sconce', 'Unmeasured' ), $this->lamps_at() );
	}

	/**
	 * Addresses and the lamps they show.
	 *
	 * @return array<string, array{0: string, 1: array<string>}>
	 */
	public static function addresses(): array {
		return array(
			'kind'                                    => array( 'rodzaj=wiszace', array( 'Dome', 'Globe' ) ),
			'ten watts belongs to the lowest range'   => array( 'moc=do-10', array( 'Globe' ) ),
			'above ten watts starts the middle range' => array( 'moc=10-20', array( 'Dome', 'Sconce' ) ),
			'no lamp is that strong'                  => array( 'moc=ponad-20', array() ),
			'a lamp made in two colours matches each' => array( 'barwa=3000', array( 'Dome' ) ),
			'colour shared by two lamps'              => array( 'barwa=2700', array( 'Dome', 'Globe' ) ),
			'twenty centimetres is still small'       => array( 'srednica=do-20', array( 'Globe' ) ),
			'twenty-one centimetres is medium'        => array( 'srednica=20-40', array( 'Sconce' ) ),
			'filters add up'                          => array( 'rodzaj=wiszace&barwa=2700&srednica=ponad-40', array( 'Dome' ) ),
			'filters that exclude each other'         => array( 'rodzaj=kinkiety&barwa=2700', array() ),
		);
	}

	/**
	 * Checks one address.
	 *
	 * @dataProvider addresses
	 *
	 * @param string        $query    Query string.
	 * @param array<string> $expected Names of the lamps.
	 */
	public function test_address_narrows_the_catalogue( string $query, array $expected ): void {
		$this->assertSame( $expected, $this->lamps_at( $query ) );
	}

	/**
	 * Values the form never sends.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function foreign_values(): array {
		return array(
			'unknown kind'      => array( 'rodzaj=zabawki' ),
			'unknown range'     => array( 'moc=5-7' ),
			'unknown colour'    => array( 'barwa=9999' ),
			'array for a value' => array( 'srednica[]=do-20' ),
			'injected quote'    => array( "barwa=2700'%20OR%201=1" ),
		);
	}

	/**
	 * Checks one address no form would produce.
	 *
	 * @dataProvider foreign_values
	 *
	 * @param string $query Query string.
	 */
	public function test_value_the_form_does_not_offer_is_ignored( string $query ): void {
		$this->assertCount( 4, $this->lamps_at( $query ) );
		$this->assertFalse( Catalogue::current_filters()->are_active() );
	}

	public function test_page_of_a_kind_lists_its_lamps_and_may_be_indexed(): void {
		$this->go_to( get_term_link( 'wiszace', Lamps::KIND ) );

		$this->assertSame( array( 'Dome', 'Globe' ), wp_list_pluck( $GLOBALS['wp_query']->posts, 'post_title' ) );
		$this->assertSame( 'wiszace', Catalogue::current_filters()->kind );
		$this->assertArrayNotHasKey( 'noindex', apply_filters( 'wp_robots', array() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}

	public function test_owner_orders_lamps_by_hand(): void {
		wp_update_post(
			array(
				'ID'         => get_page_by_path( 'dome', OBJECT, Lamps::POST_TYPE )->ID,
				'menu_order' => 5,
			)
		);

		$this->assertSame( array( 'Globe', 'Sconce', 'Unmeasured', 'Dome' ), $this->lamps_at() );
	}

	public function test_only_filtered_addresses_are_hidden_from_search_engines(): void {
		$this->lamps_at();
		$this->assertArrayNotHasKey( 'noindex', apply_filters( 'wp_robots', array() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		$this->lamps_at( 'moc=do-10' );
		$this->assertTrue( apply_filters( 'wp_robots', array() )['noindex'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}

	public function test_other_queries_ignore_the_filters(): void {
		$this->lamps_at( 'moc=do-10' );

		$this->assertCount( 4, get_posts( array( 'post_type' => Lamps::POST_TYPE, 'suppress_filters' => false ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short query.
	}

	/**
	 * The form decides about its options without asking the database for each; it has to reach the
	 * same verdict as the list itself.
	 */
	public function test_form_and_list_agree_about_every_pair_of_choices(): void {
		$kind = get_term_by( 'slug', 'wiszace', Lamps::KIND );
		wp_insert_term( 'rzedowe', Lamps::KIND, array( 'parent' => $kind->term_id ) );
		$this->create_lamp( 'Row', array( Lamps::POWER => 30 ), array( 4000 ), 'rzedowe' );
		$choices   = array(
			Lamp_Filters::KIND     => array( 'wiszace', 'kinkiety', 'rzedowe' ),
			Lamp_Filters::POWER    => array_keys( Lamp_Filters::power_labels() ),
			Lamp_Filters::COLOUR   => array_map( 'strval', Lamps::COLOURS ),
			Lamp_Filters::DIAMETER => array_keys( Lamp_Filters::diameter_labels() ),
		);
		$dead_ends = 0;

		foreach ( $choices as $first_name => $first_choices ) {
			foreach ( $first_choices as $first ) {
				foreach ( array_diff_key( $choices, array( $first_name => true ) ) as $second_name => $second_choices ) {
					foreach ( $second_choices as $second ) {
						$offered     = new Offered_Choices( Lamp_Filters::from_parameters( array( $first_name => $first ) ) );
						$is_dead_end = $offered->is_dead_end( $second_name, $second );
						$query       = "{$first_name}={$first}&{$second_name}={$second}";

						$this->assertSame( array() === $this->lamps_at( $query ), $is_dead_end, $query );
						$dead_ends += (int) $is_dead_end;
					}
				}
			}
		}

		$this->assertGreaterThan( 10, $dead_ends );
	}
}

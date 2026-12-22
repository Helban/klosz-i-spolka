<?php
/**
 * What the owner types in the editor's panel, saved the way the editor saves it.
 *
 * @package Klosz
 */

use Klosz\Lamp_Data;
use Klosz\Lamps;

/**
 * Lamp fields through the REST API.
 */
class Test_Owner_Fields extends Catalogue_Test_Case {

	/**
	 * Sends fields to a lamp as a user with the given role.
	 *
	 * @param int                  $lamp_id Lamp.
	 * @param array<string, mixed> $fields  Values by meta key.
	 * @param string               $role    Role of the user.
	 */
	private function save_fields( int $lamp_id, array $fields, string $role = 'editor' ): WP_REST_Response {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		$request = new WP_REST_Request( 'POST', '/wp/v2/' . Lamps::POST_TYPE . '/' . $lamp_id );
		$request->set_param( 'meta', $fields );

		return rest_do_request( $request );
	}

	public function test_saved_numbers_come_back_as_text_with_units(): void {
		$lamp_id  = $this->create_lamp( 'Dome' );
		$response = $this->save_fields(
			$lamp_id,
			array(
				Lamps::POWER    => 7.5,
				Lamps::DIAMETER => 60,
				Lamps::HEIGHT   => 29,
				Lamps::PRICE    => 1290,
				Lamps::MATERIAL => 'Steel, <b>brass</b>',
				Lamps::COLOUR   => array( 3000, 2700 ),
			)
		);
		$lamp     = new Lamp_Data( $lamp_id );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( '7.5 W', '60 cm across' ), $lamp->summary() );
		$this->assertSame( array( '7.5 W', '2700, 3000 K', '60 cm', '29 cm', 'Steel, brass' ), array_values( $lamp->details() ) );
		$this->assertSame( 'from PLN 1,290', $lamp->price() );
	}

	public function test_polish_price_has_a_space_between_thousands_because_a_comma_starts_decimals(): void {
		$lamp_id = $this->create_lamp( 'Dome', array( Lamps::PRICE => 1290 ) );
		add_filter( 'locale', static fn (): string => 'pl_PL' );

		$this->assertStringContainsString( "1\u{00A0}290", ( new Lamp_Data( $lamp_id ) )->price() );
	}

	/**
	 * Polylang deletes from the other version each field it is told to copy and does not find.
	 */
	public function test_version_added_by_hand_does_not_erase_the_numbers_of_the_other_one(): void {
		$bare = $this->create_lamp( 'Dome' );
		$full = $this->create_lamp( 'Kopuła', array( Lamps::POWER => 18, Lamps::MATERIAL => 'Stal' ), array( 2700 ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Reads as one lamp.
		$keys = array( Lamps::POWER, Lamps::MATERIAL, Lamps::COLOUR, 'other_plugin' );

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Polylang's hook.
		$this->assertSame( array( 'other_plugin' ), apply_filters( 'pll_copy_post_metas', $keys, true, $bare ) );
		$this->assertSame( array( 'other_plugin', Lamps::POWER, Lamps::COLOUR ), apply_filters( 'pll_copy_post_metas', $keys, true, $full ) );
		$this->assertSame( $keys, apply_filters( 'pll_copy_post_metas', $keys, false, $full ), 'A new version starts with everything.' );
		// phpcs:enable
	}

	public function test_empty_fields_are_left_out(): void {
		$lamp = new Lamp_Data( $this->create_lamp( 'Unmeasured' ) );

		$this->assertSame( array(), $lamp->summary() );
		$this->assertSame( array(), $lamp->details() );
		$this->assertSame( '', $lamp->price() );
	}

	public function test_colour_outside_the_offer_is_refused(): void {
		$this->assertSame( 400, $this->save_fields( $this->create_lamp( 'Dome' ), array( Lamps::COLOUR => array( 6500 ) ) )->get_status() );
	}

	public function test_unticking_a_colour_removes_it(): void {
		$lamp_id = $this->create_lamp( 'Dome', array(), array( 2700, 3000 ) );
		$this->save_fields( $lamp_id, array( Lamps::COLOUR => array( 3000 ) ) );

		$this->assertSame( array( 'Dome' ), $this->lamps_at( 'barwa=3000' ) );
		$this->assertSame( array(), $this->lamps_at( 'barwa=2700' ) );
	}

	public function test_a_field_is_open_only_to_somebody_who_may_edit_the_lamp(): void {
		$lamp_id = $this->create_lamp( 'Dome' );
		$editor  = self::factory()->user->create( array( 'role' => 'editor' ) );
		$reader  = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		foreach ( array( Lamps::POWER, Lamps::MATERIAL, Lamps::COLOUR ) as $field ) {
			$this->assertTrue( user_can( $editor, 'edit_post_meta', $lamp_id, $field ) );
			$this->assertFalse( user_can( $reader, 'edit_post_meta', $lamp_id, $field ) );
		}
	}

	public function test_subscriber_cannot_change_a_lamp(): void {
		$lamp_id = $this->create_lamp( 'Dome', array( Lamps::POWER => 18 ) );

		$this->assertSame( 403, $this->save_fields( $lamp_id, array( Lamps::POWER => 1 ), 'subscriber' )->get_status() );
		$this->assertSame( array( '18 W' ), ( new Lamp_Data( $lamp_id ) )->summary() );
	}
}

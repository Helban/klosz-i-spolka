<?php
/**
 * An enquiry's way from the form to the owner.
 *
 * @package Klosz
 */

use Klosz\Enquiries\Contact_Page;
use Klosz\Enquiries\Form;
use Klosz\Enquiries\Enquiry;
use Klosz\Enquiries\Inbox;
use Klosz\Enquiries\Limiter;
use Klosz\Enquiries\Notification;
use Klosz\Enquiries\Personal_Data;
use Klosz\Enquiries\Settings;
use Klosz\Lamps;

/**
 * Sending, refusing and keeping enquiries.
 */
class Test_Enquiries extends Catalogue_Test_Case {

	private const ANSWERS = array(
		'name'    => 'Anna Nowak',
		'email'   => 'anna@example.com',
		'phone'   => '600 000 000',
		'message' => "The ceiling is <3 m & dark, power >10 W.\nWrite to <jan@example.com>, 50%ab off",
	);

	public function set_up(): void {
		parent::set_up();
		reset_phpmailer_instance();
		// WordPress would send from wordpress@localhost, which is no address.
		add_filter( 'wp_mail_from', static fn (): string => 'site@example.com' );
		update_option( Settings::RECIPIENT, 'workshop@example.com' );
	}

	/**
	 * Forgets the rejected enquiry; on a real site it lasts for one request.
	 */
	public function tear_down(): void {
		$form = new ReflectionClass( Form::class );
		$form->setStaticPropertyValue( 'rejected', null );
		$form->setStaticPropertyValue( 'errors', array() );
		parent::tear_down();
	}

	/**
	 * Sends the form.
	 *
	 * @param array<string, mixed> $changes Fields that differ from a correct enquiry.
	 */
	private function send( array $changes = array() ): bool {
		return ( new Form() )->accept( $changes + self::ANSWERS );
	}

	/**
	 * Kept enquiries.
	 *
	 * @return array<WP_Post>
	 */
	private function kept(): array {
		return Inbox::sent_from( self::ANSWERS['email'] );
	}

	public function test_enquiry_is_kept_as_typed_and_mailed_to_the_owner(): void {
		$lamp_id = $this->create_lamp( 'Dome' );

		$this->assertTrue( $this->send( array( 'lamp' => (string) $lamp_id ) ) );

		$enquiry = Inbox::read( $this->kept()[0] );
		$mail    = tests_retrieve_phpmailer_instance()->get_sent();

		$this->assertSame( self::ANSWERS['message'], $enquiry->message );
		$this->assertSame( $lamp_id, $enquiry->lamp_id );
		$this->assertSame( 'workshop@example.com', $mail->to[0][0] );
		$this->assertSame( 'Enquiry about Dome: Anna Nowak', $mail->subject );
		$this->assertStringContainsString( 'Reply-To: Anna Nowak <anna@example.com>', $mail->header );
		$this->assertStringContainsString( 'The ceiling is <3 m & dark, power >10 W.', $mail->body );
		$this->assertSame( 1, Inbox::count_waiting() );
	}

	/**
	 * Mistakes and the fields they are in.
	 *
	 * @return array<string, array{0: array<string, mixed>, 1: array<string>}>
	 */
	public static function mistakes(): array {
		return array(
			'nothing typed'      => array(
				array(
					'name'    => ' ',
					'email'   => '',
					'message' => "\n",
				),
				array( 'message', 'name', 'email' ),
			),
			'unfinished address' => array( array( 'email' => 'anna@' ), array( 'email' ) ),
			'array for a text'   => array( array( 'message' => array( 'x' ) ), array( 'message' ) ),
			'too long'           => array( array( 'message' => str_repeat( 'ż', 5001 ) ), array( 'message' ) ),
		);
	}

	/**
	 * Checks one mistake.
	 *
	 * @dataProvider mistakes
	 *
	 * @param array<string, mixed> $changes Mistaken fields.
	 * @param array<string>        $fields  Fields with a message.
	 */
	public function test_mistake_is_pointed_out_and_nothing_is_kept( array $changes, array $fields ): void {
		$this->assertFalse( $this->send( $changes ) );

		$this->assertSame( $fields, array_keys( Form::errors() ) );
		$this->assertSame( 0, Inbox::count_waiting() );
		$this->assertFalse( tests_retrieve_phpmailer_instance()->get_sent() );
	}

	public function test_what_the_visitor_typed_stays_in_the_form_after_a_mistake(): void {
		$this->send( array( 'email' => 'anna@' ) );
		$form = do_blocks( '<!-- wp:klosz/enquiry-form /-->' );

		$this->assertStringContainsString( 'The ceiling is &lt;3 m &amp; dark', $form );
		$this->assertMatchesRegularExpression( '/value="anna@"[^>]*aria-invalid="true"[^>]*autofocus/s', $form );
	}

	public function test_line_breaks_count_as_one_sign_the_way_browsers_count_them(): void {
		$this->assertTrue( $this->send( array( 'message' => str_repeat( "a\r\n", 2499 ) . 'ab' ) ) );
	}

	public function test_megabytes_are_refused_quickly(): void {
		$start = microtime( true );
		$this->assertFalse( $this->send( array( 'message' => str_repeat( '<', 3 * MB_IN_BYTES ) ) ) );

		$this->assertLessThan( 0.5, microtime( true ) - $start );
	}

	public function test_robot_is_thanked_and_ignored(): void {
		$this->assertTrue( $this->send( array( Form::TRAP => 'https://spam.example' ) ) );
		$this->assertSame( array(), $this->kept() );
	}

	public function test_double_click_makes_one_enquiry(): void {
		$this->send();
		$this->assertTrue( $this->send() );

		$this->assertCount( 1, $this->kept() );
	}

	public function test_one_connection_cannot_flood_the_inbox(): void {
		foreach ( range( 1, 10 ) as $number ) {
			$this->assertTrue( $this->send( array( 'message' => "Question {$number}" ) ) );
		}

		$this->assertFalse( $this->send( array( 'message' => 'Question 11' ) ) );
		$this->assertCount( 10, $this->kept() );
	}

	/**
	 * An enquiry unlike any other.
	 *
	 * @param int $number Makes it different.
	 */
	private static function question( int $number ): Enquiry {
		return new Enquiry( 'Anna', 'anna@example.com', '', "Question {$number}", 0 );
	}

	/**
	 * Two addresses, and whether they are one connection.
	 *
	 * @return array<string, array{0: string, 1: string, 2: bool}>
	 */
	public static function connections(): array {
		return array(
			'IPv6 of one subscriber'  => array( '2001:db8:1:2::1', '2001:db8:1:2:ffff::9', true ),
			'IPv6 of two subscribers' => array( '2001:db8:1:2::1', '2001:db8:1:3::1', false ),
			'IPv4 written as IPv6'    => array( '::ffff:192.0.2.1', '192.0.2.1', true ),
			'two such addresses'      => array( '::ffff:192.0.2.1', '::ffff:192.0.2.2', false ),
		);
	}

	/**
	 * Checks one pair of addresses.
	 *
	 * @dataProvider connections
	 *
	 * @param string $one     Address that has used up its limit.
	 * @param string $other   Address that asks next.
	 * @param bool   $is_same Whether they count together.
	 */
	public function test_limit_counts_subscribers_and_not_addresses( string $one, string $other, bool $is_same ): void {
		foreach ( range( 1, 10 ) as $number ) {
			( new Limiter( $one ) )->admit( self::question( $number ) );
		}

		$this->assertSame( $is_same ? Limiter::TOO_MANY : Limiter::NEW_ONE, ( new Limiter( $other ) )->admit( self::question( 11 ) ) );
	}

	public function test_many_connections_together_cannot_flood_the_inbox(): void {
		foreach ( range( 1, 100 ) as $number ) {
			$this->assertSame( Limiter::NEW_ONE, ( new Limiter( "192.0.2.{$number}" ) )->admit( self::question( $number ) ) );
		}

		$this->assertSame( Limiter::TOO_MANY, ( new Limiter( '192.0.2.200' ) )->admit( self::question( 101 ) ) );
	}

	public function test_enquiry_with_a_corrected_phone_is_a_new_one(): void {
		$this->send();
		$this->send( array( 'phone' => '601 000 000' ) );

		$this->assertCount( 2, $this->kept() );
	}

	public function test_address_cannot_add_recipients_to_the_owners_reply(): void {
		$tricky = new Enquiry( 'Anna', 'x?cc=spy@example.com', '', '', 0 );

		$this->assertNotFalse( is_email( $tricky->email ) );
		$this->assertSame( 'mailto:x%3Fcc%3Dspy@example.com', $tricky->mail_address() );
	}

	public function test_name_is_one_line_because_it_goes_into_a_header(): void {
		$this->send( array( 'name' => "Anna\r\nBcc: everybody@example.com" ) );

		$this->assertSame( 'Anna Bcc: everybody@example.com', Inbox::read( $this->kept()[0] )->name );
	}

	public function test_enquiry_that_could_not_be_kept_can_be_sent_again(): void {
		add_filter( 'wp_insert_post_empty_content', '__return_true' );
		$this->assertFalse( $this->send() );
		remove_filter( 'wp_insert_post_empty_content', '__return_true' );

		$this->assertTrue( $this->send() );
		$this->assertCount( 1, $this->kept() );
	}

	public function test_comma_in_a_name_does_not_split_the_reply_address(): void {
		$this->send( array( 'name' => 'Nowak, Anna "Ania"' ) );

		$this->assertStringContainsString( 'Reply-To: Nowak Anna Ania <anna@example.com>', tests_retrieve_phpmailer_instance()->get_sent()->header );
	}

	public function test_owner_is_written_to_in_the_language_of_the_site(): void {
		// The test suite has its own list of languages, without Polish.
		add_filter( 'get_available_languages', static fn (): array => array( 'pl_PL' ) );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Reads the list only when it is made.
		$GLOBALS['wp_locale_switcher']->init();
		switch_to_locale( 'pl_PL' );
		$this->assertSame( 'Zapytanie: Anna Nowak', Notification::subject( Enquiry::from_form( self::ANSWERS ) ), 'Run `npm run i18n:compile` first.' );

		$this->send();
		restore_previous_locale();

		$this->assertSame( 'Enquiry: Anna Nowak', tests_retrieve_phpmailer_instance()->get_sent()->subject );
	}

	public function test_enquiry_survives_a_mail_failure(): void {
		add_filter( 'pre_wp_mail', '__return_false' );
		$this->assertTrue( $this->send() );

		$this->assertTrue( Inbox::was_not_notified( $this->kept()[0]->ID ) );
	}

	/**
	 * Lamps a visitor cannot open.
	 *
	 * @return array<string, array{0: array<string, string>}>
	 */
	public static function hidden_lamps(): array {
		return array(
			'draft'         => array( array( 'post_status' => 'draft' ) ),
			'with password' => array( array( 'post_password' => 'secret' ) ),
		);
	}

	/**
	 * Checks one hidden lamp.
	 *
	 * @dataProvider hidden_lamps
	 *
	 * @param array<string, string> $changes What hides the lamp.
	 */
	public function test_hidden_lamp_is_neither_offered_nor_accepted( array $changes ): void {
		$lamp_id = $this->create_lamp( 'Prototype', array( Lamps::PRICE => 4321 ) );
		wp_update_post( array( 'ID' => $lamp_id ) + $changes );
		$this->go_to( home_url( '/?lampa=prototype' ) );
		$form = do_blocks( '<!-- wp:klosz/enquiry-form /-->' );
		$this->send( array( 'lamp' => (string) $lamp_id ) );

		$this->assertStringNotContainsString( 'Prototype', $form );
		$this->assertStringNotContainsString( '4', wp_strip_all_tags( $form ) );
		$this->assertSame( 0, Inbox::read( $this->kept()[0] )->lamp_id );
	}

	public function test_button_on_a_lamps_page_leads_to_the_form_about_it(): void {
		$lamp_id = $this->create_lamp( 'Dome' );
		$button  = '<!-- wp:button {"metadata":{"bindings":{"url":{"source":"klosz/enquiry-address"}}}} --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/kontakt/">Ask</a></div><!-- /wp:button -->';
		$this->go_to( get_permalink( $lamp_id ) );
		$GLOBALS['wp_query']->the_post();
		$this->assertStringContainsString( 'href="/kontakt/"', do_blocks( $button ) );

		$page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'napisz',
				'post_content' => '<!-- wp:klosz/enquiry-form /-->',
			)
		);
		$this->assertStringContainsString( 'href="' . esc_url( get_permalink( $page_id ) . '?lampa=dome' ) . '"', do_blocks( $button ) );

		$this->go_to( get_permalink( $page_id ) . '?lampa=dome' );
		$this->assertStringContainsString( '<strong>Dome</strong>', do_blocks( '<!-- wp:klosz/enquiry-form /-->' ) );
	}

	public function test_second_form_waits_until_the_first_page_loses_its_own(): void {
		$with_form = array(
			'post_type'    => 'page',
			'post_content' => '<!-- wp:klosz/enquiry-form /-->',
		);
		$first     = self::factory()->post->create( $with_form );
		$second    = self::factory()->post->create( $with_form );
		$this->assertSame( $first, (int) get_option( Contact_Page::PAGE ) );

		wp_trash_post( $first );
		$this->assertSame( $second, (int) get_option( Contact_Page::PAGE ) );

		wp_delete_post( $second, true );
		$this->assertFalse( get_option( Contact_Page::PAGE ) );
	}

	public function test_enquiry_taken_out_of_the_trash_is_waiting_again_and_still_disappears(): void {
		$this->send();
		$enquiry_id = $this->kept()[0]->ID;
		wp_trash_post( $enquiry_id );
		$this->assertCount( 1, $this->kept(), 'Data in the trash is still data.' );

		wp_untrash_post( $enquiry_id );
		$this->assertSame( Inbox::WAITING, get_post_status( $enquiry_id ) );
	}

	public function test_owner_finds_an_enquiry_by_the_address_and_the_phone(): void {
		$this->send();

		foreach ( array( 'anna@example.com', '600 000' ) as $phrase ) {
			$found = get_posts(
				array(
					'post_type'   => Inbox::POST_TYPE,
					'post_status' => Inbox::WAITING,
					's'           => $phrase,
				)
			);
			$this->assertCount( 1, $found, $phrase );
		}
	}

	public function test_visitor_cannot_reach_an_enquiry(): void {
		$this->send();
		$enquiry_id = $this->kept()[0]->ID;
		$this->go_to( home_url( '/?p=' . $enquiry_id . '&post_type=' . Inbox::POST_TYPE ) );
		$this->assertFalse( have_posts() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$this->assertFalse( current_user_can( 'edit_post', $enquiry_id ) );
		$this->assertFalse( current_user_can( get_post_type_object( Inbox::POST_TYPE )->cap->edit_posts ), 'Opens the list.' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertTrue( current_user_can( 'edit_post', $enquiry_id ) );
	}

	public function test_person_can_get_and_erase_their_enquiries(): void {
		$this->send();
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$erasers   = apply_filters( 'wp_privacy_personal_data_erasers', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$exported  = $exporters['klosz-enquiries']['callback']( self::ANSWERS['email'], 1 );

		$this->assertContains( '600 000 000', wp_list_pluck( $exported['data'][0]['data'], 'value' ) );
		$this->assertStringContainsString(
			'Write to &lt;jan@example.com&gt;',
			wp_kses( implode( wp_list_pluck( $exported['data'][0]['data'], 'value' ) ), 'personal_data_export' )
		);
		$this->assertSame( 1, $erasers['klosz-enquiries']['callback']( self::ANSWERS['email'], 1 )['items_removed'] );
		$this->assertSame( array(), $this->kept() );
	}

	public function test_old_enquiries_disappear_only_when_the_owner_wants_it(): void {
		$this->send();
		$this->send( array( 'message' => 'Fresh' ) );
		wp_update_post(
			array(
				'ID'            => $this->kept()[1]->ID,
				'post_date'     => gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS - HOUR_IN_SECONDS ),
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS - HOUR_IN_SECONDS ),
				'edit_date'     => true,
			)
		);

		$this->assertSame( 'hourly', wp_get_schedule( Personal_Data::CLEANING ), 'Once a day would keep an enquiry for almost eight days.' );
		do_action( Personal_Data::CLEANING ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- The plugin's own hook.
		$this->assertCount( 2, $this->kept() );

		update_option( Settings::DAYS, 7 );
		do_action( Personal_Data::CLEANING ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- As above.
		$this->assertCount( 1, $this->kept() );
	}
}

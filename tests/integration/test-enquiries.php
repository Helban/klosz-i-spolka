<?php
/**
 * An enquiry's way from the form to the owner.
 *
 * @package Klosz
 */

use Klosz\Enquiries\Form;
use Klosz\Enquiries\Inbox;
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
		'message' => "The ceiling is < 3 m & dark.\nWhat fits?",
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
	 * @param ?string              $nonce   Nonce, or null for a fresh one.
	 */
	private function send( array $changes = array(), ?string $nonce = null ): bool {
		return ( new Form() )->accept( $changes + self::ANSWERS, $nonce ?? wp_create_nonce( Form::NONCE ) );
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
		$this->assertStringContainsString( 'The ceiling is < 3 m & dark.', $mail->body );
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

		$this->assertStringContainsString( 'The ceiling is &lt; 3 m &amp; dark.', $form );
		$this->assertMatchesRegularExpression( '/value="anna@"[^>]*aria-invalid="true"[^>]*autofocus/s', $form );
	}

	public function test_page_open_since_yesterday_asks_to_send_again(): void {
		$this->assertFalse( $this->send( array(), 'expired' ) );

		$this->assertSame( array( 'form' ), array_keys( Form::errors() ) );
		$this->assertSame( array(), $this->kept() );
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

	public function test_name_cannot_smuggle_an_email_header(): void {
		$this->send( array( 'name' => "Anna\r\nBcc: everybody@example.com" ) );

		$this->assertStringNotContainsString( "\nBcc:", tests_retrieve_phpmailer_instance()->get_sent()->header );
	}

	public function test_comma_in_a_name_does_not_split_the_reply_address(): void {
		$this->send( array( 'name' => 'Nowak, Anna "Ania"' ) );

		$this->assertStringContainsString( 'Reply-To: Nowak Anna Ania <anna@example.com>', tests_retrieve_phpmailer_instance()->get_sent()->header );
	}

	public function test_enquiry_survives_a_mail_failure(): void {
		add_filter( 'pre_wp_mail', '__return_false' );
		$this->assertTrue( $this->send() );

		$this->assertTrue( Inbox::was_not_notified( $this->kept()[0]->ID ) );
	}

	public function test_only_a_published_lamp_can_be_asked_about(): void {
		$draft = $this->create_lamp( 'Prototype' );
		wp_update_post(
			array(
				'ID'          => $draft,
				'post_status' => 'draft',
			)
		);
		$this->send( array( 'lamp' => (string) $draft ) );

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
		$this->assertSame( 1, $erasers['klosz-enquiries']['callback']( self::ANSWERS['email'], 1 )['items_removed'] );
		$this->assertSame( array(), $this->kept() );
	}

	public function test_old_enquiries_disappear_only_when_the_owner_wants_it(): void {
		$this->send();
		$this->send( array( 'message' => 'Fresh' ) );
		wp_update_post(
			array(
				'ID'            => $this->kept()[1]->ID,
				'post_date'     => gmdate( 'Y-m-d H:i:s', time() - 8 * DAY_IN_SECONDS ),
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 8 * DAY_IN_SECONDS ),
				'edit_date'     => true,
			)
		);

		do_action( Personal_Data::DAILY_JOB ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- The plugin's own hook.
		$this->assertCount( 2, $this->kept() );

		update_option( Settings::DAYS, 7 );
		do_action( Personal_Data::DAILY_JOB ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- As above.
		$this->assertCount( 1, $this->kept() );
	}
}

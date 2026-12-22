<?php
/**
 * Two settings of the enquiry form, in Settings > General.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

/**
 * Where enquiries go and how long they are kept.
 */
final class Settings {

	public const RECIPIENT = 'klosz_enquiry_recipient';
	public const DAYS      = 'klosz_enquiry_days';

	private const SECTION = 'klosz_enquiries';

	/**
	 * Hooks into the settings screen.
	 */
	public function register(): void {
		add_action( 'admin_init', $this->add_fields( ... ) );
	}

	/**
	 * Address that gets the enquiries; the site's own when the owner gave none.
	 */
	public static function recipient(): string {
		$recipient = (string) get_option( self::RECIPIENT, '' );

		return is_email( $recipient ) ? $recipient : (string) get_option( 'admin_email' );
	}

	/**
	 * After how many days enquiries disappear; 0 keeps them.
	 */
	public static function days(): int {
		return absint( get_option( self::DAYS, 0 ) );
	}

	/**
	 * Adds both fields to Settings > General.
	 */
	private function add_fields(): void {
		register_setting(
			'general',
			self::RECIPIENT,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_email',
			)
		);
		register_setting(
			'general',
			self::DAYS,
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			)
		);
		add_settings_section( self::SECTION, __( 'Enquiries from the site', 'klosz-katalog' ), '__return_null', 'general' );
		add_settings_field(
			self::RECIPIENT,
			__( 'Send enquiries to', 'klosz-katalog' ),
			$this->print_recipient( ... ),
			'general',
			self::SECTION,
			array( 'label_for' => self::RECIPIENT )
		);
		add_settings_field(
			self::DAYS,
			__( 'Delete enquiries after', 'klosz-katalog' ),
			$this->print_days( ... ),
			'general',
			self::SECTION,
			array( 'label_for' => self::DAYS )
		);
	}

	/**
	 * Prints the field with the address.
	 */
	private function print_recipient(): void {
		printf(
			'<input type="email" class="regular-text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s">',
			esc_attr( self::RECIPIENT ),
			esc_attr( get_option( self::RECIPIENT, '' ) ),
			esc_attr( get_option( 'admin_email' ) )
		);
	}

	/**
	 * Prints the field with the number of days.
	 */
	private function print_days(): void {
		printf(
			'<input type="number" min="0" class="small-text" id="%1$s" name="%1$s" value="%2$d"> %3$s<p class="description">%4$s</p>',
			esc_attr( self::DAYS ),
			absint( self::days() ),
			esc_html__( 'days', 'klosz-katalog' ),
			esc_html__( '0 keeps them until you delete them yourself.', 'klosz-katalog' )
		);
	}
}

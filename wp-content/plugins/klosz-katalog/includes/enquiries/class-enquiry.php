<?php
/**
 * One question from a visitor.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use Klosz\Lamps;

/**
 * What the visitor typed, cleaned but not yet checked.
 */
final class Enquiry {

	public const LONGEST_LINE    = 100;
	public const LONGEST_MESSAGE = 5000;

	/**
	 * Holds the answers.
	 *
	 * @param string $name    Name of the visitor.
	 * @param string $email   Address to reply to.
	 * @param string $phone   Phone number, or ''.
	 * @param string $message Question.
	 * @param int    $lamp_id Lamp asked about, or 0.
	 */
	public function __construct(
		public readonly string $name,
		public readonly string $email,
		public readonly string $phone,
		public readonly string $message,
		public readonly int $lamp_id
	) {}

	/**
	 * Reads the form. The texts stay as typed, signs like "<" included: they are escaped wherever
	 * they are printed, and "ceiling <3 m, power >10 W" must reach the owner whole.
	 *
	 * @param array<string, mixed> $posted Unslashed fields.
	 */
	public static function from_form( array $posted ): self {
		return new self(
			self::line( $posted['name'] ?? '' ),
			self::line( $posted['email'] ?? '' ),
			self::line( $posted['phone'] ?? '' ),
			self::text( $posted['message'] ?? '' ),
			self::lamp_to_ask_about( is_scalar( $posted['lamp'] ?? 0 ) ? absint( $posted['lamp'] ?? 0 ) : 0 )
		);
	}

	/**
	 * What has to be corrected before the enquiry can be answered, in the order of the form.
	 *
	 * @return array<string, string> Messages by field name.
	 */
	public function errors(): array {
		$errors = array();

		if ( '' === $this->message ) {
			$errors['message'] = __( 'Write what you want to light.', 'klosz-katalog' );
		} elseif ( mb_strlen( $this->message ) > self::LONGEST_MESSAGE ) {
			/* translators: %d: number of characters. */
			$errors['message'] = sprintf( __( 'Shorten the message to %d characters.', 'klosz-katalog' ), self::LONGEST_MESSAGE );
		}

		if ( '' === $this->name ) {
			$errors['name'] = __( 'Tell us your name.', 'klosz-katalog' );
		}

		if ( ! is_email( $this->email ) ) {
			$errors['email'] = __( 'We need an e-mail address to reply to, for example anna@example.com.', 'klosz-katalog' );
		}

		return $errors;
	}

	/**
	 * Address that opens a new e-mail to the visitor. Encoded, because "x?cc=somebody@example.com"
	 * passes for a correct address and would add recipients.
	 */
	public function mail_address(): string {
		return 'mailto:' . str_replace( '%40', '@', rawurlencode( $this->email ) );
	}

	/**
	 * Name of the lamp as plain text, or '' for a general question.
	 */
	public function lamp_name(): string {
		return $this->lamp_id ? self::plain_title( $this->lamp_id ) : '';
	}

	/**
	 * A lamp's name without the entities WordPress puts into titles.
	 *
	 * @param int $lamp_id Post ID.
	 */
	public static function plain_title( int $lamp_id ): string {
		return html_entity_decode( get_the_title( $lamp_id ), ENT_QUOTES | ENT_HTML5 );
	}

	/**
	 * The lamp, when every visitor can see it; 0 otherwise.
	 *
	 * @param int $lamp_id Post ID, also of something else.
	 */
	public static function lamp_to_ask_about( int $lamp_id ): int {
		$lamp = $lamp_id ? get_post( $lamp_id ) : null;

		if ( ! $lamp || Lamps::POST_TYPE !== $lamp->post_type ) {
			return 0;
		}

		return 'publish' === $lamp->post_status && '' === $lamp->post_password ? $lamp_id : 0;
	}

	/**
	 * One line of text. Line breaks go: these texts end up in e-mail headers.
	 *
	 * @param mixed $typed Field from the form.
	 */
	private static function line( mixed $typed ): string {
		return mb_substr( trim( preg_replace( '/\s+/u', ' ', self::text( $typed ) ) ), 0, self::LONGEST_LINE );
	}

	/**
	 * Text without control characters and with one kind of line break.
	 *
	 * @param mixed $typed Field from the form.
	 */
	private static function text( mixed $typed ): string {
		if ( ! is_string( $typed ) ) {
			return '';
		}

		// Nobody types more than four bytes per character, and cleaning megabytes would take seconds.
		$typed = wp_check_invalid_utf8( mb_strcut( $typed, 0, 5 * self::LONGEST_MESSAGE, 'UTF-8' ) );

		return trim( preg_replace( '/[^\P{Cc}\n\t]/u', '', str_replace( array( "\r\n", "\r" ), "\n", $typed ) ) );
	}
}

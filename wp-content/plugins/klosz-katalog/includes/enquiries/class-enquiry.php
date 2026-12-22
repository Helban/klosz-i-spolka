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
	 * Reads the form.
	 *
	 * @param array<string, mixed> $posted Unslashed fields.
	 */
	public static function from_form( array $posted ): self {
		$fields = array_map( static fn ( mixed $field ): string => is_string( $field ) ? $field : '', $posted );

		return new self(
			self::line( $fields['name'] ?? '' ),
			self::line( $fields['email'] ?? '' ),
			self::line( $fields['phone'] ?? '' ),
			mb_substr( self::as_typed( sanitize_textarea_field( $fields['message'] ?? '' ) ), 0, self::LONGEST_MESSAGE ),
			self::published_lamp( absint( $fields['lamp'] ?? 0 ) )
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
		}

		if ( '' === $this->name ) {
			$errors['name'] = __( 'Tell us your name.', 'klosz-katalog' );
		}

		if ( ! is_email( $this->email ) ) {
			$errors['email'] = __( 'We need an e-mail address to reply to, for example anna@poczta.pl.', 'klosz-katalog' );
		}

		return $errors;
	}

	/**
	 * Name of the lamp as plain text, or '' for a general question.
	 */
	public function lamp_name(): string {
		return $this->lamp_id ? self::as_typed( get_the_title( $this->lamp_id ) ) : '';
	}

	/**
	 * One line of plain text. Line breaks go: these texts end up in e-mail headers.
	 *
	 * @param string $typed Text from the form.
	 */
	private static function line( string $typed ): string {
		return mb_substr( self::as_typed( sanitize_text_field( $typed ) ), 0, self::LONGEST_LINE );
	}

	/**
	 * Plain text again. WordPress keeps "the ceiling is < 3 m" with an entity, which would look
	 * strange in an e-mail and be escaped twice on a page.
	 *
	 * @param string $cleaned Text without tags.
	 */
	public static function as_typed( string $cleaned ): string {
		return html_entity_decode( $cleaned, ENT_QUOTES | ENT_HTML5 );
	}

	/**
	 * The lamp, when visitors can see it; 0 otherwise.
	 *
	 * @param int $lamp_id Post ID from the form.
	 */
	private static function published_lamp( int $lamp_id ): int {
		return Lamps::POST_TYPE === get_post_type( $lamp_id ) && 'publish' === get_post_status( $lamp_id ) ? $lamp_id : 0;
	}
}

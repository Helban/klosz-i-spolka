<?php
/**
 * Receives the enquiry form.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use Klosz\Addresses;
use Klosz\Lamps;
use Klosz\Languages;

/**
 * A plain form: it works without scripts, and the redirect after sending keeps a reload from
 * sending the enquiry again.
 *
 * No nonce on purpose. WordPress gives the same one to every visitor without an account, so it
 * proves nothing here, and on a page kept in a cache it would refuse honest people.
 */
final class Form {

	/**
	 * Words after the question mark in the address of the page with the form.
	 */
	public const ABOUT = 'lampa';
	public const SENT  = 'wyslane';

	/**
	 * A field people do not see and spam robots fill in.
	 */
	public const TRAP = 'remarks';

	/**
	 * The enquiry that has to be corrected, shown again with what the visitor typed.
	 *
	 * @var ?Enquiry
	 */
	private static ?Enquiry $rejected = null;

	/**
	 * Messages by field name; 'form' for the whole form.
	 *
	 * @var array<string, string>
	 */
	private static array $errors = array();

	/**
	 * Hooks into the request before anything is printed.
	 */
	public function register(): void {
		add_action( 'template_redirect', $this->receive( ... ) );
		add_filter( 'document_title_parts', $this->title_page( ... ) );
	}

	/**
	 * What the form shows: the rejected enquiry, or an empty one about the lamp from the address.
	 */
	public static function shown(): Enquiry {
		return self::$rejected ?? new Enquiry( '', '', '', '', self::lamp_from_address() );
	}

	/**
	 * What the visitor has to correct.
	 *
	 * @return array<string, string>
	 */
	public static function errors(): array {
		return self::$errors;
	}

	/**
	 * Whether the visitor has just sent an enquiry.
	 */
	public static function is_sent(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses which text to show.
		return isset( Addresses::read( wp_unslash( $_GET ) )[ self::SENT ] );
	}

	/**
	 * Takes the form and either thanks for it or shows it again.
	 */
	private function receive(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- See the class description.
		if ( ! is_singular() || ! isset( $_POST['enquiry'] ) || ! is_array( $_POST['enquiry'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Enquiry::from_form() cleans every field.
		if ( $this->accept( wp_unslash( $_POST['enquiry'] ) ) ) {
			wp_safe_redirect( add_query_arg( Addresses::parameter( self::SENT ), 1, get_permalink() ), 303 );
			exit;
		}
		// phpcs:enable

		nocache_headers();
	}

	/**
	 * Checks an enquiry, keeps it and tells the owner.
	 *
	 * @param array<string, mixed> $posted Unslashed fields.
	 * @return bool Whether to thank the visitor.
	 */
	public function accept( array $posted ): bool {
		// A robot is thanked like anybody else, so it has no reason to try again.
		if ( '' !== ( $posted[ self::TRAP ] ?? '' ) ) {
			return true;
		}

		$enquiry      = Enquiry::from_form( $posted );
		self::$errors = $enquiry->errors();

		if ( array() === self::$errors ) {
			self::$errors = array_filter( array( 'form' => $this->keep( $enquiry ) ) );
		}

		self::$rejected = self::$errors ? $enquiry : null;

		return array() === self::$errors;
	}

	/**
	 * Keeps a correct enquiry, unless it came already or too many came before it.
	 *
	 * @param Enquiry $enquiry Correct enquiry.
	 * @return string What to tell the visitor, or '' when all is well.
	 */
	private function keep( Enquiry $enquiry ): string {
		$limiter = new Limiter( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
		$verdict = $limiter->admit( $enquiry );

		if ( Limiter::REPEATED === $verdict ) {
			return '';
		}

		if ( Limiter::TOO_MANY === $verdict ) {
			return __(
				'Many enquiries have come in the last hour. Please send this one by e-mail.',
				'klosz-katalog'
			);
		}

		$enquiry_id = Inbox::add( $enquiry );

		if ( ! $enquiry_id ) {
			$limiter->forget( $enquiry );

			return __( 'We could not save your enquiry. Please send it by e-mail.', 'klosz-katalog' );
		}

		if ( ! Notification::send( $enquiry, $enquiry_id ) ) {
			Inbox::mark_not_notified( $enquiry_id );
		}

		return '';
	}

	/**
	 * Says in the browser tab, and to a screen reader, how sending ended.
	 *
	 * @param array<string, string> $parts Parts of the title.
	 * @return array<string, string>
	 */
	private function title_page( array $parts ): array {
		if ( array() !== self::$errors ) {
			$parts['title'] = __( 'The enquiry needs a correction', 'klosz-katalog' );
		} elseif ( self::is_sent() && Contact_Page::is_shown() ) {
			$parts['title'] = __( 'The enquiry has been sent', 'klosz-katalog' );
		}

		return $parts;
	}

	/**
	 * The lamp a visitor came from.
	 */
	private static function lamp_from_address(): int {
		// Only chooses a published lamp, and is sanitized on the next line.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$slug = Addresses::read( wp_unslash( $_GET ) )[ self::ABOUT ] ?? '';
		$lamp = is_string( $slug ) && '' !== $slug ? get_page_by_path( sanitize_title( $slug ), OBJECT, Lamps::POST_TYPE ) : null;

		return $lamp ? Enquiry::lamp_to_ask_about( Languages::in_current( $lamp->ID ) ) : 0;
	}
}

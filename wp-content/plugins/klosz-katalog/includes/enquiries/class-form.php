<?php
/**
 * Receives the enquiry form.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use Klosz\Lamps;

/**
 * A plain form: it works without scripts, and the redirect after sending keeps a reload from
 * sending the enquiry again.
 */
final class Form {

	public const LAMP_PARAMETER = 'lampa';
	public const SENT_PARAMETER = 'wyslane';
	public const NONCE          = 'klosz_enquiry';

	/**
	 * A field people do not see and spam robots fill in.
	 */
	public const TRAP = 'website';

	private const MOST_PER_HOUR = 10;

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
		return isset( $_GET[ self::SENT_PARAMETER ] );
	}

	/**
	 * Takes the form and either thanks for it or shows it again.
	 */
	private function receive(): void {
		// The nonce is checked in accept(), and Enquiry cleans every field.
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_singular() || ! isset( $_POST['enquiry'] ) || ! is_array( $_POST['enquiry'] ) ) {
			return;
		}

		$is_accepted = $this->accept( wp_unslash( $_POST['enquiry'] ), sanitize_key( $_POST['_wpnonce'] ?? '' ) );
		// phpcs:enable

		if ( $is_accepted ) {
			wp_safe_redirect( add_query_arg( self::SENT_PARAMETER, 1, get_permalink() ), 303 );
			exit;
		}

		nocache_headers();
	}

	/**
	 * Checks an enquiry, keeps it and tells the owner.
	 *
	 * @param array<string, mixed> $posted Unslashed fields.
	 * @param string               $nonce  Proof that the form comes from this site.
	 * @return bool Whether to thank the visitor.
	 */
	public function accept( array $posted, string $nonce ): bool {
		// A robot is thanked like anybody else, so it has no reason to try again.
		if ( '' !== ( $posted[ self::TRAP ] ?? '' ) ) {
			return true;
		}

		$enquiry      = Enquiry::from_form( $posted );
		self::$errors = $enquiry->errors();

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			$too_old = __( 'This page has been open for a long time. Check your enquiry and send it once more.', 'klosz-katalog' );

			self::$errors['form'] = $too_old;
		} elseif ( array() === self::$errors && $this->came_already( $enquiry ) ) {
			return true;
		} elseif ( array() === self::$errors && $this->is_over_the_limit() ) {
			$too_many = __(
				'Many enquiries have come from your connection in the last hour. Please send this one by e-mail.',
				'klosz-katalog'
			);

			self::$errors['form'] = $too_many;
		}

		if ( array() === self::$errors ) {
			$enquiry_id = Inbox::add( $enquiry );

			if ( $enquiry_id ) {
				$this->remember( $enquiry );

				if ( ! Notification::send( $enquiry, $enquiry_id ) ) {
					Inbox::mark_not_notified( $enquiry_id );
				}

				return true;
			}

			self::$errors['form'] = __( 'We could not save your enquiry. Please send it by e-mail.', 'klosz-katalog' );
		}

		self::$rejected = $enquiry;

		return false;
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
		$slug = wp_unslash( $_GET[ self::LAMP_PARAMETER ] ?? '' );
		$lamp = is_string( $slug ) && '' !== $slug ? get_page_by_path( sanitize_title( $slug ), OBJECT, Lamps::POST_TYPE ) : null;

		return $lamp && 'publish' === $lamp->post_status ? $lamp->ID : 0;
	}

	/**
	 * Whether the same enquiry came a moment ago: a double click, or "send" pressed again.
	 *
	 * @param Enquiry $enquiry Enquiry.
	 */
	private function came_already( Enquiry $enquiry ): bool {
		return false !== get_transient( $this->fingerprint( $enquiry ) );
	}

	/**
	 * Whether too many enquiries came from one connection.
	 */
	private function is_over_the_limit(): bool {
		return (int) get_transient( $this->connection() ) >= self::MOST_PER_HOUR;
	}

	/**
	 * Counts the enquiry in.
	 *
	 * @param Enquiry $enquiry Enquiry.
	 */
	private function remember( Enquiry $enquiry ): void {
		set_transient( $this->fingerprint( $enquiry ), 1, 10 * MINUTE_IN_SECONDS );
		set_transient( $this->connection(), 1 + (int) get_transient( $this->connection() ), HOUR_IN_SECONDS );
	}

	/**
	 * Key of an enquiry.
	 *
	 * @param Enquiry $enquiry Enquiry.
	 */
	private function fingerprint( Enquiry $enquiry ): string {
		return 'klosz_sent_' . wp_hash( implode( "\n", array( $enquiry->email, $enquiry->message, $enquiry->lamp_id ) ) );
	}

	/**
	 * Key of the visitor's connection. Hashed: the address itself is nobody's business.
	 */
	private function connection(): string {
		return 'klosz_from_' . wp_hash( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
	}
}

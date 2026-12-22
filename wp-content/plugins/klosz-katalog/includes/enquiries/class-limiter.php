<?php
/**
 * Keeps one connection from filling the inbox.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

/**
 * Counts enquiries from one connection and from everybody, and recognises the same one sent twice.
 */
final class Limiter {

	public const NEW_ONE  = 'new';
	public const REPEATED = 'repeated';
	public const TOO_MANY = 'too many';

	private const MOST_PER_HOUR = 10;
	// Robots use many connections at once.
	private const MOST_FROM_EVERYBODY = 100;
	private const LOCK_SECONDS        = 5;

	/**
	 * Key of the connection. Hashed: the address itself is nobody's business.
	 *
	 * @var string
	 */
	private readonly string $connection;

	/**
	 * Works for one connection.
	 *
	 * @param string $address The visitor's IP address.
	 */
	public function __construct( string $address ) {
		$this->connection = 'klosz_from_' . wp_hash( self::network( $address ) );
	}

	/**
	 * What one subscriber keeps: the whole IPv4 address, or the first half of an IPv6 one, whose
	 * other half a device changes at will.
	 *
	 * @param string $address IP address.
	 */
	private static function network( string $address ): string {
		$bytes = filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? inet_pton( $address ) : '';

		if ( '' === $bytes ) {
			return $address;
		}

		$is_ipv4_inside = str_starts_with( $bytes, str_repeat( "\0", 10 ) . "\xff\xff" );

		return $is_ipv4_inside ? inet_ntop( substr( $bytes, 12 ) ) : bin2hex( substr( $bytes, 0, 8 ) );
	}

	/**
	 * Decides about an enquiry and counts it in. Requests from one connection wait for each other
	 * here; without that a double click, or a robot sending forty at once, would slip through
	 * between the check and the count.
	 *
	 * @param Enquiry $enquiry Correct enquiry.
	 * @return string NEW_ONE, REPEATED or TOO_MANY.
	 */
	public function admit( Enquiry $enquiry ): string {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- WordPress has no lock of its own.
		$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $this->connection, self::LOCK_SECONDS ) );

		try {
			return $this->judge( $enquiry );
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $this->connection ) );
		}
		// phpcs:enable
	}

	/**
	 * Decides and counts, with nobody else from this connection in the way.
	 *
	 * @param Enquiry $enquiry Correct enquiry.
	 */
	private function judge( Enquiry $enquiry ): string {
		$fingerprint = $this->fingerprint( $enquiry );
		// A key for each clock hour: a counter renewed with every enquiry would never run out.
		$this_hour      = $this->connection . gmdate( '_YmdH' );
		$from_everybody = 'klosz_from_everybody' . gmdate( '_YmdH' );
		$count          = (int) get_transient( $this_hour );
		$all            = (int) get_transient( $from_everybody );

		if ( false !== get_transient( $fingerprint ) ) {
			return self::REPEATED;
		}

		if ( $count >= self::MOST_PER_HOUR || $all >= self::MOST_FROM_EVERYBODY ) {
			return self::TOO_MANY;
		}

		set_transient( $fingerprint, 1, 10 * MINUTE_IN_SECONDS );
		set_transient( $this_hour, $count + 1, HOUR_IN_SECONDS );
		set_transient( $from_everybody, $all + 1, HOUR_IN_SECONDS );

		return self::NEW_ONE;
	}

	/**
	 * Lets an enquiry that could not be kept be sent again.
	 *
	 * @param Enquiry $enquiry Enquiry.
	 */
	public function forget( Enquiry $enquiry ): void {
		delete_transient( $this->fingerprint( $enquiry ) );
	}

	/**
	 * Key of an enquiry. Covers every field: a corrected phone number makes a new one.
	 *
	 * @param Enquiry $enquiry Enquiry.
	 */
	private function fingerprint( Enquiry $enquiry ): string {
		return 'klosz_sent_' . wp_hash( implode( "\n", get_object_vars( $enquiry ) ) );
	}
}

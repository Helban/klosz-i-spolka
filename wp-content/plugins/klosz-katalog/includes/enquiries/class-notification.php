<?php
/**
 * The e-mail about a new enquiry.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

/**
 * Tells the owner; the visitor gets no copy, so nobody can use the form to mail strangers.
 */
final class Notification {

	/**
	 * Sends the e-mail. Replying to it writes to the visitor.
	 *
	 * @param Enquiry $enquiry    Enquiry.
	 * @param int     $enquiry_id Its post ID.
	 * @return bool Whether the server took the message.
	 */
	public static function send( Enquiry $enquiry, int $enquiry_id ): bool {
		// The owner reads it in the site's own language, whichever version the visitor wrote from.
		$owners_language = (string) get_option( 'WPLANG' );
		$is_switched     = switch_to_locale( '' === $owners_language ? 'en_US' : $owners_language );
		$subject         = self::subject( $enquiry );
		$text            = self::text( $enquiry, $enquiry_id );

		if ( $is_switched ) {
			restore_previous_locale();
		}

		return wp_mail( Settings::recipient(), $subject, $text, array( self::reply_to( $enquiry ) ) );
	}

	/**
	 * Header that points the owner's reply at the visitor.
	 *
	 * @param Enquiry $enquiry Enquiry.
	 */
	private static function reply_to( Enquiry $enquiry ): string {
		// Signs that separate addresses would turn "Nowak, Anna" into two recipients.
		$name = trim( preg_replace( '/[\s",;:<>\\\\]+/', ' ', $enquiry->name ) );

		return "Reply-To: {$name} <{$enquiry->email}>";
	}

	/**
	 * Who asks and about what.
	 *
	 * @param Enquiry $enquiry Enquiry.
	 */
	public static function subject( Enquiry $enquiry ): string {
		if ( '' === $enquiry->lamp_name() ) {
			/* translators: %s: visitor's name. */
			return sprintf( __( 'Enquiry: %s', 'klosz-katalog' ), $enquiry->name );
		}

		/* translators: 1: lamp, 2: visitor's name. */
		return sprintf( __( 'Enquiry about %1$s: %2$s', 'klosz-katalog' ), $enquiry->lamp_name(), $enquiry->name );
	}

	/**
	 * Everything needed to answer without opening the dashboard.
	 *
	 * @param Enquiry $enquiry    Enquiry.
	 * @param int     $enquiry_id Its post ID.
	 */
	private static function text( Enquiry $enquiry, int $enquiry_id ): string {
		$contact   = array_filter( array( $enquiry->name, $enquiry->email, $enquiry->phone ) );
		$lamp      = $enquiry->lamp_id ? $enquiry->lamp_name() . "\n" . get_permalink( $enquiry->lamp_id ) : '';
		$dashboard = admin_url( "post.php?post={$enquiry_id}&action=edit" );
		$footer    = array(
			__( 'Reply to this e-mail to write to the customer.', 'klosz-katalog' ),
			/* translators: %s: address of the enquiry in the dashboard. */
			sprintf( __( 'The enquiry in the dashboard: %s', 'klosz-katalog' ), $dashboard ),
		);

		return implode( "\n\n", array_filter( array( $lamp, $enquiry->message, implode( "\n", $contact ), implode( "\n", $footer ) ) ) );
	}
}

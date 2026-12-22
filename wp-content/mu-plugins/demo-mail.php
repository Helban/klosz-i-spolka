<?php
/**
 * Plugin Name: Klosz i Spółka: demo mail
 * Description: Drops mail to made-up addresses. Only for the public demo, whose company does not exist.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

// Visitors are promised that their enquiry stays in the dashboard and disappears after a week. A copy
// in somebody's mailbox would break that; ".example" can never be a real address.
add_filter(
	'pre_wp_mail',
	static function ( $sent, array $mail ) {
		$recipients = is_array( $mail['to'] ) ? $mail['to'] : explode( ',', $mail['to'] );
		$real_ones  = array_filter(
			$recipients,
			static fn ( string $address ): bool => ! str_ends_with( trim( $address, ' >' ), '.example' )
		);

		return $real_ones ? $sent : true;
	},
	10,
	2
);

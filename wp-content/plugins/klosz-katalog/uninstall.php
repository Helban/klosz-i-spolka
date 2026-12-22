<?php
/**
 * Runs when the owner deletes the plugin: visitors' data must not stay in the database with nothing
 * left to show or delete it. Lamps and projects are the owner's work, so they stay.
 *
 * @package Klosz
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/autoload.php';

// WordPress finds posts only in the states it knows.
( new Klosz\Enquiries\Inbox() )->register();

foreach ( Klosz\Enquiries\Inbox::all() as $klosz_enquiry ) {
	wp_delete_post( $klosz_enquiry->ID, true );
}

delete_option( Klosz\Enquiries\Settings::RECIPIENT );
delete_option( Klosz\Enquiries\Settings::DAYS );
delete_option( Klosz\Enquiries\Contact_Page::PAGE );
delete_option( 'klosz_share_photo' );
wp_clear_scheduled_hook( Klosz\Enquiries\Personal_Data::DAILY_JOB );

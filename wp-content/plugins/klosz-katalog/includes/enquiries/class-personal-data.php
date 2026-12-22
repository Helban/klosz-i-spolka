<?php
/**
 * What the law asks about enquiries: a copy on request, deletion on request, and an end date.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use WP_Post;

/**
 * Connects enquiries with Tools > Export and Erase Personal Data, and deletes old ones.
 */
final class Personal_Data {

	public const CLEANING = 'klosz_delete_old_enquiries';

	private const NAME = 'klosz-enquiries';

	/**
	 * Hooks into the privacy tools and the hourly cleaning.
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', $this->offer_export( ... ) );
		add_filter( 'wp_privacy_personal_data_erasers', $this->offer_erasure( ... ) );
		add_action( self::CLEANING, $this->delete_old( ... ) );

		if ( ! wp_next_scheduled( self::CLEANING ) ) {
			wp_schedule_event( time(), 'hourly', self::CLEANING );
		}
	}

	/**
	 * Adds enquiries to the export of somebody's data.
	 *
	 * @param array<string, array<string, mixed>> $exporters Registered exporters.
	 * @return array<string, array<string, mixed>>
	 */
	private function offer_export( array $exporters ): array {
		$exporters[ self::NAME ] = array(
			'exporter_friendly_name' => __( 'Enquiries', 'klosz-katalog' ),
			'callback'               => fn ( string $email ): array => array(
				'data' => array_map( $this->export( ... ), Inbox::sent_from( $email ) ),
				'done' => true,
			),
		);

		return $exporters;
	}

	/**
	 * Adds enquiries to the erasure of somebody's data.
	 *
	 * @param array<string, array<string, mixed>> $erasers Registered erasers.
	 * @return array<string, array<string, mixed>>
	 */
	private function offer_erasure( array $erasers ): array {
		$erasers[ self::NAME ] = array(
			'eraser_friendly_name' => __( 'Enquiries', 'klosz-katalog' ),
			'callback'             => $this->erase( ... ),
		);

		return $erasers;
	}

	/**
	 * One enquiry in the form the export expects.
	 *
	 * @param WP_Post $post Kept enquiry.
	 * @return array<string, mixed>
	 */
	private function export( WP_Post $post ): array {
		$enquiry = Inbox::read( $post );
		$answers = array(
			__( 'Name', 'klosz-katalog' )    => $enquiry->name,
			__( 'E-mail', 'klosz-katalog' )  => $enquiry->email,
			__( 'Phone', 'klosz-katalog' )   => $enquiry->phone,
			__( 'Lamp', 'klosz-katalog' )    => $enquiry->lamp_name(),
			__( 'Enquiry', 'klosz-katalog' ) => $enquiry->message,
			__( 'Sent on', 'klosz-katalog' ) => $post->post_date,
		);
		$rows    = array();

		foreach ( array_filter( $answers ) as $label => $answer ) {
			$rows[] = array(
				'name'  => $label,
				// WordPress runs the value through a tag filter, which would eat "<jan@example.com>".
				'value' => esc_html( $answer ),
			);
		}

		return array(
			'group_id'    => self::NAME,
			'group_label' => __( 'Enquiries', 'klosz-katalog' ),
			'item_id'     => "enquiry-{$post->ID}",
			'data'        => $rows,
		);
	}

	/**
	 * Deletes everything sent from an address.
	 *
	 * @param string $email Address.
	 * @return array<string, mixed>
	 */
	private function erase( string $email ): array {
		$enquiries = Inbox::sent_from( $email );
		$deleted   = array_filter( $enquiries, static fn ( WP_Post $post ): bool => (bool) wp_delete_post( $post->ID, true ) );
		$is_clean  = count( $deleted ) === count( $enquiries );

		return array(
			'items_removed'  => count( $deleted ),
			'items_retained' => ! $is_clean,
			'messages'       => $is_clean ? array() : array(
				__( 'Some enquiries could not be deleted. Delete them in the list of enquiries.', 'klosz-katalog' ),
			),
			'done'           => true,
		);
	}

	/**
	 * Deletes enquiries older than the owner wants to keep, and what the limiter no longer needs.
	 */
	private function delete_old(): void {
		delete_expired_transients();

		if ( Settings::days() > 0 ) {
			Inbox::delete_older_than( Settings::days() );
		}
	}
}

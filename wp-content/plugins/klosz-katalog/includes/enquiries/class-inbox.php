<?php
/**
 * Where enquiries are kept.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use WP_Post;

/**
 * Enquiries as posts nobody but the owner can see.
 */
final class Inbox {

	public const POST_TYPE = 'klosz_enquiry';
	public const WAITING   = 'klosz_waiting';
	public const ANSWERED  = 'klosz_answered';

	private const EMAIL        = '_klosz_email';
	private const PHONE        = '_klosz_phone';
	private const LAMP         = '_klosz_lamp';
	private const NOT_NOTIFIED = '_klosz_not_notified';

	/**
	 * What both states have in common.
	 */
	private const STATE = array(
		'protected'                 => true,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
	);

	/**
	 * Registers the post type and its two states.
	 */
	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Enquiries', 'klosz-katalog' ),
					'singular_name'      => __( 'Enquiry', 'klosz-katalog' ),
					'edit_item'          => __( 'Enquiry', 'klosz-katalog' ),
					'search_items'       => __( 'Search enquiries', 'klosz-katalog' ),
					'not_found'          => __( 'No enquiries.', 'klosz-katalog' ),
					'not_found_in_trash' => __( 'No enquiries in the trash.', 'klosz-katalog' ),
					'all_items'          => __( 'Enquiries', 'klosz-katalog' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'supports'        => false,
				'menu_icon'       => 'dashicons-email',
				// Whoever edits pages answers customers; nobody writes enquiries by hand.
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);

		add_filter( 'wp_untrash_post_status', $this->restore_state( ... ), 10, 3 );
		register_post_status(
			self::WAITING,
			array(
				'label'       => __( 'Waiting', 'klosz-katalog' ),
				/* translators: %s: number of enquiries. */
				'label_count' => _n_noop(
					'Waiting <span class="count">(%s)</span>',
					'Waiting <span class="count">(%s)</span>',
					'klosz-katalog'
				),
			) + self::STATE
		);
		register_post_status(
			self::ANSWERED,
			array(
				'label'       => __( 'Answered', 'klosz-katalog' ),
				/* translators: %s: number of enquiries. */
				'label_count' => _n_noop(
					'Answered <span class="count">(%s)</span>',
					'Answered <span class="count">(%s)</span>',
					'klosz-katalog'
				),
			) + self::STATE
		);
	}

	/**
	 * Gives an enquiry taken out of the trash its state back. WordPress would make it a draft, which
	 * no list of enquiries shows.
	 *
	 * @param string $new_status      Status WordPress chose.
	 * @param int    $post_id         Restored post.
	 * @param string $previous_status Status before the trash.
	 */
	private function restore_state( string $new_status, int $post_id, string $previous_status ): string {
		return self::POST_TYPE === get_post_type( $post_id ) ? $previous_status : $new_status;
	}

	/**
	 * Keeps an enquiry.
	 *
	 * @param Enquiry $enquiry Checked enquiry.
	 * @return int Post ID, or 0 when the database refused it.
	 */
	public static function add( Enquiry $enquiry ): int {
		return wp_insert_post(
			wp_slash(
				array(
					'post_type'    => self::POST_TYPE,
					'post_status'  => self::WAITING,
					'post_title'   => self::encode( $enquiry->name ),
					'post_content' => self::encode( $enquiry->message ),
					// The search in the dashboard looks here too, and not into the fields below.
					'post_excerpt' => self::encode( $enquiry->email . ' ' . $enquiry->phone ),
					'meta_input'   => array(
						self::EMAIL => $enquiry->email,
						self::PHONE => $enquiry->phone,
						self::LAMP  => $enquiry->lamp_id,
					),
				)
			)
		);
	}

	/**
	 * Reads an enquiry back.
	 *
	 * @param WP_Post $post Kept enquiry.
	 */
	public static function read( WP_Post $post ): Enquiry {
		return new Enquiry(
			self::decode( $post->post_title ),
			(string) get_post_meta( $post->ID, self::EMAIL, true ),
			(string) get_post_meta( $post->ID, self::PHONE, true ),
			self::decode( $post->post_content ),
			(int) get_post_meta( $post->ID, self::LAMP, true )
		);
	}

	/**
	 * Hides "<" and "&" from the filter that strips tags when a visitor's text is saved.
	 *
	 * @param string $text Text as typed.
	 */
	private static function encode( string $text ): string {
		return htmlspecialchars( $text, ENT_NOQUOTES );
	}

	/**
	 * Undoes encode().
	 *
	 * @param string $text Text from the database.
	 */
	private static function decode( string $text ): string {
		return htmlspecialchars_decode( $text, ENT_NOQUOTES );
	}

	/**
	 * Remembers that the owner got no e-mail about an enquiry.
	 *
	 * @param int $enquiry_id Post ID.
	 */
	public static function mark_not_notified( int $enquiry_id ): void {
		update_post_meta( $enquiry_id, self::NOT_NOTIFIED, 1 );
	}

	/**
	 * Whether the e-mail about an enquiry failed.
	 *
	 * @param int $enquiry_id Post ID.
	 */
	public static function was_not_notified( int $enquiry_id ): bool {
		return (bool) get_post_meta( $enquiry_id, self::NOT_NOTIFIED, true );
	}

	/**
	 * Moves an enquiry between the two states.
	 *
	 * @param int    $enquiry_id Post ID.
	 * @param string $state      One of the two states.
	 */
	public static function move( int $enquiry_id, string $state ): void {
		wp_update_post(
			array(
				'ID'          => $enquiry_id,
				'post_status' => $state,
			)
		);
	}

	/**
	 * Number of enquiries waiting for an answer.
	 */
	public static function count_waiting(): int {
		return (int) ( wp_count_posts( self::POST_TYPE )->{ self::WAITING } ?? 0 );
	}

	/**
	 * Enquiries sent from an address, wherever they are.
	 *
	 * @param string $email Address.
	 * @return array<WP_Post>
	 */
	public static function sent_from( string $email ): array {
		return self::find(
			array(
				'meta_key'   => self::EMAIL, // phpcs:ignore WordPress.DB.SlowDBQuery -- Runs when somebody asks about their data.
				'meta_value' => $email, // phpcs:ignore WordPress.DB.SlowDBQuery -- As above.
			)
		);
	}

	/**
	 * Deletes enquiries older than a number of days, wherever they are.
	 *
	 * @param int $days Days.
	 */
	public static function delete_older_than( int $days ): void {
		self::delete( array( 'date_query' => array( array( 'before' => "{$days} days ago" ) ) ) );
	}

	/**
	 * Deletes every enquiry there is.
	 */
	public static function delete_all(): void {
		self::delete( array() );
	}

	/**
	 * Deletes enquiries for good. Reads only their numbers: after a wave of spam the texts would not
	 * fit in memory.
	 *
	 * @param array<string, mixed> $conditions Arguments for WP_Query.
	 */
	private static function delete( array $conditions ): void {
		foreach ( self::find( $conditions + array( 'fields' => 'ids' ) ) as $enquiry_id ) {
			wp_delete_post( $enquiry_id, true );
		}
	}

	/**
	 * Enquiries in every status, the trash included.
	 *
	 * @param array<string, mixed> $conditions Arguments for WP_Query.
	 * @return array<WP_Post|int>
	 */
	private static function find( array $conditions ): array {
		return get_posts(
			$conditions + array(
				'post_type'   => self::POST_TYPE,
				'post_status' => array_keys( get_post_stati() ),
				'nopaging'    => true,
			)
		);
	}
}

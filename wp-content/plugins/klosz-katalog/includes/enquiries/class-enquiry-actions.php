<?php
/**
 * What the owner can do with an enquiry.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use WP_Post;

/**
 * Reply to it, or mark it as answered.
 */
final class Enquiry_Actions {

	private const MOVE = 'klosz_move_enquiry';

	/**
	 * Hooks into the address the "mark as" links lead to.
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::MOVE, $this->move( ... ) );
	}

	/**
	 * Link that opens the owner's mail program with the address and the subject filled in.
	 *
	 * @param WP_Post $post Enquiry.
	 */
	public static function reply_link( WP_Post $post ): string {
		$enquiry = Inbox::read( $post );
		$subject = '' === $enquiry->lamp_name() ? get_bloginfo( 'name' ) : $enquiry->lamp_name();

		return sprintf(
			'<a href="%s">%s</a>',
			esc_url( 'mailto:' . $enquiry->email . '?subject=' . rawurlencode( 'Re: ' . $subject ) ),
			esc_html__( 'Reply by e-mail', 'klosz-katalog' )
		);
	}

	/**
	 * Link that moves the enquiry to the other state.
	 *
	 * @param WP_Post $post Enquiry.
	 */
	public static function move_link( WP_Post $post ): string {
		$is_waiting = Inbox::WAITING === $post->post_status;
		$address    = add_query_arg(
			array(
				'action'  => self::MOVE,
				'enquiry' => $post->ID,
				'state'   => $is_waiting ? Inbox::ANSWERED : Inbox::WAITING,
			),
			admin_url( 'admin-post.php' )
		);

		return sprintf(
			'<a href="%s">%s</a>',
			esc_url( wp_nonce_url( $address, self::MOVE . $post->ID ) ),
			$is_waiting ? esc_html__( 'Mark as answered', 'klosz-katalog' ) : esc_html__( 'Mark as waiting', 'klosz-katalog' )
		);
	}

	/**
	 * Moves an enquiry and returns to the list.
	 */
	private function move(): void {
		$enquiry_id = absint( $_GET['enquiry'] ?? 0 );
		check_admin_referer( self::MOVE . $enquiry_id );
		$state = sanitize_key( $_GET['state'] ?? '' );

		$is_known = Inbox::POST_TYPE === get_post_type( $enquiry_id ) && in_array( $state, array( Inbox::WAITING, Inbox::ANSWERED ), true );

		if ( ! $is_known || ! current_user_can( 'edit_post', $enquiry_id ) ) {
			wp_die( esc_html__( 'You cannot change this enquiry.', 'klosz-katalog' ), '', array( 'response' => 403 ) );
		}

		Inbox::move( $enquiry_id, $state );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . Inbox::POST_TYPE ) );
		exit;
	}
}

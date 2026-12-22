<?php
/**
 * One enquiry in the dashboard.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use WP_Post;

/**
 * One box to read and one with what to do next, instead of WordPress's box for publishing.
 */
final class Enquiry_Screen {

	/**
	 * Hooks into the screen of a single enquiry.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes_' . Inbox::POST_TYPE, $this->lay_out( ... ) );
	}

	/**
	 * Swaps the boxes.
	 */
	private function lay_out(): void {
		remove_meta_box( 'submitdiv', Inbox::POST_TYPE, 'side' );
		remove_meta_box( 'slugdiv', Inbox::POST_TYPE, 'normal' );
		wp_dequeue_script( 'autosave' );
		add_meta_box(
			'klosz-enquiry',
			__( 'What the customer wrote', 'klosz-katalog' ),
			$this->print_enquiry( ... ),
			Inbox::POST_TYPE,
			'normal',
			'high'
		);
		add_meta_box(
			'klosz-next',
			__( 'What next', 'klosz-katalog' ),
			$this->print_next_steps( ... ),
			Inbox::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Prints the whole enquiry.
	 *
	 * @param WP_Post $post Enquiry.
	 */
	private function print_enquiry( WP_Post $post ): void {
		$enquiry = Inbox::read( $post );
		$dial    = preg_replace( '/[^\d+]/', '', $enquiry->phone );
		$answers = array(
			__( 'Name', 'klosz-katalog' )    => esc_html( $enquiry->name ),
			__( 'E-mail', 'klosz-katalog' )  => $this->link( 'mailto:' . $enquiry->email, $enquiry->email ),
			__( 'Phone', 'klosz-katalog' )   => $this->link( 'tel:' . $dial, $enquiry->phone ),
			__( 'Lamp', 'klosz-katalog' )    => $this->link( (string) get_permalink( $enquiry->lamp_id ), $enquiry->lamp_name() ),
			__( 'Sent on', 'klosz-katalog' ) => esc_html( get_the_date( 'j F Y, H:i', $post ) ),
		);

		echo wp_kses_post( wpautop( esc_html( $enquiry->message ) ) );
		echo '<table class="form-table" role="presentation">';

		foreach ( array_filter( $answers ) as $label => $answer ) {
			printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), wp_kses_post( $answer ) );
		}

		echo '</table>';
	}

	/**
	 * Prints the buttons beside the enquiry.
	 *
	 * @param WP_Post $post Enquiry.
	 */
	private function print_next_steps( WP_Post $post ): void {
		$buttons = array(
			str_replace( '<a ', '<a class="button button-primary" ', Enquiry_Actions::reply_link( $post ) ),
			str_replace( '<a ', '<a class="button" ', Enquiry_Actions::move_link( $post ) ),
			str_replace(
				'<a ',
				'<a class="submitdelete" ',
				$this->link( (string) get_delete_post_link( $post ), __( 'Move to the trash', 'klosz-katalog' ) )
			),
		);

		echo wp_kses_post( '<p>' . implode( '</p><p>', $buttons ) . '</p>' );
	}

	/**
	 * A link, or '' when there is nothing to show.
	 *
	 * @param string $address Address.
	 * @param string $text    Text.
	 */
	private function link( string $address, string $text ): string {
		return '' === $text ? '' : sprintf( '<a href="%s">%s</a>', esc_url( $address ), esc_html( $text ) );
	}
}

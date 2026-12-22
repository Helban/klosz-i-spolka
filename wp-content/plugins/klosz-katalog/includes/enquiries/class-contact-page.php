<?php
/**
 * The page with the enquiry form, wherever the owner puts it.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use WP_Block;
use WP_Post;

/**
 * Lets a lamp's button lead to the form with the lamp already chosen.
 */
final class Contact_Page {

	private const PAGE  = 'klosz_contact_page';
	private const BLOCK = 'klosz/enquiry-form';

	/**
	 * Hooks into saving pages and offers the address to blocks.
	 */
	public function register(): void {
		add_action( 'save_post_page', $this->notice_the_form( ... ), 10, 2 );
		register_block_bindings_source(
			'klosz/enquiry-address',
			array(
				'label'              => __( 'Enquiry about this lamp', 'klosz-katalog' ),
				'get_value_callback' => $this->address_for_block( ... ),
				'uses_context'       => array( 'postId' ),
			)
		);
	}

	/**
	 * Whether the visitor is on the page with the form.
	 */
	public static function is_shown(): bool {
		return is_page( (int) get_option( self::PAGE ) ) && 0 !== (int) get_option( self::PAGE );
	}

	/**
	 * Remembers the page that holds the form.
	 *
	 * @param int     $page_id Saved page.
	 * @param WP_Post $page    Its content.
	 */
	private function notice_the_form( int $page_id, WP_Post $page ): void {
		if ( 'publish' === $page->post_status && has_block( self::BLOCK, $page ) ) {
			update_option( self::PAGE, $page_id );
		} elseif ( (int) get_option( self::PAGE ) === $page_id ) {
			delete_option( self::PAGE );
		}
	}

	/**
	 * Address of the form with the lamp chosen.
	 *
	 * @param array<string, mixed> $source_args Not used.
	 * @param WP_Block             $block       Button.
	 * @return ?string Null leaves the address written in the button.
	 */
	private function address_for_block( array $source_args, WP_Block $block ): ?string {
		$page_id = (int) get_option( self::PAGE );
		$lamp    = get_post( (int) ( $block->context['postId'] ?? 0 ) );

		if ( ! $page_id || ! $lamp ) {
			return null;
		}

		return add_query_arg( Form::LAMP_PARAMETER, $lamp->post_name, get_permalink( $page_id ) );
	}
}

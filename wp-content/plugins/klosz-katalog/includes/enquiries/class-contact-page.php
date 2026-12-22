<?php
/**
 * The page with the enquiry form, wherever the owner puts it.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use Klosz\Addresses;
use Klosz\Languages;
use WP_Block;

/**
 * Lets a lamp's button lead to the form with the lamp already chosen.
 */
final class Contact_Page {

	public const PAGE   = 'klosz_contact_page';
	private const BLOCK = 'klosz/enquiry-form';

	/**
	 * Hooks into saving pages and offers the address to blocks.
	 */
	public function register(): void {
		add_action( 'save_post_page', $this->find_the_form( ... ), 10, 0 );
		add_action( 'after_delete_post', $this->find_the_form( ... ), 10, 0 );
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
		$page_id = (int) get_option( self::PAGE );

		return 0 !== $page_id && is_page( Languages::versions_of( $page_id ) );
	}

	/**
	 * Remembers the page that holds the form. With forms on two pages the first one stays, and the
	 * other takes over when the first loses its form.
	 */
	private function find_the_form(): void {
		$remembered = get_post( (int) get_option( self::PAGE ) );

		if ( $remembered && 'publish' === $remembered->post_status && has_block( self::BLOCK, $remembered ) ) {
			return;
		}

		$pages = get_posts(
			array(
				'post_type'      => 'page',
				's'              => 'wp:' . self::BLOCK,
				'search_columns' => array( 'post_content' ),
				'posts_per_page' => 1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);

		if ( $pages ) {
			update_option( self::PAGE, $pages[0]->ID );
		} else {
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

		return add_query_arg( Addresses::parameter( Form::ABOUT ), $lamp->post_name, get_permalink( Languages::in_current( $page_id ) ) );
	}
}

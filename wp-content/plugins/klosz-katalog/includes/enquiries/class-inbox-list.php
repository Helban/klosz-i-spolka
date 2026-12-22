<?php
/**
 * The list of enquiries in the dashboard.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use WP_Post;

/**
 * A list to work through without opening each enquiry.
 */
final class Inbox_List {

	private const LAMP    = 'klosz_lamp';
	private const MESSAGE = 'klosz_message';
	private const STATE   = 'klosz_state';
	private const SENT    = 'klosz_sent';

	private const PREVIEW_LENGTH = 140;

	/**
	 * Hooks into the list and the menu.
	 */
	public function register(): void {
		add_filter( 'manage_' . Inbox::POST_TYPE . '_posts_columns', $this->choose_columns( ... ) );
		add_action( 'manage_' . Inbox::POST_TYPE . '_posts_custom_column', $this->print_column( ... ), 10, 2 );
		add_filter( 'list_table_primary_column', $this->put_actions_under_message( ... ), 10, 2 );
		add_filter( 'post_row_actions', $this->choose_row_actions( ... ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . Inbox::POST_TYPE, $this->choose_bulk_actions( ... ) );
		add_filter( 'display_post_states', $this->drop_repeated_state( ... ), 10, 2 );
		add_action( 'admin_print_styles-edit.php', $this->widen_message_column( ... ) );
		add_action( 'manage_posts_extra_tablenav', $this->print_recipient( ... ) );
		add_action( 'admin_menu', $this->show_waiting_in_menu( ... ), 99 );
	}

	/**
	 * Columns that let the owner decide without opening each enquiry.
	 *
	 * @param array<string, string> $columns Columns WordPress offers.
	 * @return array<string, string>
	 */
	private function choose_columns( array $columns ): array {
		return array(
			'cb'          => $columns['cb'],
			'title'       => __( 'Name', 'klosz-katalog' ),
			self::LAMP    => __( 'Lamp', 'klosz-katalog' ),
			self::MESSAGE => __( 'Enquiry', 'klosz-katalog' ),
			self::STATE   => __( 'Status', 'klosz-katalog' ),
			self::SENT    => __( 'Sent on', 'klosz-katalog' ),
		);
	}

	/**
	 * Prints one cell.
	 *
	 * @param string $column     Column name.
	 * @param int    $enquiry_id Post ID.
	 */
	private function print_column( string $column, int $enquiry_id ): void {
		$enquiry = Inbox::read( get_post( $enquiry_id ) );

		if ( self::LAMP === $column ) {
			echo esc_html( $enquiry->lamp_name() );
		} elseif ( self::MESSAGE === $column ) {
			// Not wp_trim_words(): it takes "<7 m, power >" for a tag and drops it.
			echo esc_html( mb_strimwidth( $enquiry->message, 0, self::PREVIEW_LENGTH, '…' ) );
		} elseif ( self::SENT === $column ) {
			echo esc_html( get_the_date( 'j F Y, H:i', $enquiry_id ) );
		} elseif ( self::STATE === $column ) {
			echo esc_html( get_post_status_object( get_post_status( $enquiry_id ) )->label );

			if ( Inbox::was_not_notified( $enquiry_id ) ) {
				echo '<br>' . esc_html__( 'The e-mail about it was not sent.', 'klosz-katalog' );
			}
		}
	}

	/**
	 * Gives the message more room than the short columns beside it.
	 */
	private function widen_message_column(): void {
		printf( '<style>.column-%s { width: 38%%; }</style>', esc_html( self::MESSAGE ) );
	}

	/**
	 * The links of a row go under the message, where they fit in one line.
	 *
	 * @param string $column Column with the links.
	 * @param string $screen Identifier of the list.
	 */
	private function put_actions_under_message( string $column, string $screen ): string {
		return 'edit-' . Inbox::POST_TYPE === $screen ? self::MESSAGE : $column;
	}

	/**
	 * Reply, mark as answered, or delete.
	 *
	 * @param array<string, string> $actions Links WordPress offers.
	 * @param WP_Post               $post    Enquiry, or any other post.
	 * @return array<string, string>
	 */
	private function choose_row_actions( array $actions, WP_Post $post ): array {
		if ( Inbox::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return $actions;
		}

		return array_filter(
			array(
				'reply' => Enquiry_Actions::reply_link( $post ),
				'move'  => Enquiry_Actions::move_link( $post ),
				'trash' => $actions['trash'] ?? '',
			)
		);
	}

	/**
	 * Bulk editing would offer categories and authors, which enquiries do not have.
	 *
	 * @param array<string, string> $actions Actions WordPress offers.
	 * @return array<string, string>
	 */
	private function choose_bulk_actions( array $actions ): array {
		unset( $actions['edit'] );

		return $actions;
	}

	/**
	 * The state has its own column; WordPress would repeat it after the name.
	 *
	 * @param array<string, string> $states States to print.
	 * @param WP_Post               $post   Enquiry, or any other post.
	 * @return array<string, string>
	 */
	private function drop_repeated_state( array $states, WP_Post $post ): array {
		return Inbox::POST_TYPE === $post->post_type ? array() : $states;
	}

	/**
	 * Says above the list where the e-mails go, because the setting itself is far away.
	 *
	 * @param string $place 'top' or 'bottom'.
	 */
	private function print_recipient( string $place ): void {
		if ( 'top' !== $place || Inbox::POST_TYPE !== get_current_screen()->post_type || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		printf(
			'<div class="alignleft actions" style="line-height:32px">%s <a href="%s">%s</a></div>',
			/* translators: %s: e-mail address. */
			esc_html( sprintf( __( 'E-mails about new enquiries go to %s.', 'klosz-katalog' ), Settings::recipient() ) ),
			esc_url( admin_url( 'options-general.php#' . Settings::RECIPIENT ) ),
			esc_html__( 'Change', 'klosz-katalog' )
		);
	}

	/**
	 * Puts the number of waiting enquiries next to the menu item, the way comments do it.
	 */
	private function show_waiting_in_menu(): void {
		$waiting = Inbox::count_waiting();

		if ( 0 === $waiting ) {
			return;
		}

		foreach ( $GLOBALS['menu'] as $position => $menu_entry ) {
			if ( 'edit.php?post_type=' . Inbox::POST_TYPE === $menu_entry[2] ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress offers no other way to add a number.
				$GLOBALS['menu'][ $position ][0] .= sprintf( ' <span class="awaiting-mod">%d</span>', $waiting );
			}
		}
	}
}

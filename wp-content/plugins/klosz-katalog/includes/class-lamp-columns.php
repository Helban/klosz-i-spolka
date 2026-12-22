<?php
/**
 * The list of lamps in the dashboard.
 *
 * @package Klosz
 */

namespace Klosz;

use WP_Query;

/**
 * Shows the photo and the main numbers next to each lamp's name.
 */
final class Lamp_Columns {

	private const PHOTO = 'klosz_photo';
	private const DATA  = 'klosz_data';
	private const ORDER = 'klosz_order';

	/**
	 * Hooks the columns into the lamp list.
	 */
	public function register(): void {
		add_filter( 'manage_' . Lamps::POST_TYPE . '_posts_columns', $this->add_columns( ... ) );
		add_action( 'pre_get_posts', $this->sort_like_the_catalogue( ... ) );
		add_filter( 'bulk_post_updated_messages', $this->name_things_in_messages( ... ) );
		add_action( 'admin_print_styles-edit.php', $this->print_photo_width( ... ) );
		add_action( 'manage_' . Lamps::POST_TYPE . '_posts_custom_column', $this->print_column( ... ), 10, 2 );
	}

	/**
	 * Puts the photo first and the numbers after the name.
	 *
	 * @param array<string, string> $columns Column titles by key.
	 * @return array<string, string>
	 */
	private function add_columns( array $columns ): array {
		$with_ours = array();

		foreach ( $columns as $key => $title ) {
			if ( 'title' === $key ) {
				$with_ours[ self::PHOTO ] = __( 'Photo', 'klosz-katalog' );
			}

			$with_ours[ $key ] = $title;

			if ( 'title' === $key ) {
				$with_ours[ self::DATA ]  = __( 'Power and size', 'klosz-katalog' );
				$with_ours[ self::ORDER ] = __( 'Position', 'klosz-katalog' );
			}
		}

		return $with_ours;
	}

	/**
	 * Keeps the photo column as narrow as the photo.
	 */
	private function print_photo_width(): void {
		printf( '<style>.column-%1$s, .column-%2$s { width: 80px; }</style>', esc_html( self::PHOTO ), esc_html( self::ORDER ) );
	}

	/**
	 * Prints one cell.
	 *
	 * @param string $column  Column key.
	 * @param int    $lamp_id Lamp in this row.
	 */
	private function print_column( string $column, int $lamp_id ): void {
		if ( self::PHOTO === $column ) {
			echo get_the_post_thumbnail( $lamp_id, array( 60, 60 ) );
		}

		if ( self::DATA === $column ) {
			echo esc_html( implode( ', ', ( new Lamp_Data( $lamp_id ) )->summary() ) );
		}

		if ( self::ORDER === $column ) {
			echo absint( get_post_field( 'menu_order', $lamp_id ) );
		}
	}

	/**
	 * Lists lamps in the order visitors see them, unless the owner sorted by a column.
	 *
	 * @param WP_Query $query Query about to run.
	 */
	private function sort_like_the_catalogue( WP_Query $query ): void {
		if ( is_admin() && $query->is_main_query() && Lamps::POST_TYPE === $query->get( 'post_type' ) && ! $query->get( 'orderby' ) ) {
			$query->set(
				'orderby',
				array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				)
			);
		}
	}

	/**
	 * "Moved to the trash" about a lamp or a project, not about "a post".
	 *
	 * @param array<string, array<string, string>> $messages Messages by post type.
	 * @return array<string, array<string, string>>
	 */
	private function name_things_in_messages( array $messages ): array {
		foreach ( array( Lamps::POST_TYPE, Projects::POST_TYPE ) as $post_type ) {
			$messages[ $post_type ] = array(
				/* translators: %s: number of entries. */
				'trashed'   => __( 'Moved to the trash: %s.', 'klosz-katalog' ),
				/* translators: %s: number of entries. */
				'untrashed' => __( 'Brought back from the trash: %s.', 'klosz-katalog' ),
				/* translators: %s: number of entries. */
				'deleted'   => __( 'Deleted for good: %s.', 'klosz-katalog' ),
				/* translators: %s: number of entries. */
				'updated'   => __( 'Saved: %s.', 'klosz-katalog' ),
				/* translators: %s: number of entries. */
				'locked'    => __( 'Not saved, somebody else is editing: %s.', 'klosz-katalog' ),
			);
		}

		return $messages;
	}
}

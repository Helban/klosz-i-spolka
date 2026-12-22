<?php
/**
 * The list of lamps in the dashboard.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Shows the photo and the main numbers next to each lamp's name.
 */
final class Lamp_Columns {

	private const PHOTO = 'klosz_photo';
	private const DATA  = 'klosz_data';

	/**
	 * Hooks the columns into the lamp list.
	 */
	public function register(): void {
		add_filter( 'manage_' . Lamps::POST_TYPE . '_posts_columns', $this->add_columns( ... ) );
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
				$with_ours[ self::DATA ] = __( 'Power and size', 'klosz-katalog' );
			}
		}

		return $with_ours;
	}

	/**
	 * Keeps the photo column as narrow as the photo.
	 */
	private function print_photo_width(): void {
		printf( '<style>.column-%s { width: 70px; }</style>', esc_html( self::PHOTO ) );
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
	}
}

<?php
/**
 * Ties the lamps in the picture of the room to the catalogue.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

/**
 * Names, prices and addresses of the lamps in the picture, from left to right.
 *
 * The picture shows six particular lamps, so the pairs are fixed. When the owner renames one, its
 * new name appears here; when he removes it, a plain description stays, without a link.
 *
 * @return array<string, array{name: string, price: string, url: string}>
 */
function klosz_room_lamps(): array {
	$in_picture = array(
		'zuraw'  => array( 'zuraw-160', 'Lampa do czytania' ),
		'tarcza' => array( 'tarcza-30', 'Kinkiet' ),
		'kopula' => array( 'kopula-60', 'Lampa nad stołem' ),
		'kula'   => array( 'kula-25', 'Szklana kula' ),
		'grzyb'  => array( 'grzyb-35', 'Lampa stołowa' ),
		'stozki' => array( 'stozek-16', 'Dwie małe lampy wiszące' ),
	);

	return array_map(
		static function ( array $lamp ): array {
			list( $slug, $description ) = $lamp;

			$post = post_type_exists( 'klosz_lamp' ) ? get_page_by_path( $slug, OBJECT, 'klosz_lamp' ) : null;

			if ( ! $post || 'publish' !== $post->post_status ) {
				return array(
					'name'  => $description,
					'price' => '',
					'url'   => '',
				);
			}

			return array(
				'name'  => html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5 ),
				'price' => post_password_required( $post ) ? '' : ( new Klosz\Lamp_Data( $post->ID ) )->price(),
				'url'   => get_permalink( $post ),
			);
		},
		$in_picture
	);
}

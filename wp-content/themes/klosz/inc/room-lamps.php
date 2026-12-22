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
		'zuraw'  => array( 'zuraw-160', __( 'Reading lamp', 'klosz' ) ),
		'tarcza' => array( 'tarcza-30', __( 'Wall lamp', 'klosz' ) ),
		'kopula' => array( 'kopula-60', __( 'Lamp over the table', 'klosz' ) ),
		'kula'   => array( 'kula-25', __( 'Glass globe', 'klosz' ) ),
		'grzyb'  => array( 'grzyb-35', __( 'Table lamp', 'klosz' ) ),
		'stozki' => array( 'stozek-16', __( 'Two small pendant lamps', 'klosz' ) ),
	);

	return array_map(
		static function ( array $lamp ): array {
			list( $slug, $description ) = $lamp;

			$post = post_type_exists( 'klosz_lamp' ) ? get_page_by_path( $slug, OBJECT, 'klosz_lamp' ) : null;

			// The slugs are Polish; a lamp nobody has translated keeps its description, without a link.
			if ( $post && klosz_has_languages() ) {
				$translated_id = pll_get_post( $post->ID );
				$post          = $translated_id ? get_post( $translated_id ) : null;
			}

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

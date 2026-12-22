<?php
/**
 * Fills an empty site with the demo's lamps and projects.
 *
 * Run inside WordPress: wp eval-file wp-content/site-content/seed.php --user=admin
 * Running it again updates the same entries instead of adding new ones.
 *
 * @package Klosz
 */

namespace Klosz\Seed;

use RuntimeException;
use Klosz\Lamps;
use Klosz\Projects;
use WP_Block_Patterns_Registry;

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/image.php';

/**
 * The entry with this slug, created or updated.
 *
 * @param array<string, mixed> $entry Arguments for wp_insert_post().
 */
function save_entry( array $entry ): int {
	$existing = get_page_by_path( $entry['post_name'], OBJECT, $entry['post_type'] );
	$entry   += array(
		'ID'          => $existing ? $existing->ID : 0,
		'post_status' => 'publish',
	);
	$entry_id = wp_insert_post( wp_slash( $entry ), true );

	if ( is_wp_error( $entry_id ) ) {
		throw new RuntimeException( esc_html( $entry['post_name'] . ': ' . $entry_id->get_error_message() ) );
	}

	return $entry_id;
}

/**
 * Puts a photo from the photos directory into the media library once.
 *
 * @param string $file_name File in content/photos.
 * @param string $alt       What the photo shows.
 */
function save_photo( string $file_name, string $alt ): int {
	$slug     = 'zdjecie-' . pathinfo( $file_name, PATHINFO_FILENAME );
	$existing = get_page_by_path( $slug, OBJECT, 'attachment' );

	if ( $existing ) {
		return $existing->ID;
	}

	$photo  = file_get_contents( __DIR__ . '/photos/' . $file_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	$upload = false === $photo ? array( 'error' => 'no such photo' ) : wp_upload_bits( $file_name, null, $photo );

	if ( $upload['error'] ) {
		throw new RuntimeException( esc_html( $file_name . ': ' . $upload['error'] ) );
	}

	$photo_id = wp_insert_attachment(
		array(
			'post_name'      => $slug,
			'post_title'     => $alt,
			'post_mime_type' => $upload['type'],
		),
		$upload['file'],
		0,
		true
	);

	if ( is_wp_error( $photo_id ) ) {
		throw new RuntimeException( esc_html( $file_name . ': ' . $photo_id->get_error_message() ) );
	}

	wp_update_attachment_metadata( $photo_id, wp_generate_attachment_metadata( $photo_id, $upload['file'] ) );
	update_post_meta( $photo_id, '_wp_attachment_image_alt', $alt );

	return $photo_id;
}

/**
 * Replaces all rows of a repeated field.
 *
 * @param int        $entry_id Post ID.
 * @param string     $field    Meta key.
 * @param array<int> $numbers  New rows.
 */
function save_rows( int $entry_id, string $field, array $numbers ): void {
	delete_post_meta( $entry_id, $field );

	foreach ( $numbers as $number ) {
		add_post_meta( $entry_id, $field, $number );
	}
}

/**
 * Block markup of plain paragraphs.
 *
 * @param array<string> $paragraphs Texts.
 */
function paragraphs( array $paragraphs ): string {
	return implode( "\n\n", array_map( static fn ( string $text ): string => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->", $paragraphs ) );
}

$klosz_content  = json_decode( file_get_contents( __DIR__ . '/content.json' ), true, 16, JSON_THROW_ON_ERROR ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
$klosz_kind_ids = array();
$klosz_lamp_ids = array();

foreach ( $klosz_content['kinds'] as $klosz_slug => $klosz_name ) {
	$klosz_term = term_exists( $klosz_slug, Lamps::KIND );

	if ( ! $klosz_term ) {
		$klosz_term = wp_insert_term( $klosz_name, Lamps::KIND, array( 'slug' => $klosz_slug ) );
	}

	if ( is_wp_error( $klosz_term ) ) {
		throw new RuntimeException( esc_html( $klosz_term->get_error_message() ) );
	}

	$klosz_kind_ids[ $klosz_slug ] = (int) $klosz_term['term_id'];
}

foreach ( $klosz_content['lamps'] as $klosz_order => $klosz_lamp ) {
	$klosz_id = save_entry(
		array(
			'post_type'    => Lamps::POST_TYPE,
			'post_name'    => $klosz_lamp['slug'],
			'post_title'   => $klosz_lamp['name'],
			'post_excerpt' => $klosz_lamp['excerpt'],
			'post_content' => paragraphs( $klosz_lamp['text'] ),
			'menu_order'   => 10 * ( $klosz_order + 1 ),
			'meta_input'   => array(
				Lamps::POWER    => $klosz_lamp['power'],
				Lamps::DIAMETER => $klosz_lamp['diameter'],
				Lamps::HEIGHT   => $klosz_lamp['height'],
				Lamps::PRICE    => $klosz_lamp['price'],
				Lamps::MATERIAL => $klosz_lamp['material'],
			),
		)
	);
	save_rows( $klosz_id, Lamps::COLOUR, $klosz_lamp['colours'] );
	wp_set_object_terms( $klosz_id, $klosz_kind_ids[ $klosz_lamp['kind'] ], Lamps::KIND );
	set_post_thumbnail( $klosz_id, save_photo( $klosz_lamp['slug'] . '.webp', $klosz_lamp['photo'] ) );
	$klosz_lamp_ids[ $klosz_lamp['slug'] ] = $klosz_id;
}

foreach ( $klosz_content['projects'] as $klosz_project ) {
	$klosz_id = save_entry(
		array(
			'post_type'    => Projects::POST_TYPE,
			'post_name'    => $klosz_project['slug'],
			'post_title'   => $klosz_project['name'],
			'post_excerpt' => $klosz_project['excerpt'],
			'post_content' => paragraphs( $klosz_project['text'] ),
			'meta_input'   => array(
				Projects::PLACE => $klosz_project['place'],
				Projects::YEAR  => $klosz_project['year'],
			),
		)
	);
	save_rows( $klosz_id, Projects::LAMP, array_map( static fn ( string $slug ): int => $klosz_lamp_ids[ $slug ], $klosz_project['lamps'] ) );
	set_post_thumbnail( $klosz_id, save_photo( $klosz_project['slug'] . '.webp', $klosz_project['photo'] ) );
}

// Pages and the post every fresh WordPress starts with.
foreach ( array( 'page' => array( 'sample-page', 'przykladowa-strona' ), 'post' => array( 'hello-world', 'witaj-swiecie' ) ) as $klosz_type => $klosz_slugs ) {
	foreach ( $klosz_slugs as $klosz_slug ) {
		$klosz_default = get_page_by_path( $klosz_slug, OBJECT, $klosz_type );

		if ( $klosz_default ) {
			wp_trash_post( $klosz_default->ID );
		}
	}
}

foreach ( $klosz_content['pages'] as $klosz_page ) {
	$klosz_sections = array_map(
		static fn ( string $slug ): string => WP_Block_Patterns_Registry::get_instance()->get_registered( 'klosz/' . $slug )['content'],
		$klosz_page['patterns']
	);
	$klosz_id       = save_entry(
		array(
			'post_type'    => 'page',
			'post_name'    => $klosz_page['slug'],
			'post_title'   => $klosz_page['name'],
			'post_content' => implode( "\n\n", array( ...$klosz_sections, paragraphs( $klosz_page['text'] ?? array() ) ) ),
		)
	);

	if ( $klosz_page['front'] ?? false ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $klosz_id );
	}
}

printf( "%d lamps, %d projects\n", count( $klosz_content['lamps'] ), count( $klosz_content['projects'] ) );

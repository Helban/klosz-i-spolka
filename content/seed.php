<?php
/**
 * Fills an empty site with the demo's lamps and projects.
 *
 * Run inside WordPress: wp eval-file wp-content/site-content/seed.php --user=admin
 * Running it again updates the same entries instead of adding new ones, and overwrites changes made
 * to them in the dashboard.
 *
 * @package Klosz
 */

namespace Klosz\Seed;

use RuntimeException;
use Klosz\Enquiries\Settings;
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
 * Puts a photo into the media library once; a changed file replaces the old one.
 *
 * @param string $path Photo to copy.
 * @param string $alt  What the photo shows.
 */
function save_photo( string $path, string $alt ): int {
	$file_name = basename( $path );
	$slug      = 'zdjecie-' . pathinfo( $file_name, PATHINFO_FILENAME );
	$existing  = get_page_by_path( $slug, OBJECT, 'attachment' );

	if ( $existing && md5_file( $path ) === md5_file( get_attached_file( $existing->ID ) ) ) {
		wp_update_post(
			array(
				'ID'         => $existing->ID,
				'post_title' => wp_slash( $alt ),
			)
		);
		update_post_meta( $existing->ID, '_wp_attachment_image_alt', wp_slash( $alt ) );

		return $existing->ID;
	}

	$photo  = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	$upload = false === $photo ? array( 'error' => 'no such photo' ) : wp_upload_bits( $file_name, null, $photo );

	if ( $upload['error'] ) {
		throw new RuntimeException( esc_html( $file_name . ': ' . $upload['error'] ) );
	}

	if ( $existing ) {
		wp_delete_attachment( $existing->ID, true );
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
	update_post_meta( $photo_id, '_wp_attachment_image_alt', wp_slash( $alt ) );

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
 * Block markup of a photo from the media library.
 *
 * @param int    $photo_id Attachment ID.
 * @param string $caption  Text under the photo, or ''.
 */
function photo_block( int $photo_id, string $caption = '' ): string {
	return sprintf(
		'<!-- wp:image {"id":%1$d,"sizeSlug":"full","linkDestination":"none"} -->' . "\n" .
		'<figure class="wp-block-image size-full"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/>%4$s</figure>' . "\n" .
		'<!-- /wp:image -->',
		$photo_id,
		esc_url( wp_get_attachment_url( $photo_id ) ),
		esc_attr( get_post_meta( $photo_id, '_wp_attachment_image_alt', true ) ),
		'' === $caption ? '' : '<figcaption class="wp-element-caption">' . esc_html( $caption ) . '</figcaption>'
	);
}

/**
 * Block markup of a gallery.
 *
 * @param array<int> $photo_ids Attachment IDs.
 */
function gallery_block( array $photo_ids ): string {
	return '<!-- wp:gallery {"columns":2,"linkTo":"none"} -->' . "\n" .
		'<figure class="wp-block-gallery has-nested-images columns-2 is-cropped">' . implode( "\n\n", array_map( photo_block( ... ), $photo_ids ) ) . "</figure>\n" .
		'<!-- /wp:gallery -->';
}

/**
 * A pattern with its photos moved to the media library, where the owner can swap them and
 * WordPress serves smaller copies to phones.
 *
 * @param string $slug Pattern name without the theme.
 */
function pattern_with_own_photos( string $slug ): string {
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'klosz/' . $slug );

	if ( null === $pattern ) {
		throw new RuntimeException( esc_html( "No pattern klosz/{$slug}: activate the klosz theme first." ) );
	}

	return preg_replace_callback(
		'~<!-- wp:image \{(?<settings>.*?)\} -->(?<before>.*?)<img src="[^"]*/(?<file>[^"/]+)" alt="(?<alt>[^"]*)"/>~s',
		static function ( array $image ): string {
			$photo_id = save_photo( get_theme_file_path( 'assets/photos/' . $image['file'] ), html_entity_decode( $image['alt'] ) );

			return sprintf(
				'<!-- wp:image {"id":%1$d,%2$s} -->%3$s<img src="%4$s" alt="%5$s" class="wp-image-%1$d"/>',
				$photo_id,
				$image['settings'],
				$image['before'],
				esc_url( wp_get_attachment_url( $photo_id ) ),
				$image['alt']
			);
		},
		$pattern['content']
	);
}

/**
 * Block markup of plain paragraphs.
 *
 * @param array<string> $paragraphs Texts.
 */
function paragraphs( array $paragraphs ): string {
	return implode( "\n\n", array_map( static fn ( string $text ): string => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->", $paragraphs ) );
}

if ( 'pl_PL' !== get_locale() || ! get_option( 'permalink_structure' ) ) {
	throw new RuntimeException( 'Install the Polish language and set the permalinks first, see "Deploy" in README.md.' );
}

$klosz_content  = json_decode( file_get_contents( __DIR__ . '/content.json' ), true, 16, JSON_THROW_ON_ERROR ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
$klosz_kind_ids = array();
$klosz_lamp_ids = array();

foreach ( $klosz_content['kinds'] as $klosz_kind ) {
	$klosz_texts = array(
		'name'        => $klosz_kind['name'],
		'slug'        => $klosz_kind['slug'],
		'description' => $klosz_kind['heading'],
	);
	$klosz_term  = term_exists( $klosz_kind['slug'], Lamps::KIND );
	$klosz_term  = $klosz_term
		? wp_update_term( (int) $klosz_term['term_id'], Lamps::KIND, $klosz_texts )
		: wp_insert_term( $klosz_kind['name'], Lamps::KIND, $klosz_texts );

	if ( is_wp_error( $klosz_term ) ) {
		throw new RuntimeException( esc_html( $klosz_term->get_error_message() ) );
	}

	$klosz_kind_ids[ $klosz_kind['slug'] ] = (int) $klosz_term['term_id'];
}

foreach ( $klosz_content['lamps'] as $klosz_order => $klosz_lamp ) {
	$klosz_text = paragraphs( $klosz_lamp['text'] );

	if ( isset( $klosz_lamp['second_photo'] ) ) {
		$klosz_photo_id = save_photo( __DIR__ . "/photos/{$klosz_lamp['slug']}-wnetrze.webp", $klosz_lamp['second_photo'] );
		$klosz_text    .= "\n\n" . photo_block( $klosz_photo_id, $klosz_lamp['second_photo'] );
	}

	$klosz_id = save_entry(
		array(
			'post_type'    => Lamps::POST_TYPE,
			'post_name'    => $klosz_lamp['slug'],
			'post_title'   => $klosz_lamp['name'],
			'post_excerpt' => $klosz_lamp['excerpt'],
			'post_content' => $klosz_text,
			'menu_order'   => 10 * ( $klosz_order + 1 ),
			'meta_input'   => array(
				Lamps::POWER    => $klosz_lamp['power'],
				Lamps::DIAMETER => $klosz_lamp['diameter'],
				Lamps::HEIGHT   => $klosz_lamp['height'],
				Lamps::PRICE    => $klosz_lamp['price'],
				Lamps::CORD     => $klosz_lamp['cord'] ?? 0,
				Lamps::MATERIAL => $klosz_lamp['material'],
				Lamps::SOURCE   => $klosz_lamp['source'],
				Lamps::LEAD     => $klosz_lamp['lead'],
			),
		)
	);
	save_rows( $klosz_id, Lamps::COLOUR, $klosz_lamp['colours'] );
	wp_set_object_terms( $klosz_id, $klosz_kind_ids[ $klosz_lamp['kind'] ], Lamps::KIND );
	set_post_thumbnail( $klosz_id, save_photo( __DIR__ . "/photos/{$klosz_lamp['slug']}.webp", $klosz_lamp['photo'] ) );
	$klosz_lamp_ids[ $klosz_lamp['slug'] ] = $klosz_id;
}

foreach ( $klosz_content['projects'] as $klosz_project ) {
	$klosz_gallery = array_map(
		static fn ( array $photo ): int => save_photo( __DIR__ . "/photos/{$photo['file']}.webp", $photo['alt'] ),
		$klosz_project['gallery']
	);
	$klosz_id      = save_entry(
		array(
			'post_type'    => Projects::POST_TYPE,
			'post_date'    => $klosz_project['date'],
			'post_name'    => $klosz_project['slug'],
			'post_title'   => $klosz_project['name'],
			'post_excerpt' => $klosz_project['excerpt'],
			'post_content' => paragraphs( $klosz_project['text'] ) . "\n\n" . gallery_block( $klosz_gallery ),
			'meta_input'   => array(
				Projects::PLACE => $klosz_project['place'],
				Projects::YEAR  => $klosz_project['year'],
			),
		)
	);
	save_rows( $klosz_id, Projects::LAMP, array_map( static fn ( string $slug ): int => $klosz_lamp_ids[ $slug ], $klosz_project['lamps'] ) );
	set_post_thumbnail( $klosz_id, save_photo( __DIR__ . "/photos/{$klosz_project['slug']}.webp", $klosz_project['photo'] ) );
}

// Pages and the post every fresh WordPress starts with.
foreach ( array( 'page' => array( 'sample-page', 'przykladowa-strona', 'privacy-policy' ), 'post' => array( 'hello-world', 'witaj-swiecie' ) ) as $klosz_type => $klosz_slugs ) {
	foreach ( $klosz_slugs as $klosz_slug ) {
		$klosz_default = get_page_by_path( $klosz_slug, OBJECT, $klosz_type );

		if ( $klosz_default ) {
			wp_trash_post( $klosz_default->ID );
		}
	}
}

foreach ( $klosz_content['pages'] as $klosz_page ) {
	$klosz_id = save_entry(
		array(
			'post_type'    => 'page',
			'post_name'    => $klosz_page['slug'],
			'post_title'   => $klosz_page['name'],
			'post_excerpt' => $klosz_page['excerpt'] ?? '',
			'post_content' => implode( "\n\n", array_map( pattern_with_own_photos( ... ), $klosz_page['patterns'] ) ),
		)
	);

	if ( $klosz_page['front'] ?? false ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $klosz_id );
	}

	if ( $klosz_page['privacy'] ?? false ) {
		update_option( 'wp_page_for_privacy_policy', $klosz_id );
	}
}

// The header shows the newest menu, so the owner edits it in Appearance > Editor > Navigation.
save_entry(
	array(
		'post_type'    => 'wp_navigation',
		'post_name'    => 'menu-glowne',
		'post_title'   => 'Menu główne',
		'post_content' => implode(
			"\n",
			array_map(
				static fn ( array $link ): string => '<!-- wp:navigation-link ' . wp_json_encode( $link + array( 'kind' => 'custom' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->',
				$klosz_content['menu']
			)
		),
	)
);

// The demo is open to everybody, so what strangers type into its form does not stay for long.
update_option( Settings::DAYS, 7 );
update_option( Settings::RECIPIENT, 'pracownia@kloszispolka.example' );
update_option( 'blogname', 'Klosz i Spółka' );
update_option( 'date_format', 'j F Y' );
update_option( 'time_format', 'H:i' );
update_option( 'timezone_string', 'Europe/Warsaw' );
update_option( 'blogdescription', $klosz_content['tagline'] );
update_option( 'klosz_share_photo', save_photo( __DIR__ . '/photos/udostepnianie.jpg', 'Pokój wieczorem, zapalone lampy' ) );
update_option( 'site_icon', save_photo( __DIR__ . '/photos/ikona.png', 'Lampa Kopuła, znak firmy Klosz i Spółka' ) );

printf( "%d lamps, %d projects\n", count( $klosz_content['lamps'] ), count( $klosz_content['projects'] ) );

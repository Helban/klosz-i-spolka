<?php
/**
 * What seed.php is made of: saving entries, photos and their versions in each language.
 *
 * @package Klosz
 */

namespace Klosz\Seed;

use RuntimeException;

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/image.php';

/**
 * An entry of content.json with its texts in one language. Numbers are written once, in Polish.
 *
 * @param array<string, mixed> $entry    Entry with translations under language codes.
 * @param string               $language Language code.
 * @return array<string, mixed>
 */
function in_language( array $entry, string $language ): array {
	return ( $entry[ $language ] ?? array() ) + $entry;
}

/**
 * Saves something in every language and ties the versions together.
 *
 * @param callable(string): int $save Saves the version in a given language and returns its post ID.
 * @return array<string, int> Post IDs by language code.
 */
function save_versions( callable $save ): array {
	$versions = array();

	foreach ( pll_languages_list() as $language ) {
		$versions[ $language ] = $save( $language );
	}

	pll_save_post_translations( $versions );

	return $versions;
}

/**
 * The entry with this slug, created or updated.
 *
 * @param array<string, mixed> $entry    Arguments for wp_insert_post().
 * @param string               $language Language code.
 */
function save_entry( array $entry, string $language ): int {
	$existing = get_page_by_path( $entry['post_name'], OBJECT, $entry['post_type'] );
	$entry   += array(
		'ID'          => $existing ? $existing->ID : 0,
		'post_status' => 'publish',
	);
	$entry_id = wp_insert_post( wp_slash( $entry ), true );

	if ( is_wp_error( $entry_id ) ) {
		throw new RuntimeException( esc_html( $entry['post_name'] . ': ' . $entry_id->get_error_message() ) );
	}

	pll_set_post_language( $entry_id, $language );

	return $entry_id;
}

/**
 * Puts a photo into the media library once, with a description in each language. A changed file
 * replaces the old one.
 *
 * @param string $path     Photo to copy.
 * @param string $alt      What the photo shows.
 * @param string $language Language of the description.
 */
function save_photo( string $path, string $alt, string $language ): int {
	$slug     = 'zdjecie-' . pathinfo( $path, PATHINFO_FILENAME );
	$existing = get_page_by_path( $slug, OBJECT, 'attachment' );

	if ( $existing && md5_file( $path ) !== md5_file( get_attached_file( $existing->ID ) ) ) {
		foreach ( array_unique( array( $existing->ID, ...array_values( pll_get_post_translations( $existing->ID ) ) ) ) as $old_photo_id ) {
			wp_delete_attachment( $old_photo_id, true );
		}

		$existing = null;
	}

	if ( $existing ) {
		$photo_id = $existing->ID;
	} else {
		$photo_id = upload_photo( $path, $slug );
		pll_set_post_language( $photo_id, $language );
	}

	$version_id = pll_get_post( $photo_id, $language );
	$version_id = $version_id ? $version_id : PLL()->model->post->create_media_translation( $photo_id, $language );

	wp_update_post(
		array(
			'ID'         => $version_id,
			'post_title' => wp_slash( $alt ),
		)
	);
	update_post_meta( $version_id, '_wp_attachment_image_alt', wp_slash( $alt ) );

	return $version_id;
}

/**
 * Copies a file to the media library.
 *
 * @param string $path Photo.
 * @param string $slug Slug of the new entry.
 */
function upload_photo( string $path, string $slug ): int {
	$file_name = basename( $path );
	$photo     = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	$upload    = false === $photo ? array( 'error' => 'no such photo' ) : wp_upload_bits( $file_name, null, $photo );

	if ( $upload['error'] ) {
		throw new RuntimeException( esc_html( $file_name . ': ' . $upload['error'] ) );
	}

	$photo_id = wp_insert_attachment(
		array(
			'post_name'      => $slug,
			'post_title'     => $slug,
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
 * Block markup of plain paragraphs.
 *
 * @param array<string> $paragraphs Texts.
 */
function paragraphs( array $paragraphs ): string {
	return implode( "\n\n", array_map( static fn ( string $text ): string => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->", $paragraphs ) );
}

/**
 * The theme's patterns, one after another, with texts and addresses in one language.
 *
 * @param array<string> $slugs    Pattern names without the theme.
 * @param string        $language Language code.
 */
function patterns( array $slugs, string $language ): string {
	$current       = PLL()->curlang;
	PLL()->curlang = PLL()->model->get_language( $language );
	$is_switched   = switch_to_locale( PLL()->curlang->locale );

	$markup = array_map( static fn ( string $slug ): string => pattern_with_own_photos( $slug, $language ), $slugs );

	PLL()->curlang = $current;

	if ( $is_switched ) {
		restore_previous_locale();
	}

	return implode( "\n\n", $markup );
}

/**
 * A pattern with its photos moved to the media library, where the owner can swap them and
 * WordPress serves smaller copies to phones.
 *
 * @param string $slug     Pattern name without the theme.
 * @param string $language Language code.
 */
function pattern_with_own_photos( string $slug, string $language ): string {
	// Not from the registry of patterns: it keeps the texts of the language that asked first.
	ob_start();
	include get_theme_file_path( "patterns/{$slug}.php" );

	return preg_replace_callback(
		'~<!-- wp:image \{(?<settings>.*?)\} -->(?<before>.*?)<img src="[^"]*/(?<file>[^"/]+)" alt="(?<alt>[^"]*)"/>~s',
		static function ( array $image ) use ( $language ): string {
			$photo_id = save_photo( get_theme_file_path( 'assets/photos/' . $image['file'] ), html_entity_decode( $image['alt'], ENT_QUOTES | ENT_HTML5 ), $language );

			return sprintf(
				'<!-- wp:image {"id":%1$d,%2$s} -->%3$s<img src="%4$s" alt="%5$s" class="wp-image-%1$d"/>',
				$photo_id,
				$image['settings'],
				$image['before'],
				esc_url( wp_get_attachment_url( $photo_id ) ),
				$image['alt']
			);
		},
		trim( ob_get_clean() )
	);
}

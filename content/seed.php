<?php
/**
 * Fills an empty site with the demo's lamps and projects, in every language of the site.
 *
 * Run inside WordPress, after languages.php: wp eval-file wp-content/site-content/seed.php --user=admin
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
use PLL_MO;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/functions.php';

/**
 * Saves the kinds of lamps.
 *
 * @param array<array<string, mixed>> $kinds Kinds from content.json.
 */
function save_kinds( array $kinds ): void {
	foreach ( $kinds as $kind ) {
		$versions = array();

		foreach ( pll_languages_list() as $language ) {
			$version = in_language( $kind, $language );
			$texts   = array(
				'name'        => $version['name'],
				'slug'        => $version['slug'],
				'description' => $version['heading'],
			);
			$term    = term_exists( $version['slug'], Lamps::KIND );
			$term    = $term ? wp_update_term( (int) $term['term_id'], Lamps::KIND, $texts ) : wp_insert_term( $version['name'], Lamps::KIND, $texts );

			if ( is_wp_error( $term ) ) {
				throw new RuntimeException( esc_html( $version['slug'] . ': ' . $term->get_error_message() ) );
			}

			$versions[ $language ] = (int) $term['term_id'];
			pll_set_term_language( $versions[ $language ], $language );
		}

		pll_save_term_translations( $versions );
	}
}

/**
 * Saves one version of a lamp.
 *
 * @param array<string, mixed> $lamp     Lamp from content.json.
 * @param int                  $position Position in the catalogue.
 * @param string               $language Language code.
 */
function save_lamp( array $lamp, int $position, string $language ): int {
	$version = in_language( $lamp, $language );
	$photos  = __DIR__ . '/photos/' . $lamp['slug'];
	$content = paragraphs( $version['text'] );

	if ( isset( $version['second_photo'] ) ) {
		$content .= "\n\n" . photo_block( save_photo( "{$photos}-wnetrze.webp", $version['second_photo'], $language ), $version['second_photo'] );
	}

	$lamp_id = save_entry(
		array(
			'post_type'    => Lamps::POST_TYPE,
			'post_name'    => $version['slug'],
			'post_title'   => $version['name'],
			'post_excerpt' => $version['excerpt'],
			'post_content' => $content,
			'menu_order'   => $position,
			'meta_input'   => array(
				Lamps::POWER    => $version['power'],
				Lamps::DIAMETER => $version['diameter'],
				Lamps::HEIGHT   => $version['height'],
				Lamps::PRICE    => $version['price'],
				Lamps::CORD     => $version['cord'] ?? 0,
				Lamps::MATERIAL => $version['material'],
				Lamps::SOURCE   => $version['source'],
				Lamps::LEAD     => $version['lead'],
			),
		),
		$language
	);
	$kind    = get_term_by( 'slug', $version['kind'], Lamps::KIND );
	save_rows( $lamp_id, Lamps::COLOUR, $version['colours'] );
	wp_set_object_terms( $lamp_id, pll_get_term( $kind->term_id, $language ), Lamps::KIND );
	set_post_thumbnail( $lamp_id, save_photo( "{$photos}.webp", $version['photo'], $language ) );

	return $lamp_id;
}

/**
 * Saves one version of a project.
 *
 * @param array<string, mixed> $project  Project from content.json.
 * @param string               $language Language code.
 */
function save_project( array $project, string $language ): int {
	$version    = in_language( $project, $language );
	$gallery    = array_map(
		static fn ( array $photo ): int => save_photo( __DIR__ . "/photos/{$photo['file']}.webp", $photo['alt'], $language ),
		$version['gallery']
	);
	$project_id = save_entry(
		array(
			'post_type'    => Projects::POST_TYPE,
			'post_date'    => $version['date'],
			'post_name'    => $version['slug'],
			'post_title'   => $version['name'],
			'post_excerpt' => $version['excerpt'],
			'post_content' => paragraphs( $version['text'] ) . "\n\n" . gallery_block( $gallery ),
			'meta_input'   => array(
				Projects::PLACE => $version['place'],
				Projects::YEAR  => $version['year'],
			),
		),
		$language
	);
	$lamp_ids   = array_map(
		static fn ( string $slug ): int => pll_get_post( get_page_by_path( $slug, OBJECT, Lamps::POST_TYPE )->ID, $language ),
		$version['lamps']
	);
	save_rows( $project_id, Projects::LAMP, $lamp_ids );
	set_post_thumbnail( $project_id, save_photo( __DIR__ . "/photos/{$project['slug']}.webp", $version['photo'], $language ) );

	return $project_id;
}

/**
 * Creates one version of a page without its content, unless it is there already. The pages link to each
 * other, so all of them need addresses before the first one is written.
 *
 * @param array<string, mixed> $page     Page from content.json.
 * @param string               $language Language code.
 */
function reserve_page( array $page, string $language ): int {
	$version  = in_language( $page, $language );
	$existing = get_page_by_path( $version['slug'] );

	return $existing ? $existing->ID : save_entry(
		array(
			'post_type'  => 'page',
			'post_name'  => $version['slug'],
			'post_title' => $version['name'],
		),
		$language
	);
}

/**
 * Saves one version of a page made of the theme's patterns.
 *
 * @param array<string, mixed> $page     Page from content.json.
 * @param string               $language Language code.
 */
function save_page( array $page, string $language ): int {
	$version = in_language( $page, $language );

	return save_entry(
		array(
			'post_type'    => 'page',
			'post_name'    => $version['slug'],
			'post_title'   => $version['name'],
			'post_excerpt' => $version['excerpt'] ?? '',
			'post_content' => patterns( $version['patterns'], $language ),
		),
		$language
	);
}

/**
 * Saves the menu of one language. The header shows the newest one in the language of the page; the
 * owner edits them in Appearance > Editor > Navigation.
 *
 * @param array<string, mixed> $menu     Menu from content.json.
 * @param string               $language Language code.
 */
function save_menu( array $menu, string $language ): int {
	$links = array_map(
		static fn ( array $link ): string => '<!-- wp:navigation-link ' . wp_json_encode( $link + array( 'kind' => 'custom' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->',
		$menu['links']
	);

	return save_entry(
		array(
			'post_type'    => 'wp_navigation',
			'post_name'    => $menu['slug'],
			'post_title'   => $menu['name'],
			// Seen only in the menu opened on a phone, which covers the switcher in the header.
			'post_content' => implode( "\n", $links ) . "\n" .
				'<!-- wp:polylang/navigation-language-switcher {"hide_current":true,"className":"only-in-open-menu"} /-->',
		),
		$language
	);
}

/**
 * Moves the pages and the post every fresh WordPress starts with to the trash.
 */
function clear_defaults(): void {
	$defaults = array(
		'page' => array( 'sample-page', 'przykladowa-strona', 'privacy-policy' ),
		'post' => array( 'hello-world', 'witaj-swiecie' ),
	);

	foreach ( $defaults as $post_type => $slugs ) {
		foreach ( $slugs as $slug ) {
			$default = get_page_by_path( $slug, OBJECT, $post_type );

			if ( $default ) {
				wp_trash_post( $default->ID );
			}
		}
	}
}

/**
 * Sets the site's description, one per language.
 *
 * @param array<string, string> $taglines Descriptions by language code.
 */
function save_tagline( array $taglines ): void {
	$original = $taglines[ pll_default_language() ];
	update_option( 'blogdescription', $original );

	foreach ( $taglines as $slug => $tagline ) {
		$language     = PLL()->model->get_language( $slug );
		$translations = new PLL_MO();
		$translations->import_from_db( $language );
		$translations->add_entry( $translations->make_entry( $original, $tagline ) );
		$translations->export_to_db( $language );
	}
}

if ( 'pl_PL' !== get_locale() || ! get_option( 'permalink_structure' ) ) {
	throw new RuntimeException( 'Install the Polish language and set the permalinks first, see "Deploy" in README.md.' );
}

if ( ! function_exists( 'pll_languages_list' ) || array( 'pl', 'en' ) !== pll_languages_list() ) {
	throw new RuntimeException( 'Run languages.php first, see "Deploy" in README.md.' );
}

$klosz_content = json_decode( file_get_contents( __DIR__ . '/content.json' ), true, 16, JSON_THROW_ON_ERROR ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.

save_kinds( $klosz_content['kinds'] );

foreach ( $klosz_content['lamps'] as $klosz_order => $klosz_lamp ) {
	save_versions( static fn ( string $language ): int => save_lamp( $klosz_lamp, 10 * ( $klosz_order + 1 ), $language ) );
}

foreach ( $klosz_content['projects'] as $klosz_project ) {
	save_versions( static fn ( string $language ): int => save_project( $klosz_project, $language ) );
}

clear_defaults();

foreach ( $klosz_content['pages'] as $klosz_page ) {
	save_versions( static fn ( string $language ): int => reserve_page( $klosz_page, $language ) );
}

foreach ( $klosz_content['pages'] as $klosz_page ) {
	$klosz_page_id = save_versions( static fn ( string $language ): int => save_page( $klosz_page, $language ) )['pl'];

	if ( $klosz_page['front'] ?? false ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $klosz_page_id );
	}

	if ( $klosz_page['privacy'] ?? false ) {
		update_option( 'wp_page_for_privacy_policy', $klosz_page_id );
	}
}

save_versions( static fn ( string $language ): int => save_menu( $klosz_content['menu'][ $language ], $language ) );
save_tagline( $klosz_content['tagline'] );

// The demo is open to everybody, so what strangers type into its form does not stay for long.
update_option( Settings::DAYS, 7 );
update_option( Settings::RECIPIENT, 'pracownia@kloszispolka.example' );
update_option( 'blogname', 'Klosz i Spółka' );
update_option( 'date_format', 'j F Y' );
update_option( 'time_format', 'H:i' );
update_option( 'timezone_string', 'Europe/Warsaw' );
update_option( 'klosz_share_photo', save_photo( __DIR__ . '/photos/udostepnianie.jpg', 'Pokój wieczorem, zapalone lampy', 'pl' ) );
update_option( 'site_icon', save_photo( __DIR__ . '/photos/ikona.png', 'Lampa Kopuła, znak firmy Klosz i Spółka', 'pl' ) );
// Polylang keeps the address of each language's front page, and that page has only now been chosen.
PLL()->model->clean_languages_cache();
flush_rewrite_rules();

printf( "%d lamps, %d projects, %d languages\n", count( $klosz_content['lamps'] ), count( $klosz_content['projects'] ), count( pll_languages_list() ) );

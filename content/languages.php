<?php
/**
 * Turns on the site's two languages: Polish at the domain's root, English under /en/.
 *
 * Run once inside WordPress, before seed.php: wp eval-file wp-content/site-content/languages.php --user=admin
 * Polylang loads its translation tools only when it starts with languages already there, so this
 * cannot be a part of the seed. Running it again changes nothing.
 *
 * @package Klosz
 */

namespace Klosz\Seed;

use PLL_Admin_Notices;
use RuntimeException;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'PLL' ) ) {
	throw new RuntimeException( 'Install and activate Polylang first, see "Deploy" in README.md.' );
}

$klosz_languages = array(
	array(
		'slug'       => 'pl',
		'locale'     => 'pl_PL',
		'name'       => 'Polski',
		'rtl'        => false,
		'term_group' => 0,
	),
	array(
		'slug'       => 'en',
		'locale'     => 'en_GB',
		'name'       => 'English',
		'rtl'        => false,
		'term_group' => 1,
	),
);

if ( array_diff( wp_list_pluck( $klosz_languages, 'locale' ), get_available_languages() ) ) {
	throw new RuntimeException( 'Install the language packs first: wp language core install pl_PL en_GB' );
}

PLL()->options->merge(
	array(
		// Polish addresses stay as they were before there was a second language.
		'force_lang'    => 1,
		'hide_default'  => true,
		'rewrite'       => true,
		'redirect_lang' => true,
		// Nobody is moved to another language because of the browser's settings.
		'browser'       => false,
		// Photos have descriptions, and those have to be translated.
		'media_support' => true,
		'sync'          => array( 'menu_order', 'post_date' ),
	)
);

foreach ( $klosz_languages as $klosz_language ) {
	if ( PLL()->model->languages->get( $klosz_language['slug'] ) ) {
		continue;
	}

	$klosz_added = PLL()->model->languages->add( $klosz_language );

	if ( is_wp_error( $klosz_added ) ) {
		throw new RuntimeException( esc_html( $klosz_language['slug'] . ': ' . $klosz_added->get_error_message() ) );
	}
}

PLL()->model->set_language_in_mass();
// The languages are ready; without this the dashboard keeps asking to run the setup wizard.
PLL_Admin_Notices::dismiss( 'wizard' );

printf( "Languages: %s\n", esc_html( implode( ', ', pll_languages_list() ) ) );

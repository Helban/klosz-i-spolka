<?php
/**
 * Theme setup: presentation only. Lamps, projects, their fields and filters live in the plugin.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/blocks.php';
require_once __DIR__ . '/inc/languages.php';
require_once __DIR__ . '/inc/navigation.php';
require_once __DIR__ . '/inc/room-lamps.php';
require_once __DIR__ . '/inc/typography.php';

add_filter( 'should_load_remote_block_patterns', '__return_false' );

add_action(
	'after_setup_theme',
	static function (): void {
		remove_theme_support( 'core-block-patterns' );
		add_editor_style( array( 'style.css', 'assets/editor.css' ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'klosz', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
		// Lets WordPress print the file inline instead of blocking the first paint with a request.
		wp_style_add_data( 'klosz', 'path', get_theme_file_path( 'style.css' ) );
	}
);

// Room for all styles of one page: by default WordPress stops at 40 kB and links the rest.
add_filter( 'styles_inline_size_limit', static fn (): int => 80 * KB_IN_BYTES );

add_action(
	'wp_head',
	static function (): void {
		foreach ( array( 'unbounded', 'figtree' ) as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( "assets/fonts/{$font}.woff2" ) )
			);
		}
	},
	1
);

add_action(
	'wp_head',
	static function (): void {
		echo '<meta name="theme-color" content="#0b1218">' . "\n";
	}
);

<?php
/**
 * Theme setup: presentation only. Lamps, projects, their fields and filters live in the plugin.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'should_load_remote_block_patterns', '__return_false' );

add_action(
	'after_setup_theme',
	static function (): void {
		remove_theme_support( 'core-block-patterns' );
		add_editor_style( 'style.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'klosz', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
		// Lets WordPress print the small file inline instead of blocking the first paint with a request.
		wp_style_add_data( 'klosz', 'path', get_theme_file_path( 'style.css' ) );
	}
);

add_action(
	'init',
	static function (): void {
		register_block_pattern_category( 'klosz', array( 'label' => 'Klosz i Spółka' ) );

		$manifest = get_theme_file_path( 'build/blocks-manifest.php' );

		if ( is_readable( $manifest ) ) {
			wp_register_block_types_from_metadata_collection( get_theme_file_path( 'build' ), $manifest );
		}

		// File name = block name with a dash for the slash; loaded only where the block is used.
		foreach ( glob( get_theme_file_path( 'assets/blocks/*.css' ) ) as $stylesheet ) {
			$file_name = basename( $stylesheet, '.css' );
			wp_enqueue_block_style(
				preg_replace( '/-/', '/', $file_name, 1 ),
				array(
					'handle' => 'klosz-' . $file_name,
					'src'    => get_theme_file_uri( 'assets/blocks/' . $file_name . '.css' ),
					'path'   => $stylesheet,
					'ver'    => wp_get_theme()->get( 'Version' ),
				)
			);
		}
	}
);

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

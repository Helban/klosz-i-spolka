<?php
/**
 * The theme's own block, styles of core blocks, and small corrections to what core blocks print.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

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
	'admin_notices',
	static function (): void {
		if ( current_user_can( 'switch_themes' ) && ! is_readable( get_theme_file_path( 'build/blocks-manifest.php' ) ) ) {
			wp_admin_notice(
				'Motyw Klosz i Spółka nie ma zbudowanych plików, więc pokój na stronie głównej się nie pokaże. ' .
				'Uruchom w repozytorium: npm ci && npm run build.',
				array( 'type' => 'error' )
			);
		}
	}
);

/*
 * In a project a photo can be enlarged. Elsewhere photos illustrate a page and clicking them
 * would only surprise.
 */
add_filter(
	'render_block_data',
	static function ( array $block ): array {
		if ( 'core/image' === $block['blockName'] && is_singular( 'klosz_project' ) ) {
			$block['attrs']['lightbox'] ??= array( 'enabled' => true );
		}

		return $block;
	}
);

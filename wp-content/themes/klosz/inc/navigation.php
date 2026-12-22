<?php
/**
 * Links: which one leads to the section the visitor is in, and where "/lampy/" is on a site that
 * lives in a subdirectory.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

/**
 * Directory the site lives in, without slashes at the ends; '' for a site at the domain's root.
 */
function klosz_home_directory(): string {
	// Not home_url(): in a theme file Polylang answers with the home page of the current language.
	return trim( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ), '/' );
}

/**
 * Path of an address inside the site, without slashes at the ends.
 *
 * @param string $address Full address or a path.
 */
function klosz_path_in_site( string $address ): string {
	$path = trim( (string) wp_parse_url( $address, PHP_URL_PATH ), '/' );
	$home = klosz_home_directory();

	return '' !== $home && str_starts_with( $path . '/', $home . '/' ) ? trim( substr( $path, strlen( $home ) ), '/' ) : $path;
}

/**
 * Path of the page being shown. The page of a kind of lamps belongs to the catalogue.
 */
function klosz_current_path(): string {
	if ( is_tax( 'klosz_lamp_kind' ) ) {
		return klosz_path_in_site( (string) get_post_type_archive_link( 'klosz_lamp' ) );
	}

	return klosz_path_in_site( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) );
}

add_filter(
	'render_block_data',
	static function ( array $block ): array {
		if ( 'core/navigation' === $block['blockName'] ) {
			$block['attrs']['ariaLabel'] ??= __( 'Main', 'klosz' );
		}

		return $block;
	}
);

/*
 * WordPress marks a menu link by comparing post IDs, and the catalogue and the projects are
 * archives without one.
 */
add_filter(
	'render_block_core/navigation-link',
	static function ( string $link_html, array $block ): string {
		$link_path = klosz_path_in_site( $block['attrs']['url'] ?? '' );
		$page_path = klosz_current_path();

		if ( '' === $link_path || ! str_starts_with( $page_path . '/', $link_path . '/' ) ) {
			return $link_html;
		}

		$tag = new WP_HTML_Tag_Processor( $link_html );

		if ( $tag->next_tag( 'a' ) ) {
			$tag->set_attribute( 'aria-current', $page_path === $link_path && ! is_tax() ? 'page' : 'true' );
		}

		return $tag->get_updated_html();
	},
	10,
	2
);

/*
 * Templates are plain HTML and cannot ask WordPress for an address, so their links start at the
 * domain's root. This moves them into the site's directory, when it has one.
 */
foreach ( array( 'core/paragraph', 'core/button', 'core/navigation-link' ) as $klosz_block ) {
	add_filter(
		"render_block_{$klosz_block}",
		static function ( string $html ): string {
			$home = klosz_home_directory();

			if ( '' === $home ) {
				return $html;
			}

			$tag = new WP_HTML_Tag_Processor( $html );

			while ( $tag->next_tag( 'a' ) ) {
				$address = (string) $tag->get_attribute( 'href' );

				if ( preg_match( '~^/(?!/)~', $address ) && ! str_starts_with( $address, "/{$home}/" ) ) {
					$tag->set_attribute( 'href', "/{$home}{$address}" );
				}
			}

			return $tag->get_updated_html();
		}
	);
}

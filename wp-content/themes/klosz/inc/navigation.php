<?php
/**
 * Marks the menu link of the section the visitor is in.
 *
 * WordPress compares post IDs, and the catalogue and the projects are archives without one.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'render_block_core/navigation-link',
	static function ( string $link_html, array $block ): string {
		$link_path = trim( (string) wp_parse_url( $block['attrs']['url'] ?? '', PHP_URL_PATH ), '/' );
		$page_path = trim( (string) wp_parse_url( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );

		if ( '' === $link_path || ! str_starts_with( $page_path . '/', $link_path . '/' ) ) {
			return $link_html;
		}

		$tag = new WP_HTML_Tag_Processor( $link_html );

		if ( $tag->next_tag( 'a' ) ) {
			$tag->set_attribute( 'aria-current', $page_path === $link_path ? 'page' : 'true' );
		}

		return $tag->get_updated_html();
	},
	10,
	2
);

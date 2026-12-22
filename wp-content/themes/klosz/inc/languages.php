<?php
/**
 * The site in more than one language: translations of the theme's own texts, addresses in the
 * language of the page, and parts of the page the owner writes separately for each language.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		load_theme_textdomain( 'klosz', get_theme_file_path( 'languages' ) );
	}
);

// The switchers are styled in assets/blocks; Polylang's own stylesheets would only hold the first paint.
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_deregister_style( 'pll-language-switcher' );
		wp_deregister_style( 'pll-navigation-language-switcher' );
	}
);

/**
 * Whether the site has languages and this page is in one of them.
 */
function klosz_has_languages(): bool {
	return function_exists( 'pll_current_language' ) && false !== pll_current_language();
}

/**
 * Address of a list or a page in the language of the page being printed.
 *
 * @param string $section Post type with a list of its own, or the slug of a page in the site's first language.
 */
function klosz_address( string $section ): string {
	if ( post_type_exists( $section ) ) {
		return (string) get_post_type_archive_link( $section );
	}

	$page    = get_page_by_path( $section );
	$page_id = $page && klosz_has_languages() ? pll_get_post( $page->ID ) : ( $page->ID ?? 0 );

	return $page_id && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : home_url( "/{$section}/" );
}

/*
 * parts/footer-en.html stands in for parts/footer.html on English pages, and so on for any part and
 * language. The owner edits each in Appearance > Editor > Patterns.
 */
add_filter(
	'render_block_data',
	static function ( array $block ): array {
		$is_translated = klosz_has_languages() && pll_current_language() !== pll_default_language();

		if ( 'core/template-part' !== $block['blockName'] || ! $is_translated ) {
			return $block;
		}

		$translated = ( $block['attrs']['slug'] ?? '' ) . '-' . pll_current_language();

		if ( get_block_template( get_stylesheet() . '//' . $translated, 'wp_template_part' ) ) {
			$block['attrs']['slug'] = $translated;
		}

		return $block;
	}
);

// The company's name leads to "/en" and WordPress moves that to "/en/": one trip to the server less.
add_filter(
	'render_block_core/site-title',
	static function ( string $title_html ): string {
		$tag = new WP_HTML_Tag_Processor( $title_html );

		if ( $tag->next_tag( 'a' ) ) {
			$tag->set_attribute( 'href', trailingslashit( (string) $tag->get_attribute( 'href' ) ) );
		}

		return $tag->get_updated_html();
	}
);

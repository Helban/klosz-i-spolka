<?php
/**
 * What the catalogue says about itself: its heading, its title and how many lamps it shows.
 *
 * @package Klosz
 */

namespace Klosz;

use WP_HTML_Tag_Processor;
use WP_Term;

/**
 * Keeps the texts around the list true while the visitor changes filters.
 */
final class Catalogue_Headings {

	/**
	 * Hooks into the blocks that print these texts.
	 */
	public function register(): void {
		add_filter( 'render_block_core/query-title', $this->print_heading( ... ) );
		add_filter( 'render_block_core/query-total', $this->print_count( ... ) );
		add_filter( 'document_title_parts', $this->title_page( ... ) );
	}

	/**
	 * Whether this page is the catalogue or the page of one kind.
	 */
	public static function is_catalogue(): bool {
		return is_post_type_archive( Lamps::POST_TYPE ) || is_tax( Lamps::KIND );
	}

	/**
	 * The catalogue's heading: "Lamps", or the kind's own, such as "Pendant lamps".
	 *
	 * The owner types it as the kind's description, because a name like "Pendant" fits a filter but
	 * not a heading.
	 */
	public static function heading(): string {
		$kind = get_term_by( 'slug', Catalogue::current_filters()->kind, Lamps::KIND );

		if ( ! $kind instanceof WP_Term ) {
			return __( 'Lamps', 'klosz-katalog' );
		}

		$description = trim( wp_strip_all_tags( $kind->description ) );

		return '' === $description ? $kind->name : $description;
	}

	/**
	 * Prints the heading inside a router region, so it follows the filters.
	 *
	 * @param string $html Heading as WordPress printed it.
	 */
	private function print_heading( string $html ): string {
		if ( ! self::is_catalogue() ) {
			return $html;
		}

		$tag = new WP_HTML_Tag_Processor( $html );
		$tag->next_tag();
		$tag->set_attribute( 'data-wp-interactive', 'klosz/lamp-filters' );
		$tag->set_attribute( 'data-wp-router-region', 'klosz/heading' );

		return preg_replace_callback(
			'/>[^<]*</',
			static fn (): string => '>' . esc_html( self::heading() ) . '<',
			$tag->get_updated_html(),
			1
		);
	}

	/**
	 * "8 lamps" instead of "Found 8 results"; nothing at zero, where a longer text follows.
	 *
	 * @param string $html Count as WordPress printed it.
	 */
	private function print_count( string $html ): string {
		if ( ! self::is_catalogue() ) {
			return $html;
		}

		$count = (int) $GLOBALS['wp_query']->found_posts;
		/* translators: %d: number of lamps. */
		$text = $count ? sprintf( _n( '%d lamp', '%d lamps', $count, 'klosz-katalog' ), $count ) : '';

		return sprintf( '<p class="wp-block-query-total">%s</p>', esc_html( $text ) );
	}

	/**
	 * Uses the same heading as the browser tab's title.
	 *
	 * @param array<string, string> $parts Parts of the title.
	 * @return array<string, string>
	 */
	private function title_page( array $parts ): array {
		if ( self::is_catalogue() ) {
			$parts['title'] = self::heading();
		}

		return $parts;
	}
}

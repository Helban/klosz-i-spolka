<?php
/**
 * Typesetting: what must not be split between lines, and long names.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

const KLOSZ_LONG_NAME = 22;

/**
 * Ties one-letter words to the next word, numbers to their units and both ends of a range.
 *
 * @param string $html Block as printed; tags stay untouched.
 */
function klosz_tie_words( string $html ): string {
	$parts = wp_html_split( $html );

	foreach ( $parts as $index => $part ) {
		if ( '' !== $part && '<' !== $part[0] ) {
			$tied = preg_replace(
				array(
					// Twice, because in "i w domu" the first match takes the space the second one needs.
					'/(^|[\s(„])([aiouwzAIOUWZ]) (?=\S)/u',
					'/(^|[\s\x{00A0}(„])([aiouwzAIOUWZ]) (?=\S)/u',
					'/(\d) (?=(?:cm|m|kg|K|W|zł|lat|metr\w*|tygodni\w*|weeks?|years?|am|pm)\b|\d{3}\b)/u',
					'/(PLN) (?=\d)/u',
					'/(\d)([–-])(?=\d)/u',
				),
				// The last one puts an invisible sign that forbids a break on both sides of "60–70" and "90-000".
				array( "$1$2\u{00A0}", "$1$2\u{00A0}", "$1\u{00A0}", "$1\u{00A0}", "$1\u{2060}$2\u{2060}" ),
				$part
			);

			// Null for text in a broken encoding, which is still better shown as it is.
			$parts[ $index ] = $tied ?? $part;
		}
	}

	return implode( '', $parts );
}

$klosz_texts = array(
	'core/paragraph',
	'core/heading',
	'core/list-item',
	'core/image',
	'core/post-title',
	'core/post-excerpt',
	'klosz/lamp-details',
);

foreach ( $klosz_texts as $klosz_block ) {
	add_filter( "render_block_{$klosz_block}", 'klosz_tie_words' );
}

add_filter(
	'render_block_core/post-title',
	static function ( string $title_html ): string {
		if ( ! is_singular( 'klosz_lamp' ) || mb_strlen( wp_strip_all_tags( $title_html ) ) <= KLOSZ_LONG_NAME ) {
			return $title_html;
		}

		$tag = new WP_HTML_Tag_Processor( $title_html );

		if ( $tag->next_tag( 'h1' ) ) {
			$tag->add_class( 'is-long' );
		}

		return $tag->get_updated_html();
	}
);

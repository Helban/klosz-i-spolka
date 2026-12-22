<?php
/**
 * Where the language switcher leads from a page on which the visitor has already chosen something.
 *
 * @package Klosz
 */

namespace Klosz;

use Klosz\Enquiries\Contact_Page;
use Klosz\Enquiries\Form;
use WP_HTML_Tag_Processor;

/**
 * Changing the language keeps the filters of the catalogue and the lamp in the enquiry form.
 */
final class Switcher_Links {

	/**
	 * The switcher in the header, and the one inside the menu opened on a phone.
	 */
	private const BLOCKS = array( 'polylang/language-switcher', 'polylang/navigation-language-switcher' );

	/**
	 * Hooks into Polylang's switchers.
	 */
	public function register(): void {
		add_filter( 'pll_the_language_link', $this->keep_choice( ... ), 10, 2 );

		foreach ( self::BLOCKS as $block ) {
			add_filter(
				"render_block_{$block}",
				fn ( string $html ): string => $this->follow_filters( $html, $block )
			);
		}
	}

	/**
	 * Adds the visitor's choice, in the words of the other language.
	 *
	 * @param string $address  Address of the page in the other language, or ''.
	 * @param string $language Its language.
	 */
	private function keep_choice( string $address, string $language ): string {
		if ( '' === $address ) {
			return '';
		}

		$choice = array();

		if ( Contact_Page::is_shown() ) {
			$choice = array( Form::ABOUT => $this->lamp_in( $language ) );
		} elseif ( Catalogue_Headings::is_catalogue() ) {
			$choice = $this->filters_in( $language );
		}

		foreach ( array_filter( $choice ) as $name => $chosen ) {
			$address = add_query_arg( Addresses::parameter( $name, $language ), Addresses::choice( $chosen, $language ), $address );
		}

		return $address;
	}

	/**
	 * Slug of the lamp the visitor is asking about, or '' when it has no version in that language.
	 *
	 * @param string $language Language code.
	 */
	private function lamp_in( string $language ): string {
		$lamp_id = pll_get_post( Form::shown()->lamp_id, $language );

		return $lamp_id && 'publish' === get_post_status( $lamp_id ) ? get_post_field( 'post_name', $lamp_id ) : '';
	}

	/**
	 * The filters, with the kind's slug in another language. The page of a kind has it in its path.
	 *
	 * @param string $language Language code.
	 * @return array<string, string>
	 */
	private function filters_in( string $language ): array {
		$filters = Catalogue::current_filters();
		$kind    = is_tax( Lamps::KIND ) ? false : get_term_by( 'slug', $filters->kind, Lamps::KIND );
		$kind_id = $kind ? pll_get_term( $kind->term_id, $language ) : 0;

		return array(
			Lamp_Filters::KIND     => $kind_id ? get_term( $kind_id, Lamps::KIND )->slug : '',
			Lamp_Filters::POWER    => $filters->power,
			Lamp_Filters::COLOUR   => $filters->colour,
			Lamp_Filters::DIAMETER => $filters->diameter,
		);
	}

	/**
	 * In the catalogue makes the switcher a router region, so its link changes with the filters.
	 *
	 * @param string $html  Switcher as Polylang printed it.
	 * @param string $block Block name.
	 */
	private function follow_filters( string $html, string $block ): string {
		$tag = new WP_HTML_Tag_Processor( $html );

		if ( ! Catalogue_Headings::is_catalogue() || ! $tag->next_tag() ) {
			return $html;
		}

		$tag->set_attribute( 'data-wp-interactive', 'klosz/lamp-filters' );
		$tag->set_attribute( 'data-wp-router-region', 'klosz/' . $block );

		return $tag->get_updated_html();
	}
}

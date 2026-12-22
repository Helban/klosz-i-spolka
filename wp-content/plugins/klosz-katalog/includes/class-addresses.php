<?php
/**
 * The words in the site's addresses, in each language.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Turns /en/lampy/?rodzaj=pendant into /en/lamps/?type=pendant. The code uses the Polish words, which
 * are the addresses of the site's first language.
 */
final class Addresses {

	/**
	 * Translated words by language and by the Polish word. A language missing here keeps the Polish ones.
	 */
	private const WORDS = array(
		'en' => array(
			'sections'   => array(
				'lampy'       => 'lamps',
				'realizacje'  => 'projects',
				'rodzaj-lamp' => 'lamp-type',
			),
			'parameters' => array(
				Lamp_Filters::KIND     => 'type',
				Lamp_Filters::POWER    => 'power',
				Lamp_Filters::COLOUR   => 'colour',
				Lamp_Filters::DIAMETER => 'diameter',
				Enquiries\Form::ABOUT  => 'lamp',
				Enquiries\Form::SENT   => 'sent',
			),
			'ranges'     => array(
				'do-10'    => 'up-to-10',
				'10-20'    => '10-20',
				'ponad-20' => 'over-20',
				'do-20'    => 'up-to-20',
				'20-40'    => '20-40',
				'ponad-40' => 'over-40',
			),
		),
	);

	/**
	 * Parameters that hold a range.
	 */
	private const WITH_RANGE = array( Lamp_Filters::POWER, Lamp_Filters::DIAMETER );

	private const AFTER_POLYLANG = 30;

	/**
	 * Hooks into the rules that read addresses and the filters that print them.
	 */
	public function register(): void {
		add_filter( 'rewrite_rules_array', $this->add_rules( ... ), self::AFTER_POLYLANG );
		add_filter( 'pll_post_type_link', $this->translate_link( ... ), 10, 2 );
		add_filter( 'pll_term_link', $this->translate_link( ... ), 10, 2 );
		add_filter( 'post_type_archive_link', $this->translate_archive_link( ... ), self::AFTER_POLYLANG );
		add_filter( 'pll_get_archive_url', $this->find_archive( ... ), 10, 2 );
	}

	/**
	 * Name of a parameter in another language.
	 *
	 * @param string  $polish   Polish name.
	 * @param ?string $language Language code; the language of the page being printed when left out.
	 */
	public static function parameter( string $polish, ?string $language = null ): string {
		return self::WORDS[ $language ?? Languages::current() ]['parameters'][ $polish ] ?? $polish;
	}

	/**
	 * An option of a filter in another language.
	 *
	 * @param string  $polish   Range as the code knows it, or a value that needs no translation.
	 * @param ?string $language Language code; the language of the page being printed when left out.
	 */
	public static function choice( string $polish, ?string $language = null ): string {
		return self::WORDS[ $language ?? Languages::current() ]['ranges'][ $polish ] ?? $polish;
	}

	/**
	 * What the visitor chose in the address, with the names and ranges the code knows. Words of
	 * another language choose nothing.
	 *
	 * @param array<string, mixed> $parameters Unslashed query parameters.
	 * @return array<string, mixed>
	 */
	public static function read( array $parameters ): array {
		$words = self::WORDS[ Languages::current() ] ?? null;

		if ( null === $words ) {
			return $parameters;
		}

		$known = array();

		foreach ( $words['parameters'] as $polish => $translated ) {
			if ( isset( $parameters[ $translated ] ) ) {
				$known[ $polish ] = $parameters[ $translated ];
			}
		}

		foreach ( array_intersect_key( $known, array_flip( self::WITH_RANGE ) ) as $name => $range ) {
			$known[ $name ] = (string) array_search( $range, $words['ranges'], true );
		}

		return $known;
	}

	/**
	 * Copies the rules Polylang made for /en/lampy/ to /en/lamps/. The originals stay, and their
	 * pages name the translated address as the canonical one.
	 *
	 * @param array<string, string> $rules Queries by pattern.
	 * @return array<string, string>
	 */
	private function add_rules( array $rules ): array {
		$translated = array();

		foreach ( array_keys( self::WORDS ) as $language ) {
			foreach ( $rules as $pattern => $query ) {
				// In Polylang's patterns the word follows a group of language codes: "(en)/lampy/".
				$copy = $this->translate_sections( $pattern, '\)/', $language );

				if ( $copy !== $pattern ) {
					$translated[ $copy ] = $query;
				}
			}
		}

		return $translated + $rules;
	}

	/**
	 * Translates the address of a lamp, a project or a kind.
	 *
	 * @param string $link     Address with the language in it.
	 * @param mixed  $language Polylang's language of the entry, or false when it has none.
	 */
	private function translate_link( string $link, mixed $language ): string {
		return is_object( $language ) ? $this->translate_sections( $link, "/{$language->slug}/", $language->slug ) : $link;
	}

	/**
	 * Translates the address of the catalogue or of the list of projects.
	 *
	 * @param string $link Address with the language of the current page in it.
	 */
	private function translate_archive_link( string $link ): string {
		$language = Languages::current();

		return $this->translate_sections( $link, "/{$language}/", $language );
	}

	/**
	 * Where the language switcher leads from a list. Polylang only swaps the language code, and would
	 * send visitors of /en/lamps/ to /lamps/.
	 *
	 * @param string $address  Address Polylang made.
	 * @param object $language Language to switch to.
	 */
	private function find_archive( string $address, object $language ): string {
		if ( ! is_post_type_archive( array( Lamps::POST_TYPE, Projects::POST_TYPE ) ) ) {
			return $address;
		}

		$section = get_queried_object()->has_archive;

		$section = self::WORDS[ $language->slug ]['sections'][ $section ] ?? $section;

		return trailingslashit( pll_home_url( $language->slug ) ) . $section . '/';
	}

	/**
	 * Replaces a section's Polish word that follows a given beginning.
	 *
	 * @param string $address  Address or a pattern of addresses.
	 * @param string $before   Regular expression of what stands before the word.
	 * @param string $language Language code.
	 */
	private function translate_sections( string $address, string $before, string $language ): string {
		foreach ( self::WORDS[ $language ]['sections'] ?? array() as $polish => $translated ) {
			$address = preg_replace( "~(?<={$before}){$polish}(?=/|$)~", $translated, $address, 1 );
		}

		return $address;
	}
}

<?php
/**
 * Lamps and projects in more than one language.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Works with Polylang, which keeps a separate entry for each language and ties them together.
 * Without that plugin the site has one language and nothing here changes anything.
 */
final class Languages {

	/**
	 * Fields that say the same in every language. The owner types them once; the other version of
	 * the entry follows. The remaining fields are texts to translate.
	 */
	private const SHARED = array(
		Lamps::POST_TYPE    => array( Lamps::POWER, Lamps::DIAMETER, Lamps::HEIGHT, Lamps::CORD, Lamps::PRICE, Lamps::COLOUR, self::PHOTO ),
		Projects::POST_TYPE => array( Projects::YEAR, Projects::LAMP, self::PHOTO ),
	);

	private const PHOTO     = '_thumbnail_id';
	private const OUR_FIELD = 'klosz_';

	/**
	 * Hooks into Polylang.
	 */
	public function register(): void {
		// The address says which language a page is in, so a visitor needs no cookie to remember it.
		if ( ! defined( 'PLL_COOKIE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Polylang's constant.
			define( 'PLL_COOKIE', false );
		}

		add_filter( 'pll_get_post_types', $this->add_translated_types( ... ) );
		add_filter( 'pll_get_taxonomies', $this->add_kinds( ... ) );
		add_filter( 'pll_copy_taxonomies', $this->add_kinds( ... ) );
		add_filter( 'pll_copy_post_metas', $this->choose_shared_fields( ... ), 10, 3 );
		add_filter( 'pll_translate_post_meta', $this->translate_used_lamp( ... ), 10, 3 );
		add_filter( 'rest_' . Lamps::POST_TYPE . '_query', $this->offer_one_language( ... ) );
		add_filter( 'rest_' . Lamps::KIND . '_query', $this->offer_one_language( ... ) );
	}

	/**
	 * Code of the language of the page being printed, such as "en"; '' when the site has only one.
	 */
	public static function current(): string {
		return function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '';
	}

	/**
	 * The same entry in the language of the page being printed, or the entry itself when nobody has
	 * published a translation.
	 *
	 * @param int $post_id Post ID in any language.
	 */
	public static function in_current( int $post_id ): int {
		$translated_id = function_exists( 'pll_get_post' ) ? pll_get_post( $post_id ) : 0;

		return $translated_id && 'publish' === get_post_status( $translated_id ) ? $translated_id : $post_id;
	}

	/**
	 * The entry in every language it exists in, the given one included.
	 *
	 * @param int $post_id Post ID in any language.
	 * @return array<int>
	 */
	public static function versions_of( int $post_id ): array {
		$versions = function_exists( 'pll_get_post_translations' ) ? pll_get_post_translations( $post_id ) : array();

		return array_values( array_unique( array( $post_id, ...array_values( $versions ) ) ) );
	}

	/**
	 * Gives languages to lamps, projects and menus, whatever is ticked in Polylang's settings.
	 *
	 * @param array<string, string> $post_types Translated post types.
	 * @return array<string, string>
	 */
	private function add_translated_types( array $post_types ): array {
		$ours = array( Lamps::POST_TYPE, Projects::POST_TYPE, 'wp_navigation' );

		return $post_types + array_combine( $ours, $ours );
	}

	/**
	 * Gives languages to kinds of lamps, and the matching kind to the other version of a lamp.
	 *
	 * @param array<string> $taxonomies Translated taxonomies.
	 * @return array<string>
	 */
	private function add_kinds( array $taxonomies ): array {
		$taxonomies[ Lamps::KIND ] = Lamps::KIND;

		return $taxonomies;
	}

	/**
	 * A new version of an entry starts with a copy of all fields, so there is something to translate
	 * from. Later only the shared ones follow each other, and only those the saved version has: Polylang
	 * would delete the rest from the other one, and a version added by hand starts without any.
	 *
	 * @param array<string> $fields  Meta keys Polylang wants to copy.
	 * @param bool          $is_sync Whether both versions exist already.
	 * @param int           $from    Entry the fields come from.
	 * @return array<string>
	 */
	private function choose_shared_fields( array $fields, bool $is_sync, int $from ): array {
		$shared = self::SHARED[ get_post_type( $from ) ] ?? null;

		if ( null === $shared || ! $is_sync ) {
			return $fields;
		}

		$not_ours = array_filter( $fields, static fn ( string $field ): bool => ! str_starts_with( $field, self::OUR_FIELD ) );

		$filled = array_filter( $shared, static fn ( string $field ): bool => metadata_exists( 'post', $from, $field ) );

		return array( ...$not_ours, ...$filled );
	}

	/**
	 * Lists in the editor offer lamps and kinds in the language of the entry being edited. Polylang
	 * sends that language with the request, but its free version does not use it.
	 *
	 * @param array<string, mixed> $query Arguments of the query behind the list.
	 * @return array<string, mixed>
	 */
	private function offer_one_language( array $query ): array {
		$language = self::current();

		return '' === $language ? $query : array( 'lang' => $language ) + $query;
	}

	/**
	 * A project in English uses the English versions of its lamps. A lamp without one stays as it is
	 * and appears once somebody translates it.
	 *
	 * @param mixed  $content  Field about to be copied.
	 * @param string $field    Meta key.
	 * @param string $language Language of the version that receives it.
	 * @return mixed
	 */
	private function translate_used_lamp( mixed $content, string $field, string $language ): mixed {
		if ( Projects::LAMP !== $field ) {
			return $content;
		}

		$translated_id = pll_get_post( (int) $content, $language );

		return $translated_id ? $translated_id : $content;
	}
}

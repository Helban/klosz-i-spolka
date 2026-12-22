<?php
/**
 * Shared set-up of the catalogue tests.
 *
 * @package Klosz
 */

use Klosz\Lamps;

/**
 * Creates lamps and reads the catalogue as a visitor.
 */
abstract class Catalogue_Test_Case extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		$this->set_permalink_structure( '/%postname%/' );
		( new Lamps() )->register();
		flush_rewrite_rules();
	}

	/**
	 * Creates a published lamp.
	 *
	 * @param string               $name    Name of the lamp.
	 * @param array<string, float> $numbers Numeric fields by meta key.
	 * @param array<int>           $colours Colour temperatures.
	 * @param string               $kind    Slug of its kind, or ''.
	 */
	protected function create_lamp( string $name, array $numbers = array(), array $colours = array(), string $kind = '' ): int {
		$lamp_id = self::factory()->post->create(
			array(
				'post_type'  => Lamps::POST_TYPE,
				'post_title' => $name,
				'meta_input' => $numbers,
			)
		);

		foreach ( $colours as $kelvin ) {
			add_post_meta( $lamp_id, Lamps::COLOUR, $kelvin );
		}

		if ( '' !== $kind ) {
			$term = term_exists( $kind, Lamps::KIND ) ?: wp_insert_term( $kind, Lamps::KIND ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Reads as "find or create".
			wp_set_object_terms( $lamp_id, (int) $term['term_id'], Lamps::KIND );
		}

		return $lamp_id;
	}

	/**
	 * Names of the lamps a visitor sees at an address, in order.
	 *
	 * @param string $query Query string without the question mark.
	 * @return array<string>
	 */
	protected function lamps_at( string $query = '' ): array {
		$this->go_to( home_url( '/lampy/' . ( '' === $query ? '' : '?' . $query ) ) );

		return wp_list_pluck( $GLOBALS['wp_query']->posts, 'post_title' );
	}
}

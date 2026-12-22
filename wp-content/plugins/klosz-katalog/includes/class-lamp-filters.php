<?php
/**
 * The visitor's choice in the catalogue, read from the address.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Accepts only values the form offers; anything else in the address is ignored.
 */
final class Lamp_Filters {

	public const KIND     = 'rodzaj';
	public const POWER    = 'moc';
	public const COLOUR   = 'barwa';
	public const DIAMETER = 'srednica';

	/**
	 * Watts, both ends included. Fields keep one decimal, so ranges meet without a gap.
	 */
	private const POWER_RANGES = array(
		'do-10'    => array( 0.1, 10 ),
		'10-20'    => array( 10.1, 20 ),
		'ponad-20' => array( 20.1, Fields::LARGEST_NUMBER ),
	);

	/**
	 * Centimetres, both ends included.
	 */
	private const DIAMETER_RANGES = array(
		'do-20'    => array( 0.1, 20 ),
		'20-40'    => array( 20.1, 40 ),
		'ponad-40' => array( 40.1, Fields::LARGEST_NUMBER ),
	);

	/**
	 * Holds the accepted choice.
	 *
	 * @param string $kind     Slug of a kind of lamp, or ''.
	 * @param string $power    Key of a power range, or ''.
	 * @param string $colour   Colour temperature in kelvins, or ''.
	 * @param string $diameter Key of a diameter range, or ''.
	 */
	private function __construct(
		public readonly string $kind,
		public readonly string $power,
		public readonly string $colour,
		public readonly string $diameter
	) {}

	/**
	 * Reads the choice from query parameters.
	 *
	 * @param array<string, mixed> $parameters Unslashed query parameters.
	 */
	public static function from_parameters( array $parameters ): self {
		$kind = self::text( $parameters, self::KIND );

		return new self(
			get_term_by( 'slug', $kind, Lamps::KIND ) ? $kind : '',
			self::one_of( self::text( $parameters, self::POWER ), array_keys( self::POWER_RANGES ) ),
			self::one_of( self::text( $parameters, self::COLOUR ), array_map( 'strval', Lamps::COLOURS ) ),
			self::one_of( self::text( $parameters, self::DIAMETER ), array_keys( self::DIAMETER_RANGES ) )
		);
	}

	/**
	 * The same choice with one filter changed.
	 *
	 * @param string $name   Parameter name.
	 * @param string $choice Value the form offers, or '' for "any".
	 */
	public function with( string $name, string $choice ): self {
		return new self(
			self::KIND === $name ? $choice : $this->kind,
			self::POWER === $name ? $choice : $this->power,
			self::COLOUR === $name ? $choice : $this->colour,
			self::DIAMETER === $name ? $choice : $this->diameter
		);
	}

	/**
	 * Whether a lamp meets the choice. Says the same as tax_query() and meta_query() together, but
	 * about a lamp already loaded, so the form can test every option without a query for each.
	 *
	 * @param int $lamp_id Post ID of the lamp.
	 */
	public function accept( int $lamp_id ): bool {
		$colours = Fields::repeated( $lamp_id, Lamps::COLOUR );

		return ( '' === $this->kind || in_array( $this->kind, self::kinds_of( $lamp_id ), true ) )
			&& ( '' === $this->colour || in_array( (int) $this->colour, $colours, true ) )
			&& ( '' === $this->power || self::is_between( $lamp_id, Lamps::POWER, self::POWER_RANGES[ $this->power ] ) )
			&& ( '' === $this->diameter || self::is_between( $lamp_id, Lamps::DIAMETER, self::DIAMETER_RANGES[ $this->diameter ] ) );
	}

	/**
	 * Whether the visitor narrowed the catalogue at all.
	 */
	public function are_active(): bool {
		return '' !== $this->kind . $this->power . $this->colour . $this->diameter;
	}

	/**
	 * Conditions on the kind of lamp for WP_Query.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function tax_query(): array {
		if ( '' === $this->kind ) {
			return array();
		}

		return array(
			array(
				'taxonomy' => Lamps::KIND,
				'field'    => 'slug',
				'terms'    => $this->kind,
			),
		);
	}

	/**
	 * Conditions on the lamp's fields for WP_Query.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function meta_query(): array {
		$conditions = array();

		if ( '' !== $this->power ) {
			$conditions[] = self::between( Lamps::POWER, self::POWER_RANGES[ $this->power ] );
		}

		if ( '' !== $this->diameter ) {
			$conditions[] = self::between( Lamps::DIAMETER, self::DIAMETER_RANGES[ $this->diameter ] );
		}

		if ( '' !== $this->colour ) {
			$conditions[] = array(
				'key'   => Lamps::COLOUR,
				'value' => $this->colour,
			);
		}

		return $conditions;
	}

	/**
	 * Labels of the power ranges, in the order the form shows them.
	 *
	 * @return array<string, string>
	 */
	public static function power_labels(): array {
		return array(
			'do-10'    => __( 'up to 10 W', 'klosz-katalog' ),
			'10-20'    => __( '10 to 20 W', 'klosz-katalog' ),
			'ponad-20' => __( 'over 20 W', 'klosz-katalog' ),
		);
	}

	/**
	 * Labels of the diameter ranges.
	 *
	 * @return array<string, string>
	 */
	public static function diameter_labels(): array {
		return array(
			'do-20'    => __( 'up to 20 cm', 'klosz-katalog' ),
			'20-40'    => __( '20 to 40 cm', 'klosz-katalog' ),
			'ponad-40' => __( 'over 40 cm', 'klosz-katalog' ),
		);
	}

	/**
	 * A numeric range condition.
	 *
	 * @param string                    $field Meta key.
	 * @param array{0: float, 1: float} $range Lowest and highest accepted number.
	 * @return array<string, mixed>
	 */
	private static function between( string $field, array $range ): array {
		return array(
			'key'     => $field,
			'value'   => $range,
			'compare' => 'BETWEEN',
			'type'    => 'DECIMAL(10,1)',
		);
	}

	/**
	 * Whether a lamp's number lies in a range.
	 *
	 * @param int                       $lamp_id Post ID of the lamp.
	 * @param string                    $field   Meta key.
	 * @param array{0: float, 1: float} $range   Lowest and highest accepted number.
	 */
	private static function is_between( int $lamp_id, string $field, array $range ): bool {
		$number = round( (float) get_post_meta( $lamp_id, $field, true ), 1 );

		return $number >= $range[0] && $number <= $range[1];
	}

	/**
	 * Slugs of the lamp's kinds and of the kinds they belong to.
	 *
	 * @param int $lamp_id Post ID of the lamp.
	 * @return array<string>
	 */
	private static function kinds_of( int $lamp_id ): array {
		$slugs = array();
		$terms = get_the_terms( $lamp_id, Lamps::KIND );

		foreach ( is_array( $terms ) ? $terms : array() as $kind ) {
			$slugs[] = $kind->slug;

			foreach ( get_ancestors( $kind->term_id, Lamps::KIND, 'taxonomy' ) as $parent_id ) {
				$slugs[] = get_term( $parent_id, Lamps::KIND )->slug;
			}
		}

		return $slugs;
	}

	/**
	 * A parameter as a slug; arrays and missing parameters read as ''.
	 *
	 * @param array<string, mixed> $parameters Query parameters.
	 * @param string               $name       Parameter name.
	 */
	private static function text( array $parameters, string $name ): string {
		$raw = $parameters[ $name ] ?? '';

		return is_string( $raw ) ? sanitize_title( $raw ) : '';
	}

	/**
	 * The value when the form offers it, '' otherwise.
	 *
	 * @param string        $chosen  Value from the address.
	 * @param array<string> $offered Values the form offers.
	 */
	private static function one_of( string $chosen, array $offered ): string {
		return in_array( $chosen, $offered, true ) ? $chosen : '';
	}
}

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
			term_exists( $kind, Lamps::KIND ) ? $kind : '',
			self::one_of( self::text( $parameters, self::POWER ), array_keys( self::POWER_RANGES ) ),
			self::one_of( self::text( $parameters, self::COLOUR ), array_map( 'strval', Lamps::COLOURS ) ),
			self::one_of( self::text( $parameters, self::DIAMETER ), array_keys( self::DIAMETER_RANGES ) )
		);
	}

	/**
	 * The same choice with one filter changed.
	 *
	 * @param string $name   Parameter name.
	 * @param string $choice New value, or '' for "any".
	 */
	public function with( string $name, string $choice ): self {
		return self::from_parameters(
			array(
				self::KIND     => $this->kind,
				self::POWER    => $this->power,
				self::COLOUR   => $this->colour,
				self::DIAMETER => $this->diameter,
				$name          => $choice,
			)
		);
	}

	/**
	 * Whether any published lamp meets the choice.
	 */
	public function find_anything(): bool {
		// phpcs:disable WordPress.DB.SlowDBQuery -- A catalogue of tens of lamps, and WordPress caches the answer.
		$found = get_posts(
			array(
				'post_type'      => Lamps::POST_TYPE,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'tax_query'      => $this->tax_query(),
				'meta_query'     => $this->meta_query(),
			)
		);
		// phpcs:enable

		return array() !== $found;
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

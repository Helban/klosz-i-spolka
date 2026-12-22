<?php
/**
 * A lamp's fields as text for people.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Formats the numbers with their units; fields left empty are skipped.
 */
final class Lamp_Data {

	/**
	 * Works on one lamp.
	 *
	 * @param int $lamp_id Post ID of the lamp.
	 */
	public function __construct( private readonly int $lamp_id ) {}

	/**
	 * Power and the size that tells most, for a card or a list row.
	 *
	 * @return array<int, string>
	 */
	public function summary(): array {
		$power = $this->number( Lamps::POWER );

		/* translators: %s: power in watts. */
		$power_text = $power ? sprintf( __( '%s W', 'klosz-katalog' ), $power ) : '';

		return array_values( array_filter( array( $power_text, $this->main_size() ) ) );
	}

	/**
	 * Everything known about the lamp, for its own page.
	 *
	 * @return array<string, string> Texts by label.
	 */
	public function details(): array {
		$power = $this->number( Lamps::POWER );

		return array_filter(
			array(
				/* translators: %s: power in watts. */
				__( 'Power', 'klosz-katalog' )           => $power ? sprintf( __( '%s W', 'klosz-katalog' ), $power ) : '',
				__( 'Colour of light', 'klosz-katalog' ) => $this->colours(),
				__( 'Light source', 'klosz-katalog' )    => $this->text( Lamps::SOURCE ),
				__( 'Diameter', 'klosz-katalog' )        => $this->length( Lamps::DIAMETER ),
				__( 'Height', 'klosz-katalog' )          => $this->length( Lamps::HEIGHT ),
				__( 'Cable', 'klosz-katalog' )           => $this->length( Lamps::CORD ),
				__( 'Material', 'klosz-katalog' )        => $this->text( Lamps::MATERIAL ),
				__( 'Lead time', 'klosz-katalog' )       => $this->text( Lamps::LEAD ),
			)
		);
	}

	/**
	 * The price "from", or '' when the owner gave none.
	 */
	public function price(): string {
		$price = $this->number( Lamps::PRICE );

		/* translators: %s: price in zlotys. */
		return $price ? sprintf( __( 'from PLN %s', 'klosz-katalog' ), $price ) : '';
	}

	/**
	 * The price as a plain number for search engines, 0 when not given.
	 */
	public function price_amount(): int {
		return absint( get_post_meta( $this->lamp_id, Lamps::PRICE, true ) );
	}

	/**
	 * Colour temperatures the lamp is made in, lowest first.
	 */
	private function colours(): string {
		$kelvins = Fields::repeated( $this->lamp_id, Lamps::COLOUR );
		sort( $kelvins );

		/* translators: %s: colour temperatures in kelvins, separated by commas. */
		return $kelvins ? sprintf( __( '%s K', 'klosz-katalog' ), implode( ', ', $kelvins ) ) : '';
	}

	/**
	 * Diameter, or height for a lamp much taller than wide: "23 cm across" says little about a floor lamp.
	 */
	private function main_size(): string {
		$diameter = (float) get_post_meta( $this->lamp_id, Lamps::DIAMETER, true );
		$height   = (float) get_post_meta( $this->lamp_id, Lamps::HEIGHT, true );

		if ( $height > 3 * $diameter ) {
			/* translators: %s: height in centimetres. */
			return sprintf( __( '%s cm tall', 'klosz-katalog' ), $this->number( Lamps::HEIGHT ) );
		}

		/* translators: %s: diameter in centimetres. */
		return $diameter > 0 ? sprintf( __( '%s cm across', 'klosz-katalog' ), $this->number( Lamps::DIAMETER ) ) : '';
	}

	/**
	 * A length with its unit, or ''.
	 *
	 * @param string $field Meta key.
	 */
	private function length( string $field ): string {
		$length = $this->number( $field );

		/* translators: %s: length in centimetres. */
		return $length ? sprintf( __( '%s cm', 'klosz-katalog' ), $length ) : '';
	}

	/**
	 * A text field.
	 *
	 * @param string $field Meta key.
	 */
	private function text( string $field ): string {
		return (string) get_post_meta( $this->lamp_id, $field, true );
	}

	/**
	 * A numeric field ready to print, or '' when it was left empty.
	 *
	 * Not by number_format_i18n(): the Polish language pack leaves its thousands separator as a
	 * comma, and "1,290" reads as 1.29 there. Polish splits thousands with a no-break space.
	 *
	 * @param string $field Meta key.
	 */
	private function number( string $field ): string {
		$number = (float) get_post_meta( $this->lamp_id, $field, true );

		if ( $number <= 0 ) {
			return '';
		}

		$decimals  = floor( $number ) === $number ? 0 : 1;
		$marks     = $GLOBALS['wp_locale']->number_format;
		$thousands = str_starts_with( get_locale(), 'pl' ) ? "\u{00A0}" : $marks['thousands_sep'];

		return number_format( $number, $decimals, $marks['decimal_point'], $thousands );
	}
}

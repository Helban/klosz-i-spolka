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
	 * Power and diameter, for a card or a list row.
	 *
	 * @return array<int, string>
	 */
	public function summary(): array {
		$power    = $this->number( Lamps::POWER );
		$diameter = $this->number( Lamps::DIAMETER );

		return array_values(
			array_filter(
				array(
					/* translators: %s: power in watts. */
					$power ? sprintf( __( '%s W', 'klosz-katalog' ), $power ) : '',
					/* translators: %s: diameter in centimetres. */
					$diameter ? sprintf( __( '%s cm across', 'klosz-katalog' ), $diameter ) : '',
				)
			)
		);
	}

	/**
	 * Everything known about the lamp, for its own page.
	 *
	 * @return array<string, string> Texts by label.
	 */
	public function details(): array {
		$power    = $this->number( Lamps::POWER );
		$diameter = $this->number( Lamps::DIAMETER );
		$height   = $this->number( Lamps::HEIGHT );

		return array_filter(
			array(
				/* translators: %s: power in watts. */
				__( 'Power', 'klosz-katalog' )    => $power ? sprintf( __( '%s W', 'klosz-katalog' ), $power ) : '',
				__( 'Colour of light', 'klosz-katalog' ) => $this->colours(),
				/* translators: %s: length in centimetres. */
				__( 'Diameter', 'klosz-katalog' ) => $diameter ? sprintf( __( '%s cm', 'klosz-katalog' ), $diameter ) : '',
				/* translators: %s: length in centimetres. */
				__( 'Height', 'klosz-katalog' )   => $height ? sprintf( __( '%s cm', 'klosz-katalog' ), $height ) : '',
				__( 'Material', 'klosz-katalog' ) => (string) get_post_meta( $this->lamp_id, Lamps::MATERIAL, true ),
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
	 * Colour temperatures the lamp is made in, lowest first.
	 */
	private function colours(): string {
		$kelvins = Fields::repeated( $this->lamp_id, Lamps::COLOUR );
		sort( $kelvins );

		/* translators: %s: colour temperatures in kelvins, separated by commas. */
		return $kelvins ? sprintf( __( '%s K', 'klosz-katalog' ), implode( ', ', $kelvins ) ) : '';
	}

	/**
	 * A numeric field ready to print, or '' when it was left empty.
	 *
	 * Thousands are split with a no-break space rather than by number_format_i18n(): the Polish
	 * language pack leaves its thousands separator as a comma, and "1,290" reads as 1.29 there.
	 *
	 * @param string $field Meta key.
	 */
	private function number( string $field ): string {
		$number = (float) get_post_meta( $this->lamp_id, $field, true );

		if ( $number <= 0 ) {
			return '';
		}

		$decimals     = floor( $number ) === $number ? 0 : 1;
		$decimal_mark = $GLOBALS['wp_locale']->number_format['decimal_point'];

		return number_format( $number, $decimals, $decimal_mark, "\u{00A0}" );
	}
}

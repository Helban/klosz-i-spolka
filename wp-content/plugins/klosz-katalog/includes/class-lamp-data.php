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
					/* translators: %d: power in watts. */
					$power ? sprintf( __( '%d W', 'klosz-katalog' ), $power ) : '',
					/* translators: %d: diameter in centimetres. */
					$diameter ? sprintf( __( '%d cm across', 'klosz-katalog' ), $diameter ) : '',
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
				/* translators: %d: power in watts. */
				__( 'Power', 'klosz-katalog' )    => $power ? sprintf( __( '%d W', 'klosz-katalog' ), $power ) : '',
				__( 'Colour of light', 'klosz-katalog' ) => $this->colours(),
				/* translators: %d: length in centimetres. */
				__( 'Diameter', 'klosz-katalog' ) => $diameter ? sprintf( __( '%d cm', 'klosz-katalog' ), $diameter ) : '',
				/* translators: %d: length in centimetres. */
				__( 'Height', 'klosz-katalog' )   => $height ? sprintf( __( '%d cm', 'klosz-katalog' ), $height ) : '',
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
		return $price ? sprintf( __( 'from PLN %s', 'klosz-katalog' ), number_format_i18n( $price ) ) : '';
	}

	/**
	 * Colour temperatures the lamp is made in, lowest first.
	 */
	private function colours(): string {
		$kelvins = array_map( 'absint', get_post_meta( $this->lamp_id, Lamps::COLOUR, false ) );
		sort( $kelvins );

		/* translators: %s: colour temperatures in kelvins, separated by commas. */
		return $kelvins ? sprintf( __( '%s K', 'klosz-katalog' ), implode( ', ', $kelvins ) ) : '';
	}

	/**
	 * A numeric field.
	 *
	 * @param string $field Meta key.
	 */
	private function number( string $field ): int {
		return absint( get_post_meta( $this->lamp_id, $field, true ) );
	}
}

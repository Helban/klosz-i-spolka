<?php
/**
 * Which options of the filter form lead to any lamp.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Loads the lamps once and answers for every option.
 */
final class Offered_Choices {

	/**
	 * Post IDs of all published lamps.
	 *
	 * @var array<int>
	 */
	private readonly array $lamp_ids;

	/**
	 * Loads the lamps with their fields and kinds.
	 *
	 * @param Lamp_Filters $filters The visitor's present choice.
	 */
	public function __construct( private readonly Lamp_Filters $filters ) {
		// Whole posts, not only IDs: then WordPress loads all fields and kinds in two more queries.
		$this->lamp_ids = wp_list_pluck(
			get_posts(
				array(
					'post_type' => Lamps::POST_TYPE,
					'nopaging'  => true,
				)
			),
			'ID'
		);
	}

	/**
	 * Whether the list would be empty after picking this option.
	 *
	 * @param string $name   Parameter name.
	 * @param string $choice Value of the option.
	 */
	public function is_dead_end( string $name, string $choice ): bool {
		$filters = $this->filters->with( $name, $choice );

		foreach ( $this->lamp_ids as $lamp_id ) {
			if ( $filters->accept( $lamp_id ) ) {
				return false;
			}
		}

		return true;
	}
}

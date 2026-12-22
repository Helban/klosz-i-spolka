<?php
/**
 * Where a visitor can go from a lamp's page.
 *
 * @package Klosz
 */

namespace Klosz;

use WP_Post;

/**
 * Finds projects that use a lamp and lamps like it.
 */
final class Nearby {

	private const MOST_PROJECTS = 2;
	private const MOST_LAMPS    = 4;

	/**
	 * Works on one lamp.
	 *
	 * @param int $lamp_id Post ID of the lamp.
	 */
	public function __construct( private readonly int $lamp_id ) {}

	/**
	 * Newest projects that use the lamp.
	 *
	 * @return array<WP_Post>
	 */
	public function projects(): array {
		return get_posts(
			array(
				'post_type'      => Projects::POST_TYPE,
				'posts_per_page' => self::MOST_PROJECTS,
				'meta_key'       => Projects::LAMP, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Tens of projects.
				'meta_value'     => $this->lamp_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As above.
			)
		);
	}

	/**
	 * Other lamps, those of the same kind first.
	 *
	 * @return array<WP_Post>
	 */
	public function lamps(): array {
		$kinds  = wp_get_object_terms( $this->lamp_id, Lamps::KIND, array( 'fields' => 'ids' ) );
		$others = get_posts(
			array(
				'post_type'      => Lamps::POST_TYPE,
				'posts_per_page' => 100,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		$others = array_filter( $others, fn ( WP_Post $lamp ): bool => $lamp->ID !== $this->lamp_id );
		$alike  = array();
		$rest   = array();

		foreach ( $others as $lamp ) {
			if ( $kinds && has_term( $kinds, Lamps::KIND, $lamp ) ) {
				$alike[] = $lamp;
			} else {
				$rest[] = $lamp;
			}
		}

		return array_slice( array( ...$alike, ...$rest ), 0, self::MOST_LAMPS );
	}
}

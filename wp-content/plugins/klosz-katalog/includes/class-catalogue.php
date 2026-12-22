<?php
/**
 * Applies the visitor's filters to the lamp archive.
 *
 * @package Klosz
 */

namespace Klosz;

use WP_Query;

/**
 * Narrows and orders /lampy/.
 */
final class Catalogue {

	private const LAMPS_PER_PAGE = 12;

	/**
	 * Hooks the catalogue into the main query.
	 */
	public function register(): void {
		add_action( 'pre_get_posts', $this->narrow_archive( ... ) );
		add_filter( 'wp_robots', $this->keep_filtered_pages_out_of_search( ... ) );
	}

	/**
	 * The current visitor's filters.
	 */
	public static function current_filters(): Lamp_Filters {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A read-only, shareable catalogue address.
		return Lamp_Filters::from_parameters( wp_unslash( $_GET ) );
	}

	/**
	 * Adds the filters to the main query of the lamp archive.
	 *
	 * @param WP_Query $query Query about to run.
	 */
	private function narrow_archive( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( Lamps::POST_TYPE ) ) {
			return;
		}

		$filters = self::current_filters();

		$query->set( 'posts_per_page', self::LAMPS_PER_PAGE );
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			)
		);
		$query->set( 'tax_query', $filters->tax_query() );
		$query->set( 'meta_query', $filters->meta_query() );
	}

	/**
	 * Every combination of filters is a separate address with the same lamps on it.
	 *
	 * @param array<string, bool|string> $robots Directives collected so far.
	 * @return array<string, bool|string>
	 */
	private function keep_filtered_pages_out_of_search( array $robots ): array {
		if ( is_post_type_archive( Lamps::POST_TYPE ) && self::current_filters()->are_active() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}

		return $robots;
	}
}

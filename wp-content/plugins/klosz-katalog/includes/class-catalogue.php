<?php
/**
 * Applies the visitor's filters to the lamp archive.
 *
 * @package Klosz
 */

namespace Klosz;

use WP_Query;

/**
 * Narrows and orders /lampy/ and the page of each kind, such as /rodzaj-lamp/wiszace/.
 */
final class Catalogue {

	private const LAMPS_PER_PAGE = 12;

	/**
	 * The owner's own order first, then the alphabet.
	 */
	private const ORDER = array(
		'menu_order' => 'ASC',
		'title'      => 'ASC',
	);

	/**
	 * Hooks the catalogue into the main query.
	 */
	public function register(): void {
		add_action( 'pre_get_posts', $this->narrow_archive( ... ) );
		add_filter( 'wp_robots', $this->keep_filtered_pages_out_of_search( ... ) );
		add_filter( 'query_loop_block_query_vars', $this->order_lamps_like_the_catalogue( ... ) );
	}

	/**
	 * The current visitor's filters.
	 */
	public static function current_filters(): Lamp_Filters {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A read-only, shareable catalogue address.
		$parameters = wp_unslash( $_GET );

		if ( is_tax( Lamps::KIND ) ) {
			$parameters[ Lamp_Filters::KIND ] = get_queried_object()->slug;
		}

		return Lamp_Filters::from_parameters( $parameters );
	}

	/**
	 * Adds the filters to the main query of the lamp archive.
	 *
	 * @param WP_Query $query Query about to run.
	 */
	private function narrow_archive( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$is_archive = $query->is_post_type_archive( Lamps::POST_TYPE );

		if ( ! $is_archive && ! $query->is_tax( Lamps::KIND ) ) {
			return;
		}

		$filters = self::current_filters();

		$query->set( 'posts_per_page', self::LAMPS_PER_PAGE );
		$query->set( 'orderby', self::ORDER );

		// The page of a kind is already limited to it.
		if ( $is_archive ) {
			$query->set( 'tax_query', $filters->tax_query() );
		}

		$query->set( 'meta_query', $filters->meta_query() );
	}

	/**
	 * Every combination of filters is a separate address with the same lamps on it.
	 *
	 * @param array<string, bool|string> $robots Directives collected so far.
	 * @return array<string, bool|string>
	 */
	private function keep_filtered_pages_out_of_search( array $robots ): array {
		$is_filtered_kind = is_tax( Lamps::KIND ) && self::current_filters()->with( Lamp_Filters::KIND, '' )->are_active();

		if ( $is_filtered_kind || ( is_post_type_archive( Lamps::POST_TYPE ) && self::current_filters()->are_active() ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}

		return $robots;
	}

	/**
	 * A list of lamps placed on any page starts with the same lamps as the catalogue.
	 *
	 * @param array<string, mixed> $query Arguments of the block's query.
	 * @return array<string, mixed>
	 */
	private function order_lamps_like_the_catalogue( array $query ): array {
		if ( Lamps::POST_TYPE === ( $query['post_type'] ?? '' ) ) {
			$query['orderby'] = self::ORDER;
			unset( $query['order'] );
		}

		return $query;
	}
}

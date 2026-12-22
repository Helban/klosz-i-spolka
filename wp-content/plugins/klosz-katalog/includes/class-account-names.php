<?php
/**
 * Keeps the names people log in with to themselves.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * WordPress publishes account names in five places; a company site needs none of them.
 */
final class Account_Names {

	private const BEFORE_THE_REDIRECT_TO_THE_AUTHORS_PAGE = 1;

	/**
	 * Hooks into the sitemap, author pages, the REST API, link previews and feeds.
	 */
	public function register(): void {
		add_filter( 'wp_sitemaps_add_provider', $this->leave_users_out( ... ), 10, 2 );
		add_action( 'template_redirect', $this->hide_author_pages( ... ), self::BEFORE_THE_REDIRECT_TO_THE_AUTHORS_PAGE );
		add_filter( 'rest_endpoints', $this->hide_users_from_visitors( ... ) );
		add_filter( 'oembed_response_data', $this->sign_previews_as_the_company( ... ) );
		add_filter( 'the_author', $this->sign_feeds_as_the_company( ... ) );
	}

	/**
	 * Drops the list of authors from the sitemap.
	 *
	 * @param mixed  $provider Sitemap provider.
	 * @param string $name     Its name.
	 * @return mixed
	 */
	private function leave_users_out( mixed $provider, string $name ): mixed {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * Answers "not found" for author pages, also for guesses like /?author=1.
	 */
	private function hide_author_pages(): void {
		if ( is_author() || '' !== (string) get_query_var( 'author' ) ) {
			remove_action( 'template_redirect', 'redirect_canonical' );
			$GLOBALS['wp_query']->init();
			$GLOBALS['wp_query']->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * Lists users only to people who are logged in; the editor needs the list.
	 *
	 * @param array<string, mixed> $endpoints Endpoints by route.
	 * @return array<string, mixed>
	 */
	private function hide_users_from_visitors( array $endpoints ): array {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}

		return array_filter(
			$endpoints,
			static fn ( string $route ): bool => ! str_starts_with( $route, '/wp/v2/users' ),
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Names the company as the author when another site shows a preview of a page.
	 *
	 * @param array<string, mixed> $preview Data of the preview.
	 * @return array<string, mixed>
	 */
	private function sign_previews_as_the_company( array $preview ): array {
		$company = array(
			'author_name' => get_bloginfo( 'name' ),
			'author_url'  => home_url( '/' ),
		);

		return $company + $preview;
	}

	/**
	 * Names the company as the author in feeds.
	 *
	 * @param string|null $name Display name of the account.
	 */
	private function sign_feeds_as_the_company( ?string $name ): ?string {
		return is_feed() ? get_bloginfo( 'name' ) : $name;
	}
}

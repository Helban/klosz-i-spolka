<?php
/**
 * Lamps and projects behind a password.
 *
 * @package Klosz
 */

namespace Klosz;

use WP_Post;
use WP_REST_Response;

/**
 * WordPress hides the text of a protected entry from the REST API, but not its fields.
 */
final class Protected_Entries {

	/**
	 * Hooks into the public REST API.
	 */
	public function register(): void {
		add_filter( 'rest_prepare_' . Lamps::POST_TYPE, $this->hide_fields( ... ), 10, 2 );
		add_filter( 'rest_prepare_' . Projects::POST_TYPE, $this->hide_fields( ... ), 10, 2 );
	}

	/**
	 * Leaves the fields only to people who can edit the entry.
	 *
	 * @param WP_REST_Response $answer Entry as the API describes it.
	 * @param WP_Post          $post   The entry.
	 */
	private function hide_fields( WP_REST_Response $answer, WP_Post $post ): WP_REST_Response {
		if ( '' !== $post->post_password && ! current_user_can( 'edit_post', $post->ID ) ) {
			$answer->set_data( array_diff_key( $answer->get_data(), array( 'meta' => true ) ) );
		}

		return $answer;
	}
}

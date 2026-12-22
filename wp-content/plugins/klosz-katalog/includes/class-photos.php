<?php
/**
 * Photos of lamps and projects when the owner forgets the main one.
 *
 * @package Klosz
 */

namespace Klosz;

use WP_Block;
use WP_Post;

/**
 * Fills the gaps a missing photo would leave.
 */
final class Photos {

	/**
	 * Hooks into WordPress's own photo functions.
	 */
	public function register(): void {
		add_filter( 'post_thumbnail_id', $this->use_first_photo_of_the_text( ... ), 10, 2 );
		add_filter( 'render_block_core/post-featured-image', $this->print_placeholder( ... ), 10, 3 );
		add_filter( 'render_block_core/post-excerpt', $this->drop_borrowed_excerpt( ... ), 10, 3 );
	}

	/**
	 * A project with a gallery but no main photo shows the first photo of the gallery.
	 *
	 * @param int|false        $photo_id Main photo.
	 * @param int|WP_Post|null $post     Post.
	 */
	private function use_first_photo_of_the_text( int|false $photo_id, int|WP_Post|null $post ): int|false {
		// In the dashboard the owner has to see that the main photo is still missing.
		if ( is_admin() || wp_is_serving_rest_request() ) {
			return $photo_id;
		}

		$post = get_post( $post );

		if ( $photo_id || ! $post || ! in_array( $post->post_type, array( Lamps::POST_TYPE, Projects::POST_TYPE ), true ) ) {
			return $photo_id;
		}

		if ( post_password_required( $post ) ) {
			return $photo_id;
		}

		if ( ! preg_match( '/<!-- wp:image (\{.*?\}) -->/', $post->post_content, $image ) ) {
			return $photo_id;
		}

		return json_decode( $image[1], true )['id'] ?? $photo_id;
	}

	/**
	 * Keeps a lamp without any photo from leaving a hole in the list.
	 *
	 * @param string               $html  Photo as WordPress printed it.
	 * @param array<string, mixed> $block Parsed block.
	 * @param WP_Block             $instance Block instance.
	 */
	private function print_placeholder( string $html, array $block, WP_Block $instance ): string {
		if ( '' !== trim( $html ) || Lamps::POST_TYPE !== get_post_type( $instance->context['postId'] ?? 0 ) ) {
			return $html;
		}

		return sprintf(
			'<figure class="wp-block-post-featured-image is-missing" style="aspect-ratio:%s"><span>%s</span></figure>',
			esc_attr( $block['attrs']['aspectRatio'] ?? '4/5' ),
			esc_html__( 'Photo coming soon', 'klosz-katalog' )
		);
	}

	/**
	 * Without an excerpt of its own WordPress borrows the first words of the text, and on the page
	 * itself the visitor would read them twice.
	 *
	 * @param string               $html     Excerpt as WordPress printed it.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param WP_Block             $instance Block instance.
	 */
	private function drop_borrowed_excerpt( string $html, array $block, WP_Block $instance ): string {
		$post_id = (int) ( $instance->context['postId'] ?? 0 );

		return is_singular() && get_queried_object_id() === $post_id && ! has_excerpt( $post_id ) ? '' : $html;
	}
}

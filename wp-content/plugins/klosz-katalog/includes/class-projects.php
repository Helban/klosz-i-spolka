<?php
/**
 * The finished project: a place the lamps were made for.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Registers projects and their data.
 */
final class Projects {

	public const POST_TYPE = 'klosz_project';

	public const PLACE = 'klosz_place';
	public const YEAR  = 'klosz_year';

	/**
	 * One row per lamp used, holding the lamp's post ID.
	 */
	public const LAMP = 'klosz_used_lamp';

	/**
	 * Registers the post type and its fields. Projects live under /realizacje/.
	 */
	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Projects', 'klosz-katalog' ),
					'singular_name'      => __( 'Project', 'klosz-katalog' ),
					'add_new'            => __( 'Add project', 'klosz-katalog' ),
					'add_new_item'       => __( 'Add project', 'klosz-katalog' ),
					'edit_item'          => __( 'Edit project', 'klosz-katalog' ),
					'view_item'          => __( 'View project', 'klosz-katalog' ),
					'view_items'         => __( 'View projects', 'klosz-katalog' ),
					'search_items'       => __( 'Search projects', 'klosz-katalog' ),
					'not_found'          => __( 'No projects yet.', 'klosz-katalog' ),
					'all_items'          => __( 'All projects', 'klosz-katalog' ),
					'item_published'     => __( 'The project is on the site.', 'klosz-katalog' ),
					'item_updated'       => __( 'Changes saved.', 'klosz-katalog' ),
					'item_trashed'       => __( 'The project is in the trash.', 'klosz-katalog' ),
					'featured_image'     => __( 'Main photo', 'klosz-katalog' ),
					'set_featured_image' => __( 'Choose a photo', 'klosz-katalog' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => 'realizacje',
				'rewrite'      => array(
					'slug'       => 'realizacje',
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-format-gallery',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
				'template'     => array(
					array(
						'core/paragraph',
						array( 'placeholder' => __( 'What the customer needed and what you made.', 'klosz-katalog' ) ),
					),
					array(
						'core/gallery',
						array(
							'columns' => 2,
							'linkTo'  => 'none',
						),
					),
				),
			)
		);

		register_post_meta( self::POST_TYPE, self::PLACE, Fields::short_text() );
		register_post_meta( self::POST_TYPE, self::YEAR, Fields::whole_number() );
		register_post_meta( self::POST_TYPE, self::LAMP, Fields::repeated_number() );

		add_action( 'deleted_post', $this->forget_lamp( ... ), 10, 2 );
	}

	/**
	 * Where and when the project was made, for example "Łódź, 2026"; '' when neither is given.
	 *
	 * @param int $project_id Post ID of the project.
	 */
	public static function place_and_year( int $project_id ): string {
		$year = absint( get_post_meta( $project_id, self::YEAR, true ) );

		return implode( ', ', array_filter( array( (string) get_post_meta( $project_id, self::PLACE, true ), (string) $year ) ) );
	}

	/**
	 * Removes a deleted lamp from every project; its ID would stay there with no way to untick it.
	 *
	 * @param int      $post_id Deleted post.
	 * @param \WP_Post $post    The post as it was.
	 */
	private function forget_lamp( int $post_id, \WP_Post $post ): void {
		if ( Lamps::POST_TYPE === $post->post_type ) {
			delete_metadata( 'post', 0, self::LAMP, $post_id, true );
		}
	}
}

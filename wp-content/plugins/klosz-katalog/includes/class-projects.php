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
					array( 'core/gallery' ),
				),
			)
		);

		register_post_meta( self::POST_TYPE, self::PLACE, Fields::short_text() );
		register_post_meta( self::POST_TYPE, self::YEAR, Fields::whole_number() );
		register_post_meta(
			self::POST_TYPE,
			self::LAMP,
			array(
				'type'              => 'integer',
				'single'            => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => Fields::owner_may_edit( ... ),
				'show_in_rest'      => true,
			)
		);
	}
}

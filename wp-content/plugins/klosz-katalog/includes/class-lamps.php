<?php
/**
 * The lamp: its post type, its kinds and the fields the owner fills in.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Registers lamps and their data.
 */
final class Lamps {

	public const POST_TYPE = 'klosz_lamp';
	public const KIND      = 'klosz_lamp_kind';

	public const POWER    = 'klosz_power';
	public const DIAMETER = 'klosz_diameter';
	public const HEIGHT   = 'klosz_height';
	public const PRICE    = 'klosz_price_from';
	public const MATERIAL = 'klosz_material';

	/**
	 * One row per colour temperature the lamp is made in, so the catalogue can query them.
	 */
	public const COLOUR = 'klosz_colour_temperature';

	/**
	 * Colour temperatures on offer, in kelvins.
	 */
	public const COLOURS = array( 2200, 2700, 3000, 4000 );

	/**
	 * Registers the post type, the taxonomy and the fields.
	 */
	public function register(): void {
		$this->register_post_type();
		$this->register_kinds();
		$this->register_fields();
		add_filter( 'enter_title_here', $this->name_placeholder( ... ), 10, 2 );
	}

	/**
	 * Tells the owner what the first box is for.
	 *
	 * @param string   $placeholder WordPress's own placeholder.
	 * @param \WP_Post $post        Post being edited.
	 */
	private function name_placeholder( string $placeholder, \WP_Post $post ): string {
		return self::POST_TYPE === $post->post_type ? __( 'Name of the lamp', 'klosz-katalog' ) : $placeholder;
	}

	/**
	 * Lamps live under /lampy/.
	 */
	private function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'                  => __( 'Lamps', 'klosz-katalog' ),
					'singular_name'         => __( 'Lamp', 'klosz-katalog' ),
					'add_new'               => __( 'Add lamp', 'klosz-katalog' ),
					'add_new_item'          => __( 'Add lamp', 'klosz-katalog' ),
					'edit_item'             => __( 'Edit lamp', 'klosz-katalog' ),
					'new_item'              => __( 'New lamp', 'klosz-katalog' ),
					'view_item'             => __( 'View lamp', 'klosz-katalog' ),
					'view_items'            => __( 'View catalogue', 'klosz-katalog' ),
					'search_items'          => __( 'Search lamps', 'klosz-katalog' ),
					'not_found'             => __( 'No lamps yet.', 'klosz-katalog' ),
					'all_items'             => __( 'All lamps', 'klosz-katalog' ),
					'featured_image'        => __( 'Photo of the lamp', 'klosz-katalog' ),
					'set_featured_image'    => __( 'Choose a photo', 'klosz-katalog' ),
					'remove_featured_image' => __( 'Remove the photo', 'klosz-katalog' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => 'lampy',
				'rewrite'      => array(
					'slug'       => 'lampy',
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-lightbulb',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'page-attributes', 'revisions' ),
				'template'     => array(
					array(
						'core/paragraph',
						array( 'placeholder' => __( 'What the lamp is made of and where it works best.', 'klosz-katalog' ) ),
					),
				),
			)
		);
	}

	/**
	 * Kinds of lamps: pendant, floor, table, wall.
	 */
	private function register_kinds(): void {
		register_taxonomy(
			self::KIND,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Kinds of lamps', 'klosz-katalog' ),
					'singular_name' => __( 'Kind of lamp', 'klosz-katalog' ),
					'add_new_item'  => __( 'Add a kind', 'klosz-katalog' ),
					'edit_item'     => __( 'Edit the kind', 'klosz-katalog' ),
					'search_items'  => __( 'Search kinds', 'klosz-katalog' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'rodzaj-lamp',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Exposes the fields to the editor through the REST API.
	 */
	private function register_fields(): void {
		foreach ( array( self::POWER, self::DIAMETER, self::HEIGHT, self::PRICE ) as $number_field ) {
			register_post_meta( self::POST_TYPE, $number_field, Fields::whole_number() );
		}

		register_post_meta( self::POST_TYPE, self::MATERIAL, Fields::short_text() );
		register_post_meta(
			self::POST_TYPE,
			self::COLOUR,
			array(
				'type'              => 'integer',
				'single'            => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => Fields::owner_may_edit( ... ),
				'show_in_rest'      => array( 'schema' => array( 'enum' => self::COLOURS ) ),
			)
		);
	}
}

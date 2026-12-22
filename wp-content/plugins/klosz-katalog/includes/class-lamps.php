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
	public const SOURCE   = 'klosz_light_source';
	public const CORD     = 'klosz_cord';
	public const LEAD     = 'klosz_lead_time';

	/**
	 * The owner's own order first, then the alphabet.
	 */
	public const ORDER = array(
		'menu_order' => 'ASC',
		'title'      => 'ASC',
	);

	/**
	 * Upright photo for lists, cut from whatever shape the owner uploads.
	 */
	public const PHOTO_SIZE = 'klosz-lamp';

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
		add_image_size( self::PHOTO_SIZE, 800, 1000, true );
		add_filter( 'enter_title_here', $this->name_placeholder( ... ), 10, 2 );
	}

	/**
	 * All published lamps in the owner's order, with their fields and kinds loaded.
	 *
	 * @return array<\WP_Post>
	 */
	public static function all(): array {
		return get_posts(
			array(
				'post_type' => self::POST_TYPE,
				'nopaging'  => true,
				'orderby'   => self::ORDER,
			)
		);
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
					'item_published'        => __( 'The lamp is in the catalogue.', 'klosz-katalog' ),
					'item_updated'          => __( 'Changes saved.', 'klosz-katalog' ),
					'item_trashed'          => __( 'The lamp is in the trash.', 'klosz-katalog' ),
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
					'name'                     => __( 'Kinds of lamps', 'klosz-katalog' ),
					'singular_name'            => __( 'Kind of lamp', 'klosz-katalog' ),
					'add_new_item'             => __( 'Add a kind', 'klosz-katalog' ),
					'edit_item'                => __( 'Edit the kind', 'klosz-katalog' ),
					'search_items'             => __( 'Search kinds', 'klosz-katalog' ),
					'new_item_name'            => __( 'Name of the kind', 'klosz-katalog' ),
					'update_item'              => __( 'Save the kind', 'klosz-katalog' ),
					'parent_item'              => __( 'Part of', 'klosz-katalog' ),
					'parent_field_description' => __( 'Leave empty unless this kind belongs to another one.', 'klosz-katalog' ),
					'name_field_description'   => __( 'Shown in the catalogue filters, for example "Pendant".', 'klosz-katalog' ),
					'desc_field_description'   => __( 'Heading of the page, for example "Pendant lamps".', 'klosz-katalog' ),
					'not_found'                => __( 'No kinds yet.', 'klosz-katalog' ),
					'no_terms'                 => __( 'No kind', 'klosz-katalog' ),
					'back_to_items'            => __( 'Back to the kinds', 'klosz-katalog' ),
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
		foreach ( array( self::POWER, self::DIAMETER, self::HEIGHT, self::CORD ) as $measure ) {
			register_post_meta( self::POST_TYPE, $measure, Fields::measure() );
		}

		register_post_meta( self::POST_TYPE, self::PRICE, Fields::whole_number() );

		foreach ( array( self::MATERIAL, self::SOURCE, self::LEAD ) as $text ) {
			register_post_meta( self::POST_TYPE, $text, Fields::short_text() );
		}

		register_post_meta( self::POST_TYPE, self::COLOUR, Fields::repeated_number( array( 'enum' => self::COLOURS ) ) );
	}
}

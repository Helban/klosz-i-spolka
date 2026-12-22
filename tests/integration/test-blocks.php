<?php
/**
 * The markup the blocks put on the page.
 *
 * @package Klosz
 */

use Klosz\Lamps;
use Klosz\Projects;

/**
 * Rendered blocks.
 */
class Test_Blocks extends Catalogue_Test_Case {

	/**
	 * Renders a block on the page of a given post.
	 *
	 * @param string $markup  Block markup.
	 * @param int    $post_id Post the page shows.
	 */
	private function render_on( string $markup, int $post_id ): string {
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['wp_query']->the_post();

		return do_blocks( $markup );
	}

	public function test_filter_form_remembers_the_choice(): void {
		$this->create_lamp( 'Globe', array( Lamps::POWER => 9 ), array(), 'wiszace' );
		$this->lamps_at( 'rodzaj=wiszace&moc=do-10' );
		$form = do_blocks( '<!-- wp:klosz/lamp-filters /-->' );

		$this->assertMatchesRegularExpression( '/value="wiszace"\s+checked/', $form );
		$this->assertMatchesRegularExpression( '/value="do-10"\s+selected/', $form );
		$this->assertStringContainsString( 'lamp-filters__clear', $form );
	}

	public function test_filter_form_without_a_choice_has_nothing_to_clear(): void {
		$this->lamps_at();

		$this->assertStringNotContainsString( 'lamp-filters__clear', do_blocks( '<!-- wp:klosz/lamp-filters /-->' ) );
	}

	public function test_lamp_text_is_escaped(): void {
		$lamp_id = $this->create_lamp( 'Dome' );
		update_metadata_by_mid( 'post', add_post_meta( $lamp_id, Lamps::MATERIAL, 'x' ), 'Steel' );
		$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->postmeta, array( 'meta_value' => '<script>1</script>' ), array( 'post_id' => $lamp_id, 'meta_key' => Lamps::MATERIAL ) ); // phpcs:ignore WordPress.DB, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Bypasses the sanitizer on purpose, to see the template's own escaping.
		wp_cache_flush();

		$this->assertStringContainsString( '&lt;script&gt;', $this->render_on( '<!-- wp:klosz/lamp-details /-->', $lamp_id ) );
	}

	public function test_project_links_only_to_published_lamps(): void {
		$visible = $this->create_lamp( 'Dome' );
		$hidden  = $this->create_lamp( 'Prototype' );
		wp_update_post(
			array(
				'ID'          => $hidden,
				'post_status' => 'draft',
			)
		);
		$project_id = self::factory()->post->create( array( 'post_type' => Projects::POST_TYPE ) );
		add_post_meta( $project_id, Projects::LAMP, $visible );
		add_post_meta( $project_id, Projects::LAMP, $hidden );

		$links = $this->render_on( '<!-- wp:klosz/project-lamps /-->', $project_id );

		$this->assertStringContainsString( 'Dome', $links );
		$this->assertStringNotContainsString( 'Prototype', $links );
	}

	public function test_project_shows_its_place_and_year(): void {
		$project_id = self::factory()->post->create(
			array(
				'post_type'  => Projects::POST_TYPE,
				'meta_input' => array(
					Projects::PLACE => 'Łódź',
					Projects::YEAR  => 2026,
				),
			)
		);

		$this->assertStringContainsString( 'Łódź, 2026', $this->render_on( '<!-- wp:klosz/project-place /-->', $project_id ) );
	}

	public function test_deleted_lamp_leaves_its_projects(): void {
		$lamp_id    = $this->create_lamp( 'Dome' );
		$project_id = self::factory()->post->create( array( 'post_type' => Projects::POST_TYPE ) );
		add_post_meta( $project_id, Projects::LAMP, $lamp_id );
		wp_delete_post( $lamp_id, true );

		$this->assertSame( array(), get_post_meta( $project_id, Projects::LAMP, false ) );
	}

	/**
	 * Blocks that describe a post.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function post_blocks(): array {
		return array(
			'details' => array( 'lamp-details' ),
			'lamps'   => array( 'project-lamps' ),
			'place'   => array( 'project-place' ),
		);
	}

	/**
	 * A 404 page or a template preview has no post.
	 *
	 * @dataProvider post_blocks
	 *
	 * @param string $name Block name without the namespace.
	 */
	public function test_block_without_a_post_prints_nothing( string $name ): void {
		$this->go_to( home_url( '/nie-ma-takiej-strony/' ) );
		$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The state of a 404 page.

		$this->assertSame( '', trim( do_blocks( "<!-- wp:klosz/{$name} /-->" ) ) );
	}

	public function test_project_without_lamps_prints_nothing(): void {
		$project_id = self::factory()->post->create( array( 'post_type' => Projects::POST_TYPE ) );

		$this->assertSame( '', trim( $this->render_on( '<!-- wp:klosz/project-lamps /-->', $project_id ) ) );
	}
}

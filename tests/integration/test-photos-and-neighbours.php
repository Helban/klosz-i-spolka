<?php
/**
 * Pages of lamps and projects that miss a photo or a text, and the links that lead on from them.
 *
 * @package Klosz
 */

use Klosz\Lamps;
use Klosz\Lamp_Data;
use Klosz\Nearby;
use Klosz\Projects;

/**
 * Lamps and projects as the owner really leaves them.
 */
class Test_Photos_And_Neighbours extends Catalogue_Test_Case {

	public function test_project_without_a_main_photo_shows_the_first_one_of_its_gallery(): void {
		$photo_id   = self::factory()->attachment->create_object( 'a.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );
		$project_id = self::factory()->post->create(
			array(
				'post_type'    => Projects::POST_TYPE,
				'post_content' => '<!-- wp:gallery --><figure><!-- wp:image {"lightbox":{"enabled":true},"id":' . $photo_id . ',"sizeSlug":"large"} --><figure></figure><!-- /wp:image --></figure><!-- /wp:gallery -->',
			)
		);
		$page_id    = self::factory()->post->create( array( 'post_content' => get_post_field( 'post_content', $project_id ) ) );

		$this->assertSame( $photo_id, get_post_thumbnail_id( $project_id ) );
		$this->assertSame( 0, get_post_thumbnail_id( $page_id ) );

		set_current_screen( 'edit-post' );
		$this->assertSame( 0, get_post_thumbnail_id( $project_id ), 'The dashboard says the photo is missing.' );
	}

	public function test_lamp_without_a_photo_keeps_its_place_in_the_list(): void {
		$this->create_lamp( 'Dome' );
		$this->lamps_at();
		$list = do_blocks( '<!-- wp:query {"query":{"inherit":true}} --><div class="wp-block-query"><!-- wp:post-template --><!-- wp:post-featured-image {"aspectRatio":"4/5"} /--><!-- /wp:post-template --></div><!-- /wp:query -->' );

		$this->assertStringContainsString( 'is-missing', $list );
	}

	public function test_text_is_not_printed_twice_when_the_owner_leaves_the_summary_empty(): void {
		$lamp_id = $this->create_lamp( 'Dome' );
		wp_update_post(
			array(
				'ID'           => $lamp_id,
				'post_content' => 'Spun from one sheet.',
				'post_excerpt' => '',
			)
		);
		$this->go_to( get_permalink( $lamp_id ) );
		$GLOBALS['wp_query']->the_post();

		$this->assertSame( '', do_blocks( '<!-- wp:post-excerpt /-->' ) );
	}

	public function test_tall_lamp_is_summed_up_by_its_height(): void {
		$floor_lamp = $this->create_lamp( 'Crane', array( Lamps::POWER => 7, Lamps::DIAMETER => 23, Lamps::HEIGHT => 162 ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Reads as one lamp.
		$dome       = $this->create_lamp( 'Dome', array( Lamps::DIAMETER => 60, Lamps::HEIGHT => 29 ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- As above.

		$this->assertSame( array( '7 W', '162 cm tall' ), ( new Lamp_Data( $floor_lamp ) )->summary() );
		$this->assertSame( array( '60 cm across' ), ( new Lamp_Data( $dome ) )->summary() );
	}

	public function test_lamp_leads_to_its_projects_and_to_lamps_of_the_same_kind_first(): void {
		$dome = $this->create_lamp( 'Dome', array(), array(), 'wiszace' );
		$this->create_lamp( 'Anchor', array(), array(), 'kinkiety' );
		$this->create_lamp( 'Zeppelin', array(), array(), 'wiszace' );
		$project_id = self::factory()->post->create( array( 'post_type' => Projects::POST_TYPE ) );
		add_post_meta( $project_id, Projects::LAMP, $dome );
		$nearby = new Nearby( $dome );

		$this->assertSame( array( $project_id ), wp_list_pluck( $nearby->projects(), 'ID' ) );
		$this->assertSame( array( 'Zeppelin', 'Anchor' ), wp_list_pluck( $nearby->lamps(), 'post_title' ) );
	}

	public function test_filter_that_would_find_nothing_cannot_be_chosen(): void {
		$this->create_lamp( 'Globe', array( Lamps::POWER => 9 ), array(), 'wiszace' );
		$this->create_lamp( 'Sconce', array( Lamps::POWER => 15 ), array(), 'kinkiety' );
		$this->lamps_at( 'rodzaj=wiszace' );
		$form = do_blocks( '<!-- wp:klosz/lamp-filters /-->' );

		$this->assertMatchesRegularExpression( '/value="10-20"\s+disabled/', $form );
		$this->assertDoesNotMatchRegularExpression( '/value="do-10"\s+disabled/', $form );
		$this->assertDoesNotMatchRegularExpression( '/value="kinkiety"\s+disabled/', $form );
	}
}

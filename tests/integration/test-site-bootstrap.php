<?php
/**
 * The theme and the plugin load together.
 *
 * @package Klosz
 */

/**
 * Smoke tests for the project's own code.
 */
class Test_Site_Bootstrap extends WP_UnitTestCase {

	public function test_theme_is_a_block_theme(): void {
		$this->assertTrue( wp_get_theme()->is_block_theme() );
	}

	public function test_plugin_autoloader_finds_its_classes(): void {
		$this->assertTrue( class_exists( Klosz\Plugin::class ) );
	}

	public function test_room_block_offers_a_way_to_the_lamps_without_a_script(): void {
		$room = do_blocks( '<!-- wp:klosz/lit-room --><!-- wp:heading {"level":1} --><h1 class="wp-block-heading">Tekst</h1><!-- /wp:heading --><!-- /wp:klosz/lit-room -->' );

		$this->assertStringContainsString( '<h1 class="wp-block-heading">Tekst</h1>', $room );
		$this->assertStringContainsString( 'href="' . esc_url( get_post_type_archive_link( Klosz\Lamps::POST_TYPE ) ) . '"', $room );
		$this->assertStringContainsString( 'wide/dusk.avif', $room );
	}

	public function test_every_layer_the_room_loads_exists(): void {
		$room   = get_theme_file_path( 'assets/room' );
		$scenes = wp_json_file_decode( $room . '/room.json', array( 'associative' => true ) );

		$this->assertSame( array( 'wide', 'phone' ), array_keys( $scenes ) );

		foreach ( $scenes as $name => $scene ) {
			$this->assertCount( 7, $scene['peaks'] );

			foreach ( array_keys( $scene['peaks'] ) as $layer ) {
				$this->assertFileExists( "{$room}/{$name}/{$layer}.avif" );
			}
		}
	}
}

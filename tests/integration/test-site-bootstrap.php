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
}

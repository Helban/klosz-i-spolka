<?php
/**
 * Wires the plugin's parts to WordPress hooks.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Entry point of the plugin.
 */
final class Plugin {

	/**
	 * Remembers where the plugin lives, so blocks load from its build directory.
	 *
	 * @param string $plugin_dir Absolute path of the plugin directory.
	 */
	public function __construct( private readonly string $plugin_dir ) {}

	/**
	 * Hooks every part of the plugin.
	 */
	public function register(): void {
		add_action( 'init', $this->register_blocks( ... ) );
	}

	/**
	 * Registers all blocks compiled by `npm run build`.
	 */
	private function register_blocks(): void {
		$manifest = $this->plugin_dir . '/build/blocks-manifest.php';

		if ( is_readable( $manifest ) ) {
			wp_register_block_types_from_metadata_collection( $this->plugin_dir . '/build', $manifest );
		}
	}
}

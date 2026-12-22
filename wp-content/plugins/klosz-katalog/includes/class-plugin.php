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
	 * Remembers where the plugin lives, so blocks and scripts load from its build directory.
	 *
	 * @param string $plugin_file Absolute path of the main plugin file.
	 */
	public function __construct( private readonly string $plugin_file ) {}

	/**
	 * Hooks every part of the plugin.
	 */
	public function register(): void {
		$lamps    = new Lamps();
		$projects = new Projects();

		add_action( 'init', $this->load_translations( ... ), 1 );
		add_action( 'init', $lamps->register( ... ) );
		add_action( 'init', $projects->register( ... ) );
		add_action( 'init', $this->register_blocks( ... ) );
		add_action( 'enqueue_block_editor_assets', $this->enqueue_editor_panels( ... ) );

		( new Catalogue() )->register();
		( new Lamp_Columns() )->register();

		register_activation_hook(
			$this->plugin_file,
			static function () use ( $lamps, $projects ): void {
				$lamps->register();
				$projects->register();
				flush_rewrite_rules();
			}
		);
		register_deactivation_hook( $this->plugin_file, 'flush_rewrite_rules' );
	}

	/**
	 * Loads the Polish interface; the source strings are English.
	 */
	private function load_translations(): void {
		load_plugin_textdomain( 'klosz-katalog', false, dirname( plugin_basename( $this->plugin_file ) ) . '/languages' );
	}

	/**
	 * Registers all blocks compiled by `npm run build`.
	 */
	private function register_blocks(): void {
		$build    = dirname( $this->plugin_file ) . '/build';
		$manifest = $build . '/blocks-manifest.php';

		if ( is_readable( $manifest ) ) {
			wp_register_block_types_from_metadata_collection( $build, $manifest );
		}
	}

	/**
	 * Adds the "Lamp details" and "Project details" panels to the editor sidebar.
	 */
	private function enqueue_editor_panels(): void {
		$screen = get_current_screen();

		if ( null === $screen || ! in_array( $screen->post_type, array( Lamps::POST_TYPE, Projects::POST_TYPE ), true ) ) {
			return;
		}

		$asset_file = dirname( $this->plugin_file ) . '/build/editor/index.asset.php';

		if ( ! is_readable( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_enqueue_script(
			'klosz-editor-panels',
			plugins_url( 'build/editor/index.js', $this->plugin_file ),
			$asset['dependencies'],
			$asset['version'],
			array( 'in_footer' => true )
		);
		wp_set_script_translations( 'klosz-editor-panels', 'klosz-katalog', dirname( $this->plugin_file ) . '/languages' );
	}
}

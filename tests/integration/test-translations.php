<?php
/**
 * The Polish translations cover the plugin and the theme and hold nothing else.
 *
 * @package Klosz
 */

/**
 * Compares the .po files with the strings extracted from the code.
 */
class Test_Translations extends WP_UnitTestCase {

	/**
	 * Directories with code and the names of their translations.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function code(): array {
		return array(
			'plugin' => array( WP_PLUGIN_DIR . '/klosz-katalog', 'klosz-katalog' ),
			'theme'  => array( get_theme_file_path(), 'klosz' ),
		);
	}

	/**
	 * Translations by source string.
	 *
	 * @param string $file Path of a .po or .pot file.
	 * @return array<string, string>
	 */
	private function strings_in( string $file ): array {
		require_once ABSPATH . WPINC . '/pomo/po.php';
		$catalogue = new PO();
		$this->assertTrue( $catalogue->import_from_file( $file ) );

		return array_map( static fn ( Translation_Entry $entry ): string => $entry->translations[0] ?? '', $catalogue->entries );
	}

	/**
	 * Reads the strings from the code itself: the committed .pot may be older than the code.
	 *
	 * @dataProvider code
	 *
	 * @param string $directory Directory with the code.
	 * @param string $domain    Text domain.
	 */
	public function test_translation_and_code_hold_the_same_strings( string $directory, string $domain ): void {
		$fresh_template = get_temp_dir() . $domain . '.pot';
		$command        = sprintf(
			'wp i18n make-pot %s %s --exclude=src --domain=%s 2>&1',
			escapeshellarg( $directory ),
			escapeshellarg( $fresh_template ),
			escapeshellarg( $domain )
		);
		exec( $command, $output, $exit_code ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec -- Fixed command, test only.

		// The command downloads a schema from wordpress.org each time.
		if ( str_contains( implode( "\n", $output ), 'Failed to get url' ) ) {
			$this->markTestSkipped( 'wp i18n make-pot could not reach wordpress.org.' );
		}

		$this->assertSame( 0, $exit_code, implode( "\n", $output ) );

		$in_code    = $this->strings_in( $fresh_template );
		$translated = $this->strings_in( "{$directory}/languages/{$domain}-pl_PL.po" );

		$this->assertGreaterThan( 50, count( $in_code ) );
		$this->assertEqualsCanonicalizing( array_keys( $in_code ), array_keys( $translated ) );
		$this->assertNotContains( '', $translated );
	}
}

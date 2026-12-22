<?php
/**
 * The Polish translation covers the interface and holds nothing else.
 *
 * @package Klosz
 */

/**
 * Compares the .po file with the strings extracted from the code.
 */
class Test_Translations extends WP_UnitTestCase {

	private const LANGUAGES = WP_PLUGIN_DIR . '/klosz-katalog/languages/klosz-katalog';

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

	public function test_translation_and_code_hold_the_same_strings(): void {
		$translated = $this->strings_in( self::LANGUAGES . '-pl_PL.po' );

		$this->assertEqualsCanonicalizing( array_keys( $this->strings_in( self::LANGUAGES . '.pot' ) ), array_keys( $translated ) );
		$this->assertNotContains( '', $translated );
	}
}

<?php
/**
 * Shared definitions of post meta.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Arguments for register_post_meta(), so every field is checked the same way.
 */
final class Fields {

	private const LARGEST_NUMBER = 100000;

	/**
	 * A whole number from 0 up; 0 means "not given".
	 *
	 * @return array<string, mixed>
	 */
	public static function whole_number(): array {
		return array(
			'type'              => 'integer',
			'single'            => true,
			'default'           => 0,
			'sanitize_callback' => static fn ( $number ): int => min( absint( $number ), self::LARGEST_NUMBER ),
			'auth_callback'     => self::owner_may_edit( ... ),
			'show_in_rest'      => array(
				'schema' => array(
					'minimum' => 0,
					'maximum' => self::LARGEST_NUMBER,
				),
			),
		);
	}

	/**
	 * One line of plain text.
	 *
	 * @return array<string, mixed>
	 */
	public static function short_text(): array {
		return array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => self::owner_may_edit( ... ),
			'show_in_rest'      => true,
		);
	}

	/**
	 * Only somebody who may edit the post may change its fields.
	 *
	 * @param bool   $allowed  Unused: WordPress's own guess.
	 * @param string $meta_key Unused: the rule is the same for every field.
	 * @param int    $post_id  Post the field belongs to.
	 */
	public static function owner_may_edit( bool $allowed, string $meta_key, int $post_id ): bool {
		return current_user_can( 'edit_post', $post_id );
	}
}

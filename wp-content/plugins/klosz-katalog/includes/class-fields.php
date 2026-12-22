<?php
/**
 * Shared definitions of post meta.
 *
 * @package Klosz
 */

namespace Klosz;

/**
 * Arguments for register_post_meta(), so every field is checked the same way.
 *
 * No auth_callback on purpose: for keys without a leading underscore WordPress already asks
 * whether the user may edit the post.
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
			'show_in_rest'      => true,
		);
	}
}

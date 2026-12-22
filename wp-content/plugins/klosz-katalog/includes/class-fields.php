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

	public const LARGEST_NUMBER = 100000;

	/**
	 * A measured number with at most one decimal; 0 means "not given".
	 *
	 * @return array<string, mixed>
	 */
	public static function measure(): array {
		return self::number( 'number', static fn ( $number ): float => min( round( abs( (float) $number ), 1 ), self::LARGEST_NUMBER ) );
	}

	/**
	 * A whole number from 0 up; 0 means "not given".
	 *
	 * @return array<string, mixed>
	 */
	public static function whole_number(): array {
		return self::number( 'integer', static fn ( $number ): int => min( absint( $number ), self::LARGEST_NUMBER ) );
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
			'revisions_enabled' => true,
		);
	}

	/**
	 * A whole number that may repeat: one meta row per value, so queries can look for each.
	 *
	 * @param array<string, mixed> $schema Extra REST schema of a single value.
	 * @return array<string, mixed>
	 */
	public static function repeated_number( array $schema = array() ): array {
		return array(
			'type'              => 'integer',
			'single'            => false,
			'sanitize_callback' => 'absint',
			'show_in_rest'      => array( 'schema' => array( 'type' => 'integer' ) + $schema ),
			'revisions_enabled' => true,
		);
	}

	/**
	 * All values of a repeated field; none when there is no such post.
	 *
	 * @param int    $post_id Post the field belongs to.
	 * @param string $field   Meta key.
	 * @return array<int>
	 */
	public static function repeated( int $post_id, string $field ): array {
		$rows = get_post_meta( $post_id, $field, false );

		return is_array( $rows ) ? array_map( 'absint', $rows ) : array();
	}

	/**
	 * Common part of the numeric fields.
	 *
	 * @param string   $type     REST and meta type.
	 * @param callable $sanitize Turns any input into an accepted number.
	 * @return array<string, mixed>
	 */
	private static function number( string $type, callable $sanitize ): array {
		return array(
			'type'              => $type,
			'single'            => true,
			'default'           => 0,
			'sanitize_callback' => $sanitize,
			'show_in_rest'      => array(
				'schema' => array(
					'minimum' => 0,
					'maximum' => self::LARGEST_NUMBER,
				),
			),
			'revisions_enabled' => true,
		);
	}
}

<?php
/**
 * Where and when the project was made, for example "Łódź, 2026".
 *
 * @var WP_Block $block Block instance.
 *
 * @package Klosz
 */

namespace Klosz;

defined( 'ABSPATH' ) || exit;

$klosz_place = Projects::place_and_year( (int) ( $block->context['postId'] ?? get_the_ID() ) );

if ( '' !== $klosz_place ) {
	printf(
		'<p %s>%s</p>',
		get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		esc_html( $klosz_place )
	);
}

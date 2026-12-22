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

$klosz_project_id = (int) ( $block->context['postId'] ?? get_the_ID() );
$klosz_place      = implode(
	', ',
	array_filter(
		array(
			(string) get_post_meta( $klosz_project_id, Projects::PLACE, true ),
			(string) absint( get_post_meta( $klosz_project_id, Projects::YEAR, true ) ),
		)
	)
);

if ( '' !== $klosz_place ) {
	printf(
		'<p %s>%s</p>',
		get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		esc_html( $klosz_place )
	);
}

<?php
/**
 * Title: Previous and next project
 * Slug: klosz/other-projects
 * Categories: klosz
 * Inserter: false
 *
 * @package Klosz
 */

$klosz_directions = array(
	'previous' => __( 'Previous project:', 'klosz' ),
	'next'     => __( 'Next project:', 'klosz' ),
);

foreach ( $klosz_directions as $klosz_direction => $klosz_label ) {
	$klosz_link = array(
		'type'      => $klosz_direction,
		'label'     => $klosz_label,
		'showTitle' => true,
		'linkLabel' => true,
	);

	echo '<!-- wp:post-navigation-link ' . serialize_block_attributes( $klosz_link ) . " /-->\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped for a block comment.
}

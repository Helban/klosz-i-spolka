<?php
/**
 * Title: Search form
 * Slug: klosz/search-form
 * Categories: klosz
 * Inserter: false
 *
 * @package Klosz
 */

$klosz_search = array(
	'label'       => __( 'Search the site', 'klosz' ),
	'showLabel'   => false,
	'placeholder' => __( 'What are you looking for?', 'klosz' ),
	'width'       => 28,
	'widthUnit'   => 'rem',
	'buttonText'  => __( 'Search', 'klosz' ),
);
?>
<!-- wp:search <?php echo serialize_block_attributes( $klosz_search ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped for a block comment. ?> /-->

<?php
/**
 * Title: No projects yet
 * Slug: klosz/no-projects
 * Categories: klosz
 * Inserter: false
 *
 * @package Klosz
 */

/* translators: 1: opening tag of a link, 2: its closing tag. */
$klosz_text = __( 'Photos of our first projects are on their way. Meanwhile, see the %1$slamps in the catalogue%2$s.', 'klosz' );
$klosz_link = '<a href="' . esc_url( klosz_address( 'klosz_lamp' ) ) . '">';
?>
<!-- wp:paragraph {"className":"lead","fontSize":"large"} -->
<p class="lead has-large-font-size"><?php echo wp_kses_post( sprintf( $klosz_text, $klosz_link, '</a>' ) ); ?></p>
<!-- /wp:paragraph -->

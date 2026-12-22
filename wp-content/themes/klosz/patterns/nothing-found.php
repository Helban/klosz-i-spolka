<?php
/**
 * Title: Nothing found
 * Slug: klosz/nothing-found
 * Categories: klosz
 * Inserter: false
 *
 * @package Klosz
 */

/* translators: 1: opening tag of a link, 2: its closing tag. */
$klosz_text = __( 'We found nothing like that. Try a shorter word or look through the %1$slamp catalogue%2$s.', 'klosz' );
$klosz_link = '<a href="' . esc_url( klosz_address( 'klosz_lamp' ) ) . '">';
?>
<!-- wp:paragraph {"className":"lead","fontSize":"large"} -->
<p class="lead has-large-font-size"><?php echo wp_kses_post( sprintf( $klosz_text, $klosz_link, '</a>' ) ); ?></p>
<!-- /wp:paragraph -->

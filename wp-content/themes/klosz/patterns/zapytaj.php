<?php
/**
 * Title: Invitation to write
 * Slug: klosz/zapytaj
 * Categories: klosz
 *
 * @package Klosz
 */

?>
<!-- wp:group {"align":"full","className":"lights-on","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained","contentSize":"80rem"}} -->
<div class="wp-block-group alignfull lights-on" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What do you want to light?', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size"><?php esc_html_e( 'Tell us what kind of place it is and how high the ceiling is. We’ll suggest a lamp and a colour of light.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( klosz_address( 'kontakt' ) ); ?>"><?php esc_html_e( 'Write to the workshop', 'klosz' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

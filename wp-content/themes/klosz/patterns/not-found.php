<?php
/**
 * Title: Page not found
 * Slug: klosz/not-found
 * Categories: klosz
 * Inserter: false
 *
 * @package Klosz
 */

?>
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'It’s dark in here', 'klosz' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size"><?php esc_html_e( 'There is nothing at this address. A lamp may have been renamed, or there is a typo in the link.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( klosz_address( 'klosz_lamp' ) ); ?>"><?php esc_html_e( 'Go to the lamps', 'klosz' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

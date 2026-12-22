<?php
/**
 * Title: No lamps found
 * Slug: klosz/no-lamps
 * Categories: klosz
 * Inserter: false
 *
 * @package Klosz
 */

?>
<!-- wp:paragraph {"className":"lead","fontSize":"large"} -->
<p class="lead has-large-font-size"><?php esc_html_e( 'We have no lamp like that right now. Change the filters or tell us what you are looking for. We also make lamps to order.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( klosz_address( 'kontakt' ) ); ?>"><?php esc_html_e( 'Write to the workshop', 'klosz' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

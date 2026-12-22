<?php
/**
 * Title: A shade from one disc
 * Slug: klosz/klosz
 * Categories: klosz
 *
 * @package Klosz
 */

?>
<!-- wp:group {"align":"full","className":"workshop","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull workshop"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/photos/klosze.webp' ) ); ?>" alt="<?php esc_attr_e( 'Raw steel shades on the workshop table, a flat disc of sheet metal behind them', 'klosz' ); ?>"/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"words","layout":{"type":"default"}} -->
<div class="wp-block-group words"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'A shade spun from a single disc', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'The disc turns on a lathe while a roller presses it against a form until it becomes a dome. That is why our shades have no seam and no weld.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( klosz_address( 'pracownia' ) ); ?>"><?php esc_html_e( 'See how a lamp is made', 'klosz' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

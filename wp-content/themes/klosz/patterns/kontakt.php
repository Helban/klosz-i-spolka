<?php
/**
 * Title: Contact
 * Slug: klosz/kontakt
 * Categories: klosz
 *
 * @package Klosz
 */

$klosz_form = array(
	'intro' => __( 'Describe the place you want to light and tell us how high the ceiling is.', 'klosz' ),
	'note'  => __( 'This is a demo site: your enquiry goes to the WordPress dashboard and disappears after 7 days.', 'klosz' ),
);
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"80rem"}} -->
<div class="wp-block-group alignfull" style="padding-top:0;padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:group {"className":"contact","layout":{"type":"default"}} -->
<div class="wp-block-group contact"><!-- wp:klosz/enquiry-form <?php echo serialize_block_attributes( $klosz_form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped for a block comment. ?> -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'This is a demo site, so nobody will reply. Your enquiry is now in the WordPress dashboard and will disappear by itself after 7 days. This is how the owner sees it:', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/photos/' . _x( 'enquiries-dashboard.webp', 'file name of a screenshot', 'klosz' ) ) ); ?>" alt="<?php esc_attr_e( 'List of enquiries in the WordPress dashboard: name, lamp, beginning of the message and state', 'klosz' ); ?>"/></figure>
<!-- /wp:image -->
<!-- /wp:klosz/enquiry-form -->

<!-- wp:group {"className":"contact-facts","layout":{"type":"default"}} -->
<div class="wp-block-group contact-facts"><!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size"><?php esc_html_e( 'E-mail', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="mailto:pracownia@kloszispolka.example">pracownia@kloszispolka.example</a><br><?php esc_html_e( 'The address is made up, like the whole company.', 'klosz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size"><?php esc_html_e( 'Phone', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>000 000 000<br><?php esc_html_e( 'The number is made up too.', 'klosz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size"><?php esc_html_e( 'Workshop', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'ul. Zmierzchowa 7, 90-000 Łódź, Poland', 'klosz' ); ?><br><?php esc_html_e( 'Monday to Friday, 9 am to 4 pm. Let us know a day ahead.', 'klosz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

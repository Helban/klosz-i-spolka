<?php
/**
 * Title: Privacy policy
 * Slug: klosz/prywatnosc
 * Categories: klosz
 * Inserter: false
 *
 * @package Klosz
 */

/* translators: %s: link. */
$klosz_who = sprintf( __( 'This is a demo site, and the company Klosz i Spółka does not exist. The site is run by me, Adam Kramarczyk (%s), and I am responsible for the data from the form.', 'klosz' ), '<a href="https://helban.dev">helban.dev</a>' );
/* translators: %s: link. */
$klosz_sooner = sprintf( __( 'Do you want your enquiry gone sooner? Write to %s from the address you gave in the form.', 'klosz' ), '<a href="mailto:contact@helban.dev">contact@helban.dev</a>' );
?>
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( $klosz_who ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What this site does not collect', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'The site has no analytics, ads or social media buttons, and it sets no cookies in a visitor’s browser. Fonts and pictures load from the same server.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'The enquiry form', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Your name, e-mail address, phone number and message are saved in this site’s dashboard. They are there only to show how the form works: I pass them on to nobody, and nobody replies to them. After 7 days they are deleted automatically. They stay in the server’s daily backups for about two more weeks.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php echo wp_kses_post( $klosz_sooner ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'After you send an enquiry, the site keeps a hash of your IP address for two days at most. It stops one person from flooding the dashboard with hundreds of enquiries.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What the server records', 'klosz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'The server logs the IP address, the time and the address of the page opened. These entries are used only to look into failures and attacks, and the server keeps them for 90 days at most.', 'klosz' ); ?></p>
<!-- /wp:paragraph -->

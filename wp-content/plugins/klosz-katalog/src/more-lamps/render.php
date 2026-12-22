<?php
/**
 * Projects with this lamp, then other lamps: of the same kind first.
 *
 * @var WP_Block $block Block instance.
 *
 * @package Klosz
 */

namespace Klosz;

defined( 'ABSPATH' ) || exit;

$klosz_lamp_id = (int) ( $block->context['postId'] ?? get_the_ID() );

if ( Lamps::POST_TYPE !== get_post_type( $klosz_lamp_id ) ) {
	return;
}

$klosz_nearby   = new Nearby( $klosz_lamp_id );
$klosz_sections = array(
	array( 'linked-photos is-wide', __( 'Projects with this lamp', 'klosz-katalog' ), $klosz_nearby->projects(), 'medium_large' ),
	array( 'linked-photos', __( 'Other lamps', 'klosz-katalog' ), $klosz_nearby->lamps(), Lamps::PHOTO_SIZE ),
);
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>>
	<?php foreach ( $klosz_sections as list( $klosz_class, $klosz_heading, $klosz_entries, $klosz_size ) ) : ?>
		<?php if ( $klosz_entries ) : ?>
			<section>
				<h2><?php echo esc_html( $klosz_heading ); ?></h2>
				<ul class="<?php echo esc_attr( $klosz_class ); ?>">
					<?php foreach ( $klosz_entries as $klosz_entry ) : ?>
						<li>
							<a href="<?php echo esc_url( get_permalink( $klosz_entry ) ); ?>">
								<?php echo get_the_post_thumbnail( $klosz_entry, $klosz_size, array( 'alt' => '' ) ); ?>
								<span>
									<?php echo esc_html( get_the_title( $klosz_entry ) ); ?>
									<?php if ( Projects::POST_TYPE === $klosz_entry->post_type ) : ?>
										<small><?php echo esc_html( Projects::place_and_year( $klosz_entry->ID ) ); ?></small>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	<?php endforeach; ?>
</div>

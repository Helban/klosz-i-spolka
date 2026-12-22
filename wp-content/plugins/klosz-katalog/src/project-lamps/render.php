<?php
/**
 * Links to the published lamps used in a project.
 *
 * @var WP_Block $block Block instance.
 *
 * @package Klosz
 */

namespace Klosz;

defined( 'ABSPATH' ) || exit;

$klosz_project_id = (int) ( $block->context['postId'] ?? get_the_ID() );
$klosz_lamp_ids   = array_unique( array_map( Languages::in_current( ... ), Fields::repeated( $klosz_project_id, Projects::LAMP ) ) );

if ( ! $klosz_lamp_ids || post_password_required( $klosz_project_id ) ) {
	return;
}

$klosz_used_lamps = get_posts(
	array(
		'post_type'      => Lamps::POST_TYPE,
		'post__in'       => $klosz_lamp_ids,
		'orderby'        => 'post__in',
		'posts_per_page' => count( $klosz_lamp_ids ),
	)
);

if ( ! $klosz_used_lamps ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>>
	<h2><?php esc_html_e( 'Lamps used here', 'klosz-katalog' ); ?></h2>
	<ul class="linked-photos">
	<?php foreach ( $klosz_used_lamps as $klosz_used_lamp ) : ?>
		<li>
			<a href="<?php echo esc_url( get_permalink( $klosz_used_lamp ) ); ?>">
				<?php echo get_the_post_thumbnail( $klosz_used_lamp, Lamps::PHOTO_SIZE, array( 'alt' => '' ) ); ?>
				<span><?php echo esc_html( get_the_title( $klosz_used_lamp ) ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
	</ul>
</section>

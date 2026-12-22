<?php
/**
 * The lamp's numbers: a table on its page, one line on a card, or the price alone.
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 *
 * @package Klosz
 */

namespace Klosz;

defined( 'ABSPATH' ) || exit;

$klosz_lamp_id = (int) ( $block->context['postId'] ?? get_the_ID() );

if ( post_password_required( $klosz_lamp_id ) ) {
	return;
}

$klosz_lamp    = new Lamp_Data( $klosz_lamp_id );
$klosz_wrapper = get_block_wrapper_attributes( array( 'class' => 'is-' . $attributes['display'] ) );

if ( 'table' === $attributes['display'] ) {
	$klosz_details = $klosz_lamp->details();

	if ( ! $klosz_details ) {
		return;
	}
	?>
	<dl <?php echo $klosz_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>>
		<?php foreach ( $klosz_details as $klosz_label => $klosz_text ) : ?>
			<div>
				<dt><?php echo esc_html( $klosz_label ); ?></dt>
				<dd><?php echo esc_html( $klosz_text ); ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
	<?php
	return;
}

$klosz_line = 'price' === $attributes['display'] ? $klosz_lamp->price() : implode( ', ', $klosz_lamp->summary() );

if ( '' !== $klosz_line ) {
	printf(
		'<p %s>%s</p>',
		$klosz_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		esc_html( $klosz_line )
	);
}

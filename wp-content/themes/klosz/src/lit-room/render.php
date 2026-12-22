<?php
/**
 * The room: a still picture, a canvas that lights it up, and the controls.
 *
 * @var array  $attributes Block attributes.
 * @var string $content    Heading and text written by the owner.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

$klosz_room = get_theme_file_uri( 'assets/room' );
// A layer kept by the browser must never meet the brightness numbers of a newer one.
$klosz_ver   = wp_get_theme()->get( 'Version' );
$klosz_lamps = klosz_room_lamps();
$klosz_texts = array(
	'allOff'   => __( 'Switch all off', 'klosz' ),
	'allOn'    => __( 'Switch all on', 'klosz' ),
	'isOn'     => __( 'It is on now.', 'klosz' ),
	'isOff'    => __( 'It is off now.', 'klosz' ),
	'likeness' => array(
		array(
			'upTo' => 2400,
			'text' => __( 'like a candle', 'klosz' ),
		),
		array(
			'upTo' => 2900,
			'text' => __( 'like a bulb', 'klosz' ),
		),
		array(
			'upTo' => 3500,
			'text' => __( 'like a halogen', 'klosz' ),
		),
		array(
			'upTo' => 4000,
			'text' => __( 'for work', 'klosz' ),
		),
	),
);
$klosz_setup = array(
	'version'   => $klosz_ver,
	'scenes'    => wp_json_file_decode( get_theme_file_path( 'assets/room/room.json' ), array( 'associative' => true ) ),
	'texts'     => $klosz_texts,
	'catalogue' => $klosz_lamps,
);
$klosz_go    = '' === $attributes['buttonUrl'] ? klosz_address( 'klosz_lamp' ) : $attributes['buttonUrl'];
$klosz_go    = str_starts_with( $klosz_go, '/' ) ? home_url( $klosz_go ) : $klosz_go;
$klosz_label = '' === $attributes['buttonText'] ? __( 'See the lamps', 'klosz' ) : $attributes['buttonText'];
$klosz_alt   = __( 'A room at dusk: a leather armchair with a reading lamp, a round table under a wide lamp and a chest of drawers with a glass globe hanging above it', 'klosz' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'alignfull', 'data-lit-room' => $klosz_room ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Escaped by WordPress. ?>>
	<div class="lit-room__picture">
		<?php foreach ( array( 'dusk', 'lit' ) as $klosz_poster ) : ?>
			<picture class="is-<?php echo esc_attr( $klosz_poster ); ?>">
				<?php foreach ( array( 'avif', 'webp' ) as $klosz_format ) : ?>
					<source media="(max-aspect-ratio: 4/5)" type="image/<?php echo esc_attr( $klosz_format ); ?>" srcset="<?php echo esc_url( "{$klosz_room}/phone/{$klosz_poster}.{$klosz_format}?ver={$klosz_ver}" ); ?>">
					<source type="image/<?php echo esc_attr( $klosz_format ); ?>" srcset="<?php echo esc_url( "{$klosz_room}/wide/{$klosz_poster}.{$klosz_format}?ver={$klosz_ver}" ); ?>">
				<?php endforeach; ?>
				<img src="<?php echo esc_url( "{$klosz_room}/wide/{$klosz_poster}.webp?ver={$klosz_ver}" ); ?>" width="2200" height="1238" decoding="async"
					<?php if ( 'dusk' === $klosz_poster ) : ?>
						fetchpriority="high" alt="<?php echo esc_attr( $klosz_alt ); ?>"
					<?php else : ?>
						loading="lazy" alt=""
					<?php endif; ?>
				>
			</picture>
		<?php endforeach; ?>
		<canvas aria-hidden="true"></canvas>
	</div>
	<div class="lit-room__words">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?>
	</div>
	<div class="lit-room__lamps" role="group" aria-label="<?php esc_attr_e( 'Lamps in the room', 'klosz' ); ?>">
	<?php foreach ( $klosz_lamps as $klosz_slug => $klosz_lamp ) : ?>
		<button class="lit-room__lamp" type="button" data-lamp="<?php echo esc_attr( $klosz_slug ); ?>" aria-pressed="false" hidden><span><?php echo esc_html( $klosz_lamp['name'] ); ?></span></button>
	<?php endforeach; ?>
	</div>
	<p class="lit-room__hint" data-hint aria-live="polite"><?php esc_html_e( 'Switch all off, then light one at a time.', 'klosz' ); ?></p>
	<div class="lit-room__dials">
		<div class="lit-room__warmth">
			<p><label for="lit-room-warmth"><?php esc_html_e( 'Colour of light', 'klosz' ); ?></label><output for="lit-room-warmth" data-warmth-output><?php esc_html_e( '2700 K, like a bulb', 'klosz' ); ?></output></p>
			<input id="lit-room-warmth" type="range" min="2200" max="4000" step="100" value="2700" autocomplete="off" data-warmth>
		</div>
		<button class="lit-room__all" type="button" data-all><?php echo esc_html( $klosz_texts['allOn'] ); ?></button>
		<a class="lit-room__go wp-element-button" href="<?php echo esc_url( $klosz_go ); ?>"><?php echo esc_html( $klosz_label ); ?></a>
	</div>
	<script type="application/json"><?php echo wp_json_encode( $klosz_setup, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
</div>

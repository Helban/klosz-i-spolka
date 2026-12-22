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
	'allOff'   => 'Zgaś wszystkie',
	'allOn'    => 'Zapal wszystkie',
	'isOn'     => 'Teraz świeci.',
	'isOff'    => 'Teraz nie świeci.',
	'likeness' => array(
		array(
			'upTo' => 2400,
			'text' => 'jak świeca',
		),
		array(
			'upTo' => 2900,
			'text' => 'jak żarówka',
		),
		array(
			'upTo' => 3500,
			'text' => 'jak halogen',
		),
		array(
			'upTo' => 4000,
			'text' => 'do pracy',
		),
	),
);
$klosz_setup = array(
	'version'   => $klosz_ver,
	'scenes'    => wp_json_file_decode( get_theme_file_path( 'assets/room/room.json' ), array( 'associative' => true ) ),
	'texts'     => $klosz_texts,
	'catalogue' => $klosz_lamps,
);
$klosz_go    = str_starts_with( $attributes['buttonUrl'], '/' ) ? home_url( $attributes['buttonUrl'] ) : $attributes['buttonUrl'];
$klosz_alt   = 'Pokój o zmierzchu: skórzany fotel z lampą do czytania, okrągły stół pod szeroką lampą i komoda, nad którą wisi szklana kula';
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
	<div class="lit-room__lamps" role="group" aria-label="Lampy w pokoju">
	<?php foreach ( $klosz_lamps as $klosz_slug => $klosz_lamp ) : ?>
		<button class="lit-room__lamp" type="button" data-lamp="<?php echo esc_attr( $klosz_slug ); ?>" aria-pressed="false" hidden><span><?php echo esc_html( $klosz_lamp['name'] ); ?></span></button>
	<?php endforeach; ?>
	</div>
	<p class="lit-room__hint" data-hint aria-live="polite">Zgaś wszystkie, a potem zapalaj po jednej.</p>
	<div class="lit-room__dials">
		<div class="lit-room__warmth">
			<p><label for="lit-room-warmth">Barwa światła</label><output for="lit-room-warmth" data-warmth-output>2700 K, jak żarówka</output></p>
			<input id="lit-room-warmth" type="range" min="2200" max="4000" step="100" value="2700" autocomplete="off" data-warmth>
		</div>
		<button class="lit-room__all" type="button" data-all>Zapal wszystkie</button>
		<a class="lit-room__go wp-element-button" href="<?php echo esc_url( $klosz_go ); ?>"><?php echo esc_html( $attributes['buttonText'] ); ?></a>
	</div>
	<script type="application/json"><?php echo wp_json_encode( $klosz_setup, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
</div>

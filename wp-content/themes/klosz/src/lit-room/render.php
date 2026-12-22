<?php
/**
 * The room: a still picture at dusk, a canvas that lights it up, and the controls.
 *
 * @var string $content Heading and text written by the owner.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

$klosz_room   = get_theme_file_uri( 'assets/room' );
$klosz_scenes = wp_json_file_decode( get_theme_file_path( 'assets/room/room.json' ), array( 'associative' => true ) );
$klosz_lamps  = array(
	'kopula' => 'Kopuła 60',
	'kula'   => 'Kula 25',
	'grzyb'  => 'Grzyb 35',
	'tarcza' => 'Tarcza 30',
	'zuraw'  => 'Żuraw 150',
	'stozki' => 'Stożek 16',
);
$klosz_alt    = 'Pokój o zmierzchu: skórzany fotel z lampą do czytania, okrągły stół pod szeroką lampą i komoda, nad którą wisi szklana kula';
?>
<div <?php echo get_block_wrapper_attributes( array( 'data-lit-room' => $klosz_room ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>>
	<div class="lit-room__picture">
		<picture>
			<source media="(max-width: 47.99rem)" srcset="<?php echo esc_url( $klosz_room . '/phone/poster.avif' ); ?>" width="1000" height="1500">
			<img src="<?php echo esc_url( $klosz_room . '/wide/poster.avif' ); ?>" width="2200" height="1238" fetchpriority="high" decoding="async" alt="<?php echo esc_attr( $klosz_alt ); ?>">
		</picture>
		<canvas aria-hidden="true"></canvas>
		<?php foreach ( $klosz_lamps as $klosz_slug => $klosz_name ) : ?>
			<button class="lit-room__lamp" type="button" data-lamp="<?php echo esc_attr( $klosz_slug ); ?>" aria-pressed="false" hidden><span><?php echo esc_html( $klosz_name ); ?></span></button>
		<?php endforeach; ?>
	</div>
	<div class="lit-room__words"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?></div>
	<div class="lit-room__dials">
		<div class="lit-room__warmth">
			<p><label for="lit-room-warmth">Barwa światła</label><output for="lit-room-warmth" data-warmth-output>2700 K, jak żarówka</output></p>
			<input id="lit-room-warmth" type="range" min="2200" max="4000" step="100" value="2700" data-warmth>
		</div>
		<button class="lit-room__all" type="button" data-all>Zapal wszystkie</button>
		<a class="lit-room__go wp-element-button" href="<?php echo esc_url( home_url( '/lampy/' ) ); ?>">Zobacz lampy</a>
	</div>
	<script type="application/json"><?php echo wp_json_encode( $klosz_scenes, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
</div>

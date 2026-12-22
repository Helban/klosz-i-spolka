<?php
/**
 * The filter form. Works as a plain GET form; the script only spares the page reload.
 *
 * @package Klosz
 */

namespace Klosz;

defined( 'ABSPATH' ) || exit;

wp_interactivity_state( 'klosz/lamp-filters', array( 'answersAtOnce' => false ) );

$klosz_filters = Catalogue::current_filters();
$klosz_offered = new Offered_Choices( $klosz_filters );
$klosz_address = get_post_type_archive_link( Lamps::POST_TYPE );
$klosz_kinds   = get_terms(
	array(
		'taxonomy' => Lamps::KIND,
		'orderby'  => 'term_id',
	)
);
// Kinds with equally many lamps keep the order they were added in. The database would shuffle them.
$klosz_kinds   = is_wp_error( $klosz_kinds ) ? array() : wp_list_sort( $klosz_kinds, 'count', 'DESC' );
$klosz_kinds   = wp_list_pluck( $klosz_kinds, 'name', 'slug' );
$klosz_colours = array();

foreach ( Lamps::COLOURS as $klosz_kelvin ) {
	/* translators: %s: colour temperature in kelvins. */
	$klosz_colours[ $klosz_kelvin ] = sprintf( __( '%s K', 'klosz-katalog' ), $klosz_kelvin );
}

$klosz_selects = array(
	array( Lamp_Filters::POWER, __( 'Power', 'klosz-katalog' ), Lamp_Filters::power_labels(), $klosz_filters->power ),
	array( Lamp_Filters::COLOUR, __( 'Colour of light', 'klosz-katalog' ), $klosz_colours, $klosz_filters->colour ),
	array( Lamp_Filters::DIAMETER, __( 'Diameter', 'klosz-katalog' ), Lamp_Filters::diameter_labels(), $klosz_filters->diameter ),
);
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>
	data-wp-interactive="klosz/lamp-filters"
	data-wp-router-region="klosz/lamp-filters"
	data-wp-init="callbacks.catchUp"
>
	<form
		action="<?php echo esc_url( $klosz_address ); ?>"
		data-wp-on--change="actions.apply"
		data-wp-on--submit="actions.submit"
	>
		<fieldset class="lamp-filters__kinds">
			<legend><?php esc_html_e( 'Type', 'klosz-katalog' ); ?></legend>
			<?php foreach ( array( '' => __( 'All', 'klosz-katalog' ) ) + $klosz_kinds as $klosz_slug => $klosz_name ) : ?>
				<label>
					<input
						type="radio"
						name="<?php echo esc_attr( Addresses::parameter( Lamp_Filters::KIND ) ); ?>"
						value="<?php echo esc_attr( $klosz_slug ); ?>"
						<?php checked( $klosz_filters->kind, $klosz_slug ); ?>
						<?php disabled( '' !== $klosz_slug && $klosz_slug !== $klosz_filters->kind && $klosz_offered->is_dead_end( Lamp_Filters::KIND, $klosz_slug ) ); ?>
					>
					<span><?php echo esc_html( $klosz_name ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<?php foreach ( $klosz_selects as list( $klosz_name, $klosz_label, $klosz_choices, $klosz_chosen ) ) : ?>
			<label class="lamp-filters__choice">
				<span><?php echo esc_html( $klosz_label ); ?></span>
				<select name="<?php echo esc_attr( Addresses::parameter( $klosz_name ) ); ?>">
					<option value=""><?php esc_html_e( 'any', 'klosz-katalog' ); ?></option>
					<?php foreach ( $klosz_choices as $klosz_key => $klosz_text ) : ?>
						<option
							value="<?php echo esc_attr( Addresses::choice( (string) $klosz_key ) ); ?>"
							<?php selected( $klosz_chosen, (string) $klosz_key ); ?>
							<?php disabled( (string) $klosz_key !== $klosz_chosen && $klosz_offered->is_dead_end( $klosz_name, (string) $klosz_key ) ); ?>
						>
							<?php echo esc_html( $klosz_text ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>
		<?php if ( $klosz_filters->are_active() ) : ?>
			<a class="lamp-filters__clear" data-wp-on--click="actions.clear" href="<?php echo esc_url( $klosz_address ); ?>"><?php esc_html_e( 'Clear filters', 'klosz-katalog' ); ?></a>
		<?php endif; ?>
		<button type="submit" data-wp-bind--hidden="state.answersAtOnce"><?php esc_html_e( 'Show', 'klosz-katalog' ); ?></button>
	</form>
</div>

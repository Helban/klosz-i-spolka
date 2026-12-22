<?php
/**
 * The enquiry form, or thanks for sending it.
 *
 * @var array  $attributes Block attributes.
 * @var string $content    What the owner wants to show after sending.
 *
 * @package Klosz
 */

namespace Klosz\Enquiries;

use Klosz\Lamp_Data;
use Klosz\Lamps;

defined( 'ABSPATH' ) || exit;

$klosz_page    = (string) get_permalink();
$klosz_wrapper = get_block_wrapper_attributes();

if ( Form::is_sent() && ! Form::errors() ) {
	?>
	<div <?php echo $klosz_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>>
		<h2><?php esc_html_e( 'Thank you, your enquiry is with us', 'klosz-katalog' ); ?></h2>
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?>
		<p><a href="<?php echo esc_url( $klosz_page ); ?>"><?php esc_html_e( 'Send another enquiry', 'klosz-katalog' ); ?></a></p>
	</div>
	<?php
	return;
}

$klosz_enquiry = Form::shown();
$klosz_errors  = Form::errors();
$klosz_fields  = array(
	array(
		'name'         => 'name',
		'label'        => __( 'Name', 'klosz-katalog' ),
		'type'         => 'text',
		'autocomplete' => 'name',
		'value'        => $klosz_enquiry->name,
	),
	array(
		'name'         => 'email',
		'label'        => __( 'E-mail', 'klosz-katalog' ),
		'type'         => 'email',
		'autocomplete' => 'email',
		'value'        => $klosz_enquiry->email,
	),
	array(
		'name'         => 'phone',
		'label'        => __( 'Phone (optional)', 'klosz-katalog' ),
		'type'         => 'tel',
		'autocomplete' => 'tel',
		'value'        => $klosz_enquiry->phone,
	),
);

// The message under a field and the attributes that tie it to the field.
$klosz_error = static function ( string $field ) use ( $klosz_errors ): void {
	if ( isset( $klosz_errors[ $field ] ) ) {
		printf( '<span class="enquiry-form__error" id="enquiry-%s-error">%s</span>', esc_attr( $field ), esc_html( $klosz_errors[ $field ] ) );
	}
};
$klosz_tie   = static function ( string $field ) use ( $klosz_errors ): void {
	if ( isset( $klosz_errors[ $field ] ) ) {
		printf( ' aria-invalid="true" aria-describedby="enquiry-%s-error"%s', esc_attr( $field ), ! isset( $klosz_errors['form'] ) && array_key_first( $klosz_errors ) === $field ? ' autofocus' : '' );
	}
};
?>
<div <?php echo $klosz_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>>
	<?php if ( '' !== $attributes['intro'] ) : ?>
		<p class="enquiry-form__intro"><?php echo esc_html( $attributes['intro'] ); ?></p>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( $klosz_page ); ?>">
		<?php if ( $klosz_errors ) : ?>
			<p class="enquiry-form__error" role="alert" tabindex="-1"<?php echo isset( $klosz_errors['form'] ) ? ' autofocus' : ''; ?>><?php echo esc_html( $klosz_errors['form'] ?? __( 'The enquiry has not been sent yet. Correct the marked fields.', 'klosz-katalog' ) ); ?></p>
		<?php endif; ?>

		<?php if ( $klosz_enquiry->lamp_id ) : ?>
			<div class="enquiry-form__lamp">
				<?php
				echo get_the_post_thumbnail(
					$klosz_enquiry->lamp_id,
					Lamps::PHOTO_SIZE,
					array(
						'alt'           => '',
						'sizes'         => '6rem',
						'fetchpriority' => 'auto',
					)
				);
				?>
				<p>
					<?php esc_html_e( 'You are asking about', 'klosz-katalog' ); ?>
					<strong><?php echo esc_html( $klosz_enquiry->lamp_name() ); ?></strong>
					<?php echo esc_html( ( new Lamp_Data( $klosz_enquiry->lamp_id ) )->price() ); ?>
					<a href="<?php echo esc_url( $klosz_page ); ?>"><?php esc_html_e( 'Choose another lamp', 'klosz-katalog' ); ?></a>
				</p>
				<input type="hidden" name="enquiry[lamp]" value="<?php echo esc_attr( (string) $klosz_enquiry->lamp_id ); ?>">
			</div>
		<?php else : ?>
			<p class="enquiry-form__field">
				<label for="enquiry-lamp"><?php esc_html_e( 'Which lamp?', 'klosz-katalog' ); ?></label>
				<select id="enquiry-lamp" name="enquiry[lamp]">
					<option value="0"><?php esc_html_e( 'I do not know yet, help me choose', 'klosz-katalog' ); ?></option>
					<?php foreach ( array_filter( array_map( Enquiry::lamp_to_ask_about( ... ), wp_list_pluck( Lamps::all(), 'ID' ) ) ) as $klosz_lamp_id ) : ?>
						<option value="<?php echo esc_attr( (string) $klosz_lamp_id ); ?>"><?php echo esc_html( Enquiry::plain_title( $klosz_lamp_id ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endif; ?>

		<p class="enquiry-form__field is-wide">
			<label for="enquiry-message"><?php esc_html_e( 'What do you want to light?', 'klosz-katalog' ); ?></label>
			<textarea id="enquiry-message" name="enquiry[message]" rows="5" maxlength="<?php echo esc_attr( (string) Enquiry::LONGEST_MESSAGE ); ?>" required<?php $klosz_tie( 'message' ); ?>><?php echo esc_textarea( $klosz_enquiry->message ); ?></textarea>
			<?php $klosz_error( 'message' ); ?>
		</p>

		<?php foreach ( $klosz_fields as $klosz_field ) : ?>
			<p class="enquiry-form__field">
				<label for="enquiry-<?php echo esc_attr( $klosz_field['name'] ); ?>"><?php echo esc_html( $klosz_field['label'] ); ?></label>
				<input
					id="enquiry-<?php echo esc_attr( $klosz_field['name'] ); ?>"
					type="<?php echo esc_attr( $klosz_field['type'] ); ?>"
					name="enquiry[<?php echo esc_attr( $klosz_field['name'] ); ?>]"
					value="<?php echo esc_attr( $klosz_field['value'] ); ?>"
					autocomplete="<?php echo esc_attr( $klosz_field['autocomplete'] ); ?>"
					maxlength="<?php echo esc_attr( (string) Enquiry::LONGEST_LINE ); ?>"
					<?php echo 'phone' === $klosz_field['name'] ? '' : 'required'; ?>
					<?php $klosz_tie( $klosz_field['name'] ); ?>
				>
				<?php $klosz_error( $klosz_field['name'] ); ?>
			</p>
		<?php endforeach; ?>

		<p class="enquiry-form__trap" aria-hidden="true">
			<label for="enquiry-remarks"><?php esc_html_e( 'Leave this field empty', 'klosz-katalog' ); ?></label>
			<input id="enquiry-remarks" type="text" name="enquiry[<?php echo esc_attr( Form::TRAP ); ?>]" tabindex="-1" autocomplete="off">
		</p>

		<p class="enquiry-form__send">
			<button type="submit" class="wp-element-button"><?php esc_html_e( 'Send the enquiry', 'klosz-katalog' ); ?></button>
		</p>
		<?php if ( '' !== $attributes['note'] ) : ?>
			<p class="enquiry-form__note"><?php echo esc_html( $attributes['note'] ); ?> <?php the_privacy_policy_link(); ?></p>
		<?php endif; ?>
	</form>
</div>

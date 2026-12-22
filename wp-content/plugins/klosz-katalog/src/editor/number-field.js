import { TextControl } from '@wordpress/components';

/**
 * A whole number; an empty box is stored as 0, "not given".
 *
 * @param {Object}                   props
 * @param {string}                   props.label    Label with the unit.
 * @param {string}                   [props.help]   Hint under the box.
 * @param {number}                   props.number   Current number.
 * @param {(number: number) => void} props.onChange Receives the new number.
 */
export const NumberField = ( { label, help, number, onChange } ) => (
	<TextControl
		label={ label }
		help={ help }
		type="number"
		min={ 0 }
		value={ number || '' }
		onChange={ ( typed ) =>
			onChange( Math.max( 0, parseInt( typed, 10 ) || 0 ) )
		}
		__next40pxDefaultSize
	/>
);

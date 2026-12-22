import { TextControl } from '@wordpress/components';

/**
 * A number from 0 up; an empty box is stored as 0, "not given".
 *
 * @param {Object}                   props
 * @param {string}                   props.label    Label with the unit.
 * @param {string}                   [props.help]   Hint under the box.
 * @param {number}                   [props.step]   Smallest difference that is kept.
 * @param {number}                   props.number   Current number.
 * @param {(number: number) => void} props.onChange Receives the new number.
 */
export const NumberField = ( { label, help, step = 1, number, onChange } ) => (
	<TextControl
		label={ label }
		help={ help }
		type="number"
		min={ 0 }
		step={ step }
		value={ number || '' }
		onChange={ ( typed ) =>
			onChange(
				Math.round( Math.max( 0, parseFloat( typed ) || 0 ) / step ) /
					Math.round( 1 / step )
			)
		}
		__next40pxDefaultSize
	/>
);

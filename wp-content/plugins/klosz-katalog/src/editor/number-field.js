import { TextControl } from '@wordpress/components';
import { useState } from '@wordpress/element';

import { readNumber } from './read-number';

/**
 * A number from 0 up; an empty box is stored as 0, "not given".
 *
 * The box keeps the text as typed until the owner leaves it. Writing the rounded number back after
 * every key would turn "780,50" into 7810.
 *
 * @param {Object}                   props
 * @param {string}                   props.label    Label with the unit.
 * @param {string}                   [props.help]   Hint under the box.
 * @param {number}                   [props.step]   Smallest difference that is kept.
 * @param {number}                   props.number   Current number.
 * @param {(number: number) => void} props.onChange Receives the new number.
 */
export const NumberField = ( { label, help, step = 1, number, onChange } ) => {
	const [ typed, setTyped ] = useState( null );
	const stored = number ? String( number ).replace( '.', ',' ) : '';

	return (
		<TextControl
			label={ label }
			help={ help }
			inputMode="decimal"
			autoComplete="off"
			value={ typed ?? stored }
			onChange={ ( text ) => {
				setTyped( text );
				onChange( readNumber( text, step ) );
			} }
			onBlur={ () => setTyped( null ) }
			__next40pxDefaultSize
		/>
	);
};

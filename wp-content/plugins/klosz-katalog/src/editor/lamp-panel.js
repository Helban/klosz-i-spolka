import {
	BaseControl,
	CheckboxControl,
	Flex,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { FieldsPanel } from './fields-panel';
import { NumberField } from './number-field';
import { useCurrentPostType, useFields } from './use-fields';

const LAMP = 'klosz_lamp';
const COLOUR = 'klosz_colour_temperature';

const COLOURS = [
	{
		kelvin: 2200,
		label: __( '2200 K, like a candle', 'klosz-katalog' ),
	},
	{ kelvin: 2700, label: __( '2700 K, like a bulb', 'klosz-katalog' ) },
	{
		kelvin: 3000,
		label: __( '3000 K, like a halogen', 'klosz-katalog' ),
	},
	{ kelvin: 4000, label: __( '4000 K, for work', 'klosz-katalog' ) },
];

const ColourField = ( { colours, onChange } ) => {
	const toggle = ( kelvin, wanted ) =>
		onChange(
			wanted
				? [ ...colours, kelvin ].sort( ( a, b ) => a - b )
				: colours.filter( ( colour ) => colour !== kelvin )
		);

	return (
		<Flex as="fieldset" direction="column" gap={ 2 }>
			<BaseControl.VisualLabel as="legend">
				{ __( 'Colour of light', 'klosz-katalog' ) }
			</BaseControl.VisualLabel>
			{ COLOURS.map( ( { kelvin, label } ) => (
				<CheckboxControl
					key={ kelvin }
					label={ label }
					checked={ colours.includes( kelvin ) }
					onChange={ ( wanted ) => toggle( kelvin, wanted ) }
				/>
			) ) }
		</Flex>
	);
};

const LampFields = () => {
	const [ fields, setField ] = useFields( LAMP );
	const numberField = ( name, label, help ) => (
		<NumberField
			label={ label }
			help={ help }
			number={ fields[ name ] }
			onChange={ ( number ) => setField( name, number ) }
		/>
	);

	return (
		<FieldsPanel
			name="lamp"
			title={ __( 'Lamp details', 'klosz-katalog' ) }
		>
			{ numberField(
				'klosz_power',
				__( 'Power (W)', 'klosz-katalog' )
			) }
			{ numberField(
				'klosz_diameter',
				__( 'Diameter (cm)', 'klosz-katalog' )
			) }
			{ numberField(
				'klosz_height',
				__( 'Height (cm)', 'klosz-katalog' )
			) }
			<TextControl
				label={ __( 'Material', 'klosz-katalog' ) }
				value={ fields.klosz_material ?? '' }
				onChange={ ( text ) =>
					setField( 'klosz_material', text )
				}
				__next40pxDefaultSize
			/>
			{ numberField(
				'klosz_price_from',
				__( 'Price from (PLN)', 'klosz-katalog' ),
				__( 'Leave empty to hide the price.', 'klosz-katalog' )
			) }
			<ColourField
				colours={ fields[ COLOUR ] ?? [] }
				onChange={ ( colours ) => setField( COLOUR, colours ) }
			/>
		</FieldsPanel>
	);
};

export const LampPanel = () =>
	useCurrentPostType() === LAMP ? <LampFields /> : null;

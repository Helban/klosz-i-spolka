import {
	BaseControl,
	CheckboxControl,
	Flex,
	TextControl,
} from '@wordpress/components';
import { useEntityProp } from '@wordpress/core-data';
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

const PositionField = () => {
	const [ order, setOrder ] = useEntityProp( 'postType', LAMP, 'menu_order' );

	return (
		<NumberField
			label={ __( 'Position in the catalogue', 'klosz-katalog' ) }
			help={ __(
				'Lower numbers come first. A new lamp starts at the top.',
				'klosz-katalog'
			) }
			number={ order }
			onChange={ setOrder }
		/>
	);
};

const describeMeasures = () => [
	{
		name: 'klosz_diameter',
		label: __( 'Diameter (cm)', 'klosz-katalog' ),
	},
	{
		name: 'klosz_height',
		label: __( 'Height (cm)', 'klosz-katalog' ),
	},
	{
		name: 'klosz_cord',
		label: __( 'Cord (cm)', 'klosz-katalog' ),
	},
];

const describeTexts = () => [
	{
		name: 'klosz_light_source',
		label: __( 'Light source', 'klosz-katalog' ),
		help: __(
			'For example: replaceable LED bulb, E27.',
			'klosz-katalog'
		),
	},
	{
		name: 'klosz_material',
		label: __( 'Material', 'klosz-katalog' ),
	},
	{
		name: 'klosz_lead_time',
		label: __( 'Lead time', 'klosz-katalog' ),
		help: __( 'For example: 3 weeks.', 'klosz-katalog' ),
	},
];

const LampFields = () => {
	const [ fields, setField ] = useFields( LAMP );
	const numberField = ( { name, ...description } ) => (
		<NumberField
			key={ name }
			step={ 0.1 }
			number={ fields[ name ] }
			onChange={ ( number ) => setField( name, number ) }
			{ ...description }
		/>
	);

	return (
		<FieldsPanel
			name="lamp"
			title={ __( 'Lamp details', 'klosz-katalog' ) }
		>
			{ numberField( {
				name: 'klosz_price_from',
				label: __( 'Price from (PLN)', 'klosz-katalog' ),
				help: __(
					'Leave empty to hide the price.',
					'klosz-katalog'
				),
				step: 1,
			} ) }
			{ numberField( {
				name: 'klosz_power',
				label: __( 'Power (W)', 'klosz-katalog' ),
			} ) }
			<ColourField
				colours={ fields[ COLOUR ] ?? [] }
				onChange={ ( colours ) => setField( COLOUR, colours ) }
			/>
			{ describeMeasures().map( numberField ) }
			{ describeTexts().map( ( { name, ...description } ) => (
				<TextControl
					key={ name }
					value={ fields[ name ] ?? '' }
					onChange={ ( text ) => setField( name, text ) }
					__next40pxDefaultSize
					{ ...description }
				/>
			) ) }
			<PositionField />
		</FieldsPanel>
	);
};

export const LampPanel = () =>
	useCurrentPostType() === LAMP ? <LampFields /> : null;

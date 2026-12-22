import { FormTokenField, TextControl } from '@wordpress/components';
import { useEntityRecords } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import { FieldsPanel } from './fields-panel';
import { NumberField } from './number-field';
import { useCurrentPostType, useFields } from './use-fields';

const PROJECT = 'klosz_project';
const USED_LAMP = 'klosz_used_lamp';
// The REST API returns at most 100 records at a time; a larger catalogue needs a search box here.
const LAMPS_QUERY = {
	per_page: 100,
	orderby: 'title',
	order: 'asc',
	status: 'publish',
};

const UsedLamps = ( { lampIds, onChange } ) => {
	const { records } = useEntityRecords(
		'postType',
		'klosz_lamp',
		LAMPS_QUERY
	);
	if ( ! records ) {
		return null;
	}
	const titles = records.map( ( { title } ) =>
		decodeEntities( title.rendered )
	);
	// Two lamps can share a name; the number tells them apart.
	const names = new Map(
		records.map( ( { id }, index ) => {
			const title = titles[ index ];
			const isUnique =
				titles.indexOf( title ) === titles.lastIndexOf( title );
			return [ id, isUnique ? title : `${ title } (${ id })` ];
		} )
	);
	const idsByName = new Map(
		[ ...names ].map( ( [ id, name ] ) => [ name, id ] )
	);
	// A lamp that is now a draft is missing from the list but stays in the project.
	const hiddenIds = lampIds.filter( ( id ) => ! names.has( id ) );

	return (
		<FormTokenField
			label={ __( 'Lamps used', 'klosz-katalog' ) }
			value={ lampIds
				.filter( ( id ) => names.has( id ) )
				.map( ( id ) => names.get( id ) ) }
			suggestions={ [ ...idsByName.keys() ] }
			onChange={ ( chosen ) =>
				onChange( [
					...chosen
						.filter( ( name ) => idsByName.has( name ) )
						.map( ( name ) => idsByName.get( name ) ),
					...hiddenIds,
				] )
			}
			__experimentalExpandOnFocus
			__experimentalValidateInput={ ( name ) => idsByName.has( name ) }
			__next40pxDefaultSize
		/>
	);
};

const ProjectFields = () => {
	const [ fields, setField ] = useFields( PROJECT );
	return (
		<FieldsPanel
			name="project"
			title={ __( 'Project details', 'klosz-katalog' ) }
		>
			<TextControl
				label={ __( 'Place', 'klosz-katalog' ) }
				value={ fields.klosz_place ?? '' }
				onChange={ ( place ) => setField( 'klosz_place', place ) }
				__next40pxDefaultSize
			/>
			<NumberField
				label={ __( 'Year', 'klosz-katalog' ) }
				number={ fields.klosz_year }
				onChange={ ( year ) => setField( 'klosz_year', year ) }
			/>
			<UsedLamps
				lampIds={ fields[ USED_LAMP ] ?? [] }
				onChange={ ( ids ) => setField( USED_LAMP, ids ) }
			/>
		</FieldsPanel>
	);
};

export const ProjectPanel = () =>
	useCurrentPostType() === PROJECT ? <ProjectFields /> : null;

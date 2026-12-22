import { Flex } from '@wordpress/components';
import { useRegistry } from '@wordpress/data';
import {
	PluginDocumentSettingPanel,
	store as editorStore,
} from '@wordpress/editor';
import { useEffect } from '@wordpress/element';
import { usePluginContext } from '@wordpress/plugins';
import { store as preferencesStore } from '@wordpress/preferences';

const SCOPE = 'klosz-katalog';

/**
 * Opens a panel the first time a user meets it; afterwards their own choice stands.
 *
 * @param {string} panel Full panel name, with the plugin's.
 */
const useOpenAtFirst = ( panel ) => {
	const { select, dispatch } = useRegistry();

	// Reads the stores inside the effect: React may run it twice, and a second toggle would
	// close the panel again.
	useEffect( () => {
		if ( select( preferencesStore ).get( SCOPE, panel ) ) {
			return;
		}
		// Opened first, marked as seen second: each is saved by its own request, and if the first
		// one lands last, the panel is still open.
		if ( ! select( editorStore ).isEditorPanelOpened( panel ) ) {
			dispatch( editorStore ).toggleEditorPanelOpened( panel );
		}
		dispatch( preferencesStore ).set( SCOPE, panel, true );
	}, [ dispatch, panel, select ] );
};

/**
 * A sidebar panel with evenly spaced fields.
 *
 * @param {Object} props
 * @param {string} props.name     Panel identifier.
 * @param {string} props.title    Panel title.
 * @param {Object} props.children Fields.
 */
export const FieldsPanel = ( { name, title, children } ) => {
	useOpenAtFirst( `${ usePluginContext().name }/${ name }` );

	return (
		<PluginDocumentSettingPanel name={ name } title={ title }>
			<Flex direction="column" gap={ 4 }>
				{ children }
			</Flex>
		</PluginDocumentSettingPanel>
	);
};

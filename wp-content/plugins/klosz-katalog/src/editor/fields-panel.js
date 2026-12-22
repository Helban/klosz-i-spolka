import { Flex } from '@wordpress/components';
import { PluginDocumentSettingPanel } from '@wordpress/editor';

/**
 * A sidebar panel with evenly spaced fields.
 *
 * @param {Object} props
 * @param {string} props.name     Panel identifier.
 * @param {string} props.title    Panel title.
 * @param {Object} props.children Fields.
 */
export const FieldsPanel = ( { name, title, children } ) => (
	<PluginDocumentSettingPanel name={ name } title={ title }>
		<Flex direction="column" gap={ 4 }>
			{ children }
		</Flex>
	</PluginDocumentSettingPanel>
);

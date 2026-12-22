import { useSelect } from '@wordpress/data';
import { PluginPrePublishPanel, store as editorStore } from '@wordpress/editor';
import { __ } from '@wordpress/i18n';

const LAMP = 'klosz_lamp';
const PROJECT = 'klosz_project';

/**
 * Reminds the owner what is still missing before a lamp or a project goes live.
 */
export const PublishCheck = () => {
	const { postType, photo, kinds } = useSelect( ( select ) => {
		const { getCurrentPostType, getEditedPostAttribute } =
			select( editorStore );
		return {
			postType: getCurrentPostType(),
			photo: getEditedPostAttribute( 'featured_media' ),
			kinds: getEditedPostAttribute( 'klosz_lamp_kind' ) ?? [],
		};
	}, [] );

	const missing = [
		! photo &&
			[ LAMP, PROJECT ].includes( postType ) &&
			__( 'There is no main photo.', 'klosz-katalog' ),
		! kinds.length &&
			postType === LAMP &&
			__(
				'No kind is ticked, so the lamp will not show up under any filter.',
				'klosz-katalog'
			),
	].filter( Boolean );

	return missing.length ? (
		<PluginPrePublishPanel
			title={ __( 'Before you publish', 'klosz-katalog' ) }
			initialOpen
		>
			<ul>
				{ missing.map( ( text ) => (
					<li key={ text }>{ text }</li>
				) ) }
			</ul>
		</PluginPrePublishPanel>
	) : null;
};

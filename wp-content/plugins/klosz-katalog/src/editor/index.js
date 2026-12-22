import { select } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { addFilter } from '@wordpress/hooks';
import { registerPlugin } from '@wordpress/plugins';

import { changedFields } from './changed-fields';
import { LampPanel } from './lamp-panel';
import { ProjectPanel } from './project-panel';
import { PublishCheck } from './publish-check';

registerPlugin( 'klosz-lamp', { render: LampPanel } );
registerPlugin( 'klosz-project', { render: ProjectPanel } );
registerPlugin( 'klosz-publish-check', { render: PublishCheck } );

// WordPress sends every field once one has changed. A tab opened before the price changed in the
// other language would then bring the old price back to both.
addFilter( 'editor.preSavePost', 'klosz-katalog/changed-fields', ( edits ) =>
	edits.meta
		? {
				...edits,
				meta: changedFields(
					edits.meta,
					select( editorStore ).getCurrentPostAttribute( 'meta' ) ??
						{}
				),
			}
		: edits
);

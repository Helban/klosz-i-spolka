import { registerPlugin } from '@wordpress/plugins';

import { LampPanel } from './lamp-panel';
import { ProjectPanel } from './project-panel';
import { PublishCheck } from './publish-check';

registerPlugin( 'klosz-lamp', { render: LampPanel } );
registerPlugin( 'klosz-project', { render: ProjectPanel } );
registerPlugin( 'klosz-publish-check', { render: PublishCheck } );

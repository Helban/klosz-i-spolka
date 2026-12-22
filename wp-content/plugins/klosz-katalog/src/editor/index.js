import { registerPlugin } from '@wordpress/plugins';

import { LampPanel } from './lamp-panel';
import { ProjectPanel } from './project-panel';

registerPlugin( 'klosz-lamp', { render: LampPanel } );
registerPlugin( 'klosz-project', { render: ProjectPanel } );

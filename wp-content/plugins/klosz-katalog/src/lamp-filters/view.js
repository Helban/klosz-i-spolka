import { store, withSyncEvent } from '@wordpress/interactivity';

const addressOf = ( form ) => {
	const address = new URL( form.action );
	for ( const [ name, choice ] of new FormData( form ) ) {
		if ( choice ) {
			address.searchParams.set( name, choice );
		}
	}
	return address.href;
};

function* showLamps( form ) {
	const { actions } = yield import( '@wordpress/interactivity-router' );
	yield actions.navigate( addressOf( form ) );
}

store( 'klosz/lamp-filters', {
	actions: {
		*apply( event ) {
			yield* showLamps( event.target.form );
		},
		submit: withSyncEvent( function* ( event ) {
			event.preventDefault();
			yield* showLamps( event.target );
		} ),
	},
} );

import { getElement, store, withSyncEvent } from '@wordpress/interactivity';

const addressOf = ( form ) => {
	const address = new URL( form.action );
	for ( const [ name, choice ] of new FormData( form ) ) {
		if ( choice ) {
			address.searchParams.set( name, choice );
		}
	}
	return address.href;
};

// "Pendant lamps, 5 lamps" instead of "page loaded". Said aloud even when the number stays the
// same, which a live region in the page would pass over.
const announceList = function* () {
	const { speak } = yield import( '@wordpress/a11y' );
	speak(
		[ 'h1', '.wp-block-query p:not(:empty)' ]
			.map( ( text ) => document.querySelector( text )?.textContent )
			.filter( Boolean )
			.join( ', ' )
	);
};

const open = function* ( address ) {
	const { actions } = yield import( '@wordpress/interactivity-router' );
	yield actions.navigate( address, { screenReaderAnnouncement: false } );
	yield* announceList();
};

// Whether the visitor changed anything since the server printed the form.
const wasTouched = ( form ) =>
	[ ...form.querySelectorAll( 'input' ) ].some(
		( choice ) => choice.checked !== choice.defaultChecked
	) ||
	[ ...form.querySelectorAll( 'option' ) ].some(
		( choice ) =>
			choice.selected !== choice.defaultSelected && choice.value !== ''
	);

const { state } = store( 'klosz/lamp-filters', {
	state: { answersAtOnce: false },
	actions: {
		*apply( event ) {
			yield* open( addressOf( event.target.form ) );
		},
		submit: withSyncEvent( function* ( event ) {
			event.preventDefault();
			yield* open( addressOf( event.target ) );
		} ),
		clear: withSyncEvent( function* ( event ) {
			event.preventDefault();
			const form = event.target.closest( 'form' );
			yield* open( event.target.href );
			// The link is gone now, and the keyboard focus would go with it.
			form.querySelector( 'input:checked' ).focus();
		} ),
	},
	callbacks: {
		// On a slow connection a visitor can choose before this script arrives.
		*catchUp() {
			state.answersAtOnce = true;
			const form = getElement().ref.querySelector( 'form' );
			if ( wasTouched( form ) ) {
				yield* open( addressOf( form ) );
			}
		},
	},
} );

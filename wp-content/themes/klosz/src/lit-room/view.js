import { LAMPS } from './light';
import { Stage } from './stage';

const FIRST_LAMP_MS = 500;
const NEXT_LAMP_MS = 520;
const CANVAS_SETTINGS = {
	alpha: false,
	antialias: false,
	powerPreference: 'low-power',
};

const room = document.querySelector( '[data-lit-room]' );
const canvas = room.querySelector( 'canvas' );
const { version, scenes, texts, catalogue } = JSON.parse(
	room.querySelector( 'script[type="application/json"]' ).textContent
);
const buttons = new Map(
	[ ...room.querySelectorAll( '[data-lamp]' ) ].map( ( button ) => [
		button.dataset.lamp,
		button,
	] )
);
const warmth = room.querySelector( '[data-warmth]' );
const warmthOutput = room.querySelector( '[data-warmth-output]' );
const allButton = room.querySelector( '[data-all]' );
const hint = room.querySelector( '[data-hint]' );

const placeButtons = ( boxOf ) => {
	for ( const [ name, button ] of buttons ) {
		const box = boxOf( name );
		button.hidden = ! box;
		for ( const [ side, length ] of Object.entries( box ?? {} ) ) {
			button.style[ side ] = `${ length }px`;
		}
	}
};

const layerAddress = ( scene, layer ) =>
	`${ room.dataset.litRoom }/${ scene }/${ layer }.avif?ver=${ version }`;

const stage = new Stage( canvas, layerAddress, scenes, placeButtons );
let welcome = [];

const switchLamp = ( name, on ) => {
	stage.lamps.get( name ).on = on;
	buttons.get( name ).setAttribute( 'aria-pressed', String( on ) );
	allButton.textContent = stage.isAnyOn ? texts.allOff : texts.allOn;
	stage.refresh();
};

const switchAll = ( on ) => LAMPS.forEach( ( name ) => switchLamp( name, on ) );

const changeWarmth = () => {
	stage.kelvin = Number( warmth.value );
	const { text } = texts.likeness.find(
		( { upTo } ) => stage.kelvin <= upTo
	);
	warmthOutput.textContent = `${ stage.kelvin } K, ${ text }`;
	warmth.setAttribute( 'aria-valuetext', warmthOutput.textContent );
	stage.refresh();
};

// Tells which lamp was touched and what happened to it, and leads to its page.
const introduce = ( name ) => {
	const lamp = catalogue[ name ];
	const title = document.createElement( lamp.url ? 'a' : 'span' );
	title.textContent = lamp.name;
	if ( lamp.url ) {
		title.href = lamp.url;
	}
	const state = stage.lamps.get( name ).on ? texts.isOn : texts.isOff;
	hint.replaceChildren(
		title,
		`${ lamp.price ? `, ${ lamp.price }` : '' }. ${ state }`
	);
};

const lightUp = () => {
	welcome = LAMPS.map( ( name, index ) =>
		setTimeout(
			() => switchLamp( name, true ),
			stage.isCalm ? 0 : FIRST_LAMP_MS + index * NEXT_LAMP_MS
		)
	);
};

const endWelcome = () => {
	welcome.forEach( clearTimeout );
	welcome = [];
};

const paintWith = async ( gl ) => {
	if ( await stage.paintWith( gl ) ) {
		room.classList.add( 'is-painted' );
	}
};

const showStillPicture = async () => {
	room.classList.remove( 'is-painted' );
	const litRoom = room.querySelector( '.is-lit img' );
	litRoom.loading = 'eager';
	// The room at dusk stays until the other picture is here.
	await litRoom.decode();
	room.classList.add( 'is-still' );
};

// A finger that lands on the slider to scroll the page must change neither colour nor lamps.
const ignoreScrollingFingers = () => {
	let before;
	warmth.addEventListener( 'pointerdown', () => {
		before = {
			kelvin: warmth.value,
			// During the welcome the lamps still dark are about to light up.
			lit: LAMPS.filter(
				( name ) => welcome.length || stage.lamps.get( name ).on
			),
		};
	} );
	warmth.addEventListener( 'pointercancel', () => {
		warmth.value = before.kelvin;
		LAMPS.forEach( ( name ) =>
			switchLamp( name, before.lit.includes( name ) )
		);
		changeWarmth();
	} );
};

/**
 * Makes the controls work.
 *
 * @param {() => Promise<void>} wake Runs before a change; paints the room if nothing has yet.
 */
const listen = ( wake ) => {
	const act = ( change ) => async () => {
		endWelcome();
		await wake();
		change();
	};
	for ( const [ name, button ] of buttons ) {
		button.addEventListener(
			'click',
			act( () => {
				switchLamp( name, ! stage.lamps.get( name ).on );
				introduce( name );
			} )
		);
	}
	allButton.addEventListener(
		'click',
		act( () => switchAll( ! stage.isAnyOn ) )
	);
	warmth.addEventListener(
		'input',
		act( () => {
			// In a dark room there would be nothing to see.
			if ( ! stage.isAnyOn ) {
				switchAll( true );
			}
			changeWarmth();
		} )
	);
	ignoreScrollingFingers();
	room.classList.add( 'is-live' );
};

const surviveContextLoss = () => {
	canvas.addEventListener( 'webglcontextlost', ( event ) => {
		event.preventDefault();
		stage.stop();
		showStillPicture();
	} );
	canvas.addEventListener( 'webglcontextrestored', () =>
		paintWith( canvas.getContext( 'webgl' ) )
	);
};

// The processor would paint the welcome for seconds, so it shows a picture of the lit room and
// paints only once the visitor touches something.
const startOnProcessor = () => {
	let waking = null;
	const wake = () => {
		waking ??= paintWith(
			canvas.getContext( 'webgl', CANVAS_SETTINGS )
		).catch( ( error ) => {
			// The next click tries again.
			waking = null;
			throw error;
		} );
		return waking;
	};
	stage.useProcessorOnly();
	stage.lamps.forEach( ( lamp ) => {
		lamp.level = 1;
	} );
	switchAll( true );
	showStillPicture();
	stage.fit();
	listen( wake );
};

const hasSlowWebgl = () => {
	const gl = document.createElement( 'canvas' ).getContext( 'webgl' );
	// Browsers keep only a few contexts alive.
	gl?.getExtension( 'WEBGL_lose_context' )?.loseContext();
	return Boolean( gl );
};

const chooseStart = async () => {
	const gl = canvas.getContext( 'webgl', {
		...CANVAS_SETTINGS,
		failIfMajorPerformanceCaveat: true,
	} );
	surviveContextLoss();
	if ( gl ) {
		await paintWith( gl );
		listen( async () => {} );
		lightUp();
	} else if ( hasSlowWebgl() ) {
		startOnProcessor();
	} else {
		showStillPicture();
	}
};

const start = async () => {
	// The still picture is the page's largest paint; the layers wait for it and for nothing else.
	// Without it the canvas can still show the room.
	await room.querySelector( 'img' ).decode().catch( window.reportError );
	try {
		await chooseStart();
	} catch ( error ) {
		window.reportError( error );
		await showStillPicture();
	}
};

start();

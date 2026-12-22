import {
	createPainter,
	LAMPS,
	layerWeights,
	LAYERS,
	uploadLayers,
} from './light';

const SWITCH_MS = 700;
const FIRST_LAMP_MS = 700;
const NEXT_LAMP_MS = 520;
const WIDEST_CANVAS = 2200;
// Part of the picture kept in view when the frame is cropped, as object-position does it.
const FOCUS = { wide: [ 0.6, 0.62 ], phone: [ 0.5, 0.55 ] };
const LIKENESS = [
	[ 2400, 'jak świeca' ],
	[ 2900, 'jak żarówka' ],
	[ 3500, 'jak halogen' ],
	[ Infinity, 'jak w pracowni' ],
];

const room = document.querySelector( '[data-lit-room]' );
const canvas = room.querySelector( 'canvas' );
const scenes = JSON.parse(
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
const phoneFrame = window.matchMedia( '(max-width: 47.99rem)' );
const calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );

const lamps = new Map(
	LAMPS.map( ( name ) => [ name, { on: false, level: 0 } ] )
);
let painter = null;
let scene = null;
let previousFrame = 0;
let frameRequest = 0;

const isAnyOn = () => [ ...lamps.values() ].some( ( { on } ) => on );

const loadPicture = async ( address ) => {
	const picture = new window.Image();
	picture.src = address;
	await picture.decode();
	return picture;
};

// The same crop as `object-fit: cover`, as the visible part of the picture in 0..1.
const visibleCrop = () => {
	const frame = canvas.clientWidth / canvas.clientHeight;
	const picture = scene.width / scene.height;
	const span =
		frame > picture ? [ 1, picture / frame ] : [ frame / picture, 1 ];
	return {
		span,
		offset: [
			( 1 - span[ 0 ] ) * scene.focus[ 0 ],
			( 1 - span[ 1 ] ) * scene.focus[ 1 ],
		],
	};
};

const paint = () => {
	const { gl } = painter;
	gl.uniform3fv(
		painter.weights,
		layerWeights( lamps, Number( warmth.value ), scene.peaks )
	);
	gl.drawArrays( gl.TRIANGLE_STRIP, 0, 4 );
};

const step = ( now ) => {
	const elapsed = Math.min( now - previousFrame, 50 );
	previousFrame = now;
	let moving = false;
	for ( const lamp of lamps.values() ) {
		const target = lamp.on ? 1 : 0;
		if ( lamp.level !== target ) {
			const change = calm.matches ? 1 : elapsed / SWITCH_MS;
			lamp.level = lamp.on
				? Math.min( 1, lamp.level + change )
				: Math.max( 0, lamp.level - change * 1.6 );
			moving = true;
		}
	}
	paint();
	frameRequest = moving ? window.requestAnimationFrame( step ) : 0;
};

const requestPaint = () => {
	if ( painter && scene && ! frameRequest ) {
		previousFrame = performance.now();
		frameRequest = window.requestAnimationFrame( step );
	}
};

const fitCanvas = () => {
	if ( ! painter || ! scene ) {
		return;
	}
	const density = Math.min( window.devicePixelRatio, 2 );
	canvas.width = Math.min(
		Math.round( canvas.clientWidth * density ),
		WIDEST_CANVAS
	);
	canvas.height = Math.round(
		( canvas.width * canvas.clientHeight ) / canvas.clientWidth
	);
	painter.gl.viewport( 0, 0, canvas.width, canvas.height );
	const crop = visibleCrop();
	painter.gl.uniform2fv( painter.span, crop.span );
	painter.gl.uniform2fv( painter.offset, crop.offset );
	for ( const [ name, button ] of buttons ) {
		const [ x, y ] = scene.spots[ name ].map(
			( spot, axis ) => ( spot - crop.offset[ axis ] ) / crop.span[ axis ]
		);
		button.hidden = x < 0.04 || x > 0.96;
		button.style.left = `${ x * 100 }%`;
		button.style.top = `${ y * 100 }%`;
	}
	requestPaint();
};

const switchLamp = ( name, on ) => {
	lamps.get( name ).on = on;
	buttons.get( name ).setAttribute( 'aria-pressed', String( on ) );
	allButton.textContent = isAnyOn() ? 'Zgaś wszystkie' : 'Zapal wszystkie';
	requestPaint();
};

const describeWarmth = () => {
	const kelvin = Number( warmth.value );
	const [ , likeness ] = LIKENESS.find( ( [ limit ] ) => kelvin <= limit );
	warmthOutput.textContent = `${ kelvin } K, ${ likeness }`;
	warmth.setAttribute( 'aria-valuetext', warmthOutput.textContent );
	requestPaint();
};

const showScene = async () => {
	const name = phoneFrame.matches ? 'phone' : 'wide';
	const pictures = await Promise.all(
		LAYERS.map( ( layer ) =>
			loadPicture( `${ room.dataset.litRoom }/${ name }/${ layer }.avif` )
		)
	);
	uploadLayers( painter, pictures );
	scene = { ...scenes[ name ], focus: FOCUS[ name ] };
	fitCanvas();
};

const listen = () => {
	new window.ResizeObserver( fitCanvas ).observe( canvas );
	phoneFrame.addEventListener( 'change', showScene );
	for ( const [ name, button ] of buttons ) {
		button.addEventListener( 'click', () =>
			switchLamp( name, ! lamps.get( name ).on )
		);
	}
	allButton.addEventListener( 'click', () => {
		const wanted = ! isAnyOn();
		LAMPS.forEach( ( name ) => switchLamp( name, wanted ) );
	} );
	warmth.addEventListener( 'input', describeWarmth );
};

const lightUp = () => {
	LAMPS.forEach( ( name, index ) => {
		setTimeout(
			() => switchLamp( name, true ),
			calm.matches ? 0 : FIRST_LAMP_MS + index * NEXT_LAMP_MS
		);
	} );
};

const start = async () => {
	const gl = canvas.getContext( 'webgl', {
		alpha: false,
		antialias: false,
		powerPreference: 'low-power',
	} );
	// Without WebGL the still picture stays and the stylesheet keeps the controls hidden.
	if ( ! gl ) {
		return;
	}
	painter = createPainter( gl );
	await showScene();
	room.classList.add( 'is-live' );
	listen();
	describeWarmth();
	lightUp();
};

// The still picture is the page's largest paint; the layers wait until it is done.
if ( document.readyState === 'complete' ) {
	start();
} else {
	window.addEventListener( 'load', start, { once: true } );
}

import { coverCrop, targetBox } from './frame';
import {
	createPainter,
	LAMPS,
	layerWeights,
	LAYERS,
	uploadLayers,
} from './light';

const SWITCH_MS = 700;
const WIDEST_CANVAS = 2200;
// Without a graphics card the processor paints every pixel.
const WIDEST_CANVAS_IN_SOFTWARE = 900;
const SLOW_FRAME_MS = 80;
const SLOW_FRAMES_ALLOWED = 4;
// Must match object-position in style.css.
const FOCUS = { wide: [ 0.6, 0.62 ], phone: [ 0.5, 0.55 ] };

const loadPicture = async ( address ) => {
	const picture = new window.Image();
	picture.src = address;
	await picture.decode();
	return picture;
};

/**
 * The room on the canvas: which lamps are on, how bright they are right now, and the picture.
 */
export class Stage {
	lamps = new Map(
		LAMPS.map( ( name ) => [ name, { on: false, level: 0 } ] )
	);
	kelvin = 2700;

	#painter = null;
	#scene = null;
	#widestCanvas = WIDEST_CANVAS;
	#slowFrames = 0;
	#previousFrame = 0;
	#frameRequest = 0;
	#tallFrame = window.matchMedia( '(max-aspect-ratio: 4/5)' );
	#calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/**
	 * Binds the room to its canvas.
	 *
	 * @param {HTMLCanvasElement}                              canvas       Canvas to paint on.
	 * @param {string}                                         address      Directory with the light layers.
	 * @param {Object}                                         scenes       Contents of room.json.
	 * @param {(boxOf: (name: string) => Object|null) => void} placeButtons Puts the buttons over the lamps.
	 */
	constructor( canvas, address, scenes, placeButtons ) {
		this.canvas = canvas;
		this.address = address;
		this.scenes = scenes;
		this.placeButtons = placeButtons;
		new window.ResizeObserver( () => this.fit() ).observe( canvas );
		this.#tallFrame.addEventListener( 'change', () => this.#changeScene() );
	}

	get isCalm() {
		return this.#calm.matches;
	}

	get isAnyOn() {
		return [ ...this.lamps.values() ].some( ( { on } ) => on );
	}

	/**
	 * Starts painting, also after the browser took the graphics card away and gave it back.
	 *
	 * @param {WebGLRenderingContext} gl Canvas context.
	 * @return {Promise<boolean>} Whether the room is on the canvas.
	 */
	paintWith( gl ) {
		this.#painter = createPainter( gl );
		return this.#showScene();
	}

	stop() {
		window.cancelAnimationFrame( this.#frameRequest );
		this.#frameRequest = 0;
		this.#painter = null;
	}

	useProcessorOnly() {
		this.#widestCanvas = WIDEST_CANVAS_IN_SOFTWARE;
	}

	refresh() {
		if ( this.#painter && this.#scene && ! this.#frameRequest ) {
			this.#previousFrame = performance.now();
			this.#frameRequest = window.requestAnimationFrame( ( now ) =>
				this.#step( now )
			);
		}
	}

	fit() {
		const { canvas } = this;
		const frame = {
			width: canvas.clientWidth,
			height: canvas.clientHeight,
		};
		if ( ! frame.width || ! frame.height ) {
			return;
		}
		const scene = this.#scene ?? this.#describe( this.#wantedScene() );
		const crop = coverCrop( frame, scene, scene.focus );
		this.placeButtons( ( name ) =>
			targetBox( scene.areas[ name ], crop, frame )
		);
		if ( ! this.#painter || ! this.#scene ) {
			return;
		}
		const density = Math.min( window.devicePixelRatio, 2 );
		canvas.width = Math.min(
			Math.round( frame.width * density ),
			this.#widestCanvas
		);
		canvas.height = Math.round(
			( canvas.width * frame.height ) / frame.width
		);
		const { gl, span, offset } = this.#painter;
		gl.viewport( 0, 0, canvas.width, canvas.height );
		gl.uniform2fv( span, crop.span );
		gl.uniform2fv( offset, crop.offset );
		// Resizing a canvas clears it, so it is painted again before the browser shows it.
		this.#paint();
	}

	#wantedScene() {
		return this.#tallFrame.matches ? 'phone' : 'wide';
	}

	#describe( name ) {
		return { ...this.scenes[ name ], focus: FOCUS[ name ] };
	}

	#changeScene() {
		if ( this.#painter ) {
			this.#showScene();
		} else {
			this.fit();
		}
	}

	async #showScene() {
		const painter = this.#painter;
		let name;
		let pictures;
		do {
			name = this.#wantedScene();
			pictures = await this.#loadLayers( name );
			// Turned to the other side while the pictures were on their way.
		} while ( name !== this.#wantedScene() );
		// The browser may have taken the graphics card away in the meantime.
		if ( painter !== this.#painter ) {
			return false;
		}
		uploadLayers( painter, pictures );
		this.#scene = this.#describe( name );
		this.fit();
		// Lamps may have been switched before there was a picture to show it.
		this.refresh();
		return true;
	}

	#loadLayers( name ) {
		return Promise.all(
			LAYERS.map( ( layer ) =>
				loadPicture( `${ this.address }/${ name }/${ layer }.avif` )
			)
		);
	}

	#paint() {
		const { gl, weights } = this.#painter;
		gl.uniform3fv(
			weights,
			layerWeights( this.lamps, this.kelvin, this.#scene.peaks )
		);
		gl.drawArrays( gl.TRIANGLE_STRIP, 0, 4 );
	}

	#step( now ) {
		const sinceLastFrame = now - this.#previousFrame;
		this.#previousFrame = now;
		this.#easeOffWhenSlow( sinceLastFrame );
		const change = this.isCalm
			? 1
			: Math.min( sinceLastFrame, SLOW_FRAME_MS ) / SWITCH_MS;
		let isMoving = false;
		for ( const lamp of this.lamps.values() ) {
			const target = lamp.on ? 1 : 0;
			if ( lamp.level !== target ) {
				lamp.level = lamp.on
					? Math.min( 1, lamp.level + change )
					: Math.max( 0, lamp.level - change * 1.6 );
				isMoving = true;
			}
		}
		this.#paint();
		this.#frameRequest = isMoving
			? window.requestAnimationFrame( ( next ) => this.#step( next ) )
			: 0;
	}

	#easeOffWhenSlow( sinceLastFrame ) {
		this.#slowFrames =
			sinceLastFrame > SLOW_FRAME_MS ? this.#slowFrames + 1 : 0;
		if ( this.#slowFrames === SLOW_FRAMES_ALLOWED ) {
			this.useProcessorOnly();
			this.fit();
		}
	}
}

// Where things lie on the screen once the picture is cropped to the window.

const SMALLEST_TARGET = 44;
const TARGET_MARGIN = 8;
// A lamp cut by the edge still answers while this much of it shows.
const VISIBLE_SHARE = 0.3;

/**
 * The same crop as `object-fit: cover` with `object-position`.
 *
 * @param {{width: number, height: number}} frame   Canvas size in CSS pixels.
 * @param {{width: number, height: number}} picture Picture size.
 * @param {number[]}                        focus   Point kept in view, 0..1.
 * @return {{span: number[], offset: number[]}} Visible part of the picture, 0..1.
 */
export const coverCrop = ( frame, picture, focus ) => {
	const frameShape = frame.width / frame.height;
	const pictureShape = picture.width / picture.height;
	const span =
		frameShape > pictureShape
			? [ 1, pictureShape / frameShape ]
			: [ frameShape / pictureShape, 1 ];
	return {
		span,
		offset: span.map( ( share, axis ) => ( 1 - share ) * focus[ axis ] ),
	};
};

const alongAxis = ( from, to, crop, axis, length ) => {
	const onScreen = [ from, to ].map(
		( edge ) =>
			( ( edge - crop.offset[ axis ] ) / crop.span[ axis ] ) * length
	);
	const start = Math.max( onScreen[ 0 ], 0 );
	const end = Math.min( onScreen[ 1 ], length );
	const size = Math.max( end - start + 2 * TARGET_MARGIN, SMALLEST_TARGET );
	const middle = ( start + end ) / 2;
	return {
		visible: ( end - start ) / ( onScreen[ 1 ] - onScreen[ 0 ] ),
		size,
		start: Math.min( Math.max( middle - size / 2, 0 ), length - size ),
	};
};

/**
 * The clickable box over a lamp.
 *
 * @param {number[]}                           area  Left, top, right and bottom of the lamp in the picture, 0..1.
 * @param {{span: number[], offset: number[]}} crop  From coverCrop().
 * @param {{width: number, height: number}}    frame Canvas size in CSS pixels.
 * @return {Object|null} Box in CSS pixels, or null when the lamp is out of view.
 */
export const targetBox = ( area, crop, frame ) => {
	const across = alongAxis( area[ 0 ], area[ 2 ], crop, 0, frame.width );
	const down = alongAxis( area[ 1 ], area[ 3 ], crop, 1, frame.height );
	if ( across.visible < VISIBLE_SHARE || down.visible < VISIBLE_SHARE ) {
		return null;
	}
	return {
		left: across.start,
		top: down.start,
		width: across.size,
		height: down.size,
	};
};

import { describe, expect, it } from 'vitest';

import { coverCrop, targetBox } from '../frame';

const PICTURE = { width: 200, height: 100 };

describe( 'coverCrop', () => {
	it( 'keeps the whole width in a frame of the same shape', () => {
		const frame = { width: 400, height: 200 };
		expect( coverCrop( frame, PICTURE, [ 0.5, 0.5 ] ) ).toEqual( {
			span: [ 1, 1 ],
			offset: [ 0, 0 ],
		} );
	} );

	it( 'cuts the sides around the focus in an upright frame', () => {
		const frame = { width: 100, height: 100 };
		expect( coverCrop( frame, PICTURE, [ 1, 0.5 ] ) ).toEqual( {
			span: [ 0.5, 1 ],
			offset: [ 0.5, 0 ],
		} );
	} );
} );

describe( 'targetBox', () => {
	const frame = { width: 1000, height: 500 };
	const crop = coverCrop( frame, PICTURE, [ 0.5, 0.5 ] );

	it( 'covers the lamp with a margin', () => {
		expect( targetBox( [ 0.4, 0.4, 0.6, 0.6 ], crop, frame ) ).toEqual( {
			left: 392,
			top: 192,
			width: 216,
			height: 116,
		} );
	} );

	it( 'is never smaller than a fingertip', () => {
		const box = targetBox( [ 0.5, 0.5, 0.501, 0.501 ], crop, frame );
		expect( [ box.width, box.height ] ).toEqual( [ 44, 44 ] );
	} );

	it( 'stays inside the frame for a lamp cut by its edge', () => {
		const box = targetBox( [ -0.02, 0.4, 0.04, 0.6 ], crop, frame );
		expect( box.left ).toBe( 0 );
	} );

	it( 'gives nothing for a lamp out of view', () => {
		expect( targetBox( [ -0.2, 0.4, -0.1, 0.6 ], crop, frame ) ).toBeNull();
	} );
} );

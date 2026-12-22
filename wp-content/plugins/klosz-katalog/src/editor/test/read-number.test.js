import { describe, expect, it } from 'vitest';

import { readNumber } from '../read-number';

describe( 'readNumber', () => {
	it.each( [
		[ '780,50', 1, 781 ],
		[ '780.50', 1, 781 ],
		[ '1 290', 1, 1290 ],
		[ '7,5', 0.1, 7.5 ],
		[ '10,1', 0.1, 10.1 ],
		[ '', 1, 0 ],
		[ '-5', 1, 0 ],
		[ 'about ten', 1, 0 ],
		[ '1.290', 1, 1290 ],
		[ '1.290,50', 1, 1291 ],
		[ '200000', 1, 100000 ],
	] )( 'reads "%s" with step %d as %d', ( typed, step, number ) => {
		expect( readNumber( typed, step ) ).toBe( number );
	} );
} );

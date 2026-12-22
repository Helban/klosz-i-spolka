import { expect, it } from 'vitest';

import { changedFields } from '../changed-fields';

it( 'saves only what the owner touched', () => {
	const saved = { price: 890, material: 'Mosiądz', colours: [ 2700, 3000 ] };

	expect( changedFields( { ...saved, material: 'Brass' }, saved ) ).toEqual( {
		material: 'Brass',
	} );
	expect(
		changedFields( { ...saved, price: 0, colours: [] }, saved )
	).toEqual( { price: 0, colours: [] } );
	expect( changedFields( saved, saved ) ).toEqual( {} );
} );

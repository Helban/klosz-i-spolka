// The same limit as Fields::LARGEST_NUMBER; the server refuses to save anything above it.
const LARGEST_NUMBER = 100000;
const DOTS_BETWEEN_THOUSANDS = /^\d{1,3}(\.\d{3})+(?=,|$)/;

/**
 * Reads a number the way people type it: "7,5", "1 290", "1.290", "780.50".
 *
 * @param {string} typed Text from the box.
 * @param {number} step  Smallest difference that is kept.
 * @return {number} Number from 0 to the largest accepted; 0 when there is none.
 */
export const readNumber = ( typed, step ) => {
	const digits = typed
		.replace( /\s/g, '' )
		.replace( DOTS_BETWEEN_THOUSANDS, ( whole ) =>
			whole.replaceAll( '.', '' )
		)
		.replace( ',', '.' );
	const number = Math.min(
		Math.max( 0, parseFloat( digits ) || 0 ),
		LARGEST_NUMBER
	);
	return Math.round( number / step ) / Math.round( 1 / step );
};

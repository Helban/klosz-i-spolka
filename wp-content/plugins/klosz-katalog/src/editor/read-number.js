/**
 * Reads a number the way people type it: "7,5", "1 290", "780.50".
 *
 * @param {string} typed Text from the box.
 * @param {number} step  Smallest difference that is kept.
 * @return {number} Number from 0 up; 0 when there is none.
 */
export const readNumber = ( typed, step ) => {
	const number = parseFloat( typed.replace( /\s/g, '' ).replace( ',', '.' ) );
	const steps = Math.round( Math.max( 0, number || 0 ) / step );
	return steps / Math.round( 1 / step );
};

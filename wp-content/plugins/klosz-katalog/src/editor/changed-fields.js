/**
 * The fields that differ from the ones saved last.
 *
 * @param {Object} edited Fields as the owner left them.
 * @param {Object} saved  Fields as this screen last read them from the server.
 * @return {Object} Fields to save.
 */
export const changedFields = ( edited, saved ) =>
	Object.fromEntries(
		Object.entries( edited ).filter(
			( [ name, content ] ) =>
				JSON.stringify( content ) !== JSON.stringify( saved[ name ] )
		)
	);

const path = require( 'node:path' );

// Cookies of the signed-in owner, written by prepare-site.js before the tests.
exports.OWNER_SESSION = path.resolve(
	__dirname,
	'../../artifacts/owner-session.json'
);

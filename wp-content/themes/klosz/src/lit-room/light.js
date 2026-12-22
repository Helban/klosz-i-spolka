// Adds the rendered light layers up in linear light, so switching a lamp or changing its
// colour behaves the way light in the room would.

export const LAMPS = [ 'kopula', 'kula', 'grzyb', 'tarcza', 'zuraw', 'stozki' ];
export const LAYERS = [ 'zmierzch', ...LAMPS ];

const CAMERA_KELVIN = 3900;
const COLD_FILAMENT_KELVIN = 1900;
const EXPOSURE = 20;
const DUSK_ALONE = 0.12;
const DUSK_BEHIND_LAMPS = 0.06;

const VERTEX = `
attribute vec2 corner;
uniform vec2 span;
uniform vec2 offset;
varying vec2 uv;
void main() {
	vec2 unit = corner * 0.5 + 0.5;
	uv = vec2( unit.x, 1.0 - unit.y ) * span + offset;
	gl_Position = vec4( corner, 0.0, 1.0 );
}`;

// AgX tone curve (Troy Sobotka); polynomial fit (c) 2024 Missing Deadlines (Benjamin Wrensch), MIT,
// see THIRD-PARTY.md.
const FRAGMENT = `
precision highp float;
varying vec2 uv;
uniform sampler2D layers[ 7 ];
uniform vec3 weights[ 7 ];
uniform float exposure;

vec3 layer( sampler2D picture, vec3 weight ) {
	vec3 encoded = texture2D( picture, uv ).rgb;
	return encoded * encoded * encoded * weight;
}

vec3 curve( vec3 x ) {
	vec3 x2 = x * x;
	vec3 x4 = x2 * x2;
	return 15.5 * x4 * x2 - 40.14 * x4 * x + 31.96 * x4 - 6.868 * x2 * x + 0.4298 * x2 + 0.1191 * x - 0.00232;
}

vec3 toneMap( vec3 linear ) {
	const mat3 inset = mat3( 0.842479062253094, 0.0423282422610123, 0.0423756549057051, 0.0784335999999992, 0.878468636469772, 0.0784336, 0.0792237451477643, 0.0791661274605434, 0.879142973793104 );
	const mat3 outset = mat3( 1.19687900512017, -0.0528968517574562, -0.0529716355144438, -0.0980208811401368, 1.15190312990417, -0.0980434501171241, -0.0990297440797205, -0.0989611768448433, 1.15107367264116 );
	vec3 encoded = clamp( log2( max( inset * linear, vec3( 1e-10 ) ) ), -12.47393, 4.026069 );
	vec3 graded = pow( max( curve( ( encoded + 12.47393 ) / 16.499999 ), 0.0 ), vec3( 1.18 ) );
	float luma = dot( graded, vec3( 0.2126, 0.7152, 0.0722 ) );
	return outset * mix( vec3( luma ), graded, 1.22 );
}

float grain( vec2 spot ) {
	return fract( 52.9829189 * fract( dot( spot, vec2( 0.06711056, 0.00583715 ) ) ) );
}

void main() {
	vec3 light = layer( layers[ 0 ], weights[ 0 ] ) + layer( layers[ 1 ], weights[ 1 ] )
		+ layer( layers[ 2 ], weights[ 2 ] ) + layer( layers[ 3 ], weights[ 3 ] )
		+ layer( layers[ 4 ], weights[ 4 ] ) + layer( layers[ 5 ], weights[ 5 ] )
		+ layer( layers[ 6 ], weights[ 6 ] );
	// About one 8-bit step of noise: without it the dark walls show bands.
	gl_FragColor = vec4( toneMap( light * exposure ) + ( grain( gl_FragCoord.xy ) - 0.5 ) * 1.5 / 255.0, 1.0 );
}`;

const blackBody = ( kelvin ) =>
	[
		255,
		99.4708 * Math.log( kelvin / 100 ) - 161.1196,
		138.5177 * Math.log( kelvin / 100 - 10 ) - 305.0448,
	].map(
		( channel ) => ( Math.min( Math.max( channel, 0 ), 255 ) / 255 ) ** 2.2
	);
const cameraWhite = blackBody( CAMERA_KELVIN );
const lampTint = ( kelvin ) =>
	blackBody( kelvin ).map(
		( channel, index ) => channel / cameraWhite[ index ]
	);

const compile = ( gl, kind, source ) => {
	const shader = gl.createShader( kind );
	gl.shaderSource( shader, source );
	gl.compileShader( shader );
	if ( ! gl.getShaderParameter( shader, gl.COMPILE_STATUS ) ) {
		throw new Error( gl.getShaderInfoLog( shader ) );
	}
	return shader;
};

const link = ( gl, shaders ) => {
	const program = gl.createProgram();
	shaders.forEach( ( shader ) => gl.attachShader( program, shader ) );
	gl.linkProgram( program );
	if ( ! gl.getProgramParameter( program, gl.LINK_STATUS ) ) {
		throw new Error( gl.getProgramInfoLog( program ) );
	}
	// The program keeps what it needs of them.
	shaders.forEach( ( shader ) => gl.deleteShader( shader ) );
	return program;
};

/**
 * Prepares the canvas.
 *
 * @param {WebGLRenderingContext} gl Canvas context.
 * @return {Object} The context with the uniforms the painter sets.
 */
export const createPainter = ( gl ) => {
	const program = link( gl, [
		compile( gl, gl.VERTEX_SHADER, VERTEX ),
		compile( gl, gl.FRAGMENT_SHADER, FRAGMENT ),
	] );
	gl.useProgram( program );
	gl.bindBuffer( gl.ARRAY_BUFFER, gl.createBuffer() );
	gl.bufferData(
		gl.ARRAY_BUFFER,
		new Float32Array( [ -1, -1, 1, -1, -1, 1, 1, 1 ] ),
		gl.STATIC_DRAW
	);
	gl.enableVertexAttribArray( gl.getAttribLocation( program, 'corner' ) );
	gl.vertexAttribPointer(
		gl.getAttribLocation( program, 'corner' ),
		2,
		gl.FLOAT,
		false,
		0,
		0
	);
	gl.uniform1iv(
		gl.getUniformLocation( program, 'layers' ),
		LAYERS.map( ( _, unit ) => unit )
	);
	gl.uniform1f( gl.getUniformLocation( program, 'exposure' ), EXPOSURE );
	return {
		gl,
		textures: LAYERS.map( () => gl.createTexture() ),
		weights: gl.getUniformLocation( program, 'weights' ),
		span: gl.getUniformLocation( program, 'span' ),
		offset: gl.getUniformLocation( program, 'offset' ),
	};
};

/**
 * Replaces the light layers on the graphics card.
 *
 * @param {Object}             painter  What createPainter() returned.
 * @param {HTMLImageElement[]} pictures One picture per layer, in the order of LAYERS.
 */
export const uploadLayers = ( painter, pictures ) => {
	const { gl, textures } = painter;
	gl.pixelStorei( gl.UNPACK_COLORSPACE_CONVERSION_WEBGL, gl.NONE );
	pictures.forEach( ( picture, unit ) => {
		gl.activeTexture( gl.TEXTURE0 + unit );
		gl.bindTexture( gl.TEXTURE_2D, textures[ unit ] );
		gl.texImage2D(
			gl.TEXTURE_2D,
			0,
			gl.RGB,
			gl.RGB,
			gl.UNSIGNED_BYTE,
			picture
		);
		for ( const [ setting, choice ] of [
			[ gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE ],
			[ gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE ],
			[ gl.TEXTURE_MIN_FILTER, gl.LINEAR ],
		] ) {
			gl.texParameteri( gl.TEXTURE_2D, setting, choice );
		}
	} );
};

/**
 * Weight of every layer, as red, green and blue in the order of LAYERS.
 *
 * @param {Map<string, {level: number}>} lamps  Lamps by name; level runs from 0 (off) to 1 (on).
 * @param {number}                       kelvin Colour temperature the visitor chose.
 * @param {Object}                       peaks  Brightest value stored in each layer.
 * @return {number[]} Three numbers per layer.
 */
export const layerWeights = ( lamps, kelvin, peaks ) => {
	const brightest = Math.max(
		...[ ...lamps.values() ].map( ( { level } ) => level )
	);
	const dusk =
		( DUSK_ALONE + ( DUSK_BEHIND_LAMPS - DUSK_ALONE ) * brightest ) *
		peaks.zmierzch;
	const weights = [ dusk, dusk, dusk ];
	for ( const [ name, { level } ] of lamps ) {
		const filament =
			COLD_FILAMENT_KELVIN + ( kelvin - COLD_FILAMENT_KELVIN ) * level;
		weights.push(
			...lampTint( filament ).map(
				( channel ) => channel * level ** 2 * peaks[ name ]
			)
		);
	}
	return weights;
};

// Loaded into the page under test: finds what a visitor would see broken.
( () => {
	const TEXTS = 'h1,h2,h3,p,li,dt,dd,label,legend,a,button,output,span';
	const CONTROLS = 'a,button,select,input:not([type=hidden])';
	const FOR_SCREEN_READERS =
		'.skip-link,.screen-reader-text,[aria-hidden="true"]';
	const SMALLEST_TARGET = 24;

	// Without the strip kept free for the scrollbar.
	const pageWidth = () =>
		Math.round( document.body.getBoundingClientRect().width );

	const describe = ( element ) =>
		`${ element.tagName.toLowerCase() } "${ element.textContent
			.trim()
			.replace( /\s+/g, ' ' )
			.slice( 0, 40 ) }"`;

	const isForScreenReaders = ( element ) => {
		for ( let box = element; box; box = box.parentElement ) {
			if (
				box.matches( FOR_SCREEN_READERS ) ||
				window.getComputedStyle( box ).clipPath === 'inset(50%)'
			) {
				return true;
			}
		}
		return false;
	};

	const isShown = ( element ) =>
		element.checkVisibility( {
			opacityProperty: true,
			visibilityProperty: true,
		} ) && ! isForScreenReaders( element );

	const linesOf = ( boxes ) =>
		new Set( boxes.map( ( { top } ) => Math.round( top ) ) ).size;

	const boxesOf = ( node, start, end ) => {
		const range = document.createRange();
		range.selectNodeContents( node );
		if ( end ) {
			range.setStart( node, start );
			range.setEnd( node, end );
		}
		return [ ...range.getClientRects() ].filter(
			( { width, height } ) => width > 1 && height > 1
		);
	};

	const hasOwnText = ( element ) =>
		[ ...element.childNodes ].some(
			( node ) =>
				node.nodeType === window.Node.TEXT_NODE &&
				node.textContent.trim()
		);

	const shownTexts = () =>
		[ ...document.querySelectorAll( TEXTS ) ]
			.filter(
				( element ) => hasOwnText( element ) && isShown( element )
			)
			.map( ( element ) => ( { element, boxes: boxesOf( element ) } ) )
			.filter( ( { boxes } ) => boxes.length );

	const squeezed = ( { element, boxes } ) => {
		const words = element.textContent.trim().split( /\s+/ ).length;
		return words >= 5 && linesOf( boxes ) / words > 0.6;
	};

	const pastTheEdge = ( { boxes } ) =>
		boxes.some(
			( { left, right } ) => left < -1 || right > pageWidth() + 1
		);

	const hasBrokenWord = ( { element } ) =>
		[ ...element.childNodes ]
			.filter( ( { nodeType } ) => nodeType === window.Node.TEXT_NODE )
			.some( ( node ) =>
				[ ...node.textContent.matchAll( /[\p{L}\d@.]{4,}/gu ) ].some(
					( { 0: word, index } ) =>
						linesOf( boxesOf( node, index, index + word.length ) ) >
						1
				)
			);

	const overlap = ( one, other ) =>
		! one.element.contains( other.element ) &&
		! other.element.contains( one.element ) &&
		one.boxes.some( ( a ) =>
			other.boxes.some(
				( b ) =>
					Math.min( a.right, b.right ) - Math.max( a.left, b.left ) >
						3 &&
					Math.min( a.bottom, b.bottom ) - Math.max( a.top, b.top ) >
						5
			)
		);

	const stopsShort = ( section ) => {
		const { left, right } = section.getBoundingClientRect();
		return isShown( section ) && ( left > 1 || right < pageWidth() - 1 );
	};

	const tooSmallToTouch = ( control ) => {
		const target = control.matches( 'input[type=radio]' )
			? control.closest( 'label' )
			: control;
		return (
			isShown( control ) &&
			! control.closest( 'p' ) &&
			target.getBoundingClientRect().height < SMALLEST_TARGET
		);
	};

	const pick = ( selector, isWrong ) =>
		[ ...document.querySelectorAll( selector ) ].filter( isWrong );

	window.findLayoutProblems = () => {
		const texts = shownTexts();
		const elementsOf = ( isWrong ) =>
			texts.filter( isWrong ).map( ( { element } ) => element );
		const problems = {
			'squeezed text': elementsOf( squeezed ),
			'text past the edge': elementsOf( pastTheEdge ),
			'word broken in the middle': elementsOf( hasBrokenWord ),
			'text lying on another': elementsOf( ( text ) =>
				texts.some( ( other ) => overlap( text, other ) )
			),
			'full-width section stops short': pick( '.alignfull', stopsShort ),
			'too small to touch':
				pageWidth() < 800 ? pick( CONTROLS, tooSmallToTouch ) : [],
			'page scrolls sideways':
				document.documentElement.scrollWidth > pageWidth()
					? [ document.documentElement ]
					: [],
		};
		return Object.entries( problems ).flatMap( ( [ problem, elements ] ) =>
			elements.map(
				( element ) => `${ problem }: ${ describe( element ) }`
			)
		);
	};
} )();

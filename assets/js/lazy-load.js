( function () {
	'use strict';

	var SHOWN = 'bgimglazy-in';
	var SELECTOR = '.bgimglazy-bg:not(.bgimglazy-in), .bgimglazy-img:not(.bgimglazy-in)';
	var observer = null;

	function show( element ) {
		element.classList.add( SHOWN );
	}

	function prepare( element ) {
		if ( element.classList.contains( 'bgimglazy-img' ) ) {
			// The browser delays the image itself; only the loader is handled here.
			if ( element.complete ) {
				show( element );
			} else {
				element.addEventListener( 'load', function () { show( element ); }, { once: true } );
				element.addEventListener( 'error', function () { show( element ); }, { once: true } );
			}
		}

		if ( element.classList.contains( 'bgimglazy-bg' ) ) {
			if ( observer ) {
				observer.observe( element );
			} else {
				show( element );
			}
		}
	}

	function scan( root ) {
		if ( root.matches && root.matches( SELECTOR ) ) {
			prepare( root );
		}
		root.querySelectorAll( SELECTOR ).forEach( prepare );
	}

	if ( 'IntersectionObserver' in window ) {
		observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					show( entry.target );
					observer.unobserve( entry.target );
				}
			} );
		}, { rootMargin: '300px' } );
	}

	window.bgimglazyReady = true;
	scan( document );

	// Sliders clone slides and some themes add content later.
	new MutationObserver( function ( records ) {
		records.forEach( function ( record ) {
			record.addedNodes.forEach( function ( node ) {
				if ( 1 === node.nodeType ) {
					scan( node );
				}
			} );
		} );
	} ).observe( document.documentElement, { childList: true, subtree: true } );

	window.addEventListener( 'beforeprint', function () {
		document.querySelectorAll( '.bgimglazy-bg' ).forEach( show );
	} );
}() );

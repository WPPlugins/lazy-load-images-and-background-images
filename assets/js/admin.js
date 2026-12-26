( function () {
	'use strict';

	var url = document.getElementById( 'bgimglazy-loader-url' );
	var preview = document.getElementById( 'bgimglazy-preview' );
	var reset = document.getElementById( 'bgimglazy-reset' );
	var frame;

	function setLoader( value ) {
		url.value = value;
		preview.src = value || window.bgimglazyAdmin.defaultLoader;
		reset.hidden = ! value;
	}

	// The saved image may have been deleted from the media library.
	function dropMissingLoader() {
		if ( url.value ) {
			setLoader( '' );
		}
	}

	preview.addEventListener( 'error', dropMissingLoader );
	if ( preview.complete && ! preview.naturalWidth ) {
		dropMissingLoader();
	}

	document.getElementById( 'bgimglazy-choose' ).addEventListener( 'click', function () {
		if ( ! frame ) {
			frame = window.wp.media( {
				title: window.bgimglazyAdmin.title,
				button: { text: window.bgimglazyAdmin.button },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				setLoader( frame.state().get( 'selection' ).first().toJSON().url );
			} );
		}
		frame.open();
	} );

	reset.addEventListener( 'click', function () {
		setLoader( '' );
	} );
}() );

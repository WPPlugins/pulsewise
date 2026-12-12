/**
 * Pulsewise — settings page.
 * Shows the interval only for "Slow down", the editor warning only for "Turn off",
 * and rewrites the effect line as the user changes a zone. Without JS, everything stays visible.
 */
( function () {
	'use strict';

	var zones = document.querySelectorAll( '.hbcr-zone' );
	if ( ! zones.length ) {
		return;
	}
	document.documentElement.classList.add( 'hbcr-js' );

	var locale = document.documentElement.lang || undefined;

	function update( zone ) {
		var checked = zone.querySelector( '.hbcr-seg-input:checked' );
		var mode = checked ? checked.value : 'default';
		var input = zone.querySelector( '.hbcr-interval-input' );
		var effect = zone.querySelector( '.hbcr-effect' );
		var text = effect.getAttribute( 'data-tpl-' + mode ) || '';

		zone.setAttribute( 'data-mode', mode );

		if ( 'slow' === mode ) {
			var seconds = Math.min( 300, Math.max( 15, parseInt( input.value, 10 ) || 120 ) );
			var perHour = 3600 / seconds;
			text = text.replace( '%s', perHour.toLocaleString( locale, { maximumFractionDigits: 1 } ) );
		}
		effect.textContent = text;
	}

	Array.prototype.forEach.call( zones, function ( zone ) {
		zone.addEventListener( 'change', function () {
			update( zone );
		} );
		zone.addEventListener( 'input', function () {
			update( zone );
		} );
		update( zone );
	} );
} )();

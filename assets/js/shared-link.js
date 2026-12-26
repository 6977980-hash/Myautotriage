/**
 * Keep shared calculator numbers out of analytics and the server log.
 *
 * Share links carry the inputs after "#", which browsers never send to a
 * server. Older links had them in the query string and still have to work.
 * This is printed inline at the top of <head>, before Google Analytics: it
 * moves the numbers into memory and cleans the address, so neither the page
 * address nor the next page's referrer contains them.
 */
window.matShared = ( function () {
	'use strict';

	// Field prefixes of the calculators in SHAREABLE (assets/js/tool-utils.js).
	var KEY = /^((cd|sol|cf|lu|li|ded|dv|gap|rf|tlt|tlv)-[a-z-]+|calc)$/;
	var held = null;

	/** Split a query string or fragment into shared fields and the rest. */
	function split( text ) {
		var out = { fields: null, rest: text };
		if ( text.indexOf( '=' ) === -1 ) {
			return out;
		}
		var rest = [];
		var fields = new URLSearchParams();
		var found = false;
		text.split( '&' ).forEach( function ( part ) {
			new URLSearchParams( part ).forEach( function ( value, key ) {
				if ( KEY.test( key ) ) {
					fields.set( key, value );
					found = true;
				} else {
					rest.push( part );
				}
			} );
		} );
		if ( found ) {
			out.fields = fields;
			out.rest = rest.join( '&' );
		}
		return out;
	}

	function clean( href ) {
		var url;
		try {
			url = new URL( href );
		} catch ( err ) {
			return '';
		}
		var query = split( url.search.slice( 1 ) );
		var hash = split( url.hash.slice( 1 ) );
		return {
			fields: hash.fields || query.fields,
			url: url.origin + url.pathname + ( query.rest ? '?' + query.rest : '' ) + ( hash.rest ? '#' + hash.rest : '' ),
		};
	}

	function capture() {
		var here = clean( window.location.href );
		if ( here && here.fields ) {
			held = here.fields;
			window.history.replaceState( window.history.state, '', here.url );
		}
	}

	capture();
	// A share link pasted over the same page only changes the fragment.
	// These run before analytics' own listeners because they are added first.
	window.addEventListener( 'popstate', capture );
	window.addEventListener( 'hashchange', capture );

	return {
		/** The numbers from the link, once; null if there were none. */
		take: function () {
			var fields = held;
			held = null;
			return fields;
		},
		location: function () {
			return clean( window.location.href ).url;
		},
		referrer: function () {
			return document.referrer ? ( clean( document.referrer ).url || '' ) : '';
		},
	};
}() );

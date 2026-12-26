/**
 * Claim Diary.
 *
 * Everything is kept in localStorage under one key, so it stays in the
 * visitor's browser. From the claim dates and the state's rule text it
 * works out deadline dates; from the entries it flags promises that have
 * passed and messages that got no answer; and it turns the log into a
 * plain-text timeline for a letter or complaint.
 */
(function () {
	'use strict';

	var root = document.getElementById( 'mat-diary' );
	if ( ! root ) {
		return;
	}
	var KEY = 'mat_claim_diary_v1';
	var DAY = 24 * 60 * 60 * 1000;
	var REPLY_DAYS = 15;
	var states = {};
	try {
		states = JSON.parse( root.getAttribute( 'data-states' ) || '{}' );
	} catch ( err ) { /* no state rules */ }
	var letterUrl = root.getAttribute( 'data-letter-url' );

	var CLAIM_FIELDS = [ 'insurer', 'claimno', 'adjuster', 'state', 'party', 'loss', 'reported', 'pol' ];
	var TYPES = {
		sent: 'I contacted them',
		received: 'They contacted me',
		docs: 'I sent documents',
		inspection: 'Inspection or appraisal',
		offer: 'Offer or estimate received',
		payment: 'Payment received',
		denial: 'Denial received',
		note: 'Note',
	};

	function $( id ) {
		return document.getElementById( id );
	}

	// ---- Storage ---------------------------------------------------------

	var store = { claim: {}, entries: [] };
	var storageOk = true;

	function load() {
		try {
			var raw = window.localStorage.getItem( KEY );
			if ( raw ) {
				var parsed = JSON.parse( raw );
				if ( parsed && Array.isArray( parsed.entries ) ) {
					store = { claim: parsed.claim || {}, entries: parsed.entries };
				}
			}
		} catch ( err ) {
			storageOk = false;
		}
	}

	function save() {
		try {
			window.localStorage.setItem( KEY, JSON.stringify( store ) );
			storageOk = true;
		} catch ( err ) {
			storageOk = false;
		}
		$( 'mat-diary-saved' ).textContent = storageOk
			? 'Saved in this browser.'
			: 'This browser isn\'t letting the page save. Your diary will be lost when you close the page, so download a backup.';
	}

	// ---- Dates -----------------------------------------------------------

	var dates = MAT.dates;
	var parseDate = dates.parse;
	var today = dates.today;

	function fmt( t ) {
		return new Date( t ).toLocaleDateString( 'en-US', { year: 'numeric', month: 'short', day: 'numeric', timeZone: 'UTC' } );
	}

	// ---- Alerts ----------------------------------------------------------

	function alertItem( level, title, text ) {
		return '<li class="mat-diary-alert mat-diary-alert--' + level + '"><strong>' + MAT.escape( title ) + '</strong>' + ( text ? '<p>' + MAT.escape( text ) + '</p>' : '' ) + '</li>';
	}

	function deadlineAlert( label, r, now ) {
		if ( r.notCovered ) {
			return alertItem( 'info', label + ': no date to show', r.reason );
		}
		if ( ! r.due ) {
			return alertItem( 'info', label + ': ' + r.text, r.reason );
		}
		var left = Math.round( ( r.due - now ) / DAY );
		var when = left < 0 ? Math.abs( left ) + ' days ago' : ( left === 0 ? 'today' : 'in ' + left + ' days' );
		return alertItem( left < 0 ? 'warn' : ( left <= 5 ? 'soon' : 'info' ), label + ' by ' + fmt( r.due ) + ' (' + when + ')', 'Rule: ' + r.text + ', counted from ' + r.from + '.' + ( r.note ? ' ' + r.note : '' ) );
	}

	function renderAlerts() {
		var c = store.claim;
		var s = states[ c.state ];
		var given = { notice: parseDate( c.reported ), proof: parseDate( c.pol ) };
		var loss = parseDate( c.loss );
		var now = today();
		var items = [];

		if ( s && s.acknowledge ) {
			// Older diaries have no answer here; the form shows "My own insurer".
			var party = c.party || 'own';
			var blocked = dates.scope( s, party );
			if ( given.proof !== null && given.notice !== null && given.proof < given.notice ) {
				items.push( alertItem( 'warn', 'Check your dates', 'The proof of loss date is before the date you reported the claim, so we can\'t work out the insurer\'s deadlines.' ) );
			} else if ( blocked ) {
				items.push( alertItem( 'info', 'No claim deadline to show', blocked + ( party === 'other' ? ' Ask the adjuster for a decision date in writing and log it below.' : '' ) ) );
			} else {
				var ack = dates.due( s, 'acknowledge', given, party );
				var decide = dates.due( s, 'decide', given, party );
				var answered = store.entries.some( function ( e ) { return e.type !== 'sent' && e.type !== 'docs' && e.type !== 'note'; } );
				if ( ( ack.due || ack.missing || ack.notCovered ) && ! answered ) {
					items.push( deadlineAlert( 'Insurer should acknowledge your claim', ack, now ) );
				}
				var decided = store.entries.some( function ( e ) { return e.type === 'offer' || e.type === 'payment' || e.type === 'denial'; } );
				if ( ! decided ) {
					items.push( deadlineAlert( decide.due || decide.missing || decide.notCovered ? 'Insurer should accept or deny the claim' : 'Decision deadline', decide, now ) );
				}
				if ( s.note ) {
					items.push( alertItem( 'info', 'About ' + s.name + '\'s rule', s.note ) );
				}
			}
		} else if ( ! s ) {
			items.push( alertItem( 'info', 'Choose your state to see its claim deadlines', '' ) );
		}

		if ( s && s.sol && loss !== null ) {
			var sol = dates.lawsuit( s.sol, loss );
			var inj = dates.addYears( loss, sol.injury_years );
			var line = 'Injury claims: ' + fmt( inj ) + '.';
			if ( sol.property_years ) {
				line += ' Property damage: ' + fmt( dates.addYears( loss, sol.property_years ) ) + '.';
			}
			items.push( alertItem( inj - now < 90 * DAY ? 'soon' : 'info', 'Last day to sue the other driver, counted from the accident', line + ' Exceptions can change this, so confirm with a lawyer if it is close.' ) );
		}

		// Promises that have passed with nothing logged after them.
		store.entries.forEach( function ( e ) {
			var due = parseDate( e.due );
			if ( ! e.promise || due === null || due >= now ) {
				return;
			}
			var later = store.entries.some( function ( o ) {
				return o.type !== 'sent' && o.type !== 'note' && parseDate( o.date ) >= due && o !== e;
			} );
			if ( ! later ) {
				items.push( alertItem( 'warn', 'Promise missed: ' + e.promise, 'Due ' + fmt( due ) + ' (logged ' + fmt( parseDate( e.date ) ) + '). Follow up in writing and name the date they gave you.' ) );
			}
		} );

		// Last message from you with no reply logged since.
		var sorted = sortedEntries();
		var lastOut = null;
		var replied = false;
		sorted.forEach( function ( e ) {
			if ( e.type === 'sent' || e.type === 'docs' ) {
				lastOut = e;
				replied = false;
			} else if ( e.type !== 'note' ) {
				replied = true;
			}
		} );
		if ( lastOut && ! replied ) {
			var waited = Math.round( ( now - parseDate( lastOut.date ) ) / DAY );
			if ( waited > REPLY_DAYS ) {
				items.push( alertItem( 'warn', 'No reply logged for ' + waited + ' days', 'Your last message was on ' + fmt( parseDate( lastOut.date ) ) + '. The NAIC model rule many states follow expects a reply within ' + REPLY_DAYS + ' days to a communication that expects one. Send a written follow-up; if it is ignored, a complaint to your state insurance department is free.' ) );
			}
		}

		$( 'mat-diary-alerts-list' ).innerHTML = items.length ? '<ul class="mat-diary-alerts__list">' + items.join( '' ) + '</ul>' : '<p class="mat-field__hint">Add your claim dates to see deadlines here.</p>';
	}

	// ---- Entries ---------------------------------------------------------

	function sortedEntries() {
		return store.entries.slice().sort( function ( a, b ) {
			return ( parseDate( a.date ) - parseDate( b.date ) ) || ( a.id - b.id );
		} );
	}

	function renderList() {
		var list = $( 'mat-diary-list' );
		var html = '';
		sortedEntries().forEach( function ( e ) {
			html += '<li class="mat-diary-item" data-id="' + MAT.escape( String( e.id ) ) + '">';
			html += '<p class="mat-diary-item__meta"><span>' + fmt( parseDate( e.date ) ) + '</span> · ' + MAT.escape( TYPES[ e.type ] || e.type ) + '</p>';
			if ( e.summary ) {
				html += '<p class="mat-diary-item__text">' + MAT.escape( e.summary ) + '</p>';
			}
			if ( e.promise ) {
				html += '<p class="mat-diary-item__promise">Promised: ' + MAT.escape( e.promise ) + ( e.due ? ' by ' + fmt( parseDate( e.due ) ) : '' ) + '</p>';
			}
			html += '<button type="button" class="mat-diary-item__delete" data-delete="' + MAT.escape( String( e.id ) ) + '" aria-label="Delete this entry">Delete</button>';
			html += '</li>';
		} );
		list.innerHTML = html;
		$( 'mat-diary-empty' ).hidden = store.entries.length > 0;
	}

	function render() {
		renderList();
		renderAlerts();
		closePacket();
	}

	function timelineText() {
		var c = store.claim;
		var lines = [];
		lines.push( 'Claim timeline' + ( c.claimno ? ', claim number ' + c.claimno : '' ) + ( c.insurer ? ', ' + c.insurer : '' ) );
		if ( c.adjuster ) {
			lines.push( 'Adjuster: ' + c.adjuster );
		}
		lines.push( '' );
		var dated = [];
		if ( c.loss ) {
			dated.push( [ parseDate( c.loss ), 'Accident.' ] );
		}
		if ( c.reported ) {
			dated.push( [ parseDate( c.reported ), 'Claim reported to the insurer.' ] );
		}
		if ( c.pol ) {
			dated.push( [ parseDate( c.pol ), 'Insurer received my proof of loss.' ] );
		}
		sortedEntries().forEach( function ( e ) {
			var text = ( TYPES[ e.type ] || e.type ) + '.';
			if ( e.summary ) {
				text += ' ' + e.summary;
			}
			if ( e.promise ) {
				text += ' Promised: ' + e.promise + ( e.due ? ' by ' + fmt( parseDate( e.due ) ) : '' ) + '.';
			}
			dated.push( [ parseDate( e.date ), text ] );
		} );
		dated.sort( function ( a, b ) { return a[0] - b[0]; } );
		dated.forEach( function ( d ) {
			lines.push( fmt( d[0] ) + ': ' + d[1].replace( /\s+/g, ' ' ).trim() );
		} );
		return lines.join( '\n' );
	}

	// ---- Evidence packet -------------------------------------------------

	/** Table rows from [ label, text ] pairs; empty ones are left out. */
	function rows( pairs ) {
		return pairs.filter( function ( p ) { return p[1]; } ).map( function ( p ) {
			return '<tr><th scope="row">' + MAT.escape( p[0] ) + '</th><td>' + MAT.escape( p[1] ) + '</td></tr>';
		} ).join( '' );
	}

	function table( html ) {
		return '<div class="mat-table-wrap"><table class="mat-table">' + html + '</table></div>';
	}

	function longDay( t ) {
		return MAT.longDate( new Date( t ).toISOString().slice( 0, 10 ) );
	}

	function dateText( value ) {
		var t = parseDate( value );
		return t === null ? '' : longDay( t );
	}

	/** What the log shows for a deadline. It never says the insurer broke a rule. */
	function deadlineStatus( due, types ) {
		var reported = parseDate( store.claim.reported );
		var hit = sortedEntries().filter( function ( e ) {
			return types.indexOf( e.type ) !== -1 && ( reported === null || parseDate( e.date ) >= reported );
		} )[0];
		if ( hit ) {
			var at = parseDate( hit.date );
			var late = Math.round( ( at - due ) / DAY );
			return 'Logged ' + longDay( at ) + ( late > 0 ? ', ' + late + ( late === 1 ? ' day' : ' days' ) + ' after that date' : '' );
		}
		return due < today() ? 'Nothing logged by ' + longDay( today() ) : 'Not due yet';
	}

	/**
	 * The record as a document to print: claim details, numbered timeline,
	 * promises, the state's deadlines and what to attach. Notes to self stay
	 * out unless the visitor asks for them.
	 */
	function packetHtml( audience, withNotes ) {
		var c = store.claim;
		var s = states[ c.state ];
		var party = c.party || 'own';
		var entries = sortedEntries().filter( function ( e ) { return withNotes || e.type !== 'note'; } );
		var to = audience === 'regulator' ? ( s ? s.regulator : 'State insurance department' ) : ( c.insurer || 'Insurance company' );
		var html = '<h2>Claim record' + ( c.claimno ? ': claim ' + MAT.escape( c.claimno ) : '' ) + '</h2>';

		html += table( rows( [
			[ 'Prepared for', to ],
			[ 'Prepared on', longDay( today() ) ],
			[ 'Insurance company', c.insurer ],
			[ 'Claim number', c.claimno ],
			[ 'Adjuster', c.adjuster ],
			[ 'Claim made with', party === 'other' ? 'The other driver\'s insurer' : 'My own insurer' ],
			[ 'State', s ? s.name : '' ],
			[ 'Date of the accident', dateText( c.loss ) ],
			[ 'Claim reported', dateText( c.reported ) ],
			[ 'Insurer received proof of loss', dateText( c.pol ) ],
		] ) );

		html += '<h3>Timeline</h3>' + table( '<thead><tr><th scope="col">No.</th><th scope="col">Date</th><th scope="col">What happened</th></tr></thead><tbody>' + entries.map( function ( e, i ) {
			return '<tr><td>' + ( i + 1 ) + '</td><td>' + MAT.escape( dateText( e.date ) ) + '</td><td><strong>' + MAT.escape( TYPES[ e.type ] || 'Entry' ) + '.</strong>' + ( e.summary ? ' ' + MAT.escape( e.summary ) : '' ) + '</td></tr>';
		} ).join( '' ) + '</tbody>' );

		var promises = entries.map( function ( e, i ) {
			var due = parseDate( e.due );
			if ( ! e.promise ) {
				return '';
			}
			var later = null;
			entries.forEach( function ( o, j ) {
				if ( later === null && j > i && o.type !== 'sent' && o.type !== 'docs' && o.type !== 'note' ) {
					later = j;
				}
			} );
			return '<tr><td>' + ( i + 1 ) + '</td><td>' + MAT.escape( e.promise ) + '</td><td>' + ( due === null ? 'No date given' : MAT.escape( longDay( due ) ) ) + '</td><td>' + ( later === null ? ( due !== null && due >= today() ? 'Not due yet' : 'Nothing from the insurer logged since' ) : 'See no. ' + ( later + 1 ) ) + '</td></tr>';
		} ).join( '' );
		if ( promises ) {
			html += '<h3>What was promised</h3>' + table( '<thead><tr><th scope="col">No.</th><th scope="col">Promise</th><th scope="col">Promised by</th><th scope="col">What came next</th></tr></thead><tbody>' + promises + '</tbody>' );
		}

		if ( s && s.acknowledge && ! dates.scope( s, party ) ) {
			var given = { notice: parseDate( c.reported ), proof: parseDate( c.pol ) };
			var steps = [
				[ 'acknowledge', 'Acknowledge the claim', [ 'received', 'inspection', 'offer', 'payment', 'denial' ] ],
				[ 'decide', 'Accept or deny the claim', [ 'offer', 'payment', 'denial' ] ],
				[ 'pay', 'Pay the claim', [ 'payment' ] ],
			];
			var badDates = given.proof !== null && given.notice !== null && given.proof < given.notice;
			var due = badDates ? '' : steps.map( function ( step ) {
				var r = dates.due( s, step[0], given, party );
				return r.due ? '<tr><td>' + step[1] + '</td><td>' + MAT.escape( r.text ) + '</td><td>' + MAT.escape( longDay( r.due ) ) + '</td><td>' + MAT.escape( deadlineStatus( r.due, step[2] ) ) + '</td></tr>' : '';
			} ).join( '' );
			if ( due ) {
				html += '<h3>Claim deadlines in ' + MAT.escape( s.name ) + '</h3>' + table( '<thead><tr><th scope="col">Step</th><th scope="col">Rule</th><th scope="col">Date worked out</th><th scope="col">In this log</th></tr></thead><tbody>' + due + '</tbody>' );
				html += '<p class="mat-diary-packet__small">Law: ' + MAT.escape( s.citation || '' ) + '. Dates are worked out from the dates above. The rule can give the insurer more time in some cases.</p>';
			}
		}

		var attach = entries.map( function ( e, i ) {
			return [ 'docs', 'offer', 'denial', 'payment', 'inspection' ].indexOf( e.type ) !== -1 ? '<li>No. ' + ( i + 1 ) + ', ' + MAT.escape( dateText( e.date ) ) + ': ' + MAT.escape( TYPES[ e.type ] ) + '</li>' : '';
		} ).join( '' );
		if ( attach ) {
			html += '<h3>Copies to attach</h3><ul class="mat-diary-packet__attach">' + attach + '</ul>';
		}
		html += '<p class="mat-diary-packet__small">This is my own record of the claim, written from my log.</p>';
		html += '<p class="mat-diary-packet__sign">Name: <span></span> Signature: <span></span> Date: <span></span></p>';
		return html;
	}

	function renderPacket() {
		$( 'mat-diary-packet' ).innerHTML = packetHtml( $( 'mat-diary-packet-for' ).value, $( 'mat-diary-packet-notes' ).checked );
	}

	function status( msg ) {
		$( 'mat-diary-status' ).textContent = msg;
	}

	// ---- Wiring ----------------------------------------------------------

	load();
	CLAIM_FIELDS.forEach( function ( f ) {
		var el = $( 'mat-diary-' + f );
		if ( store.claim[ f ] !== undefined ) {
			el.value = store.claim[ f ];
		}
		el.addEventListener( 'change', function () {
			store.claim[ f ] = el.value.trim();
			save();
			renderAlerts();
			closePacket();
		} );
	} );
	CLAIM_FIELDS.forEach( function ( f ) {
		store.claim[ f ] = $( 'mat-diary-' + f ).value.trim();
	} );
	$( 'mat-diary-claim' ).addEventListener( 'submit', function ( e ) {
		e.preventDefault();
	} );

	var dateEl = $( 'mat-diary-e-date' );
	if ( ! dateEl.value ) {
		dateEl.value = new Date( today() ).toISOString().slice( 0, 10 );
	}

	$( 'mat-diary-entry' ).addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var err = $( 'mat-diary-e-error' );
		var summaryEl = $( 'mat-diary-e-summary' );
		var dueEl = $( 'mat-diary-e-due' );
		var promiseEl = $( 'mat-diary-e-promise' );
		[ dateEl, summaryEl, dueEl ].forEach( function ( el ) { el.removeAttribute( 'aria-invalid' ); } );
		var fail = function ( msg, el ) {
			err.textContent = msg;
			err.hidden = false;
			el.setAttribute( 'aria-invalid', 'true' );
			el.focus();
		};
		if ( parseDate( dateEl.value ) === null ) {
			return fail( 'Please enter the date.', dateEl );
		}
		if ( ! summaryEl.value.trim() && ! promiseEl.value.trim() ) {
			return fail( 'Please describe what was said or sent.', summaryEl );
		}
		if ( dueEl.value && parseDate( dueEl.value ) === null ) {
			return fail( 'Please enter a valid "promised by" date, or leave it blank.', dueEl );
		}
		err.hidden = true;
		store.entries.push( {
			id: Date.now(),
			date: dateEl.value,
			type: $( 'mat-diary-e-type' ).value,
			summary: summaryEl.value.trim(),
			promise: promiseEl.value.trim(),
			due: dueEl.value,
		} );
		save();
		render();
		summaryEl.value = '';
		promiseEl.value = '';
		dueEl.value = '';
		status( 'Entry added.' );
	} );

	$( 'mat-diary-list' ).addEventListener( 'click', function ( e ) {
		var id = e.target.getAttribute && e.target.getAttribute( 'data-delete' );
		if ( ! id ) {
			return;
		}
		store.entries = store.entries.filter( function ( x ) { return String( x.id ) !== id; } );
		save();
		render();
		status( 'Entry deleted.' );
	} );

	$( 'mat-diary-copy' ).addEventListener( 'click', function () {
		var text = timelineText();
		var area = $( 'mat-diary-timeline' );
		area.value = text;
		area.hidden = false;
		var selectIt = function () {
			area.focus();
			area.select();
			status( 'Timeline selected below: copy it with Ctrl+C or Cmd+C.' );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( function () { status( 'Timeline copied.' ); }, selectIt );
		} else {
			selectIt();
		}
	} );

	// Any change to the diary closes the preview, so it is never out of date.
	function closePacket() {
		$( 'mat-diary-packet-wrap' ).hidden = true;
		$( 'mat-diary-packet-open' ).setAttribute( 'aria-expanded', 'false' );
	}
	$( 'mat-diary-packet-open' ).addEventListener( 'click', function () {
		if ( ! store.entries.length ) {
			closePacket();
			status( 'Add at least one entry first: the packet is made from your timeline.' );
			return;
		}
		renderPacket();
		status( '' );
		$( 'mat-diary-packet-wrap' ).hidden = false;
		this.setAttribute( 'aria-expanded', 'true' );
		$( 'mat-diary-packet-title' ).focus();
	} );
	$( 'mat-diary-packet-for' ).addEventListener( 'change', renderPacket );
	$( 'mat-diary-packet-notes' ).addEventListener( 'change', renderPacket );
	$( 'mat-diary-packet-print' ).addEventListener( 'click', function () {
		renderPacket();
		// Browsers offer the page title as the PDF's file name.
		var title = document.title;
		document.title = 'claim-record' + ( store.claim.claimno ? '-' + store.claim.claimno.replace( /[^a-z0-9-]+/gi, '' ) : '' ) + '-' + new Date( today() ).toISOString().slice( 0, 10 );
		document.body.classList.add( 'mat-print-packet' );
		window.addEventListener( 'afterprint', function done() {
			window.removeEventListener( 'afterprint', done );
			document.body.classList.remove( 'mat-print-packet' );
			document.title = title;
		} );
		window.print();
	} );

	$( 'mat-diary-complaint' ).addEventListener( 'click', function () {
		if ( ! letterUrl ) {
			return;
		}
		try {
			sessionStorage.setItem( 'mat_diary_timeline', timelineText() );
		} catch ( err ) { /* the letter just won't be prefilled */ }
		window.location.href = letterUrl;
	} );

	$( 'mat-diary-backup' ).addEventListener( 'click', function () {
		var blob = new Blob( [ JSON.stringify( store, null, 2 ) ], { type: 'application/json' } );
		var a = document.createElement( 'a' );
		a.href = URL.createObjectURL( blob );
		a.download = 'claim-diary' + ( store.claim.claimno ? '-' + store.claim.claimno.replace( /[^a-z0-9-]+/gi, '' ) : '' ) + '.json';
		document.body.appendChild( a );
		a.click();
		setTimeout( function () {
			URL.revokeObjectURL( a.href );
			a.remove();
		}, 0 );
		status( 'Backup downloaded.' );
	} );

	$( 'mat-diary-import' ).addEventListener( 'change', function () {
		var file = this.files && this.files[0];
		if ( ! file ) {
			return;
		}
		var reader = new FileReader();
		reader.onload = function () {
			try {
				var data = JSON.parse( reader.result );
				if ( ! data || ! Array.isArray( data.entries ) ) {
					throw new Error( 'bad' );
				}
				store = { claim: data.claim || {}, entries: data.entries.filter( function ( e ) { return e && parseDate( e.date ) !== null; } ) };
				CLAIM_FIELDS.forEach( function ( f ) {
					$( 'mat-diary-' + f ).value = store.claim[ f ] || ( f === 'party' ? 'own' : '' );
				} );
				save();
				render();
				status( 'Backup restored: ' + store.entries.length + ' entries.' );
			} catch ( err ) {
				status( 'That file isn\'t a claim diary backup.' );
			}
		};
		reader.readAsText( file );
		this.value = '';
	} );

	$( 'mat-diary-clear' ).addEventListener( 'click', function () {
		$( 'mat-diary-confirm' ).hidden = false;
		$( 'mat-diary-confirm-no' ).focus();
	} );
	$( 'mat-diary-confirm-no' ).addEventListener( 'click', function () {
		$( 'mat-diary-confirm' ).hidden = true;
	} );
	$( 'mat-diary-confirm-yes' ).addEventListener( 'click', function () {
		store = { claim: { party: 'own' }, entries: [] };
		CLAIM_FIELDS.forEach( function ( f ) {
			$( 'mat-diary-' + f ).value = f === 'party' ? 'own' : '';
		} );
		save();
		render();
		$( 'mat-diary-confirm' ).hidden = true;
		status( 'Diary cleared.' );
	} );

	render();
	if ( ! storageOk ) {
		save();
	}
})();

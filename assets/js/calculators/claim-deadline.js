/**
 * Claim Payment Deadline Lookup.
 *
 * With the optional dates it also turns "15 business days after proof of
 * loss" into a calendar date. The counting, and whether a date can be given
 * at all, is in assets/js/claim-dates.js.
 */
(function () {
	'use strict';

	var form = document.getElementById( 'mat-cd-form' );
	if ( ! form ) {
		return;
	}
	var resultBox = document.getElementById( 'mat-cd-result' );
	var dataUrl = form.getAttribute( 'data-json' );
	var claimData = null;
	var hubUrl = form.getAttribute( 'data-hub-url' );
	var appealUrl = form.getAttribute( 'data-appeal-url' );
	var dates = MAT.dates;

	var stateSelect = document.getElementById( 'mat-cd-state' );
	var showLoadError = MAT.loadData( dataUrl, resultBox, stateSelect, function ( json ) {
		claimData = json;
		var select = stateSelect;
		select.options[0].textContent = 'Choose your state';
		var codes = Object.keys( json.all_states ).sort( function ( a, b ) {
			return json.all_states[ a ].localeCompare( json.all_states[ b ] );
		} );
		codes.forEach( function ( code ) {
			var opt = document.createElement( 'option' );
			opt.value = code;
			opt.textContent = json.all_states[ code ];
			select.appendChild( opt );
		} );
	} );

	function formatDate( t ) {
		return new Date( t ).toLocaleDateString( 'en-US', { weekday: 'short', year: 'numeric', month: 'long', day: 'numeric', timeZone: 'UTC' } );
	}

	function small( html ) {
		return '<br><span style="font-size:.9rem;">' + html + '</span>';
	}

	function dueHtml( r ) {
		if ( ! r.due ) {
			return '';
		}
		var late = r.due < dates.today() ? ' <strong>(passed)</strong>' : '';
		return small( 'Due by <strong>' + formatDate( r.due ) + '</strong>' + late + ', counted from ' + r.from + ( r.business ? ', not counting weekends or ' + r.holidays : '' ) + '.' + ( r.note ? ' ' + MAT.escape( r.note ) : '' ) );
	}

	/** The first date that comes before one it has to follow. */
	function orderProblem( given ) {
		var steps = [
			[ 'proof', 'notice', 'The date the insurer had everything it asked for can\'t be before the date you reported the claim.' ],
			[ 'agreed', 'notice', 'The settlement date can\'t be before the date you reported the claim.' ],
			[ 'accepted', 'notice', 'The date the insurer accepted the claim can\'t be before the date you reported it.' ],
		];
		for ( var i = 0; i < steps.length; i++ ) {
			var later = given[ steps[ i ][0] ];
			var earlier = given[ steps[ i ][1] ];
			if ( later !== null && earlier !== null && later < earlier ) {
				return { error: steps[ i ][2], field: document.getElementById( 'mat-cd-' + steps[ i ][0] ) };
			}
		}
		return null;
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		if ( ! claimData ) {
			showLoadError();
			return;
		}
		var select = document.getElementById( 'mat-cd-state' );
		var code = select.value;
		if ( ! code ) {
			MAT.showError( resultBox, { error: 'Please choose your state.', field: select } );
			return;
		}
		var state = claimData.states[ code ];
		var party = document.getElementById( 'mat-cd-party' ).value;
		var html = '';
		var given = {
			notice: dates.parse( document.getElementById( 'mat-cd-notice' ).value ),
			proof: dates.parse( document.getElementById( 'mat-cd-proof' ).value ),
			agreed: dates.parse( document.getElementById( 'mat-cd-agreed' ).value ),
			accepted: dates.parse( document.getElementById( 'mat-cd-accepted' ).value ),
		};
		var problem = orderProblem( given );
		if ( problem ) {
			MAT.showError( resultBox, problem );
			return;
		}
		var anyDate = Object.keys( given ).some( function ( k ) { return given[ k ] !== null; } );
		var anyDue = false;
		function row( label, step ) {
			var r = dates.due( state, step, given, party );
			var extra = '';
			if ( anyDate && r.due ) {
				extra = dueHtml( r );
				anyDue = true;
			} else if ( r.notCovered || ( anyDate && ! dates.scope( state, party ) && r.reason ) ) {
				extra = small( MAT.escape( r.reason ) );
			}
			return '<tr><th scope="row">' + label + '</th><td>' + MAT.escape( r.text ) + extra + '</td></tr>';
		}

		if ( state ) {
			var blocked = dates.scope( state, party );
			html += '<h3 style="margin-top:0;">' + state.name + '</h3>';
			if ( blocked ) {
				html += '<p><strong>' + MAT.escape( blocked ) + '</strong>' + ( party === 'other' ? ' Ask the adjuster for a decision date in writing, and complain to the state regulator if the claim stalls.' : '' ) + '</p>';
			}
			if ( party === 'other' && state.party === 'first' ) {
				html += '<p style="font-size:.9rem;">For reference, these are the rules for a claim with your own insurer:</p>';
			}
			html += '<table class="mat-table"><tbody>';
			html += row( 'Acknowledge your claim', 'acknowledge' );
			html += row( 'Accept or deny it', 'decide' );
			html += row( 'Pay after agreement', 'pay' );
			if ( state.rules && state.rules.outer ) {
				html += row( 'Outer limit', 'outer' );
			}
			html += '</tbody></table>';
			if ( anyDate && ! anyDue && ! blocked ) {
				html += '<p style="font-size:.9rem;">We can\'t calculate an exact date from what you entered: the state sets no fixed number of days, or the date that starts the clock is missing.</p>';
			}
			if ( state.note ) {
				html += '<p>' + state.note + '</p>';
			}
			if ( state.citation ) {
				html += '<p style="font-size:.9rem;">' + ( state.citation.indexOf( 'No ' ) === 0 ? '' : 'Rule: ' ) + state.citation + '.</p>';
			}
		} else {
			var name = claimData.all_states[ code ] || 'Your state';
			html += '<h3 style="margin-top:0;">' + name + ' — general model</h3>';
			html += '<p>We don\'t have a state-specific breakdown verified for this state yet. Most states follow a similar model:</p>';
			html += '<table class="mat-table"><tbody>';
			html += '<tr><th scope="row">Acknowledge your claim</th><td>' + claimData.default.acknowledge + '</td></tr>';
			html += '<tr><th scope="row">Accept or deny it</th><td>' + claimData.default.decide + '</td></tr>';
			html += '<tr><th scope="row">Pay after agreement</th><td>' + claimData.default.pay + '</td></tr>';
			html += '</tbody></table>';
		}
		html += '<p style="font-size:.9rem;">Confirm the exact number of days with your state department of insurance; these rules are updated periodically.</p>';

		var links = [];
		var stateName = state ? state.name : claimData.all_states[ code ];
		if ( hubUrl && stateName ) {
			links.push( '<a href="' + MAT.escape( hubUrl + MAT.slug( stateName ) + '/' ) + '">' + MAT.escape( stateName ) + ' claim laws, total loss rule and sources</a>' );
		}
		if ( appealUrl ) {
			links.push( '<a href="' + MAT.escape( appealUrl ) + '">Claim denied? Write an appeal letter</a>' );
		}
		if ( links.length ) {
			html += '<p style="margin-bottom:0;">' + links.join( '<br>' ) + '</p>';
		}

		MAT.showResult( resultBox, html );
	} );
})();

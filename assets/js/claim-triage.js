/**
 * Claim Triage: turn three answers into a next step. All the content and
 * the state facts come from the form's data-triage attribute, built in
 * inc/claim-triage.php, so this script only arranges them.
 */
(function () {
	'use strict';

	var form = document.getElementById( 'mat-triage-form' );
	if ( ! form ) {
		return;
	}
	var box = document.getElementById( 'mat-triage-result' );
	var errorBox = document.getElementById( 'mat-triage-error' );
	var situationEl = document.getElementById( 'mat-triage-situation' );
	var stateEl = document.getElementById( 'mat-triage-state' );
	var partyEl = document.getElementById( 'mat-triage-party' );
	var data;
	try {
		data = JSON.parse( form.getAttribute( 'data-triage' ) );
	} catch ( err ) {
		return;
	}

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function linkList( items ) {
		return '<ul>' + items.map( function ( i ) {
			return '<li><a href="' + esc( i.url ) + '">' + esc( i.label ) + '</a></li>';
		} ).join( '' ) + '</ul>';
	}

	function stateFacts( s, show, party ) {
		var rows = [];
		show.forEach( function ( key ) {
			if ( key === 'claim' && s.claim ) {
				var rule = 'acknowledge your claim ' + esc( s.claim.acknowledge ) + ', accept or deny it ' + esc( s.claim.decide ) + ', and pay ' + esc( s.claim.pay ) + '.';
				if ( party === 'own' ) {
					rows.push( '<li>Your insurer must ' + rule + '</li>' );
				} else if ( party === 'other' ) {
					rows.push( '<li>' + ( s.claim.other
						? 'The other driver\'s insurer must ' + esc( s.claim.other ) + '.'
						: s.claim.party === 'first'
						? esc( s.name ) + '\'s claim deadlines protect people claiming on their own policy, so they set no date for the other driver\'s insurer. Ask the adjuster for a decision date in writing.'
						: 'We haven\'t confirmed that ' + esc( s.name ) + '\'s claim deadlines cover claims against the other driver\'s insurer. Ask the adjuster for a decision date in writing.' ) + '</li>' );
				} else {
					rows.push( '<li>If you claim from your own insurer, it must ' + rule + ' These deadlines may not cover a claim against the other driver\'s insurer.</li>' );
				}
			}
			if ( key === 'totalloss' && s.totalloss ) {
				rows.push( '<li>State total loss or salvage title rule: ' + esc( s.totalloss.charAt( 0 ).toLowerCase() + s.totalloss.slice( 1 ) ) + '. The insurer can also total a car when repairs don\'t make economic sense.</li>' );
			}
			if ( key === 'fault' && s.fault ) {
				rows.push( '<li>' + esc( s.fault ) + '</li>' );
			}
			if ( key === 'lawsuit' && s.lawsuit ) {
				rows.push( '<li>Lawsuit deadline: ' + esc( s.lawsuit.injury ) + ' for injuries' + ( s.lawsuit.property ? ', ' + esc( s.lawsuit.property ) + ' for property damage' : '' ) + ', usually from the accident date.</li>' );
			}
		} );
		if ( ! rows.length ) {
			return '';
		}
		var html = '<h3>' + esc( s.name ) + ' rules that matter here</h3><ul>' + rows.join( '' ) + '</ul>';
		if ( s.url ) {
			html += '<p><a href="' + esc( s.url ) + '">All ' + esc( s.name ) + ' claim laws, with citations</a></p>';
		}
		return html;
	}

	function show() {
		var sit = data.situations[ situationEl.value ];
		if ( ! sit ) {
			errorBox.textContent = 'Please choose what\'s happening with your claim.';
			errorBox.hidden = false;
			situationEl.setAttribute( 'aria-invalid', 'true' );
			situationEl.focus();
			return false;
		}
		errorBox.hidden = true;
		situationEl.removeAttribute( 'aria-invalid' );
		var party = partyEl.value;
		var state = data.states[ stateEl.value ];

		var html = '<p class="mat-triage-result__label">Your next step</p>';
		html += '<h2 class="mat-triage-result__title">' + esc( sit.title ) + '</h2>';
		html += '<div class="mat-triage-result__first"><p>' + esc( sit.first.why ) + '</p>';
		html += '<a class="mat-btn mat-btn--primary" href="' + esc( sit.first.url ) + '">' + esc( sit.first.label ) + '</a></div>';
		if ( party === 'own' && sit.own ) {
			html += '<p class="mat-triage-result__note">' + esc( sit.own ) + '</p>';
		}
		// Appraisal is a clause in your own policy; against the other
		// driver's insurer the next step is small claims or a complaint.
		var then = [];
		sit.then.forEach( function ( item ) {
			if ( ! item.party || item.party === party ) {
				then.push( item );
			} else if ( party === 'unsure' ) {
				then.push( { url: item.url, label: item.unsure } );
			}
		} );
		if ( then.length ) {
			html += '<h3>Then</h3>' + linkList( then );
		}
		if ( state ) {
			html += stateFacts( state, sit.show, party );
		} else {
			html += '<p class="mat-triage-result__note">Pick your state above to see its deadlines and rules for this.</p>';
		}
		if ( sit.phrases.length ) {
			html += '<h3>If the adjuster said…</h3>' + linkList( sit.phrases );
		}
		box.innerHTML = html;
		box.hidden = false;
		return true;
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		if ( show() ) {
			box.setAttribute( 'tabindex', '-1' );
			box.focus();
		}
	} );

	// Once an answer is showing, keep it in step with the selects.
	[ stateEl, partyEl, situationEl ].forEach( function ( el ) {
		el.addEventListener( 'change', function () {
			if ( ! box.hidden && situationEl.value ) {
				show();
			}
		} );
	} );
})();

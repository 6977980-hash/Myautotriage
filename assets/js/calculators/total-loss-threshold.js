/**
 * Total Loss Threshold Calculator.
 *
 * Two separate questions, answered separately:
 * - The state's rule. Percentage states compare repair cost with a share of
 *   ACV; formula states compare repair cost + salvage value with ACV. Most
 *   laws say "exceeds" ("comparator": "gt"), some "or more" ("gte"), and
 *   many only decide the title ("title_only").
 * - What the insurer may decide. It can total a car whenever repair cost +
 *   salvage value reaches ACV, whatever the title rule says.
 */
(function () {
	'use strict';

	var form = document.getElementById( 'mat-tlt-form' );
	if ( ! form ) {
		return;
	}
	var resultBox = document.getElementById( 'mat-tlt-result' );
	var dataUrl = form.getAttribute( 'data-json' );
	var hubUrl = form.getAttribute( 'data-hub-url' );
	var gapUrl = form.getAttribute( 'data-gap-url' );
	var stateData = null;
	var SALVAGE_LOW = 0.10;
	var SALVAGE_HIGH = 0.30;
	var usd = MAT.usd;
	var esc = MAT.escape;

	var stateSelect = document.getElementById( 'mat-tlt-state' );
	var showLoadError = MAT.loadData( dataUrl, resultBox, stateSelect, function ( json ) {
		stateData = json;
		// Fold in rule changes that have taken effect (same as
		// mat_apply_effective_changes() in inc/state-laws.php).
		var today = new Date();
		today = today.getFullYear() + '-' + ( '0' + ( today.getMonth() + 1 ) ).slice( -2 ) + '-' + ( '0' + today.getDate() ).slice( -2 );
		Object.keys( json.states ).forEach( function ( code ) {
			( json.states[ code ].effective_changes || [] ).forEach( function ( change ) {
				if ( change.from && change.from <= today ) {
					Object.keys( change ).forEach( function ( k ) {
						if ( k !== 'from' ) {
							json.states[ code ][ k ] = change[ k ];
						}
					} );
				}
			} );
		} );
		var select = stateSelect;
		select.options[0].textContent = 'Choose your state';
		var codes = Object.keys( json.states ).sort( function ( a, b ) {
			return json.states[ a ].name.localeCompare( json.states[ b ].name );
		} );
		codes.forEach( function ( code ) {
			var opt = document.createElement( 'option' );
			opt.value = code;
			opt.textContent = json.states[ code ].name;
			select.appendChild( opt );
		} );
	} );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		if ( ! stateData ) {
			showLoadError();
			return;
		}

		var select = document.getElementById( 'mat-tlt-state' );
		var stateCode = select.value;
		if ( ! stateCode ) {
			select.setAttribute( 'aria-invalid', 'true' );
			MAT.showError( resultBox, { error: 'Please choose your state.', field: select } );
			return;
		}
		select.removeAttribute( 'aria-invalid' );

		var r = MAT.nums( {
			acv: [ 'mat-tlt-acv', { label: 'The vehicle value', required: true } ],
			repair: [ 'mat-tlt-repair', { label: 'The repair estimate', required: true } ],
			salvage: [ 'mat-tlt-salvage', { label: 'The salvage value' } ],
		} );
		if ( r.error ) {
			MAT.showError( resultBox, r );
			return;
		}
		var acv = r.values.acv;
		var repair = r.values.repair;
		var salvageGiven = r.values.salvage !== null;
		if ( salvageGiven && r.values.salvage >= acv ) {
			MAT.showError( resultBox, { error: 'The salvage value should be less than the vehicle\'s value.', field: document.getElementById( 'mat-tlt-salvage' ) } );
			return;
		}
		var salvage = salvageGiven ? r.values.salvage : acv * 0.18; // default estimate ~18% of ACV

		var state = stateData.states[ stateCode ];
		var html = '';
		var isTotal = false;
		var ratio = repair / acv;
		var more = state.comparator === 'gt';
		var combined = repair + salvage;
		var uneconomical = combined >= acv;
		// With no salvage value entered, a car whose answer changes anywhere
		// between 10% and 30% salvage gets no verdict from an assumed 18%.
		var close = ! salvageGiven && repair + acv * SALVAGE_LOW < acv && repair + acv * SALVAGE_HIGH >= acv;
		var limit = acv * ( state.threshold || 1 );

		var sum = 'Repair estimate (' + usd( repair ) + ') + estimated salvage value (' + usd( Math.round( salvage ) ) + ( salvageGiven ? '' : ', a default 18% estimate' ) + ') = <strong>' + usd( Math.round( combined ) ) + '</strong> vs. a vehicle value of ' + usd( acv ) + '.';

		if ( state.type === 'percentage' ) {
			// A cent of tolerance: 0.7 * 10000 isn't exactly 7000.
			isTotal = more ? repair > limit + 0.005 : repair >= limit - 0.005;
			html += '<p>' + esc( state.name ) + ' uses a <strong>' + MAT.pct( state.threshold ) + ' threshold</strong>: ' + ( state.title_only ? 'the law treats a car as salvage' : 'your car is a total loss' ) + ' if repair costs are ' + ( more ? 'more than ' + MAT.pct( state.threshold ) : MAT.pct( state.threshold ) + ' or more' ) + ' of its value.</p>';
			html += '<p>Your repair estimate is <strong>' + MAT.pct( ratio ) + '</strong> of the vehicle value (' + usd( repair ) + ' of ' + usd( acv ) + ').</p>';
			if ( ! isTotal ) {
				html += '<p>Repairs would need to ' + ( more ? 'go over ' : 'reach ' ) + usd( Math.ceil( limit - 0.005 ) ) + ' for the threshold to apply.</p>';
			}
		} else {
			isTotal = more ? combined > acv : combined >= acv;
			if ( state.type === 'formula' ) {
				html += '<p>' + esc( state.name ) + ' uses the <strong>Total Loss Formula</strong>: your car is a total loss if repair cost + estimated salvage value ' + ( more ? 'is more than' : 'reaches or exceeds' ) + ' its full value.</p>';
			} else {
				html += '<p>' + esc( state.name ) + ' law sets <strong>no fixed percentage</strong>: the insurer totals a car when it decides repairs are uneconomical. Most insurers use the Total Loss Formula (repair cost + salvage value vs. the car\'s value), so that test is shown here.</p>';
			}
		}

		// Insurer states have only this test; elsewhere it is a second answer.
		html += '<p>' + ( state.type === 'percentage' ? '<strong>What the insurer may decide:</strong> it can total a car when repairs plus salvage value reach the car\'s value. ' : '' ) + sum + '</p>';

		// A repair bill over a percentage line settles it without salvage.
		close = close && ! ( state.type === 'percentage' && isTotal );
		if ( close ) {
			html += '<p><strong>Too close to call without a salvage value.</strong> The answer changes if your car\'s salvage value is above or below ' + usd( Math.round( acv - repair ) ) + ' (' + MAT.pct( ( acv - repair ) / acv ) + ' of its value). Ask the insurer for the salvage value or bid it used, enter it above and check again.</p>';
		}

		if ( state.note ) {
			html += '<p>' + esc( state.note ) + '</p>';
		}
		if ( state.citation ) {
			var cite = state.source_url
				? '<a href="' + esc( state.source_url ) + '" rel="noopener" target="_blank">' + esc( state.citation ) + '</a>'
				: esc( state.citation );
			html += '<p style="font-size:.9rem;">' + ( state.type === 'insurer' ? 'Law: ' : 'Rule: ' ) + cite + '.</p>';
		}

		var links = [];
		if ( hubUrl ) {
			links.push( '<a href="' + esc( hubUrl + MAT.slug( state.name ) + '/' ) + '">' + esc( state.name ) + ' claim deadlines and total loss rules</a>' );
		}
		var figure = 'Likely repairable';
		if ( close ) {
			figure = 'Too close to call';
		} else if ( isTotal ) {
			figure = state.title_only ? 'Over the ' + state.name + ' salvage title line' : 'Likely a total loss';
		} else if ( uneconomical ) {
			figure = 'The insurer may total it';
		}
		if ( ( isTotal || uneconomical || close ) && gapUrl ) {
			links.push( '<a href="' + esc( MAT.toolLink( gapUrl, { 'gap-acv': acv } ) ) + '">Still owe on a loan? Check your GAP shortfall with this car value</a>' );
		}

		resultBox.className = 'mat-result-box';
		MAT.showResult( resultBox,
			'<p class="mat-result-box__figure">' + esc( figure ) + '</p>' +
			html +
			'<p style="font-size:.9rem;">This is an estimate based on published state rules. Your insurer makes the final call using its own valuation and repair estimate, which can differ from yours.</p>' +
			( links.length ? '<p style="margin-bottom:0;">' + links.join( '<br>' ) + '</p>' : '' ) );
	} );
})();

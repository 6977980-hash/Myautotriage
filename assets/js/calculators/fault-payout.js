/**
 * Comparative Fault Payout Calculator.
 *
 * Recovery = damages x (1 - your fault), unless the state's rule bars it:
 * pure contributory (any fault), 50% bar (fault >= 50), 51% bar
 * (fault > 50). Rules come from assets/js/data/state-claim-facts.json.
 *
 * Two states don't fit one damages figure. Michigan limits each kind of
 * loss differently (MCL 500.3135, 600.2959), so it has its own fields.
 * South Dakota sets no percentage (SDCL 20-9-2), so it gets no amount.
 */
(function () {
	'use strict';

	var form = document.getElementById( 'mat-cf-form' );
	if ( ! form ) {
		return;
	}
	var resultBox = document.getElementById( 'mat-cf-result' );
	var errorBox = document.getElementById( 'mat-cf-error' );
	var hubUrl = form.getAttribute( 'data-hub-url' );
	var miniTortUrl = form.getAttribute( 'data-mini-tort-url' );
	var facts = null;
	var waiting = false;
	var stateSelect = document.getElementById( 'mat-cf-state' );
	var totalField = document.getElementById( 'mat-cf-total-field' );
	var miFields = document.getElementById( 'mat-cf-mi' );

	function syncFields() {
		var mi = stateSelect.value === 'MI';
		miFields.hidden = ! mi;
		totalField.hidden = mi;
	}
	stateSelect.addEventListener( 'change', syncFields );
	syncFields();
	var esc = MAT.escape;

	var NAMES = {
		'pure_contributory': 'pure contributory negligence',
		'pure_comparative': 'pure comparative fault',
		'bar_50': 'modified comparative fault with a 50% bar',
		'bar_51': 'modified comparative fault with a 51% bar',
		'slight_gross': 'a slight/gross negligence comparison',
	};

	var showLoadError = MAT.loadData( form.getAttribute( 'data-json' ), resultBox, null, function ( json ) {
		facts = json;
		if ( waiting ) {
			form.requestSubmit();
		}
	} );

	function stateLink( name ) {
		return hubUrl ? '<p style="margin-bottom:0;"><a href="' + esc( hubUrl + MAT.slug( name ) + '/' ) + '">' + esc( name ) + ' claim laws, deadlines and small claims limit</a></p>' : '';
	}

	/** The citation, linked to the official text where we have read it. */
	function ruleHtml( fault ) {
		var cite = fault.source_url ? '<a href="' + esc( fault.source_url ) + '" rel="noopener" target="_blank">' + esc( fault.citation ) + '</a>' : esc( fault.citation );
		return '<p style="font-size:.9rem;">Rule: ' + cite + '.' + ( fault.verified_on ? ' Official text checked ' + MAT.longDate( fault.verified_on ) + '.' : '' ) + '</p>';
	}

	function slightHtml( name, f, fault ) {
		var html = '<h3 style="margin-top:0;">' + esc( name ) + ': ' + NAMES[ fault.rule ] + '</h3>';
		html += '<p class="mat-result-box__figure">No set amount</p>';
		html += f === 0
			? '<p>With no fault on your side, nothing is taken off your damages.</p>'
			: '<p>You recover only if your negligence was slight compared with the other driver\'s, and then your damages are reduced in proportion. The law fixes no percentage for "slight"; a jury decides, so we can\'t turn ' + f + '% into a dollar figure.' + ( f >= 50 ? ' At ' + f + '% it is very unlikely that your share would count as slight.' : '' ) + '</p>';
		html += ruleHtml( fault );
		return html + stateLink( name );
	}

	/**
	 * Michigan: car damage only through the mini-tort (capped, nothing above
	 * 50% fault or for an uninsured car); economic loss beyond no-fault
	 * benefits reduced at any fault; pain and suffering only past the
	 * injury threshold, at 50% fault or less, with the car insured.
	 */
	function michiganHtml( v, f, fault, accident ) {
		// $3,000 only for accidents after July 1, 2020 (MCL 500.3135(3)(e)).
		var older = !! accident && accident <= '2020-07-01';
		var cap = older ? 1000 : 3000;
		var insured = document.getElementById( 'mat-cf-mi-insured' ).value === 'yes';
		var threshold = document.getElementById( 'mat-cf-mi-threshold' ).value;
		var share = ( 100 - f ) / 100;
		var over = f > 50;
		var rows = [];
		var total = 0;
		var maybe = 0;
		function add( label, entered, amount, why, uncertain ) {
			if ( entered > 0 ) {
				rows.push( '<tr><td>' + label + ' (' + MAT.usd( entered ) + ')<br><span style="font-size:.9rem;">' + why + '</span></td><td>' + MAT.usd( Math.round( amount ) ) + ( uncertain ? '*' : '' ) + '</td></tr>' );
				if ( uncertain ) {
					maybe += amount;
				} else {
					total += amount;
				}
			}
		}
		var noAward = over ? 'Nothing at more than 50% fault.' : 'Nothing if your car didn\'t have the required no-fault insurance.';
		add( 'Damage to your car', v.vehicle, over || ! insured ? 0 : Math.min( v.vehicle, cap ) * share, over || ! insured ? noAward : 'Mini-tort: at most ' + MAT.usd( cap ) + ( older ? ' for accidents on or before July 1, 2020' : '' ) + ', less your share of the fault.' );
		add( 'Medical bills and lost wages above your no-fault benefits', v.economic, v.economic * share, 'Reduced by your share of the fault, even above 50%.' );
		add( 'Pain and suffering', v.pain, over || ! insured || threshold === 'no' ? 0 : v.pain * share, over || ! insured ? noAward : ( threshold === 'no' ? 'Only for death, serious impairment of body function or permanent serious disfigurement.' : 'Reduced by your share of the fault.' ), threshold === 'unsure' && ! over && insured );
		var html = '<h3 style="margin-top:0;">Michigan: each loss has its own rule</h3>';
		html += '<p class="mat-result-box__figure">' + MAT.usd( Math.round( total ) ) + ( maybe > 0 ? ' to ' + MAT.usd( Math.round( total + maybe ) ) : '' ) + '</p>';
		html += '<table class="mat-result-table"><tbody>' + rows.join( '' ) + '</tbody></table>';
		if ( maybe > 0 ) {
			html += '<p style="font-size:.9rem;">* Only if your injury passes Michigan\'s threshold: death, serious impairment of body function or permanent serious disfigurement.</p>';
		}
		html += '<p style="font-size:.9rem;">Your own no-fault (PIP) benefits come first and don\'t depend on fault.' + ( miniTortUrl && v.vehicle > 0 ? ' <a href="' + esc( miniTortUrl ) + '">Work out your mini-tort claim in detail</a>.' : '' ) + '</p>';
		html += '<p style="font-size:.9rem;">Rule: ' + esc( fault.citation ) + '; MCL § 500.3135.</p>';
		return html + stateLink( 'Michigan' );
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		if ( ! facts ) {
			waiting = ! showLoadError(); // a shared link can submit before the data is here
			return;
		}
		var stateEl = document.getElementById( 'mat-cf-state' );
		stateEl.removeAttribute( 'aria-invalid' );
		syncFields();
		var r = MAT.nums( {
			damages: [ 'mat-cf-damages', { label: 'Your total damages', required: stateEl.value !== 'MI' } ],
			vehicle: [ 'mat-cf-mi-vehicle', { label: 'The car damage', fallback: 0 } ],
			economic: [ 'mat-cf-mi-economic', { label: 'The medical bills and lost wages', fallback: 0 } ],
			pain: [ 'mat-cf-mi-pain', { label: 'The pain and suffering amount', fallback: 0 } ],
			fault: [ 'mat-cf-fault', { label: 'Your share of the fault', required: true } ],
		} );
		if ( ! stateEl.value ) {
			r = { error: 'Please choose your state.', field: stateEl };
			stateEl.setAttribute( 'aria-invalid', 'true' );
		}
		if ( ! r.error && stateEl.value === 'MI' && ! ( r.values.vehicle || r.values.economic || r.values.pain ) ) {
			r = { error: 'Michigan treats each kind of loss differently. Please enter at least one of the three amounts.', field: document.getElementById( 'mat-cf-mi-vehicle' ) };
		}
		if ( r.error ) {
			resultBox.hidden = true;
			errorBox.textContent = r.error;
			errorBox.hidden = false;
			r.field.focus();
			return;
		}
		errorBox.hidden = true;

		var damages = r.values.damages;
		var f = r.values.fault;
		var name = stateEl.options[ stateEl.selectedIndex ].text;
		var fault = ( facts.states[ stateEl.value ] || {} ).fault;
		if ( ! fault ) {
			MAT.showError( resultBox, 'We have not confirmed the fault rule for ' + name + ' yet.' );
			return;
		}
		if ( stateEl.value === 'MI' ) {
			MAT.showResult( resultBox, michiganHtml( r.values, f, fault, document.getElementById( 'mat-cf-date' ).value ) );
			return;
		}
		if ( fault.rule === 'slight_gross' ) {
			MAT.showResult( resultBox, slightHtml( name, f, fault ) );
			return;
		}
		// A state that changed its rule keeps the old one for earlier
		// accidents: { "before": { "date": "2026-01-01", "rule": ... } }.
		var accident = document.getElementById( 'mat-cf-date' ).value;
		var unsettled = '';
		var olderRule = !! ( fault.before && accident && accident < fault.before.date );
		if ( olderRule ) {
			unsettled = fault.before.unsettled || '';
			fault = { rule: fault.before.rule, citation: fault.citation, source_url: fault.source_url, verified_on: fault.verified_on, note: unsettled || 'Your accident was before ' + MAT.longDate( fault.before.date ) + ', so the earlier rule applies. ' + ( fault.note || '' ) };
		}

		var reduced = damages * ( 100 - f ) / 100;
		var barred = false;
		var why = '';
		switch ( fault.rule ) {
			case 'pure_contributory':
				barred = f > 0;
				why = barred ? 'Under pure contributory negligence, any fault of your own can bar recovery from the other driver.' : 'With no fault on your side, you can recover your full damages.';
				break;
			case 'bar_50':
				barred = f >= 50;
				why = barred ? 'At 50% or more of the fault, ' + name + ' bars recovery.' : 'Below 50% fault, your recovery is reduced by your share.';
				break;
			case 'bar_51':
				// Louisiana's law bars at "fifty-one percent" itself, so 50.5%
				// still recovers there.
				barred = fault.bar_at ? f >= fault.bar_at : f > 50;
				why = fault.bar_at ? ( barred ? 'At ' + fault.bar_at + '% or more of the fault, ' + name + ' bars recovery.' : 'Below ' + fault.bar_at + '% fault, your recovery is reduced by your share.' ) : barred ? 'More than 50% at fault means you were more at fault than the other side, which bars recovery in ' + name + '.' : 'At 50% fault or less, your recovery is reduced by your share.';
				break;
			default:
				why = 'Your recovery is reduced by your share of the fault, however large it is.';
		}
		// Where the amount turns on something we can't settle here, both
		// outcomes are in the headline, not just in a note.
		var either = f > 50 && ( unsettled || fault.over_half );

		var html = '<h3 style="margin-top:0;">' + esc( name ) + ': ' + NAMES[ fault.rule ] + '</h3>';
		html += '<p class="mat-result-box__figure">' + ( either ? MAT.usd( Math.round( reduced ) ) + ' or ' + MAT.usd( 0 ) : MAT.usd( barred ? 0 : Math.round( reduced ) ) ) + '</p>';
		html += '<p>' + esc( either && fault.over_half ? fault.over_half : ( either ? unsettled : why ) ) + '</p>';
		html += '<p style="font-size:.9rem;">' + MAT.usd( damages ) + ' in damages, ' + f + '% your fault. ';
		if ( fault.rule === 'bar_50' || fault.rule === 'bar_51' ) {
			var line = fault.rule === 'bar_50' ? 49 : 50;
			html += 'At ' + line + '% fault you would still recover ' + MAT.usd( Math.round( damages * ( 100 - line ) / 100 ) ) + '; one more point and it drops to $0.';
		} else if ( fault.rule === 'pure_contributory' && f > 0 ) {
			html += 'Some exceptions exist, such as the other driver having the "last clear chance" to avoid the crash; a lawyer can tell you if one fits.';
		}
		html += '</p>';
		if ( fault.note && ! either ) {
			html += '<p style="font-size:.9rem;">' + esc( fault.note ) + '</p>';
		}
		html += ruleHtml( fault );
		html += stateLink( name );
		MAT.showResult( resultBox, html );
	} );
})();

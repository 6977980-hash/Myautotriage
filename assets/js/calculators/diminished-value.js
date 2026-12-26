/**
 * Diminished Value (17c) Calculator.
 *
 * Implements 17c, one formula some insurers use. It is named after a
 * paragraph of the settlement order that followed State Farm v. Mabry (Ga.
 * 2001); no law requires it:
 *
 *   Diminished Value = Vehicle Value x 10% cap x Damage Multiplier x Mileage Multiplier
 *
 * The actual loss may be higher or lower, and the result says so.
 */
(function () {
	'use strict';

	var form = document.getElementById( 'mat-dv-form' );
	if ( ! form ) {
		return;
	}

	var resultBox = document.getElementById( 'mat-dv-result' );
	var letterUrl = form.getAttribute( 'data-letter-url' );

	var DAMAGE_MULTIPLIERS = {
		severe: { label: 'Severe structural / frame damage', value: 1.0 },
		major: { label: 'Major damage to structure and panels', value: 0.75 },
		moderate: { label: 'Moderate damage to structure and panels', value: 0.5 },
		minor: { label: 'Minor damage to structure and panels', value: 0.25 },
		none: { label: 'No structural damage or replaced panels', value: 0 },
	};

	function mileageMultiplier( miles ) {
		if ( miles < 20000 ) return 1.0;
		if ( miles < 40000 ) return 0.8;
		if ( miles < 60000 ) return 0.6;
		if ( miles < 80000 ) return 0.4;
		if ( miles < 100000 ) return 0.2;
		return 0;
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();

		var r = MAT.nums( {
			value: [ 'mat-dv-value', { label: 'The pre-accident value', required: true } ],
			miles: [ 'mat-dv-mileage', { label: 'The mileage', required: true } ],
		} );
		if ( r.error ) {
			MAT.showError( resultBox, r );
			return;
		}
		var value = r.values.value;
		var miles = r.values.miles;
		var damage = DAMAGE_MULTIPLIERS[ document.getElementById( 'mat-dv-damage' ).value ] || DAMAGE_MULTIPLIERS.moderate;
		var mileageMult = mileageMultiplier( miles );
		var baseCapped = value * 0.10;
		var diminishedValue = Math.round( baseCapped * damage.value * mileageMult );

		var html = '';
		html += '<p class="mat-result-box__figure">' + MAT.usd( diminishedValue ) + '</p>';
		html += '<p>Estimated diminished value using the 17c formula: ' + MAT.usd( baseCapped ) + ' (10% of the car\'s value) &times; ' + MAT.pct( damage.value ) + ' damage factor &times; ' + MAT.pct( mileageMult ) + ' mileage factor.</p>';
		if ( damage.value === 0 ) {
			html += '<p>17c gives $0 here. That is the formula\'s answer, not proof that your car lost nothing: comparable sales or an appraisal may still show a loss.</p>';
		} else if ( mileageMult === 0 ) {
			html += '<p>17c gives $0 at 100,000 miles or more. That is the formula\'s answer, not proof that your car lost nothing: comparable sales or an appraisal may still show a loss.</p>';
		}
		html += '<p style="font-size:.9rem;">17c is one formula some insurers use. It is not required by law, and your actual loss may be higher or lower. Comparable sales or an appraisal are stronger evidence. If the car already had accident history, expect the insurer to argue for less; there is no standard deduction for that.</p>';
		if ( letterUrl && diminishedValue > 0 ) {
			html += '<p style="margin-bottom:0;"><a class="mat-btn mat-btn--accent" href="' + MAT.escape( letterUrl ) + '">Put ' + MAT.usd( diminishedValue ) + ' in a diminished value demand letter</a></p>';
		}

		MAT.showResult( resultBox, html );

		// Hand the figure to the demand-letter generator via sessionStorage so
		// a visitor who clicks through doesn't have to re-type it.
		try {
			sessionStorage.setItem( 'mat_dv_estimate', String( diminishedValue ) );
		} catch ( err ) { /* storage unavailable — non-fatal */ }
	} );
})();

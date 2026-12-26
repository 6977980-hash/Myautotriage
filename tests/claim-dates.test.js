'use strict';
const test = require( 'node:test' );
const assert = require( 'node:assert' );
const fs = require( 'fs' );
const path = require( 'path' );
const vm = require( 'vm' );

const root = path.join( __dirname, '..', 'assets', 'js' );
const json = ( name ) => JSON.parse( fs.readFileSync( path.join( root, 'data', name ), 'utf8' ) );
const deadlines = json( 'claim-deadlines.json' ).states;
const facts = json( 'state-claim-facts.json' ).states;
const totals = json( 'total-loss-thresholds.json' ).states;

const box = { MAT: { longDate: ( d ) => d }, Date };
vm.runInNewContext( fs.readFileSync( path.join( root, 'claim-dates.js' ), 'utf8' ), box );
const D = box.MAT.dates;

function due( code, step, given, party = 'own' ) {
	const dates = {};
	for ( const k of Object.keys( given ) ) {
		dates[ k ] = D.parse( given[ k ] );
	}
	const r = D.due( deadlines[ code ], step, dates, party );
	return r.due ? new Date( r.due ).toISOString().slice( 0, 10 ) : null;
}

test( 'every structured rule matches the text shown for it', () => {
	for ( const [ code, s ] of Object.entries( deadlines ) ) {
		for ( const step of [ 'acknowledge', 'decide', 'pay' ] ) {
			const m = /^(\d+) (calendar |business |working )?days/.exec( s[ step ] );
			const rule = s.rules[ step ];
			assert.equal( !! rule, !! m, `${ code } ${ step }` );
			if ( m ) {
				assert.equal( rule.count, +m[1], `${ code } ${ step } count` );
				assert.equal( rule.unit, /business|working/.test( m[2] || '' ) ? 'business' : 'calendar', `${ code } ${ step } unit` );
			}
		}
	}
} );

test( 'Texas: 15 days, 15 business days, 5 business days, 60 days', () => {
	assert.equal( due( 'TX', 'acknowledge', { notice: '2026-12-01' } ), '2026-12-16' );
	assert.equal( due( 'TX', 'decide', { proof: '2026-12-10' } ), '2027-01-04' );
	assert.equal( due( 'TX', 'pay', { accepted: '2026-12-23' } ), '2026-12-31' );
	assert.equal( due( 'TX', 'outer', { proof: '2026-12-10' } ), '2027-02-08' );
} );

test( 'Texas counts its own legal holidays, not Columbus Day', () => {
	assert.equal( due( 'TX', 'decide', { proof: '2026-10-01' } ), '2026-10-22' );
	assert.equal( due( 'TX', 'decide', { proof: '2026-04-10' } ), '2026-05-04' ); // San Jacinto Day
	assert.equal( due( 'NY', 'decide', { proof: '2026-10-01' } ), '2026-10-23' ); // federal calendar
} );

test( 'agreeing an amount does not start the Texas payment clock', () => {
	assert.equal( due( 'TX', 'pay', { agreed: '2026-12-23' } ), null );
} );

test( 'dates against the other insurer only for steps checked for it, none when unsure', () => {
	for ( const code of Object.keys( deadlines ) ) {
		for ( const party of [ 'other', 'unsure', '' ] ) {
			for ( const step of [ 'acknowledge', 'decide', 'pay' ] ) {
				if ( party === 'other' && ( deadlines[ code ].other || {} )[ step ] ) {
					continue;
				}
				assert.equal( due( code, step, { notice: '2026-12-01', proof: '2026-12-10', agreed: '2026-12-11', accepted: '2026-12-11' }, party ), null, code );
			}
		}
	}
} );

test( 'Missouri and Colorado count from the complete claim', () => {
	assert.equal( due( 'MO', 'decide', { notice: '2026-06-01', proof: '2026-06-20' } ), '2026-07-13' );
	assert.equal( due( 'CO', 'decide', { notice: '2026-06-01', proof: '2026-06-20' } ), '2026-08-19' );
	assert.equal( due( 'MO', 'decide', { notice: '2026-06-01' } ), null );
} );

test( 'Georgia stops at 60 days from notice', () => {
	assert.equal( due( 'GA', 'decide', { notice: '2026-06-01', proof: '2026-08-20' } ), '2026-07-31' );
	assert.equal( due( 'GA', 'decide', { notice: '2026-06-01', proof: '2026-06-20' } ), '2026-07-05' );
} );

test( 'Washington uses the rule in force when the claim was reported', () => {
	assert.equal( due( 'WA', 'decide', { notice: '2026-06-01', proof: '2026-06-10' } ), '2026-07-02' );
	assert.equal( due( 'WA', 'decide', { notice: '2026-10-20' } ), '2026-11-19' );
} );

test( 'a rule for the other insurer names a real step, and its own text', () => {
	for ( const [ code, s ] of Object.entries( deadlines ) ) {
		for ( const [ step, rule ] of Object.entries( s.other || {} ) ) {
			assert.ok( [ 'acknowledge', 'decide', 'pay' ].includes( step ), code );
			if ( rule === true ) {
				assert.ok( s.rules[ step ], `${ code } ${ step }` );
			} else if ( rule ) {
				assert.equal( rule.count, parseInt( rule.text, 10 ), `${ code } ${ step }` );
			}
			assert.ok( s.party !== 'first' && s.verified_on, code );
		}
	}
} );

test( 'claims against the other insurer follow their own rule', () => {
	const at = ( code, step, given ) => due( code, step, given, 'other' );
	assert.equal( at( 'CA', 'decide', { proof: '2026-06-01' } ), '2026-07-11' );
	assert.equal( at( 'NJ', 'decide', { notice: '2026-06-01' } ), '2026-07-16' );
	assert.equal( due( 'NJ', 'decide', { notice: '2026-06-01' } ), '2026-07-01' );
	assert.equal( at( 'LA', 'pay', { proof: '2026-06-01' } ), null );
	assert.equal( at( 'LA', 'pay', { agreed: '2026-06-01' } ), '2026-07-01' );
	assert.equal( at( 'PA', 'decide', { proof: '2026-06-01' } ), null );
} );

test( 'New Hampshire changes on January 1, 2027', () => {
	assert.equal( due( 'NH', 'acknowledge', { notice: '2026-12-31' } ), '2027-01-15' );
	assert.equal( due( 'NH', 'acknowledge', { notice: '2027-01-01' } ), '2027-01-08' );
	assert.equal( due( 'NH', 'pay', { notice: '2027-01-04', agreed: '2027-02-01' } ), '2027-02-08' );
	assert.equal( due( 'NH', 'pay', { notice: '2026-12-01', agreed: '2026-12-10' } ), '2026-12-17' );
} );

test( 'invalid and missing dates give no date', () => {
	assert.equal( D.parse( '2026-02-31' ), null );
	assert.equal( D.parse( '' ), null );
	assert.equal( due( 'TX', 'decide', {} ), null );
	assert.equal( due( 'WY', 'decide', { notice: '2026-06-01', proof: '2026-06-10' } ), null );
} );

test( 'lawsuit periods follow the accident date', () => {
	const years = ( code, date ) => D.lawsuit( facts[ code ].lawsuit_deadline, D.parse( date ) ).injury_years;
	assert.equal( years( 'LA', '2024-06-15' ), 1 );
	assert.equal( years( 'LA', '2024-07-01' ), 1 );
	assert.equal( years( 'LA', '2024-07-02' ), 2 );
	assert.equal( years( 'FL', '2023-03-01' ), 4 );
	assert.equal( years( 'FL', '2023-03-24' ), 4 );
	assert.equal( years( 'FL', '2023-03-25' ), 2 );
	assert.equal( new Date( D.addYears( D.parse( '2024-02-29' ), 2 ) ).toISOString().slice( 0, 10 ), '2026-02-28' );
} );

test( 'total loss comparators follow the statutes', () => {
	const over = [ 'TX', 'CO', 'DC', 'IA', 'KY', 'MD', 'MN', 'MO', 'NY', 'NC', 'ND', 'OK', 'TN', 'WI', 'PA', 'VA', 'MA' ];
	for ( const [ code, s ] of Object.entries( totals ) ) {
		if ( s.type !== 'insurer' ) {
			assert.equal( s.comparator, over.includes( code ) ? 'gt' : 'gte', code );
		}
	}
} );

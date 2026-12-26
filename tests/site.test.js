'use strict';
const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert' );
const { chromium } = require( 'playwright' );

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8099';
let browser;
before( async () => {
	browser = await chromium.launch();
} );
after( () => browser.close() );

/** A fresh page that records every request; analytics never leaves here. */
async function open( url ) {
	const context = await browser.newContext( { permissions: [ 'clipboard-read', 'clipboard-write' ] } );
	const page = await context.newPage();
	page.sent = [];
	page.problems = [];
	page.on( 'pageerror', ( e ) => page.problems.push( e.message ) );
	page.on( 'request', ( r ) => page.sent.push( [ r.url(), r.headers().referer || '', r.postData() || '' ].join( ' ' ) ) );
	await context.route( /google|doubleclick/, ( r ) => r.abort() );
	await page.goto( BASE + url );
	return page;
}

/** Fill a tool's fields by id, submit, and return the result text. */
async function run( page, prefix, values ) {
	for ( const [ key, value ] of Object.entries( values ) ) {
		await page.evaluate( ( [ id, v ] ) => {
			const el = document.getElementById( id );
			if ( ! el ) {
				throw new Error( 'No field ' + id );
			}
			for ( let d = el.closest( 'details' ); d; d = d.parentElement.closest( 'details' ) ) {
				d.open = true;
			}
		}, [ `mat-${ prefix }-${ key }`, value ] );
		const el = page.locator( `#mat-${ prefix }-${ key }` );
		if ( await el.evaluate( ( n ) => n.tagName === 'SELECT' ) ) {
			await el.locator( `option[value="${ value }"]` ).waitFor( { state: 'attached' } );
			await el.selectOption( value );
		} else {
			await el.fill( String( value ) );
		}
	}
	await page.click( `#mat-${ prefix }-form button[type=submit]` );
	const box = page.locator( `#mat-${ prefix }-result` );
	await box.waitFor();
	assert.deepEqual( page.problems, [] );
	return ( await box.innerText() ).replace( /\s+/g, ' ' );
}

async function tool( url, prefix, values ) {
	const page = await open( url );
	const text = await run( page, prefix, values );
	await page.context().close();
	return text;
}

// ---- Privacy -------------------------------------------------------------

const GAP = '/gap-insurance-shortfall-calculator/';
const NUMBERS = /21573|17091|15017/;
const layer = ( page ) => page.evaluate( () => JSON.stringify( ( window.dataLayer || [] ).map( ( a ) => Array.from( a ) ) ) );

for ( const [ name, mark ] of [ [ 'new', '#' ], [ 'old', '?' ] ] ) {
	test( `a shared link (${ name } style) works and tells analytics nothing`, async () => {
		const page = await open( `${ GAP }${ mark }gap-payoff=21573&gap-acv=17091&gap-deductible=1013&gap-has-gap=yes&calc=1` );
		await page.locator( '#mat-gap-result' ).waitFor();
		assert.match( await page.locator( '#mat-gap-result' ).innerText(), /\$5,495 shortfall/ );
		assert.equal( page.url(), BASE + GAP );
		assert.match( await layer( page ), /page_location/ );
		assert.doesNotMatch( await layer( page ), NUMBERS );
		const leaks = page.sent.filter( ( s ) => NUMBERS.test( s ) );
		// The browser itself has to request an old link; nothing after that may repeat it.
		assert.ok( leaks.every( ( s ) => mark === '?' && s.startsWith( BASE ) ), leaks.join( '\n' ) );
		page.sent = [];
		await page.goto( BASE + '/tools/', { referer: undefined } );
		assert.doesNotMatch( ( await layer( page ) ) + page.sent.join(), NUMBERS );
		await page.context().close();
	} );
}

test( 'other query arguments and page anchors survive', async () => {
	const page = await open( `${ GAP }?utm_source=x&gap-acv=17091#faq` );
	assert.equal( page.url(), `${ BASE }${ GAP }?utm_source=x#faq` );
	assert.equal( await page.inputValue( '#mat-gap-acv' ), '17091' );
	await page.context().close();
} );

test( 'a link pasted over the open page is cleaned too', async () => {
	const page = await open( GAP );
	await page.evaluate( () => {
		window.location.hash = 'gap-payoff=21573&gap-acv=17091&gap-has-gap=no&calc=1';
	} );
	await page.locator( '#mat-gap-result' ).waitFor();
	assert.equal( page.url(), BASE + GAP );
	await page.context().close();
} );

test( 'the total loss handoff to GAP keeps the value in the browser', async () => {
	const page = await open( '/total-loss-threshold-calculator/' );
	await run( page, 'tlt', { state: 'TX', acv: 15017, repair: 15018 } );
	page.sent = [];
	await page.click( '#mat-tlt-result a[href*="gap-insurance"]' );
	await page.waitForURL( BASE + GAP );
	await page.waitForFunction( () => document.getElementById( 'mat-gap-acv' ).value === '15017' );
	assert.doesNotMatch( page.sent.join() + await layer( page ), NUMBERS );
	await page.context().close();
} );

test( 'the copied link puts the numbers after #, and says so', async () => {
	const page = await open( GAP );
	const text = await run( page, 'gap', { payoff: 21573, acv: 17091, deductible: 1013 } );
	assert.match( text, /link contains the numbers you entered/ );
	await page.click( 'text=Copy link to this result' );
	const link = await page.evaluate( () => navigator.clipboard.readText() );
	assert.ok( link.startsWith( `${ BASE }${ GAP }#` ), link );
	assert.match( link, /gap-payoff=21573/ );
	await page.context().close();
} );

test( 'shared links run even when the state data loads late', async () => {
	for ( const [ url, id, want ] of [ [ '/comparative-fault-calculator/#cf-state=MI&cf-mi-vehicle=10000&cf-fault=49&calc=1', 'cf', /\$1,530/ ], [ '/car-accident-lawsuit-deadline-calculator/#sol-state=LA&sol-date=2024-06-15&calc=1', 'sol', /June 15, 2025/ ] ] ) {
		const page = await open( '/tools/' );
		await page.context().route( /state-claim-facts/, ( r ) => setTimeout( () => r.continue(), 1000 ) );
		await page.goto( BASE + url );
		await page.locator( `#mat-${ id }-result` ).waitFor();
		assert.match( await page.locator( `#mat-${ id }-result` ).innerText(), want );
		await page.context().close();
	}
} );

test( 'old "cosmetic" diminished value links still work', async () => {
	const page = await open( '/diminished-value-calculator/?dv-value=24000&dv-mileage=30000&dv-damage=cosmetic&calc=1' );
	await page.locator( '#mat-dv-result' ).waitFor();
	assert.equal( await page.inputValue( '#mat-dv-damage' ), 'none' );
	assert.match( await page.locator( '#mat-dv-result' ).innerText(), /\$0/ );
	await page.context().close();
} );

// ---- Payouts ---------------------------------------------------------------

const CF = '/comparative-fault-calculator/';
const headline = ( text ) => /(\$[\d,]+(?: (?:to|or) \$[\d,]+)?)/.exec( text )[1];
const mi = { state: 'MI', 'mi-vehicle': 0, 'mi-economic': 0, 'mi-pain': 0, 'mi-threshold': 'yes' };

for ( const [ fault, vehicle, pain, economic ] of [ [ 49, '$1,530', '$5,100', '$5,100' ], [ 50, '$1,500', '$5,000', '$5,000' ], [ 51, '$0', '$0', '$4,900' ], [ 60, '$0', '$0', '$4,000' ] ] ) {
	test( `Michigan at ${ fault }% fault`, async () => {
		assert.equal( headline( await tool( CF, 'cf', { ...mi, 'mi-vehicle': 10000, fault } ) ).slice( 0 ), vehicle );
		assert.equal( headline( await tool( CF, 'cf', { ...mi, 'mi-pain': 10000, fault } ) ), pain );
		assert.equal( headline( await tool( CF, 'cf', { ...mi, 'mi-economic': 10000, fault } ) ), economic );
	} );
}

test( 'Michigan: uninsured, unsure about the threshold, mixed', async () => {
	assert.equal( headline( await tool( CF, 'cf', { ...mi, 'mi-vehicle': 10000, 'mi-pain': 5000, 'mi-insured': 'no', fault: 0 } ) ), '$0' );
	assert.equal( headline( await tool( CF, 'cf', { ...mi, 'mi-vehicle': 4000, 'mi-economic': 2000, 'mi-pain': 10000, 'mi-threshold': 'unsure', fault: 20 } ) ), '$4,000 to $12,000' );
} );

for ( const fault of [ 1, 49, 60, 90 ] ) {
	test( `South Dakota at ${ fault }% shows no amount`, async () => {
		const text = await tool( CF, 'cf', { state: 'SD', damages: 10000, fault } );
		assert.match( text, /No set amount/ );
		assert.doesNotMatch( text, /\$/ );
	} );
}

test( 'other fault rules, with their dates', async () => {
	const at = ( state, fault, date = '' ) => tool( CF, 'cf', { state, damages: 10000, fault, date } ).then( headline );
	assert.equal( await at( 'LA', 51, '2025-12-31' ), '$4,900' );
	assert.equal( await at( 'LA', 51, '2026-01-01' ), '$0' );
	assert.equal( await at( 'LA', 50.5 ), '$4,950' );
	assert.equal( await at( 'LA', 50.99 ), '$4,901' );
	assert.equal( await at( 'TX', 50.5 ), '$0' );
	assert.equal( await at( 'NY', 60 ), '$4,000 or $0' );
	assert.equal( await at( 'NY', 50 ), '$5,000' );
	assert.equal( await at( 'FL', 60, '2022-05-01' ), '$4,000 or $0' );
	assert.equal( await at( 'FL', 60, '2025-05-01' ), '$0' );
	assert.equal( await at( 'TX', 50 ), '$5,000' );
	assert.equal( await at( 'TX', 51 ), '$0' );
	assert.equal( await at( 'CO', 50 ), '$0' );
	assert.equal( await at( 'CA', 60 ), '$4,000' );
	assert.equal( await at( 'VA', 1 ), '$0' );
} );

test( 'GAP subtracts the deductible once, however the settlement is entered', async () => {
	for ( const v of [ { acv: 17000, basis: 'before' }, { acv: 16000, basis: 'after' } ] ) {
		const text = await tool( GAP, 'gap', { payoff: 21500, deductible: 1000, 'has-gap': 'yes', dedcap: 0, ...v } );
		assert.match( text, /\$5,500 shortfall/ );
		assert.match( text, /GAP should pay −\$4,500/ );
		assert.match( text, /Left for you to pay \$1,000/ );
	}
} );

test( 'GAP deductible cover when the loan is below the car\'s value', async () => {
	const at = ( dedcap ) => tool( GAP, 'gap', { payoff: 16800, acv: 17000, deductible: 1000, basis: 'before', 'has-gap': 'yes', dedcap } );
	assert.match( await at( 500 ), /\$800 shortfall.*covers \$500 and leaves \$300.*owe the full \$800/ );
	assert.match( await at( 1000 ), /covers \$800 and leaves \$0/ );
	assert.match( await at( '' ), /GAP pays only the loan balance above/ );
} );

test( 'mini-tort cap follows the accident date', async () => {
	const at = ( date ) => tool( '/michigan-mini-tort-calculator/', 'mt', { repair: 5000, collision: 'no', fault: 0, date } ).then( headline );
	assert.equal( await at( '2020-07-01' ), '$1,000' );
	assert.equal( await at( '2020-07-02' ), '$3,000' );
	assert.equal( await at( '' ), '$3,000' );
	assert.equal( headline( await tool( CF, 'cf', { ...mi, 'mi-vehicle': 5000, fault: 0, date: '2020-07-01' } ) ), '$1,000' );
} );

// ---- Diminished value ------------------------------------------------------

test( '17c: the $960 case, every mileage break, and no claim that it is standard', async () => {
	const DV = '/diminished-value-calculator/';
	const at = ( value, mileage, damage ) => tool( DV, 'dv', { value, mileage, damage } );
	assert.equal( headline( await at( 24000, 32000, 'moderate' ) ), '$960' );
	const factors = [ [ 19999, 2400 ], [ 20000, 1920 ], [ 39999, 1920 ], [ 40000, 1440 ], [ 60000, 960 ], [ 80000, 480 ], [ 99999, 480 ], [ 100000, 0 ] ];
	for ( const [ miles, want ] of factors ) {
		assert.equal( headline( await at( 24000, miles, 'severe' ) ), '$' + want.toLocaleString( 'en-US' ), String( miles ) );
	}
	for ( const url of [ DV, '/diminished-value-by-state/', '/how-to-file-diminished-value-claim/', '/diminished-value-demand-letter-generator/', '/editorial-policy/' ] ) {
		const page = await open( url );
		const text = await page.locator( 'body' ).innerText();
		assert.doesNotMatch( text, /industry-standard|as a floor|is a floor|only way|most insurers start|insurers (often )?start with|gives at least|standard 17c|well-established industry|comes from Mabry/i, url );
		await page.context().close();
	}
} );

// ---- Errors, loading and copying -------------------------------------------

test( 'a new error replaces the old result and marks the field', async () => {
	const page = await open( '/michigan-mini-tort-calculator/' );
	await run( page, 'mt', { repair: 5000, collision: 'no' } );
	await page.fill( '#mat-mt-repair', '' );
	await page.click( '#mat-mt-form button[type=submit]' );
	assert.equal( await page.locator( '#mat-mt-result' ).isVisible(), false );
	assert.equal( await page.locator( '#mat-mt-repair' ).getAttribute( 'aria-invalid' ), 'true' );
	await page.goto( BASE + '/claim-payment-deadline-by-state/' );
	await page.locator( '#mat-cd-state option[value="TX"]' ).waitFor( { state: 'attached' } );
	await page.click( '#mat-cd-form button[type=submit]' );
	assert.equal( await page.locator( '#mat-cd-state' ).getAttribute( 'aria-invalid' ), 'true' );
	await page.selectOption( '#mat-cd-state', 'TX' );
	assert.equal( await page.locator( '#mat-cd-state' ).getAttribute( 'aria-invalid' ), null );
	await page.context().close();
} );

test( 'a failed state list says so and can be retried', async () => {
	for ( const [ url, id, file ] of [ [ '/claim-payment-deadline-by-state/', 'cd', /claim-deadlines\.json/ ], [ '/total-loss-threshold-calculator/', 'tlt', /total-loss-thresholds\.json/ ] ] ) {
		const page = await open( '/tools/' );
		let down = true;
		await page.context().route( file, ( r ) => ( down ? r.fulfill( { status: 503, body: '' } ) : r.continue() ) );
		await page.goto( BASE + url );
		const box = page.locator( `#mat-${ id }-result` );
		await box.locator( 'text=Could not load state data' ).waitFor();
		assert.equal( await page.locator( `#mat-${ id }-state option` ).first().textContent(), 'States didn\'t load' );
		down = false;
		await box.locator( 'button' ).click();
		await page.locator( `#mat-${ id }-state option[value="TX"]` ).waitFor( { state: 'attached' } );
		assert.equal( await box.isVisible(), false );
		await page.context().close();
	}
} );

test( 'the letter can be copied when the clipboard is blocked', async () => {
	const page = await open( '/diminished-value-demand-letter-generator/' );
	const seen = await page.evaluate( async () => {
		Object.defineProperty( navigator, 'clipboard', { value: undefined } );
		const text = document.createElement( 'pre' );
		text.textContent = 'Dear adjuster';
		const btn = document.createElement( 'button' );
		btn.textContent = 'Copy text';
		document.body.append( text, btn );
		window.MAT.copyText( text, btn );
		return [ String( window.getSelection() ), btn.textContent ];
	} );
	assert.equal( seen[0], 'Dear adjuster' );
	assert.match( seen[1], /Text selected/ );
	await page.context().close();
} );

test( 'deadline lookup rejects dates in the wrong order', async () => {
	const text = await tool( '/claim-payment-deadline-by-state/', 'cd', { state: 'TX', party: 'own', notice: '2026-12-10', proof: '2026-12-01' } );
	assert.match( text, /can't be before the date you reported/ );
	assert.doesNotMatch( text, /Due by/ );
} );

// ---- Deadlines -------------------------------------------------------------

test( 'deadline lookup asks whose insurer and dates only own claims', async () => {
	const at = ( party, state = 'TX' ) => tool( '/claim-payment-deadline-by-state/', 'cd', { state, party, notice: '2026-12-01', proof: '2026-12-10' } );
	assert.match( await at( 'own' ), /December 16, 2026.*January 4, 2027.*February 8, 2027/ );
	assert.doesNotMatch( await at( 'other' ), /Due by/ );
	assert.match( await at( 'other' ), /don't set a date for the other driver's insurer/ );
	assert.doesNotMatch( await at( 'unsure' ), /Due by/ );
	assert.match( await at( 'other', 'OH' ), /December 16, 2026.*December 31, 2026.*own policy only/ );
	assert.match( await at( 'other', 'NY' ), /haven't confirmed/ );
	assert.match( await at( 'own', 'WY' ), /can't calculate an exact date/ );
} );

test( 'the claim diary gives the same dates as the lookup', async () => {
	const page = await open( '/claim-diary/' );
	await page.selectOption( '#mat-diary-state', 'TX' );
	await page.selectOption( '#mat-diary-party', 'own' );
	await page.fill( '#mat-diary-reported', '2026-12-01' );
	await page.fill( '#mat-diary-pol', '2026-12-10' );
	const alerts = page.locator( '#mat-diary-alerts-list' );
	await alerts.locator( 'text=Jan 4, 2027' ).waitFor();
	assert.match( await alerts.innerText(), /Dec 16, 2026/ );
	await page.selectOption( '#mat-diary-party', 'other' );
	await alerts.locator( 'text=No claim deadline to show' ).waitFor();
	assert.doesNotMatch( await alerts.innerText(), /202\d/ );
	assert.deepEqual( page.problems, [] );
	await page.context().close();
} );

test( 'triage limits the claim deadlines to own-insurer claims', async () => {
	for ( const url of [ '/claim-triage/', '/' ] ) {
		const page = await open( url );
		const options = await page.locator( '#mat-triage-situation option' ).evaluateAll( ( o ) => o.map( ( x ) => x.value ).filter( Boolean ) );
		await page.selectOption( '#mat-triage-state', 'TX' );
		await page.selectOption( '#mat-triage-situation', options[0] );
		await page.click( '#mat-triage-form button[type=submit]' );
		await page.locator( '#mat-triage-result' ).waitFor();
		const seen = {}; // the answer follows every later change
		for ( const party of [ 'own', 'other', 'unsure' ] ) {
			await page.selectOption( '#mat-triage-party', party );
			seen[ party ] = '';
			for ( const o of options ) {
				await page.selectOption( '#mat-triage-situation', o );
				seen[ party ] += await page.locator( '#mat-triage-result' ).innerText();
			}
		}
		assert.match( seen.own, /Your insurer must acknowledge/ );
		assert.doesNotMatch( seen.other, /insurer must acknowledge/i );
		assert.match( seen.other, /set no date for the other driver's insurer/ );
		assert.match( seen.unsure, /If you claim from your own insurer/ );
		await page.context().close();
	}
} );

test( 'late interest is possible, not owed, and Texas is own-insurer only', async () => {
	const at = ( rule, party ) => tool( '/insurance-late-payment-interest-calculator/', 'li', { rule, party, amount: 10000, due: '2026-06-01', paid: '2026-09-01' } );
	assert.match( await at( 'TX', 'own' ), /\$453\.70 possible interest/ );
	assert.match( await at( 'TX', 'other' ), /No interest under this law/ );
	assert.match( await at( 'MI', 'own' ), /\$302\.47 possible interest/ );
	assert.doesNotMatch( await at( 'TX', '' ), /542A/ );
} );

test( 'lawsuit deadline uses the rule for the accident date', async () => {
	const at = ( state, date ) => tool( '/car-accident-lawsuit-deadline-calculator/', 'sol', { state, date } );
	assert.match( await at( 'LA', '2024-06-15' ), /June 15, 2025/ );
	assert.match( await at( 'LA', '2024-07-02' ), /July 2, 2026/ );
	assert.match( await at( 'FL', '2023-03-01' ), /March 1, 2027/ );
	assert.match( await at( 'FL', '2024-03-01' ), /March 1, 2026/ );
} );

// ---- Total loss --------------------------------------------------------------

test( 'Texas total loss line is "more than", apart from the insurer\'s decision', async () => {
	const at = ( repair, extra = {} ) => tool( '/total-loss-threshold-calculator/', 'tlt', { state: 'TX', acv: 15000, repair, ...extra } );
	assert.match( await at( 14999, { salvage: 2000 } ), /^The insurer may total it/ );
	assert.match( await at( 15000 ), /^The insurer may total it.*go over \$15,000/ );
	assert.match( await at( 15001 ), /^Over the Texas salvage title line/ );
	assert.match( await at( 3000, { salvage: 13000 } ), /^The insurer may total it/ );
	assert.match( await at( 5000 ), /^Likely repairable/ );
} );

test( 'no verdict from an assumed salvage value when it decides the answer', async () => {
	const at = ( state, repair, extra = {} ) => tool( '/total-loss-threshold-calculator/', 'tlt', { state, acv: 10000, repair, ...extra } );
	assert.match( await at( 'CT', 8000 ), /^Too close to call.*\$2,000/ );
	assert.match( await at( 'CT', 6900 ), /^Likely repairable/ );
	assert.match( await at( 'CT', 9000 ), /^Likely a total loss/ );
	assert.match( await at( 'CT', 8000, { salvage: 1900 } ), /^Likely repairable/ );
	assert.match( await at( 'AL', 8000 ), /^Likely a total loss/ );
} );

test( 'total loss boundaries in other states', async () => {
	const at = ( state, repair, salvage = 0 ) => tool( '/total-loss-threshold-calculator/', 'tlt', { state, acv: 10000, repair, salvage } );
	assert.match( await at( 'KY', 7500 ), /^Likely repairable/ );
	assert.match( await at( 'KY', 7501 ), /^Likely a total loss/ );
	assert.match( await at( 'AL', 7500 ), /^Likely a total loss/ );
	assert.match( await at( 'AR', 7000 ), /^Likely a total loss/ );
	assert.match( await at( 'AL', 7499 ), /^Likely repairable/ );
	assert.match( await at( 'PA', 8000, 2000 ), /^The insurer may total it/ );
	assert.match( await at( 'CT', 8000, 2000 ), /^Likely a total loss/ );
} );

test( 'valuation checker counts tax only where the state requires it', async () => {
	const at = ( state, party ) => tool( '/total-loss-valuation-checker/', 'tlv', { base: 15000, taxrate: 8.25, state, party } );
	assert.doesNotMatch( await at( 'TX', 'own' ), /in question|35 / );
	assert.doesNotMatch( await at( 'TX', 'other' ), /in question/ );
	assert.match( await at( 'CA', 'own' ), /\$1,238 in question.*35 calendar days/ );
	assert.doesNotMatch( await at( 'CA', 'other' ), /35 calendar days/ );
	assert.match( await at( 'GA', 'own' ), /\$1,238 in question/ );
	assert.doesNotMatch( await at( 'GA', 'other' ), /in question/ );
	assert.doesNotMatch( await at( '', '' ), /in question/ );
} );

test( 'Texas page says whose claims the deadlines cover', async () => {
	const page = await open( '/car-insurance-claim-laws/texas/' );
	const text = await page.locator( 'main, body' ).first().innerText();
	assert.match( text, /do not set a date for a claim against the other driver's insurer/ );
	assert.match( text, /more than \$15,000/ );
	assert.doesNotMatch( text, /\$15,000 or more/ );
	await page.context().close();
} );

// ---- Search tags, rule facts and the evidence packet ----------------------

test( 'missing and retired pages carry no canonical tag', async () => {
	for ( const [ url, status ] of [ [ '/no-such-page-here/', 404 ], [ '/symptom/car-shakes/', 410 ] ] ) {
		const res = await fetch( BASE + url );
		assert.equal( res.status, status );
		assert.doesNotMatch( await res.text(), /rel="canonical"|og:url/ );
	}
	assert.match( await ( await fetch( BASE + '/claim-diary/' ) ).text(), /rel="canonical" href="[^"]+\/claim-diary\/"/ );
} );

test( 'a state page shows where its deadline comes from', async () => {
	const page = await open( '/car-insurance-claim-laws/texas/' );
	const table = ( await page.locator( '.mat-page__content .mat-table' ).first().innerText() ).replace( /\s+/g, ' ' );
	for ( const label of [ 'What starts the clock', 'Which claims it covers', 'Exceptions and notes', 'Source', 'Last checked' ] ) {
		assert.ok( table.includes( label ), label );
	}
	assert.match( table, /542\.055.*official site/ );
	assert.match( table, /own policy/ );
	await page.context().close();
} );

test( 'tools with a rule behind them show its facts', async () => {
	for ( const url of [ '/claim-payment-deadline-by-state/', '/comparative-fault-calculator/', '/michigan-mini-tort-calculator/', '/insurance-late-payment-interest-calculator/' ] ) {
		const page = await open( url );
		const text = await page.locator( '.mat-rule-facts' ).innerText();
		assert.match( text, /Where it applies[\s\S]*Source[\s\S]*Last checked\s+\S/, url );
		assert.deepEqual( page.problems, [] );
		await page.context().close();
	}
} );

test( 'the evidence packet has the record, not the notes to self', async () => {
	const page = await open( '/claim-diary/' );
	const field = ( id, v ) => page.fill( '#mat-diary-' + id, v );
	await page.click( '#mat-diary-packet-open' );
	assert.match( await page.locator( '#mat-diary-status' ).innerText(), /at least one entry/ );
	await field( 'insurer', 'Acme <b>Mutual</b>' );
	await field( 'claimno', '2026-77' );
	await page.selectOption( '#mat-diary-state', 'TX' );
	await field( 'reported', '2026-10-01' );
	await field( 'pol', '2026-10-05' );
	for ( const [ date, type, summary, promise, due ] of [
		[ '2026-10-20', 'received', 'Adjuster called', 'Send the estimate', '2026-10-25' ],
		[ '2026-10-21', 'note', 'Would settle for less', '', '' ],
		[ '2026-11-10', 'offer', 'Offer of $4,100', '', '' ],
	] ) {
		await field( 'e-date', date );
		await page.selectOption( '#mat-diary-e-type', type );
		await field( 'e-summary', summary );
		await field( 'e-promise', promise );
		await field( 'e-due', due );
		await page.click( '#mat-diary-entry button[type=submit]' );
	}
	await page.click( '#mat-diary-packet-open' );
	const packet = page.locator( '#mat-diary-packet' );
	let text = ( await packet.innerText() ).replace( /\s+/g, ' ' );
	assert.match( text, /Prepared for Acme <b>Mutual<\/b>/ );
	assert.match( text, /October 16, 2026 Logged October 20, 2026, 4 days after that date/ );
	assert.match( text, /October 26, 2026 Logged November 10, 2026, 15 days after that date/ );
	assert.match( text, /Send the estimate October 25, 2026 See no\. 2/ );
	assert.match( text, /542\.055/ );
	assert.doesNotMatch( text, /settle for less/ );
	await page.selectOption( '#mat-diary-packet-for', 'regulator' );
	await page.check( '#mat-diary-packet-notes' );
	text = await packet.innerText();
	assert.match( text, /Texas Department of Insurance/ );
	assert.match( text, /settle for less/ );
	// Printing shows the packet and nothing else.
	await page.evaluate( () => { window.print = () => { window.printed = document.title; }; } );
	await page.click( '#mat-diary-packet-print' );
	assert.match( await page.evaluate( () => window.printed ), /^claim-record-2026-77-\d{4}-/ );
	await page.emulateMedia( { media: 'print' } );
	assert.ok( await packet.isVisible() );
	for ( const other of [ '#mat-diary-claim', '#mat-diary-list', 'h1', '#mat-diary-packet-print', '.mat-next-steps' ] ) {
		assert.equal( await page.locator( other ).first().isVisible(), false, other );
	}
	await page.emulateMedia( { media: 'screen' } );
	// A change closes the preview; the other driver's insurer has no Texas dates.
	await page.selectOption( '#mat-diary-party', 'other' );
	assert.equal( await packet.isVisible(), false );
	await page.click( '#mat-diary-packet-open' );
	assert.doesNotMatch( await packet.innerText(), /Claim deadlines in/ );
	assert.ok( ! page.sent.some( ( r ) => /Acme|2026-77/.test( r ) ) );
	assert.deepEqual( page.problems, [] );
	await page.context().close();
} );

test( 'GAP says when no loan-to-value cap was applied', async () => {
	const at = ( v ) => tool( GAP, 'gap', { payoff: 21500, acv: 17000, deductible: 1000, 'has-gap': 'yes', ...v } );
	assert.match( await at( { dedcap: 0 } ), /LTV cap not applied\. Check your GAP contract/ );
	assert.match( await at( {} ), /LTV cap not applied/ );
	assert.doesNotMatch( await at( { ltv: 125 } ), /LTV cap not applied/ );
	assert.doesNotMatch( await at( { 'has-gap': 'no' } ), /LTV cap not applied/ );
} );

test( 'the total loss page treats state thresholds as mostly salvage title rules', async () => {
	const html = await ( await fetch( BASE + '/total-loss-threshold-calculator/' ) ).text();
	assert.doesNotMatch( html, /must declare a vehicle|law actually requires|should be totaled|insurer should total/ );
	assert.match( html, /that line decides when the car needs a salvage title/ );
	assert.match( html.match( /<script type="application\/ld\+json">[\s\S]*?FAQPage[\s\S]*?<\/script>/ )[0], /needs a salvage title rather than when the insurer must total it/ );
} );

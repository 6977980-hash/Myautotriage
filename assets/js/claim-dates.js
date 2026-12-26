/**
 * One place that turns a state's claim-handling rule into a calendar date.
 *
 * The deadline lookup, the claim diary and the lawsuit deadline tool all
 * use it, so the same facts always give the same date. Each rule in
 * assets/js/data/claim-deadlines.json says how many days, what kind, and
 * what starts the clock:
 *
 *   "party": "first" (checked: own-insurer claims only) | "unverified"
 *   "rules": { "decide": { "count": 15, "unit": "business", "trigger": "proof" } }
 *
 * Triggers: notice (claim reported), proof (insurer has everything it asked
 * for), agreed (amount agreed), accepted (insurer said it will pay), or null
 * when the clock starts from something we can't ask for. Anything that
 * isn't certain returns a reason instead of a date.
 */
MAT.dates = ( function () {
	'use strict';

	var DAY = 24 * 60 * 60 * 1000;

	var STARTS = {
		notice: { from: 'the date you reported the claim', ask: 'Enter the date you reported the claim to see the date.' },
		proof: { from: 'the date the insurer got your proof of loss', ask: 'Enter the date the insurer got your proof of loss to see the date.' },
		agreed: { from: 'the date you agreed the amount', ask: 'Enter the date you agreed the settlement amount to see the date.' },
		accepted: { from: 'the date the insurer said it will pay', ask: 'Enter the date the insurer told you it will pay to see the date.' },
	};

	/** "2026-03-05" -> UTC midnight in ms, or null (also for "2026-02-31"). */
	function parse( value ) {
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec( value || '' );
		if ( ! m ) {
			return null;
		}
		var t = Date.UTC( +m[1], +m[2] - 1, +m[3] );
		return key( t ) === value ? t : null;
	}

	function key( t ) {
		return new Date( t ).toISOString().slice( 0, 10 );
	}

	function today() {
		var n = new Date();
		return Date.UTC( n.getFullYear(), n.getMonth(), n.getDate() );
	}

	/** The nth weekday (0 = Sunday) of a month; n = -1 for the last one. */
	function nth( year, month, weekday, n ) {
		var d;
		if ( n > 0 ) {
			d = new Date( Date.UTC( year, month, 1 ) );
			d.setUTCDate( 1 + ( weekday - d.getUTCDay() + 7 ) % 7 + ( n - 1 ) * 7 );
		} else {
			d = new Date( Date.UTC( year, month + 1, 0 ) );
			d.setUTCDate( d.getUTCDate() - ( d.getUTCDay() - weekday + 7 ) % 7 );
		}
		return d.getTime();
	}

	var CALENDARS = {
		/** Federal holidays, on the weekday they are observed. */
		federal: function ( year ) {
			var observed = function ( y, month, day ) {
				var t = Date.UTC( y, month, day );
				var dow = new Date( t ).getUTCDay();
				return dow === 6 ? t - DAY : ( dow === 0 ? t + DAY : t );
			};
			return [
				observed( year, 0, 1 ),
				nth( year, 0, 1, 3 ), // Martin Luther King Jr. Day
				nth( year, 1, 1, 3 ), // Presidents' Day
				nth( year, 4, 1, -1 ), // Memorial Day
				observed( year, 5, 19 ),
				observed( year, 6, 4 ),
				nth( year, 8, 1, 1 ), // Labor Day
				nth( year, 9, 1, 2 ), // Columbus Day
				observed( year, 10, 11 ),
				nth( year, 10, 4, 4 ), // Thanksgiving
				observed( year, 11, 25 ),
				observed( year + 1, 0, 1 ), // can fall on December 31
			];
		},
		/**
		 * Texas legal holidays, Tex. Gov't Code §§ 662.003, 662.021. Columbus
		 * Day isn't one, and weekend holidays aren't moved to a weekday.
		 */
		texas: function ( year ) {
			return [
				Date.UTC( year, 0, 1 ),
				Date.UTC( year, 0, 19 ), // Confederate Heroes Day
				nth( year, 0, 1, 3 ),
				nth( year, 1, 1, 3 ),
				Date.UTC( year, 2, 2 ), // Texas Independence Day
				Date.UTC( year, 3, 21 ), // San Jacinto Day
				nth( year, 4, 1, -1 ),
				Date.UTC( year, 5, 19 ), // Emancipation Day in Texas
				Date.UTC( year, 6, 4 ),
				Date.UTC( year, 7, 27 ), // Lyndon Baines Johnson Day
				nth( year, 8, 1, 1 ),
				Date.UTC( year, 10, 11 ),
				nth( year, 10, 4, 4 ),
				nth( year, 10, 4, 4 ) + DAY, // the Friday after Thanksgiving
				Date.UTC( year, 11, 25 ),
			];
		},
	};

	var cache = {};
	function isHoliday( t, calendar ) {
		var year = new Date( t ).getUTCFullYear();
		var id = calendar + year;
		cache[ id ] = cache[ id ] || CALENDARS[ calendar ]( year );
		return cache[ id ].indexOf( t ) !== -1;
	}

	function addDays( t, n, unit, calendar ) {
		if ( unit !== 'business' ) {
			return t + n * DAY;
		}
		while ( n > 0 ) {
			t += DAY;
			var dow = new Date( t ).getUTCDay();
			if ( dow !== 0 && dow !== 6 && ! isHoliday( t, calendar || 'federal' ) ) {
				n--;
			}
		}
		return t;
	}

	/** Same month and day, N years later. February 29 becomes February 28. */
	function addYears( t, years ) {
		var d = new Date( t );
		var last = new Date( Date.UTC( d.getUTCFullYear() + years, d.getUTCMonth() + 1, 0 ) ).getUTCDate();
		return Date.UTC( d.getUTCFullYear() + years, d.getUTCMonth(), Math.min( d.getUTCDate(), last ) );
	}

	function isWeekend( t ) {
		var dow = new Date( t ).getUTCDay();
		return dow === 0 || dow === 6;
	}

	/**
	 * Why no deadline can be shown, as a sentence, or '' when at least one
	 * applies. party: 'own', 'other', or anything else for "not sure".
	 *
	 * state.other lists the steps checked for a claim against the other
	 * driver's insurer: true (same rule), false (own policy only) or a rule
	 * of its own. A step that isn't listed hasn't been confirmed.
	 */
	function scope( state, party ) {
		if ( party === 'own' ) {
			return '';
		}
		if ( party === 'other' ) {
			var other = state.other || {};
			if ( Object.keys( other ).some( function ( k ) { return other[ k ]; } ) ) {
				return '';
			}
			return state.party === 'first'
				? state.name + '\'s claim deadlines protect people claiming on their own policy. They don\'t set a date for the other driver\'s insurer.'
				: 'We haven\'t confirmed that ' + state.name + '\'s claim deadlines cover claims against the other driver\'s insurer, so we can\'t give you an exact date.';
		}
		return 'These deadlines are written for claims with your own insurer. Tell us whose insurer you are claiming from to see dates.';
	}

	/**
	 * When a step is due. dates: { notice, proof, agreed, accepted } in ms.
	 * Returns { due, from, business, text, note } or { reason, text }.
	 */
	function due( state, step, dates, party ) {
		var rule = ( state.rules || {} )[ step ];
		var text = step === 'outer' ? ( state.rules || {} ).outer_text : state[ step ];
		var blocked = scope( state, party );
		if ( party === 'other' && ! blocked ) {
			var other = state.other[ step ];
			if ( ! other && rule ) {
				return {
					reason: other === false
						? 'This deadline covers claims on your own policy only.'
						: 'We haven\'t confirmed that this deadline covers claims against the other driver\'s insurer.',
					notCovered: true,
					text: text,
				};
			}
			if ( other && other !== true ) {
				rule = other;
				text = other.text;
			}
		}
		if ( ! rule ) {
			return { reason: '', text: text };
		}
		// A changed rule still governs claims reported before the change.
		var older = !! ( rule.before && dates.notice !== null && dates.notice !== undefined && dates.notice < parse( rule.before.date ) );
		if ( older ) {
			text = rule.before.text;
			rule = rule.before;
		}
		if ( blocked ) {
			return { reason: blocked, text: text };
		}
		if ( ! rule.trigger ) {
			return { reason: 'We can\'t calculate an exact date for this step: the clock starts from something only the insurer or your documents can show.', text: text };
		}
		var start = dates[ rule.trigger ];
		if ( start === null || start === undefined ) {
			return { reason: STARTS[ rule.trigger ].ask, missing: true, text: text };
		}
		var end = addDays( start, rule.count, rule.unit, state.holidays );
		var from = STARTS[ rule.trigger ].from;
		var note = older ? 'Uses the rule for claims reported before ' + MAT.longDate( rule.date ) + '.' : '';
		if ( rule.max_from_notice ) {
			note = rule.max_note;
			if ( dates.notice !== null && dates.notice !== undefined ) {
				var cap = addDays( dates.notice, rule.max_from_notice );
				if ( cap < end ) {
					end = cap;
					from = STARTS.notice.from;
				}
			}
		}
		return { due: end, from: from, business: rule.unit === 'business', holidays: state.holidays === 'texas' ? 'Texas legal holidays' : 'federal holidays', text: text, note: note };
	}

	/**
	 * The lawsuit deadline rule for an accident date: a state that changed
	 * its rule keeps the old one for earlier accidents ("before").
	 */
	function lawsuit( sol, accident ) {
		var old = sol.before && accident < parse( sol.before.date );
		return old ? sol.before : sol;
	}

	return { DAY: DAY, parse: parse, today: today, addDays: addDays, addYears: addYears, isWeekend: isWeekend, scope: scope, due: due, lawsuit: lawsuit };
}() );

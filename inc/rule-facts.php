<?php
/**
 * "The rule at a glance" facts: where a rule applies, which claim it covers,
 * since when, what starts it, its main exception, its source and when we
 * last checked it. State pages and tool pages build them from the same data
 * files the calculators use, so a correction to the data updates both.
 *
 * @package MyAutoTriage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mat_facts_date( $ymd ) {
	return date_i18n( 'F j, Y', strtotime( $ymd ) );
}

/**
 * "Alaska, Ohio and Utah"
 */
function mat_facts_list( $names ) {
	$names = array_values( $names );
	if ( count( $names ) < 2 ) {
		return implode( '', $names );
	}
	$last = array_pop( $names );
	/* translators: 1: comma-separated names, 2: last name */
	return sprintf( __( '%1$s and %2$s', 'myautotriage' ), implode( ', ', $names ), $last );
}

/**
 * Names of the states whose record passes a test, in alphabetical order.
 */
function mat_facts_states( $test ) {
	$names = array();
	foreach ( mat_state_laws() as $state ) {
		if ( call_user_func( $test, $state ) ) {
			$names[] = $state['name'];
		}
	}
	return $names;
}

/**
 * Whether a link is the state's own text or somebody else's copy of it.
 */
function mat_facts_source_kind( $url ) {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	$host = preg_replace( '/^www\d*\./', '', strtolower( $host ) );
	if ( preg_match( '/\.(gov|us)$/', $host ) || in_array( $host, array( 'oscn.net', 'pacodeandbulletin.gov' ), true ) ) {
		return __( 'official site', 'myautotriage' );
	}
	if ( 'law.cornell.edu' === $host ) {
		return __( 'copy at Cornell Law School', 'myautotriage' );
	}
	/* translators: %s: website */
	return sprintf( __( 'summary or copy at %s', 'myautotriage' ), $host );
}

/**
 * What starts each deadline in a state, as one phrase per step.
 */
function mat_state_deadline_triggers( $deadlines ) {
	$steps    = array(
		'acknowledge' => __( 'Acknowledging: from the day you report the claim', 'myautotriage' ),
		'decide'      => __( 'Deciding', 'myautotriage' ),
		'pay'         => __( 'Paying', 'myautotriage' ),
	);
	$triggers = array(
		'notice'   => __( 'from the day you report the claim', 'myautotriage' ),
		'proof'    => __( 'from the day the insurer has your proof of loss', 'myautotriage' ),
		'accepted' => __( 'from the day the insurer agrees to pay', 'myautotriage' ),
		'agreed'   => __( 'from the day you agree on the amount', 'myautotriage' ),
	);
	$parts    = array();
	foreach ( $steps as $step => $label ) {
		$trigger = isset( $deadlines['rules'][ $step ]['trigger'] ) ? $deadlines['rules'][ $step ]['trigger'] : '';
		if ( ! $trigger || ! isset( $triggers[ $trigger ] ) ) {
			continue;
		}
		$parts[] = 'acknowledge' === $step && 'notice' === $trigger ? $label : $label . ': ' . $triggers[ $trigger ];
	}
	return $parts ? implode( '. ', $parts ) . '.' : '';
}

/**
 * Extra rows for a state page's deadline table: label => escaped HTML.
 */
function mat_state_deadline_facts( $state ) {
	$d    = $state['deadlines'];
	$rows = array();
	if ( ! $d ) {
		return $rows;
	}
	$trigger = mat_state_deadline_triggers( $d );
	if ( $trigger ) {
		$rows[ __( 'What starts the clock', 'myautotriage' ) ] = esc_html( $trigger );
	}
	$rows[ __( 'Which claims it covers', 'myautotriage' ) ] = esc_html( mat_state_deadline_scope( $state ) );

	$checked = empty( $d['verified_on'] ) ? __( 'October 2026', 'myautotriage' ) : mat_facts_date( $d['verified_on'] );
	$note    = empty( $d['note'] ) ? '' : $d['note'];
	$since   = '';
	foreach ( $d['rules'] as $rule ) {
		if ( ! empty( $rule['before']['date'] ) ) {
			/* translators: %s: date */
			$since = sprintf( __( 'The new times apply to claims reported on or after %s.', 'myautotriage' ), mat_facts_date( $rule['before']['date'] ) );
		}
	}
	if ( ! $since && 0 === strpos( $note, 'Before ' ) ) {
		$since = $note;
		$note  = '';
	}
	if ( $since ) {
		$rows[ __( 'In effect', 'myautotriage' ) ] = esc_html( $since );
	}
	if ( ! empty( $d['rules']['decide']['max_note'] ) ) {
		$note = trim( $d['rules']['decide']['max_note'] . ' ' . $note );
	}
	if ( $note ) {
		$rows[ __( 'Exceptions and notes', 'myautotriage' ) ] = esc_html( $note );
	}
	if ( ! empty( $d['citation'] ) ) {
		$source = esc_html( $d['citation'] );
		if ( ! empty( $d['source_url'] ) ) {
			$source = '<a href="' . esc_url( $d['source_url'] ) . '" rel="noopener" target="_blank">' . $source . '</a> (' . esc_html( mat_facts_source_kind( $d['source_url'] ) ) . ')';
		}
		$rows[ __( 'Source', 'myautotriage' ) ] = $source;
	}
	$rows[ __( 'Last checked', 'myautotriage' ) ] = esc_html( $checked );
	return $rows;
}

/**
 * The facts for one tool page: label => escaped HTML, or an empty array for
 * a tool with no rule behind it.
 */
function mat_tool_facts( $slug ) {
	$where   = __( 'Where it applies', 'myautotriage' );
	$claims  = __( 'Which claims it covers', 'myautotriage' );
	$effect  = __( 'In effect', 'myautotriage' );
	$starts  = __( 'What starts it', 'myautotriage' );
	$except  = __( 'Main exception', 'myautotriage' );
	$source  = __( 'Source', 'myautotriage' );
	$checked = __( 'Last checked', 'myautotriage' );

	$all = esc_html__( 'All 50 states and Washington, D.C.; each has its own rule.', 'myautotriage' );
	$hub = '<a href="' . esc_url( mat_state_hub_url() ) . '">' . esc_html__( 'Each state\'s page names its law and links to it', 'myautotriage' ) . '</a>.';

	$link = function ( $target, $label ) {
		$url = mat_url_for_slug( $target );
		return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>.' : esc_html( $label ) . '.';
	};
	$reviewed = function ( $file ) {
		$data = mat_read_theme_json( 'assets/js/data/' . $file . '.json' );
		return empty( $data['reviewed'] ) ? '' : mat_facts_date( $data['reviewed'] );
	};
	// "Florida (March 25, 2023) and Louisiana (July 2, 2024)"
	$changed = function ( $key ) {
		$out = array();
		foreach ( mat_state_laws() as $state ) {
			if ( ! empty( $state['facts'][ $key ]['before']['date'] ) ) {
				$out[] = $state['name'] . ' (' . mat_facts_date( $state['facts'][ $key ]['before']['date'] ) . ')';
			}
		}
		return mat_facts_list( $out );
	};
	$laws = mat_state_laws();

	switch ( $slug ) {
		case 'claim-payment-deadline-by-state':
			$own    = mat_facts_states( function ( $s ) {
				return $s['deadlines'] && 'first' === $s['deadlines']['party'];
			} );
			$both   = mat_facts_states( function ( $s ) {
				return $s['deadlines'] && mat_state_other_deadlines( $s['deadlines'] );
			} );
			$none   = mat_facts_states( function ( $s ) {
				return $s['deadlines'] && empty( $s['deadlines']['rules'] );
			} );
			return array(
				$where   => $all,
				$claims  => esc_html( sprintf(
					/* translators: 1: list of states, 2: number of states, 3: list of states */
					__( 'Claims with your own insurer. In %1$s the deadlines cover only those. In %2$d states we have confirmed at least one deadline that also binds the other driver\'s insurer: %3$s.', 'myautotriage' ),
					mat_facts_list( $own ),
					count( $both ),
					mat_facts_list( $both )
				) ),
				$starts  => esc_html__( 'Usually the day you report the claim for acknowledging it, and the day the insurer has your proof of loss for deciding it.', 'myautotriage' ),
				$except  => esc_html( sprintf(
					/* translators: 1: number of states, 2: list of states */
					__( '%1$d states set no fixed number of days for any step: %2$s.', 'myautotriage' ),
					count( $none ),
					rtrim( mat_facts_list( $none ), '.' ) // "Washington D.C." ends the sentence itself
				) ),
				$effect  => esc_html__( 'New Hampshire\'s new times apply to claims reported on or after January 1, 2027; the lookup uses the older ones before that.', 'myautotriage' ),
				$source  => $hub,
				$checked => esc_html( sprintf(
					/* translators: %s: date */
					__( 'October 2026, with the rules for the other driver\'s insurer checked by %s', 'myautotriage' ),
					$reviewed( 'claim-deadlines' )
				) ),
			);

		case 'car-accident-lawsuit-deadline-calculator':
			return array(
				$where   => $all,
				$claims  => esc_html__( 'Lawsuits against the other driver for injuries or car damage. A lawsuit against your own insurer follows your policy and different deadlines.', 'myautotriage' ),
				$starts  => esc_html__( 'Usually the day of the accident. An open insurance claim does not pause it.', 'myautotriage' ),
				$except  => esc_html__( 'Claims against a city or state agency often need a written notice within months. A minor, or an injury found later, can have more time.', 'myautotriage' ),
				/* translators: %s: states with dates */
				$effect  => esc_html( sprintf( __( 'Newer periods apply to accidents from these dates: %s. The calculator uses the older period before them.', 'myautotriage' ), $changed( 'lawsuit_deadline' ) ) ),
				$source  => $hub,
				$checked => esc_html( sprintf(
					/* translators: %s: date */
					__( 'October 2026, with later changes reviewed by %s', 'myautotriage' ),
					$reviewed( 'state-claim-facts' )
				) ),
			);

		case 'comparative-fault-calculator':
			return array(
				$where   => $all,
				$claims  => esc_html__( 'Claims and lawsuits against the other driver. Fault does not cut a collision claim with your own insurer.', 'myautotriage' ),
				$starts  => esc_html__( 'A share of the fault being put on you, by the insurer, a settlement or a court.', 'myautotriage' ),
				$except  => esc_html__( 'No-fault states limit when you can sue for injuries, and Michigan caps most car damage claims against the other driver at $3,000.', 'myautotriage' ),
				/* translators: %s: states with dates */
				$effect  => esc_html( sprintf( __( 'Two states moved from pure comparative fault to a 51%% bar: %s. The calculator asks for the date there.', 'myautotriage' ), $changed( 'fault' ) ) ),
				$source  => $hub,
				$checked => esc_html( sprintf(
					/* translators: 1: number of states, 2: date */
					__( '%1$d states against the official text by %2$s; the others against a law firm\'s chart from June 2026', 'myautotriage' ),
					count( mat_facts_states( function ( $s ) {
						return ! empty( $s['facts']['fault']['verified_on'] );
					} ) ),
					$reviewed( 'state-claim-facts' )
				) ),
			);

		case 'total-loss-threshold-calculator':
			$over = mat_facts_states( function ( $s ) {
				return $s['total_loss'] && mat_state_total_loss_is_over( $s );
			} );
			return array(
				$where   => $all,
				$claims  => esc_html__( 'Damage to your car, whichever insurer pays. Many of these laws decide when a car needs a salvage title, not what the insurer must pay.', 'myautotriage' ),
				$starts  => esc_html( sprintf(
					/* translators: %d: number of states */
					__( 'The repair estimate reaching the state\'s line. In %d states it has to go over the line, not just meet it.', 'myautotriage' ),
					count( $over )
				) ),
				$except  => esc_html__( 'An insurer can usually total a car below the line when repairs plus salvage value come close to what the car is worth.', 'myautotriage' ),
				$effect  => esc_html__( 'Oklahoma\'s line rose from 60% to 70% on November 1, 2026.', 'myautotriage' ),
				$source  => $hub,
				$checked => esc_html( $reviewed( 'total-loss-thresholds' ) ),
			);

		case 'total-loss-valuation-checker':
			$tax = mat_facts_states( function ( $s ) {
				return $s['tax_fees'] && 'required' === $s['tax_fees']['tax'];
			} );
			return array(
				$where   => esc_html__( 'Any state. The checks on comparable cars and deductions follow the NAIC model rule, which binds an insurer only where your state adopted it.', 'myautotriage' ),
				$claims  => esc_html__( 'The NAIC rule covers claims with your own insurer. An offer from the at-fault driver\'s insurer can be checked the same way, but fewer rules spell out how it must be worked out.', 'myautotriage' ),
				$starts  => esc_html__( 'The insurer\'s written total loss offer and its valuation report.', 'myautotriage' ),
				$except  => esc_html( sprintf(
					/* translators: %d: number of states */
					__( 'Sales tax: %d states require it in the settlement; elsewhere it depends on your policy, the regulator\'s view or whether you buy another car.', 'myautotriage' ),
					count( $tax )
				) ),
				$source  => $link( 'total-loss-sales-tax-by-state', __( 'Total loss tax and fee rules by state, with citations', 'myautotriage' ) ),
				$checked => esc_html( $reviewed( 'total-loss-tax-fees' ) ),
			);

		case 'diminished-value-calculator':
			$third = mat_facts_states( function ( $s ) {
				return $s['dv'] && 'yes' === $s['dv']['third_party'];
			} );
			$first = mat_facts_states( function ( $s ) {
				return $s['dv'] && 'yes' === $s['dv']['first_party'];
			} );
			return array(
				$where   => $all,
				$claims  => esc_html( sprintf(
					/* translators: 1: number of states, 2: list of states */
					__( 'Claims against the at-fault driver\'s insurer, which courts or law allow in %1$d states on our list. Claims with your own insurer are allowed in %2$s.', 'myautotriage' ),
					count( $third ),
					mat_facts_list( $first )
				) ),
				$starts  => esc_html__( 'Finished repairs after an accident that someone else caused.', 'myautotriage' ),
				$except  => esc_html__( 'Many policies exclude diminished value from your own coverage, and some states have no clear ruling.', 'myautotriage' ),
				$source  => $link( 'diminished-value-by-state', __( 'Diminished value rules by state, with the cases', 'myautotriage' ) ) . ' ' . esc_html__( 'The 17c formula itself comes from no statute.', 'myautotriage' ),
				$checked => esc_html( $reviewed( 'diminished-value-rules' ) ),
			);

		case 'insurance-late-payment-interest-calculator':
			$rows = array();
			foreach ( array( 'TX', 'MI' ) as $code ) {
				if ( isset( $laws[ $code ]['deadlines']['source_url'] ) ) {
					$d      = $laws[ $code ]['deadlines'];
					$rows[] = '<a href="' . esc_url( $d['source_url'] ) . '" rel="noopener" target="_blank">' . esc_html( $laws[ $code ]['name'] . ': ' . $d['citation'] ) . '</a>';
				}
			}
			return array(
				$where   => esc_html__( 'We have confirmed the rate for Texas (18% a year) and Michigan (12% a year). For another state, enter the rate from its statute.', 'myautotriage' ),
				$claims  => esc_html__( 'Claims with your own insurer that it owed and paid late. The Texas rule covers only those.', 'myautotriage' ),
				$starts  => esc_html__( 'The day payment was due under the state\'s deadline. Interest stops the day it is paid.', 'myautotriage' ),
				$except  => esc_html__( 'A claim the insurer did not owe earns no interest, and Michigan pays it on a claim against the other driver\'s insurer only when liability is not reasonably in dispute and a court finds bad faith.', 'myautotriage' ),
				$source  => implode( '; ', $rows ) . '.',
				$checked => esc_html( $reviewed( 'claim-deadlines' ) ),
			);

		case 'michigan-mini-tort-calculator':
			return array(
				$where   => esc_html__( 'Michigan only.', 'myautotriage' ),
				$claims  => esc_html__( 'Damage to your car that your own insurance didn\'t pay, claimed from the at-fault driver.', 'myautotriage' ),
				$effect  => esc_html__( 'The $3,000 cap applies to accidents after July 1, 2020; it was $1,000 before.', 'myautotriage' ),
				$starts  => esc_html__( 'An accident where the other driver was at least 50% at fault.', 'myautotriage' ),
				$except  => esc_html__( 'You can\'t recover if your own car was being driven without the required no-fault insurance.', 'myautotriage' ),
				$source  => '<a href="https://www.legislature.mi.gov/Laws/MCL?objectName=mcl-500-3135" rel="noopener" target="_blank">MCL 500.3135(3)(e), (4)</a> (' . esc_html__( 'official site', 'myautotriage' ) . ').',
				$checked => esc_html( $reviewed( 'state-claim-facts' ) ),
			);

		case 'car-insurance-refund-calculator':
			return array(
				$where   => esc_html__( 'Any state. Texas and Florida limit how much an insurer can keep; elsewhere your policy\'s cancellation clause and the insurer\'s filed rules decide.', 'myautotriage' ),
				$claims  => esc_html__( 'The unused premium on your own car policy, not a claim payment.', 'myautotriage' ),
				$effect  => esc_html__( 'Texas: personal auto policies cancelled on or after September 1, 2026.', 'myautotriage' ),
				$starts  => esc_html__( 'The date the cancellation takes effect.', 'myautotriage' ),
				$except  => esc_html__( 'An insurer may keep a minimum retained premium in Texas if it is part of its filed rates.', 'myautotriage' ),
				$source  => esc_html__( '28 Tex. Admin. Code § 5.7015; Fla. Admin. Code R. 69O-170.010.', 'myautotriage' ),
			);

		case 'gap-insurance-shortfall-calculator':
			return array(
				$where   => esc_html__( 'Any state. Your GAP contract decides, not a state formula.', 'myautotriage' ),
				$claims  => esc_html__( 'Loan or lease balances left after a total loss payment.', 'myautotriage' ),
				$starts  => esc_html__( 'The insurer\'s total loss payment, which GAP counts from.', 'myautotriage' ),
				$except  => esc_html__( 'Past-due payments, late fees, products rolled into the loan and amounts over the contract\'s limit are often left out.', 'myautotriage' ),
				$source  => esc_html__( 'Your GAP waiver or policy: look for the limit, the deductible and the exclusions.', 'myautotriage' ),
			);

		case 'deductible-vs-premium-calculator':
			$surcharge = mat_read_theme_json( 'assets/js/data/claim-surcharge-rules.json' );
			$cites     = array();
			foreach ( isset( $surcharge['states'] ) ? $surcharge['states'] : array() as $code => $rule ) {
				$cites[] = '<a href="' . esc_url( $rule['url'] ) . '" rel="noopener" target="_blank">' . esc_html( ( isset( $laws[ $code ] ) ? $laws[ $code ]['name'] : $code ) . ': ' . $rule['cite'] ) . '</a>';
			}
			return array(
				$where   => esc_html__( 'Any state. California, Massachusetts and North Carolina have a public rule on accident surcharges, which the calculator applies; elsewhere each insurer sets its own increase.', 'myautotriage' ),
				$claims  => esc_html__( 'Collision claims with your own insurer for an accident you caused.', 'myautotriage' ),
				$starts  => esc_html__( 'An at-fault claim, usually from your next renewal.', 'myautotriage' ),
				$except  => esc_html__( 'If the other driver was at fault, claim from their insurer: your deductible does not apply.', 'myautotriage' ),
				$source  => implode( '; ', $cites ) . '.',
				$checked => empty( $surcharge['checked'] ) ? '' : esc_html( mat_facts_date( $surcharge['checked'] ) ),
			);
	}
	return array();
}

/**
 * Print a tool's facts as a table under the calculator.
 */
function mat_tool_facts_block( $slug ) {
	$rows = array_filter( mat_tool_facts( $slug ) );
	if ( ! $rows ) {
		return;
	}
	echo '<section class="mat-page__content mat-rule-facts">';
	echo '<h2>' . esc_html__( 'The rule at a glance', 'myautotriage' ) . '</h2>';
	echo '<div class="mat-table-wrap"><table class="mat-table"><tbody>';
	foreach ( $rows as $label => $html ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $html . '</td></tr>'; // phpcs:ignore -- escaped in mat_tool_facts()
	}
	echo '</tbody></table></div></section>';
}

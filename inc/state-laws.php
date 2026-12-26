<?php
/**
 * State claim-law pages: /car-insurance-claim-laws/ and one child page per
 * state (/car-insurance-claim-laws/california/ ...).
 *
 * The pages are ordinary WordPress pages, so they get the sitemap,
 * canonical and breadcrumbs for free; their content comes from the two
 * state data files the tools already use (claim deadlines and total-loss
 * thresholds), so a correction to the data updates the tool and the page
 * together.
 *
 * @package MyAutoTriage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MAT_STATE_HUB_SLUG', 'car-insurance-claim-laws' );

/**
 * Merged per-state data, keyed by state code and sorted by name.
 */
function mat_state_laws() {
	static $laws = null;
	if ( null !== $laws ) {
		return $laws;
	}
	$laws      = array();
	$deadlines = mat_read_theme_json( 'assets/js/data/claim-deadlines.json' );
	$totals    = mat_read_theme_json( 'assets/js/data/total-loss-thresholds.json' );
	$facts     = mat_read_theme_json( 'assets/js/data/state-claim-facts.json' );
	$dv        = mat_read_theme_json( 'assets/js/data/diminished-value-rules.json' );
	$tax_fees  = mat_read_theme_json( 'assets/js/data/total-loss-tax-fees.json' );
	$pip       = mat_read_theme_json( 'assets/js/data/pip-deadlines.json' );
	if ( empty( $deadlines['all_states'] ) ) {
		return $laws;
	}
	foreach ( $deadlines['all_states'] as $code => $name ) {
		$laws[ $code ] = array(
			'code'       => $code,
			'name'       => $name,
			'slug'       => sanitize_title( $name ),
			'deadlines'  => isset( $deadlines['states'][ $code ] ) ? $deadlines['states'][ $code ] : null,
			'total_loss' => isset( $totals['states'][ $code ] ) ? mat_apply_effective_changes( $totals['states'][ $code ] ) : null,
			'facts'      => isset( $facts['states'][ $code ] ) ? $facts['states'][ $code ] : array(),
			'dv'         => isset( $dv['states'][ $code ] ) ? $dv['states'][ $code ] : null,
			'tax_fees'   => isset( $tax_fees['states'][ $code ] ) ? $tax_fees['states'][ $code ] : null,
			'pip'        => isset( $pip['states'][ $code ] ) ? $pip['states'][ $code ] : null,
		);
	}
	uasort( $laws, function ( $a, $b ) {
		return strcmp( $a['name'], $b['name'] );
	} );
	return $laws;
}

/**
 * A rule that changes on a known date carries the new values in
 * "effective_changes": [ { "from": "2026-11-01", "threshold": 0.7, ... } ].
 * Fold in every change that has taken effect, so the page switches on the
 * day without a code change. total-loss-threshold.js does the same.
 */
function mat_apply_effective_changes( $item ) {
	if ( empty( $item['effective_changes'] ) ) {
		return $item;
	}
	$today = wp_date( 'Y-m-d' );
	foreach ( $item['effective_changes'] as $change ) {
		if ( ! empty( $change['from'] ) && $change['from'] <= $today ) {
			unset( $change['from'] );
			$item = array_merge( $item, $change );
		}
	}
	unset( $item['effective_changes'] );
	return $item;
}

function mat_read_theme_json( $relative ) {
	$file = MAT_DIR . '/' . $relative;
	if ( ! is_readable( $file ) ) {
		return array();
	}
	$data = json_decode( file_get_contents( $file ), true ); // phpcs:ignore -- local theme file
	return is_array( $data ) ? $data : array();
}

/**
 * State pages are built from three data files, so the page was last
 * reviewed when the newest of them was. "switched" is the latest date a
 * dated rule change (effective_changes) took effect, which changes the
 * page without a new review.
 */
function mat_state_laws_meta() {
	$deadlines = mat_read_theme_json( 'assets/js/data/claim-deadlines.json' );
	$totals    = mat_read_theme_json( 'assets/js/data/total-loss-thresholds.json' );
	$facts     = mat_read_theme_json( 'assets/js/data/state-claim-facts.json' );
	$reviewed  = '';
	foreach ( array( $deadlines, $totals, $facts ) as $data ) {
		if ( ! empty( $data['reviewed'] ) && $data['reviewed'] > $reviewed ) {
			$reviewed = $data['reviewed'];
		}
	}
	$today    = wp_date( 'Y-m-d' );
	$switched = '';
	foreach ( array( $deadlines, $totals, $facts ) as $data ) {
		foreach ( isset( $data['states'] ) ? $data['states'] : array() as $item ) {
			foreach ( isset( $item['effective_changes'] ) ? $item['effective_changes'] : array() as $change ) {
				if ( ! empty( $change['from'] ) && $change['from'] <= $today && $change['from'] > $switched ) {
					$switched = $change['from'];
				}
			}
		}
	}
	return array(
		'reviewed' => $reviewed,
		'switched' => $switched,
		'default'  => isset( $deadlines['default'] ) ? $deadlines['default'] : array(),
	);
}

/**
 * The state shown on the current page, or null when this isn't a state page.
 */
function mat_current_state( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type || ! $post->post_parent ) {
		return null;
	}
	$parent = get_post( $post->post_parent );
	if ( ! $parent || MAT_STATE_HUB_SLUG !== $parent->post_name ) {
		return null;
	}
	foreach ( mat_state_laws() as $state ) {
		if ( $state['slug'] === $post->post_name ) {
			return $state;
		}
	}
	return null;
}

function mat_state_url( $state ) {
	return home_url( user_trailingslashit( MAT_STATE_HUB_SLUG . '/' . $state['slug'] ) );
}

function mat_state_hub_url() {
	return home_url( user_trailingslashit( MAT_STATE_HUB_SLUG ) );
}

/**
 * Whether the law says "exceeds" (true) or "or more" (false).
 */
function mat_state_total_loss_is_over( $state ) {
	return isset( $state['total_loss']['comparator'] ) && 'gt' === $state['total_loss']['comparator'];
}

/**
 * The steps whose deadline also covers a claim against the other driver's
 * insurer, as a phrase: "acknowledge your claim within 10 days, and ...".
 * '' when none is confirmed. See "other" in assets/js/claim-dates.js.
 */
function mat_state_other_deadlines( $deadlines ) {
	$labels = array(
		'acknowledge' => __( 'acknowledge your claim', 'myautotriage' ),
		'decide'      => __( 'accept or deny it', 'myautotriage' ),
		'pay'         => __( 'pay', 'myautotriage' ),
	);
	$parts = array();
	foreach ( $labels as $step => $label ) {
		$rule = isset( $deadlines['other'][ $step ] ) ? $deadlines['other'][ $step ] : false;
		if ( $rule ) {
			$parts[] = $label . ' ' . mat_state_within( is_array( $rule ) ? $rule['text'] : $deadlines[ $step ] );
		}
	}
	if ( count( $parts ) > 1 ) {
		$last = array_pop( $parts );
		return implode( ', ', $parts ) . ' and ' . $last;
	}
	return implode( '', $parts );
}

/**
 * Whose claims a state's deadlines cover. "first" and the steps in "other"
 * were checked against the law; the rest have not been, and the page says so.
 */
function mat_state_deadline_scope( $state ) {
	$other = $state['deadlines'] ? mat_state_other_deadlines( $state['deadlines'] ) : '';
	if ( $other ) {
		/* translators: %s: list of steps with their deadlines */
		return sprintf( __( 'The times above are for claims with your own insurer. On a claim against the other driver\'s insurer, that insurer must %s. We have not confirmed a deadline for any step not listed here.', 'myautotriage' ), $other );
	}
	if ( isset( $state['deadlines']['party'] ) && 'first' === $state['deadlines']['party'] ) {
		return __( 'These deadlines protect people claiming on their own policy. They do not set a date for a claim against the other driver\'s insurer.', 'myautotriage' );
	}
	return __( 'These deadlines are written for claims with your own insurer. We have not confirmed whether they also cover a claim against the other driver\'s insurer.', 'myautotriage' );
}

/**
 * Plain-English total-loss rule for a state, e.g. "75% of actual cash value".
 */
function mat_state_total_loss_rule( $state ) {
	$tl = $state['total_loss'];
	if ( ! $tl ) {
		return '';
	}
	if ( 'percentage' === $tl['type'] && ! empty( $tl['threshold'] ) ) {
		$pct = round( $tl['threshold'] * 100 );
		if ( mat_state_total_loss_is_over( $state ) ) {
			/* translators: %d: percentage */
			return sprintf( __( 'Repairs cost more than %d%% of the car\'s actual cash value', 'myautotriage' ), $pct );
		}
		/* translators: %d: percentage */
		return sprintf( __( 'Repairs cost %d%% or more of the car\'s actual cash value', 'myautotriage' ), $pct );
	}
	if ( 'formula' === $tl['type'] && mat_state_total_loss_is_over( $state ) ) {
		return __( 'Repair cost plus salvage value is more than the car\'s actual cash value (total loss formula)', 'myautotriage' );
	}
	if ( 'formula' === $tl['type'] ) {
		return __( 'Repair cost plus salvage value meets or exceeds the car\'s actual cash value (total loss formula)', 'myautotriage' );
	}
	return __( 'The insurer decides when repairs are uneconomical; state law sets no fixed percentage', 'myautotriage' );
}

/**
 * Short label for tables: "75% of value", "Total loss formula", "Insurer decides".
 */
function mat_state_total_loss_label( $state ) {
	$tl = $state['total_loss'];
	if ( ! $tl ) {
		return '';
	}
	if ( 'percentage' === $tl['type'] && ! empty( $tl['threshold'] ) ) {
		/* translators: %d: percentage */
		return sprintf( __( '%d%% of value', 'myautotriage' ), round( $tl['threshold'] * 100 ) );
	}
	return 'formula' === $tl['type'] ? __( 'Total loss formula', 'myautotriage' ) : __( 'Insurer decides (no fixed %)', 'myautotriage' );
}

/**
 * Fault rule for suing the other driver: a short label for tables and a
 * sentence that explains what it means for the reader.
 */
function mat_state_fault_rule( $state, $long = false ) {
	if ( empty( $state['facts']['fault']['rule'] ) ) {
		return '';
	}
	$rules = array(
		'pure_contributory' => array(
			__( 'Pure contributory negligence', 'myautotriage' ),
			__( 'If you are even slightly at fault (as little as 1%), you can be barred from recovering anything from the other driver.', 'myautotriage' ),
		),
		'pure_comparative'  => array(
			__( 'Pure comparative fault', 'myautotriage' ),
			__( 'You can recover from the other driver even if you were mostly at fault, minus your share of the blame: 30% at fault means 70% of your damages.', 'myautotriage' ),
		),
		'bar_50'            => array(
			__( 'Modified comparative fault (50% bar)', 'myautotriage' ),
			__( 'Your recovery is cut by your share of the fault, and you get nothing if you are 50% or more at fault.', 'myautotriage' ),
		),
		'bar_51'            => array(
			__( 'Modified comparative fault (51% bar)', 'myautotriage' ),
			__( 'Your recovery is cut by your share of the fault, and you get nothing if you are more at fault than the other side (51% or more).', 'myautotriage' ),
		),
		'slight_gross'      => array(
			__( 'Slight/gross negligence comparison', 'myautotriage' ),
			__( 'You can recover only if your own negligence was slight compared with the other driver\'s, and your recovery is reduced by it.', 'myautotriage' ),
		),
	);
	if ( $long && ! empty( $state['facts']['fault']['explain'] ) ) {
		return $state['facts']['fault']['explain'];
	}
	$rule = $state['facts']['fault']['rule'];
	if ( ! isset( $rules[ $rule ] ) ) {
		return '';
	}
	return $rules[ $rule ][ $long ? 1 : 0 ];
}

/**
 * "2 years" / "1 year" for the lawsuit-deadline table.
 */
function mat_years( $years ) {
	/* translators: %d: number of years */
	return sprintf( _n( '%d year', '%d years', (int) $years, 'myautotriage' ), (int) $years );
}

/**
 * Whether a state is no-fault, and one plain sentence saying so, built from
 * pip-deadlines.json (which lists every state that requires PIP) and the
 * state's fault rule. States not in that file are at-fault (tort) states.
 *
 * @return array { type: no_fault|add_on|at_fault, label, answer }
 */
function mat_state_fault_system( $state ) {
	$name   = $state['name'];
	$system = empty( $state['pip']['system'] ) ? '' : $state['pip']['system'];
	if ( 0 === stripos( $system, 'No-fault' ) ) {
		$extra = '';
		if ( false !== stripos( $system, 'reject' ) ) {
			$extra = ' ' . __( 'You can reject the no-fault limits in writing, which keeps your full right to sue but removes that protection from lawsuits.', 'myautotriage' );
		} elseif ( false !== stripos( $system, 'choice' ) ) {
			$extra = ' ' . __( 'You choose on your policy between a limited and a full right to sue the at-fault driver for pain and suffering.', 'myautotriage' );
		}
		return array(
			'type'   => 'no_fault',
			'label'  => __( 'No-fault state', 'myautotriage' ),
			/* translators: %s: state name */
			'answer' => sprintf( __( 'Yes. %s is a no-fault state: your own personal injury protection (PIP) pays your medical bills and lost wages after a crash, whoever caused it, and you can sue the at-fault driver for injuries only above the state\'s threshold. Damage to your car is still claimed from the at-fault driver\'s insurer or your own collision coverage.', 'myautotriage' ), $name ) . $extra,
		);
	}
	if ( $system ) {
		return array(
			'type'   => 'add_on',
			'label'  => __( 'At-fault state with required PIP', 'myautotriage' ),
			/* translators: %s: state name */
			'answer' => sprintf( __( 'No. %s is an at-fault state, but it requires personal injury protection (PIP), which pays your own injury costs first whoever caused the crash. You keep the full right to claim against the at-fault driver\'s insurer.', 'myautotriage' ), $name ),
		);
	}
	$answer = sprintf(
		/* translators: %s: state name */
		__( 'No. %s is an at-fault (tort) state: the driver who caused the crash, through their liability insurance, pays for the other people\'s injuries and car damage.', 'myautotriage' ),
		$name
	);
	if ( mat_state_fault_rule( $state ) ) {
		/* translators: %s: fault rule name */
		$answer .= ' ' . sprintf( __( 'Fault is shared under %s.', 'myautotriage' ), lcfirst( mat_state_fault_rule( $state ) ) );
	}
	return array(
		'type'   => 'at_fault',
		'label'  => __( 'At-fault (tort) state', 'myautotriage' ),
		'answer' => $answer,
	);
}

/**
 * Turn a deadline value into a phrase that follows a verb:
 * "15 calendar days" -> "within 15 calendar days",
 * "No fixed deadline (a reasonable time)" -> "with no fixed deadline (a reasonable time)".
 */
function mat_state_within( $text ) {
	if ( preg_match( '/^\d/', $text ) ) {
		return 'within ' . $text;
	}
	if ( 0 === stripos( $text, 'No fixed deadline' ) ) {
		return 'with no fixed deadline' . substr( $text, strlen( 'No fixed deadline' ) );
	}
	if ( 0 === stripos( $text, 'No deadline in state law' ) ) {
		return 'with no deadline set in state law';
	}
	return '(' . $text . ')';
}

function mat_state_seo_title( $state ) {
	/* translators: %s: state name */
	return sprintf( __( '%s Car Insurance Laws: Fault, Claims & Total Loss', 'myautotriage' ), $state['name'] );
}

function mat_state_meta_description( $state ) {
	$d = $state['deadlines'];
	if ( $d ) {
		/* translators: 1: state name, 2: decision deadline, 3: total loss rule */
		$sys = mat_state_fault_system( $state );
		$sys_phrase = array(
			'no_fault' => __( 'a no-fault state', 'myautotriage' ),
			'add_on'   => __( 'an at-fault state with required PIP', 'myautotriage' ),
			'at_fault' => __( 'an at-fault state', 'myautotriage' ),
		);
		/* translators: 1: state name, 2: fault system, 3: decision deadline, 4: total loss rule */
		return mat_truncate_meta( sprintf( __( '%1$s is %2$s. Your own insurer must accept or deny a claim %3$s; total loss rule: %4$s. With legal citations.', 'myautotriage' ), $state['name'], $sys_phrase[ $sys['type'] ], mat_state_within( $d['decide'] ), lcfirst( mat_state_total_loss_label( $state ) ) ) );
	}
	/* translators: %s: state name */
	return sprintf( __( '%s car insurance claim rules: how long insurers have to handle your claim, when a car is a total loss, and free tools to back up your claim.', 'myautotriage' ), $state['name'] );
}

/**
 * Create the hub page and the 51 state pages once. Runs on wp_loaded like
 * mat_ensure_new_pages(), so deploying the theme is enough.
 */
function mat_ensure_state_pages() {
	if ( '1' === get_option( 'mat_state_pages_version' ) ) {
		return;
	}
	update_option( 'mat_state_pages_version', '1' );

	$hub = get_page_by_path( MAT_STATE_HUB_SLUG );
	if ( ! $hub ) {
		$hub_id = wp_insert_post( array(
			'post_title'   => __( 'Car Insurance Claim Laws by State', 'myautotriage' ),
			'post_name'    => MAT_STATE_HUB_SLUG,
			'post_content' => '',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		) );
		if ( ! $hub_id || is_wp_error( $hub_id ) ) {
			return;
		}
	} else {
		$hub_id = $hub->ID;
	}
	update_post_meta( $hub_id, '_wp_page_template', 'page-templates/template-state-hub.php' );

	foreach ( mat_state_laws() as $state ) {
		if ( get_page_by_path( MAT_STATE_HUB_SLUG . '/' . $state['slug'] ) ) {
			continue;
		}
		$post_id = wp_insert_post( array(
			/* translators: %s: state name */
			'post_title'   => sprintf( __( '%s Car Insurance Claim Laws', 'myautotriage' ), $state['name'] ),
			'post_name'    => $state['slug'],
			'post_parent'  => $hub_id,
			'post_content' => '',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'menu_order'   => 0,
		) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_wp_page_template', 'page-templates/template-state-laws.php' );
		}
	}
}
add_action( 'wp_loaded', 'mat_ensure_state_pages' );

/**
 * FAQ entries for a state page, built from its data.
 */
function mat_state_faqs( $state ) {
	$faqs   = array();
	$d      = $state['deadlines'];
	$sys    = mat_state_fault_system( $state );
	$faqs[] = array(
		/* translators: %s: state name */
		'question' => sprintf( __( 'Is %s a no-fault state?', 'myautotriage' ), $state['name'] ),
		'answer'   => $sys['answer'],
	);
	if ( $d ) {
		$faqs[] = array(
			/* translators: %s: state name */
			'question' => sprintf( __( 'How long does an insurance company have to pay a claim in %s?', 'myautotriage' ), $state['name'] ),
			/* translators: 1: state name, 2: decide, 3: pay */
			'answer'   => sprintf( __( 'On a claim with your own insurer in %1$s, it must accept or deny the claim %2$s, and pay %3$s. The clock generally starts once the insurer has the proof of loss it asked for, so keep a dated record of what you sent.', 'myautotriage' ), $state['name'], mat_state_within( $d['decide'] ), mat_state_within( $d['pay'] ) ) . ' ' . mat_state_deadline_scope( $state ),
		);
	}
	if ( $state['total_loss'] ) {
		$faqs[] = array(
			/* translators: %s: state name */
			'question' => sprintf( __( 'When is a car considered totaled in %s?', 'myautotriage' ), $state['name'] ),
			/* translators: 1: state name, 2: rule */
			'answer'   => sprintf( __( 'In %1$s: %2$s.', 'myautotriage' ), $state['name'], lcfirst( mat_state_total_loss_rule( $state ) ) )
				. ( empty( $state['total_loss']['note'] ) ? '' : ' ' . $state['total_loss']['note'] )
				. ' ' . __( 'The insurer can also total a car when repairs don\'t make economic sense.', 'myautotriage' )
				. ' ' . __( 'You can challenge the actual cash value the insurer uses.', 'myautotriage' ),
		);
	}
	if ( ! empty( $state['dv'] ) ) {
		$faqs[] = array(
			/* translators: %s: state name */
			'question' => sprintf( __( 'Can I claim diminished value in %s?', 'myautotriage' ), $state['name'] ),
			/* translators: 1: third-party status, 2: third-party note, 3: first-party status, 4: first-party note */
			'answer'   => sprintf( __( 'From the at-fault driver\'s insurer: %1$s. %2$s From your own insurer: %3$s. %4$s', 'myautotriage' ), lcfirst( mat_dv_status_label( $state['dv']['third_party'], 'third_party' ) ), $state['dv']['third_party_note'], lcfirst( mat_dv_status_label( $state['dv']['first_party'], 'first_party' ) ), $state['dv']['first_party_note'] ),
		);
	}
	$facts = $state['facts'];
	if ( ! empty( $facts['lawsuit_deadline']['injury_years'] ) ) {
		$sol    = $facts['lawsuit_deadline'];
		$answer = sprintf(
			/* translators: 1: state name, 2: years */
			__( 'In %1$s you generally have %2$s from the accident to file an injury lawsuit', 'myautotriage' ),
			$state['name'],
			mat_years( $sol['injury_years'] )
		);
		if ( ! empty( $sol['property_years'] ) ) {
			/* translators: %s: years */
			$answer .= sprintf( __( ' and %s to sue for damage to your car', 'myautotriage' ), mat_years( $sol['property_years'] ) );
		}
		$answer .= '. ' . __( 'An insurance claim does not pause this deadline, so if talks drag on, check the date and speak to a lawyer well before it passes.', 'myautotriage' );
		$faqs[]  = array(
			/* translators: %s: state name */
			'question' => sprintf( __( 'How long do I have to sue after a car accident in %s?', 'myautotriage' ), $state['name'] ),
			'answer'   => $answer,
		);
	}
	if ( mat_state_fault_rule( $state ) ) {
		$faqs[] = array(
			/* translators: %s: state name */
			'question' => sprintf( __( 'Can I recover if I was partly at fault in %s?', 'myautotriage' ), $state['name'] ),
			/* translators: 1: state name, 2: rule name, 3: explanation */
			'answer'   => sprintf( __( '%1$s follows %2$s. %3$s', 'myautotriage' ), $state['name'], lcfirst( mat_state_fault_rule( $state ) ), mat_state_fault_rule( $state, true ) )
				. ( empty( $facts['fault']['note'] ) ? '' : ' ' . $facts['fault']['note'] ),
		);
	}
	$faqs[] = array(
		/* translators: %s: state name */
		'question' => sprintf( __( 'What can I do if my insurer misses a deadline in %s?', 'myautotriage' ), $state['name'] ),
		/* translators: %s: state regulator */
		'answer'   => sprintf( __( 'Send a written follow-up citing the rule and asking for a decision by a specific date. If that fails, file a free complaint with the %s; a pattern of missed deadlines can also support a bad-faith claim.', 'myautotriage' ), mat_state_regulator_name( $state ) ),
	);
	return $faqs;
}

/**
 * The state's insurance regulator, e.g. "New York Department of Financial
 * Services", and the page where consumers file a complaint.
 */
function mat_state_regulator_name( $state ) {
	if ( ! empty( $state['facts']['regulator']['name'] ) ) {
		return $state['facts']['regulator']['name'];
	}
	/* translators: %s: state name */
	return sprintf( __( '%s department of insurance', 'myautotriage' ), $state['name'] );
}

function mat_state_complaint_url( $state ) {
	return empty( $state['facts']['regulator']['complaint_url'] ) ? '' : $state['facts']['regulator']['complaint_url'];
}

/**
 * Sources list for a state page.
 */
function mat_state_sources( $state ) {
	$sources = array();
	foreach ( array( 'deadlines', 'total_loss' ) as $key ) {
		$item = $state[ $key ];
		if ( $item && ! empty( $item['citation'] ) ) {
			$sources[] = array(
				'label' => $item['citation'],
				'url'   => isset( $item['source_url'] ) ? $item['source_url'] : '',
			);
		}
	}
	$facts = $state['facts'];
	foreach ( array( 'fault', 'lawsuit_deadline', 'small_claims' ) as $key ) {
		if ( ! empty( $facts[ $key ]['citation'] ) ) {
			$sources[] = array(
				'label' => $facts[ $key ]['citation'] . ( empty( $facts[ $key ]['verified_on'] ) ? '' : sprintf(
					/* translators: %s: date */
					__( ' (official text checked %s)', 'myautotriage' ),
					date_i18n( 'F j, Y', strtotime( $facts[ $key ]['verified_on'] ) )
				) ),
				'url'   => isset( $facts[ $key ]['source_url'] ) ? $facts[ $key ]['source_url'] : '',
			);
		}
	}
	$all = mat_read_theme_json( 'assets/js/data/state-claim-facts.json' );
	foreach ( array( 'fault', 'lawsuit_deadline' ) as $key ) {
		if ( ! empty( $facts[ $key ] ) && ! empty( $all['sources'][ $key ] ) ) {
			$sources[] = $all['sources'][ $key ];
		}
	}
	if ( mat_state_complaint_url( $state ) ) {
		$sources[] = array(
			/* translators: %s: state regulator */
			'label' => sprintf( __( '%s: file a complaint', 'myautotriage' ), mat_state_regulator_name( $state ) ),
			'url'   => mat_state_complaint_url( $state ),
		);
	}
	$sources[] = array(
		'label' => __( 'NAIC: How to file a complaint with your state insurance department', 'myautotriage' ),
		'url'   => 'https://content.naic.org/consumer/how-to-file-complaint',
	);
	return $sources;
}

function mat_render_sources( $sources ) {
	if ( empty( $sources ) ) {
		return;
	}
	?>
	<section class="mat-sources" aria-labelledby="mat-sources-title">
		<h2 id="mat-sources-title"><?php esc_html_e( 'Sources', 'myautotriage' ); ?></h2>
		<ul>
			<?php foreach ( $sources as $source ) : ?>
				<li>
					<?php if ( ! empty( $source['url'] ) ) : ?>
						<a href="<?php echo esc_url( $source['url'] ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $source['label'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $source['label'] ); ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * Up to three bordering states for each state (by state code), used for
 * the "Nearby states" links on state pages. Alaska and Hawaii, which border
 * no state, point to the closest West Coast states.
 */
function mat_state_neighbors() {
	return array(
		'AL' => array( 'GA', 'FL', 'MS' ), 'AK' => array( 'WA', 'OR', 'HI' ), 'AZ' => array( 'CA', 'NV', 'NM' ),
		'AR' => array( 'TX', 'LA', 'MO' ), 'CA' => array( 'OR', 'NV', 'AZ' ), 'CO' => array( 'UT', 'NM', 'KS' ),
		'CT' => array( 'NY', 'MA', 'RI' ), 'DE' => array( 'MD', 'PA', 'NJ' ), 'DC' => array( 'MD', 'VA', 'DE' ),
		'FL' => array( 'GA', 'AL', 'SC' ), 'GA' => array( 'FL', 'SC', 'AL' ), 'HI' => array( 'CA', 'OR', 'AK' ),
		'ID' => array( 'WA', 'OR', 'MT' ), 'IL' => array( 'IN', 'WI', 'MO' ), 'IN' => array( 'IL', 'OH', 'MI' ),
		'IA' => array( 'IL', 'MN', 'NE' ), 'KS' => array( 'MO', 'NE', 'OK' ), 'KY' => array( 'OH', 'TN', 'IN' ),
		'LA' => array( 'TX', 'MS', 'AR' ), 'ME' => array( 'NH', 'MA', 'VT' ), 'MD' => array( 'VA', 'PA', 'DE' ),
		'MA' => array( 'NY', 'CT', 'NH' ), 'MI' => array( 'OH', 'IN', 'WI' ), 'MN' => array( 'WI', 'IA', 'ND' ),
		'MS' => array( 'LA', 'AL', 'TN' ), 'MO' => array( 'IL', 'KS', 'AR' ), 'MT' => array( 'ID', 'WY', 'ND' ),
		'NE' => array( 'IA', 'KS', 'CO' ), 'NV' => array( 'CA', 'AZ', 'UT' ), 'NH' => array( 'MA', 'VT', 'ME' ),
		'NJ' => array( 'NY', 'PA', 'DE' ), 'NM' => array( 'TX', 'AZ', 'CO' ), 'NY' => array( 'NJ', 'PA', 'CT' ),
		'NC' => array( 'SC', 'VA', 'GA' ), 'ND' => array( 'MN', 'SD', 'MT' ), 'OH' => array( 'PA', 'MI', 'IN' ),
		'OK' => array( 'TX', 'KS', 'AR' ), 'OR' => array( 'WA', 'CA', 'ID' ), 'PA' => array( 'NY', 'NJ', 'OH' ),
		'RI' => array( 'MA', 'CT', 'NY' ), 'SC' => array( 'NC', 'GA', 'TN' ), 'SD' => array( 'ND', 'NE', 'MN' ),
		'TN' => array( 'KY', 'GA', 'NC' ), 'TX' => array( 'OK', 'LA', 'NM' ), 'UT' => array( 'CO', 'NV', 'AZ' ),
		'VT' => array( 'NH', 'NY', 'MA' ), 'VA' => array( 'MD', 'NC', 'DC' ), 'WA' => array( 'OR', 'ID', 'CA' ),
		'WV' => array( 'VA', 'PA', 'OH' ), 'WI' => array( 'MN', 'IL', 'MI' ), 'WY' => array( 'MT', 'CO', 'UT' ),
	);
}

/**
 * Compact list of links to every state page (or just $codes), e.g. on
 * articles and tool pages that apply to every state.
 */
function mat_state_link_list( $codes = null ) {
	if ( ! get_page_by_path( MAT_STATE_HUB_SLUG ) ) {
		return;
	}
	$laws = mat_state_laws();
	echo '<ul class="mat-state-list">';
	foreach ( $laws as $code => $state ) {
		if ( null !== $codes && ! in_array( $code, $codes, true ) ) {
			continue;
		}
		echo '<li><a href="' . esc_url( mat_state_url( $state ) ) . '">' . esc_html( $state['name'] ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * "Rules in your state" block: the hub link plus every state, for pages
 * whose answer depends on the state.
 */
function mat_state_rules_block( $heading = '' ) {
	if ( ! get_page_by_path( MAT_STATE_HUB_SLUG ) ) {
		return;
	}
	?>
	<section class="mat-page__content mat-state-rules" aria-labelledby="mat-state-rules-title">
		<h2 id="mat-state-rules-title"><?php echo esc_html( $heading ?: __( 'The rules in your state', 'myautotriage' ) ); ?></h2>
		<p>
			<?php esc_html_e( 'Claim deadlines and total loss rules for every state, with the law behind each one:', 'myautotriage' ); ?>
			<a href="<?php echo esc_url( mat_state_hub_url() ); ?>"><?php esc_html_e( 'compare all states', 'myautotriage' ); ?></a>.
		</p>
		<?php mat_state_link_list(); ?>
	</section>
	<?php
}

/**
 * Short labels for the diminished value status of a state (see
 * assets/js/data/diminished-value-rules.json).
 */
function mat_dv_status_label( $status, $party ) {
	$labels = array(
		'first_party' => array(
			'yes'       => __( 'Yes, unless your policy clearly excludes it', 'myautotriage' ),
			'no'        => __( 'No, under standard "repair or replace" wording', 'myautotriage' ),
			'unsettled' => __( 'Not settled; depends on your policy', 'myautotriage' ),
		),
		'third_party' => array(
			'yes'       => __( 'Yes, if you can prove it', 'myautotriage' ),
			'no'        => __( 'Limited: repair cost is the usual measure', 'myautotriage' ),
			'unsettled' => __( 'No court ruling found; often argued under the general rule', 'myautotriage' ),
		),
	);
	return isset( $labels[ $party ][ $status ] ) ? $labels[ $party ][ $status ] : '';
}

/**
 * Short labels for what a total loss settlement must add to the car's
 * value (see assets/js/data/total-loss-tax-fees.json).
 */
function mat_tax_fees_label( $key, $value ) {
	$labels = array(
		'tax'         => array(
			'required'       => __( 'Required in the settlement', 'myautotriage' ),
			'after_purchase' => __( 'Repaid if you buy a replacement within 30 days', 'myautotriage' ),
			'dept_view'      => __( 'Expected by the regulator, no written rule', 'myautotriage' ),
			'policy'         => __( 'No rule; depends on your policy', 'myautotriage' ),
			'none'           => __( 'No state sales tax', 'myautotriage' ),
		),
		'fees'        => array(
			'yes'        => __( 'Included', 'myautotriage' ),
			'no'         => __( 'Not required', 'myautotriage' ),
			'not_stated' => __( 'Not addressed', 'myautotriage' ),
		),
		'third_party' => array(
			'yes'     => __( 'Same rule applies', 'myautotriage' ),
			'no_rule' => __( 'No specific rule', 'myautotriage' ),
		),
	);
	return isset( $labels[ $key ][ $value ] ) ? $labels[ $key ][ $value ] : '';
}

<?php
/**
 * Extra on-page content for each tool: a worked example with real numbers,
 * additional FAQs, and "what to do next" links into the matching letter
 * generator or guide.
 *
 * Kept in the theme (not post content) so every tool page gets it without
 * editing pages in wp-admin, and so the visible FAQ and the FAQPage schema
 * stay in sync through mat_faq_block().
 *
 * @package MyAutoTriage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Per-tool extras, keyed by page slug. Every key is optional.
 *
 * - short:   a 40-60 word answer shown above the tool
 * - example: array( 'title' => string, 'html' => trusted HTML )
 * - faqs:    array of array( 'question' => string, 'answer' => string )
 * - next:    array of array( 'slug' => page/post slug, 'label' => string )
 */
function mat_get_tool_extras() {
	return array(

		'diminished-value-calculator' => array(
			'short' => __( 'Diminished value is the drop in a car\'s resale value after an accident, even after a good repair. 17c is one formula some insurers use: 10% of the car\'s pre-accident value, cut by a damage factor and a mileage factor. It is not required by law, and your actual loss may be higher or lower. It is usually claimed from the at-fault driver\'s insurer; only a few states allow it against your own.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'A sedan worth $24,000 before the crash, with 32,000 miles and moderate damage to structure and panels:', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( '10% cap: $24,000 × 10% = $2,400', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Damage factor (moderate): $2,400 × 0.50 = $1,200', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Mileage factor (20,000–39,999 miles): $1,200 × 0.80 = $960', 'myautotriage' ) . '</li>'
					. '</ul>'
					. '<p>' . __( 'The 17c estimate is $960. The same car with 12,000 miles and major damage would come out at $2,400 × 0.75 × 1.00 = $1,800. If the car already had accident history before this crash, expect the insurer to argue for less. There is no standard deduction for that, so ask them to show how they got their number.', 'myautotriage' ) . '</p>'
					. '<p>' . __( '17c is an estimate, not a minimum or a limit: your actual loss may be higher or lower. Comparable sales, with and without accident history, or an independent appraisal are stronger evidence.', 'myautotriage' ) . '</p>',
			),
			'faqs' => array(
				array(
					'question' => __( 'Can I claim diminished value if the accident was my fault?', 'myautotriage' ),
					'answer'   => __( "Usually not. Diminished value is normally claimed from the at-fault driver's insurer. Georgia is the best-known exception, where policyholders can recover diminished value from their own insurer. Check your state's rules and your policy wording.", 'myautotriage' ),
				),
				array(
					'question' => __( 'How long do I have to file a diminished value claim?', 'myautotriage' ),
					'answer'   => __( "You are generally limited by your state's statute of limitations for property damage, which differs by state. Insurers also expect the claim reasonably soon after repairs are finished, so file once you have the final repair invoice.", 'myautotriage' ),
				),
				array(
					'question' => __( 'What evidence makes a diminished value claim stronger?', 'myautotriage' ),
					'answer'   => __( 'The final repair invoice showing the extent of the damage, photos, the vehicle history report showing the accident, and either comparable listings or an independent appraisal showing how accident history lowers resale value for your model.', 'myautotriage' ),
				),
			),
			'next' => array(
				array( 'slug' => 'diminished-value-demand-letter-generator', 'label' => __( 'Turn your number into a diminished value demand letter', 'myautotriage' ) ),
				array( 'slug' => 'diminished-value-by-state', 'label' => __( 'Can you claim it from your own insurer? Diminished value rules by state', 'myautotriage' ) ),
				array( 'slug' => 'how-to-file-diminished-value-claim', 'label' => __( 'Read: how to file a diminished value claim, step by step', 'myautotriage' ) ),
				array( 'slug' => 'loss-of-use-calculator', 'label' => __( 'Were you without your car? Add loss of use to the claim', 'myautotriage' ) ),
			),
		),

		'total-loss-threshold-calculator' => array(
			'short' => __( 'Is your car totaled? It is when repairs cost more than the law or the insurer allows. 25 states set a percentage of the car\'s actual cash value, from 65% to 100%, often as a salvage title rule; 5 use the Total Loss Formula (repair cost plus salvage value at or above the car\'s value); in the other 21 the insurer decides, usually with that formula.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'Your car\'s actual cash value is $12,000 and the repair estimate is $9,000. That is 75% of its value.', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( 'New York (more than 75%): $9,000 is exactly 75%, so the salvage title rule is not met. At $9,001 it would be.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Texas (more than 100%): $9,000 is well below the car\'s value, so the salvage title rule is not met.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Pennsylvania (Total Loss Formula): add the estimated salvage value. If salvage is $3,500, then $9,000 + $3,500 = $12,500, which exceeds $12,000, so the formula points to a total loss.', 'myautotriage' ) . '</li>'
					. '</ul>'
					. '<p>' . __( 'Insurers can usually choose to total a car below the threshold if repairing it is not economical. A state percentage mostly decides when the car needs a salvage title, which matters most when you think a car is being repaired that should have been totaled, or the other way round.', 'myautotriage' ) . '</p>',
			),
			'faqs' => array(
				array(
					'question' => __( 'How do I know if my car is totaled?', 'myautotriage' ),
					'answer'   => __( 'Compare the repair estimate with the car\'s actual cash value (what it was worth just before the crash). In a percentage state, compare the repair cost with that share of the value, for example 75%; some laws need it to be exceeded, not just reached, and many decide only when the car needs a salvage title. The insurer can also total a car below that line. In a Total Loss Formula state, add the salvage value to the repair cost and compare the total with the value. Enter the three numbers above to see the result for your state.', 'myautotriage' ),
				),
				array(
					'question' => __( 'How much will insurance pay for my totaled car?', 'myautotriage' ),
					'answer'   => __( 'The payout is the car\'s actual cash value, minus your deductible, plus sales tax and fees in states that require them, minus the salvage value if you keep the car. This calculator compares your numbers with your state\'s rule and with the test most insurers use; to check the value the insurer used, run its valuation report through the total loss valuation checker.', 'myautotriage' ),
				),
				array(
					'question' => __( 'Can I keep my car if it is declared a total loss?', 'myautotriage' ),
					'answer'   => __( 'Often yes. The insurer deducts the salvage value from your payout and you keep the car, but it will usually get a salvage title, which affects registration, insurance and resale. Rules differ by state.', 'myautotriage' ),
				),
				array(
					'question' => __( "What if I think the insurer's actual cash value is too low?", 'myautotriage' ),
					'answer'   => __( 'Ask for the valuation report and the comparable vehicles used, check them against real local listings for the same trim and mileage, and respond in writing with your own comparables. Many policies also include an appraisal clause for value disputes.', 'myautotriage' ),
				),
			),
			'next' => array(
				array( 'slug' => 'total-loss-valuation-checker', 'label' => __( 'Totaled? Check the valuation report behind the offer', 'myautotriage' ) ),
				array( 'slug' => 'totaled-car-payout-too-low-negotiate', 'label' => __( 'Read: how to negotiate a total loss payout that seems too low', 'myautotriage' ) ),
				array( 'slug' => 'insurance-underpayment-demand-letter-generator', 'label' => __( 'Dispute a low offer with an underpayment demand letter', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'total-loss' ), 'label' => __( 'Counter a low total loss valuation with comparable cars', 'myautotriage' ) ),
				array( 'slug' => 'insurance-appraisal-clause', 'label' => __( 'Still can\'t agree on the value? How to invoke your policy\'s appraisal clause', 'myautotriage' ) ),
				array( 'slug' => 'gap-insurance-shortfall-calculator', 'label' => __( 'Still owe on a loan? Check your GAP shortfall', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-refund-calculator', 'label' => __( 'Cancelling the policy on a totaled car? Car insurance refund calculator', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'See your state\'s total loss rule and claim deadlines, with citations', 'myautotriage' ) ),
			),
		),

		'gap-insurance-shortfall-calculator' => array(
			'short' => __( 'GAP coverage pays what you still owe on a loan or lease above your car\'s actual cash value after a total loss. It usually does not pay your deductible, past-due payments, add-ons rolled into the loan, or loan amounts above its limit, often 125% to 150% of the car\'s value. Enter your numbers to see who pays what.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'Your loan payoff is $21,500. The insurer values the car at $17,000 and you have a $1,000 deductible, so the insurance check is $16,000.', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( 'Total gap: $21,500 − $16,000 = $5,500', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'If your GAP policy covers the deductible, it pays the full $5,500 and you owe nothing.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'If it excludes the deductible, GAP pays $4,500 and you still owe the lender $1,000.', 'myautotriage' ) . '</li>'
					. '</ul>'
					. '<p>' . __( 'Past-due payments, late fees and products rolled into the loan, like an extended warranty, are common exclusions. If a warranty was financed into the loan, ask the seller for a prorated refund of the unused part.', 'myautotriage' ) . '</p>',
			),
			'faqs' => array(
				array(
					'question' => __( 'Do I keep paying my car loan while the GAP claim is processed?', 'myautotriage' ),
					'answer'   => __( 'Yes, in most cases. Missed payments during the claim can be excluded from GAP coverage and can hurt your credit, so keep paying until the lender confirms the loan is closed.', 'myautotriage' ),
				),
				array(
					'question' => __( 'What documents does a GAP claim need?', 'myautotriage' ),
					'answer'   => __( "Usually the insurer's total loss settlement letter, the loan payoff statement, your payment history, the original purchase or finance contract, and the GAP agreement itself.", 'myautotriage' ),
				),
			),
			'next' => array(
				array( 'slug' => 'gap-insurance-total-loss-still-owe-money', 'label' => __( 'Read: GAP insurance and total loss, will you still owe money?', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-refund-calculator', 'label' => __( 'Car totaled? Work out the premium refund when you cancel the policy', 'myautotriage' ) ),
				array( 'slug' => 'total-loss-valuation-checker', 'label' => __( 'Check the total loss valuation for money taken off', 'myautotriage' ) ),
				array( 'slug' => 'total-loss-threshold-calculator', 'label' => __( 'Check your car against your state\'s total loss rule', 'myautotriage' ) ),
				array( 'slug' => 'totaled-car-payout-too-low-negotiate', 'label' => __( 'Read: how to push back on a low total loss payout', 'myautotriage' ) ),
				array( 'slug' => 'insurance-underpayment-demand-letter-generator', 'label' => __( 'Dispute a low actual cash value with an underpayment demand letter', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'total-loss' ), 'label' => __( 'A higher car value shrinks the gap: send a total loss counter-offer', 'myautotriage' ) ),
			),
		),

		'deductible-vs-premium-calculator' => array(
			'short' => __( 'Filing a small claim pays off only if the repair cost minus your deductible is more than the extra premium you would pay while the claim surcharge lasts, usually three to five years after an at-fault claim. For damage close to your deductible, paying the shop yourself is often cheaper. Enter the repair cost and your premium to see the break-even.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'You caused a minor accident. The repair estimate is $1,400 and your deductible is $500. Your insurer is likely to add about $350 a year to your premium for 3 years after an at-fault claim.', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( 'Filing a claim: $500 deductible + ($350 × 3 years) = $1,550', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Paying it yourself: $1,400', 'myautotriage' ) . '</li>'
					. '</ul>'
					. '<p>' . __( 'Paying yourself saves about $150 here. With a $3,000 repair the answer flips: the claim costs $1,550 against $3,000 out of pocket. Ask your insurer or agent what surcharge an at-fault claim triggers on your policy, because it varies a lot by insurer and state.', 'myautotriage' ) . '</p>',
			),
			'faqs' => array(
				array(
					'question' => __( 'Is it worth filing a claim for a cracked windshield?', 'myautotriage' ),
					'answer'   => __( 'Glass is often handled differently. Many policies have a separate or zero glass deductible, and many insurers do not surcharge glass-only claims. Check your policy before paying out of pocket.', 'myautotriage' ),
				),
				array(
					'question' => __( 'Should I tell my insurer about an accident even if I pay for it myself?', 'myautotriage' ),
					'answer'   => __( 'Most policies require prompt notice of any accident. Reporting is not the same as filing a claim, and failing to report can cause problems if the other driver files against you later.', 'myautotriage' ),
				),
			),
			'next' => array(
				array( 'slug' => 'should-i-file-a-claim-minor-accident', 'label' => __( 'Read: should you file a claim for a minor accident?', 'myautotriage' ) ),
				array( 'slug' => 'what-to-do-after-a-car-accident-checklist', 'label' => __( 'Read: what to do after a car accident, step by step', 'myautotriage' ) ),
				array( 'slug' => 'no-injury-demand-letter-generator', 'label' => __( 'Other driver at fault? Send a no-injury demand letter', 'myautotriage' ) ),
			),
		),

		'car-insurance-refund-calculator' => array(
			'short' => __( 'When you cancel early, most insurers refund the unused premium pro rata: the share of the term you didn\'t use. Some keep a short-rate penalty, often about 10% of the unused premium. Texas has required pro-rata refunds on personal auto policies since September 1, 2026, and Florida caps the penalty at 10% unless the insurer justifies more.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'You paid $1,200 for a 12-month policy that started on January 1, 2026, and you cancel on May 1, 2026.', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( 'Days in the term: 365. Days used: 120. Days left: 245.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Unused premium: $1,200 × 245 ÷ 365 = $805.48', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Pro-rata refund: $805.48', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Short-rate refund with a 10% penalty: $805.48 × 0.90 = $724.93', 'myautotriage' ) . '</li>'
					. '</ul>'
					. '<p>' . __( 'If the insurer also charges a $50 cancellation fee, subtract it from either figure.', 'myautotriage' ) . '</p>',
			),
			'next' => array(
				array( 'slug' => 'deductible-vs-premium-calculator', 'label' => __( 'Thinking about a claim instead? Compare deductible vs. premium increase', 'myautotriage' ) ),
				array( 'slug' => 'should-i-file-a-claim-minor-accident', 'label' => __( 'Read: should you file a claim for a minor accident?', 'myautotriage' ) ),
				array( 'slug' => 'gap-insurance-shortfall-calculator', 'label' => __( 'Car totaled? Check what you still owe on the loan', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'Car insurance claim laws in your state', 'myautotriage' ) ),
			),
		),

		'claim-payment-deadline-by-state' => array(
			'short' => __( 'Most states give insurers a set number of days to acknowledge a claim (often 10 to 15) and to accept or deny it once they have proof of loss (often 15 to 30), then a deadline to pay. About 15 states set no number and require only reasonable promptness. Pick your state for its exact days and the rule they come from.', 'myautotriage' ),
			'faqs' => array(
				array(
					'question' => __( 'When does the clock start?', 'myautotriage' ),
					'answer'   => __( 'It depends on the stage. Acknowledgment deadlines usually run from when the insurer receives notice of your claim. Decision deadlines often run from when they receive a complete proof of loss or all requested information, which is why insurers sometimes ask for more documents.', 'myautotriage' ),
				),
				array(
					'question' => __( 'Are these deadlines in calendar days or business days?', 'myautotriage' ),
					'answer'   => __( 'It varies by state, and the table says which. Texas, for example, gives your own insurer 15 calendar days to acknowledge a claim but 15 business days to decide it, while California uses calendar days.', 'myautotriage' ),
				),
			),
			'next' => array(
				array( 'slug' => 'pip-claim-deadlines-by-state', 'label' => __( 'Injury claim in a no-fault state? PIP deadlines by state', 'myautotriage' ) ),
				array( 'slug' => 'how-long-insurance-company-must-pay-claim', 'label' => __( 'Read: how long does an insurance company have to pay your claim?', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'label' => __( 'Insurer missed a deadline? Send a demand letter', 'myautotriage' ) ),
				array( 'slug' => 'appeal-letter-generator', 'label' => __( 'Claim denied? Write an appeal letter', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-denied-what-to-do', 'label' => __( 'Read: car insurance claim denied? Here is what to do', 'myautotriage' ) ),
				array( 'slug' => 'car-accident-lawsuit-deadline-calculator', 'label' => __( 'Work out the last day to sue after your accident', 'myautotriage' ) ),
				array( 'slug' => 'insurance-late-payment-interest-calculator', 'label' => __( 'Paid late? Calculate the interest owed', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'doi-complaint' ), 'label' => __( 'Draft a complaint to your state department of insurance', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'Claim laws by state: deadlines and total loss rules side by side', 'myautotriage' ) ),
			),
		),

		'car-accident-lawsuit-deadline-calculator' => array(
			'short' => __( 'Every state limits how long you have to sue after a car accident. For injury claims it is two years in 25 states and three years in 18, and from one to six years in the rest; property damage can have a different limit. The insurer does not have to warn you, and missing the date usually ends the claim.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'Your car was hit in Georgia on March 3, 2026. Georgia gives 2 years for injury lawsuits and 4 years for damage to property, so the last day to sue for injuries is March 3, 2028 and for car damage March 3, 2030.', 'myautotriage' ) . '</p>'
					. '<p>' . __( 'If the at-fault insurer is still negotiating in late 2027, that is the time to get a lawyer\'s view, not after March 2028.', 'myautotriage' ) . '</p>',
			),
			'next' => array(
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'Your state\'s fault rule, claim deadlines and small claims limit', 'myautotriage' ) ),
				array( 'slug' => 'small-claims-demand-letter-generator', 'label' => __( 'Send a final demand before small claims court', 'myautotriage' ) ),
				array( 'slug' => 'claim-payment-deadline-by-state', 'label' => __( 'How long the insurer has to decide and pay your claim', 'myautotriage' ) ),
			),
		),

		'comparative-fault-calculator' => array(
			'short' => __( 'In most states your payout is cut by your share of the fault. In 25 states you get nothing at 51% or more, in 10 states at 50% or more, and 10 states pay something at any share. Alabama, Maryland, North Carolina, Virginia and DC bar recovery if you were even slightly at fault.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'You have $15,000 in damages and the adjuster puts you at 30% fault.', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( 'California (pure comparative): $15,000 × 70% = $10,500.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Texas (51% bar): also $10,500, but at 51% fault it would be $0.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Virginia (pure contributory): $0, because any fault can bar recovery.', 'myautotriage' ) . '</li>'
					. '</ul>',
			),
			'next' => array(
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'Fault rule and claim laws for every state, with citations', 'myautotriage' ) ),
				array( 'slug' => 'appeal-letter-generator', 'label' => __( 'Dispute the insurer\'s fault decision with an appeal letter', 'myautotriage' ) ),
				array( 'slug' => 'no-injury-demand-letter-generator', 'label' => __( 'Nobody hurt? Send a no-injury demand letter', 'myautotriage' ) ),
				array( 'slug' => 'car-accident-lawsuit-deadline-calculator', 'label' => __( 'Check the deadline to sue', 'myautotriage' ) ),
			),
		),

		'michigan-mini-tort-calculator' => array(
			'short' => __( 'In Michigan you can recover up to $3,000 from the at-fault driver for damage to your car that your own insurance didn\'t pay, usually your collision deductible (MCL 500.3135(3)(e)). The amount is cut by your share of the fault, nothing is owed above 50% fault, and the claim goes to small claims court if the driver\'s insurer won\'t pay.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'Repairs cost $4,200. Your collision coverage paid everything except your $1,000 deductible, and the police report puts 20% of the fault on you.', 'myautotriage' ) . '</p>'
					. '<p>' . __( 'Mini-tort: $1,000 × (100% − 20%) = $800. Without collision coverage the uncovered damage would be the full $4,200, capped at $3,000, so $3,000 × 80% = $2,400; the other $1,800 can\'t be recovered from the other driver.', 'myautotriage' ) . '</p>',
			),
			'next' => array(
				array( 'slug' => 'small-claims-demand-letter-generator', 'label' => __( 'Send a final demand letter before small claims court', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-laws/michigan', 'label' => __( 'Michigan claim laws, deadlines and small claims limit', 'myautotriage' ) ),
				array( 'slug' => 'comparative-fault-calculator', 'label' => __( 'Injury claim too? Check the comparative fault payout', 'myautotriage' ) ),
			),
		),

		'loss-of-use-calculator' => array(
			'short' => __( 'Loss of use is money for the time you are without your car while it is repaired or replaced. If the other driver was at fault, their insurer generally owes a comparable rental for the reasonable repair time, or a daily amount if you didn\'t rent. Your own policy pays only if you bought rental reimbursement coverage.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'Your car was in the shop from June 2 to June 23 (21 days). The at-fault insurer paid a rental for 14 days, a comparable rental costs $48 a day, and you spent $36 on rideshares before the rental started.', 'myautotriage' ) . '</p>'
					. '<p>' . __( 'Loss of use still owed: (21 − 14) × $48 + $36 = $372.', 'myautotriage' ) . '</p>',
			),
			'next' => array(
				array( 'slug' => 'property-damage-demand-letter-generator', 'label' => __( 'Claim it in a property damage demand letter', 'myautotriage' ) ),
				array( 'slug' => 'diminished-value-calculator', 'label' => __( 'Also check your car\'s diminished value', 'myautotriage' ) ),
				array( 'slug' => 'diminished-value-demand-letter-generator', 'label' => __( 'Repaired, but worth less? Send a diminished value demand letter', 'myautotriage' ) ),
				array( 'slug' => 'no-injury-demand-letter-generator', 'label' => __( 'Nobody hurt? Send a no-injury demand letter', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'Your state\'s claim deadlines and small claims limit', 'myautotriage' ) ),
			),
		),

		'rental-car-extension-letter' => array(
			'next' => array(
				array( 'slug' => 'loss-of-use-calculator', 'label' => __( 'Rental cut off anyway? Calculate the loss of use to claim', 'myautotriage' ) ),
				array( 'slug' => 'claim-diary', 'label' => __( 'Log the repair delays in a claim diary', 'myautotriage' ) ),
				array( 'slug' => 'what-the-adjuster-said', 'label' => __( 'What the adjuster said, decoded', 'myautotriage' ) ),
			),
		),

		'deductible-recovery-calculator' => array(
			'short' => __( 'If the other driver was at fault and your insurer paid for your repairs, it can recover that money from the at-fault driver\'s insurer (subrogation) and should refund your deductible from what it recovers. If only part is recovered, many insurers and some state rules refund the same share of your deductible. You can also claim it from the at-fault insurer yourself.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'You paid a $1,000 deductible. The other driver\'s insurer accepted 80% of the fault and paid your insurer 80% of what it was owed.', 'myautotriage' ) . '</p>'
					. '<p>' . __( 'Your share back: $1,000 × 80% = $800. If your insurer had settled for only 90% of that, you would get $720.', 'myautotriage' ) . '</p>',
			),
			'next' => array(
				array( 'slug' => 'comparative-fault-calculator', 'label' => __( 'Check your state\'s fault rule and payout', 'myautotriage' ) ),
				array( 'slug' => 'property-damage-demand-letter-generator', 'label' => __( 'Claim the deductible directly from the at-fault insurer', 'myautotriage' ) ),
				array( 'slug' => 'no-injury-demand-letter-generator', 'label' => __( 'Nobody hurt? Send a no-injury demand letter', 'myautotriage' ) ),
				array( 'slug' => 'should-i-file-a-claim-minor-accident', 'label' => __( 'Read: should you file a claim for a minor accident?', 'myautotriage' ) ),
				array( 'slug' => 'car-accident-lawsuit-deadline-calculator', 'label' => __( 'Check the deadline to sue for property damage', 'myautotriage' ) ),
			),
		),

		'recorded-statement-checklist' => array(
			'short' => __( 'You usually do not have to give a recorded statement to the other driver\'s insurer; you can decline or answer in writing. Your own policy probably requires you to cooperate, which can include a statement. Either way, stick to facts you know, don\'t guess about speed, distance or fault, and don\'t describe injuries before a doctor has seen you.', 'myautotriage' ),
			'next' => array(
				array( 'slug' => 'claim-diary', 'label' => __( 'Log the call in a claim diary', 'myautotriage' ) ),
				array( 'slug' => 'comparative-fault-calculator', 'label' => __( 'See how a share of fault changes your payout', 'myautotriage' ) ),
				array( 'slug' => 'claim-triage', 'label' => __( 'Not sure what to do next? Use the claim triage', 'myautotriage' ) ),
				array( 'slug' => 'should-i-file-a-claim-minor-accident', 'label' => __( 'Read: should you file a claim for a minor accident?', 'myautotriage' ) ),
			),
		),

		'claim-diary' => array(
			'next' => array(
				array( 'slug' => 'claim-payment-deadline-by-state', 'label' => __( 'Claim deadlines by state, with citations', 'myautotriage' ) ),
				array( 'slug' => 'how-long-insurance-company-must-pay-claim', 'label' => __( 'Read: how long does an insurance company have to pay your claim?', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-denied-what-to-do', 'label' => __( 'Read: car insurance claim denied? Here is what to do', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'doi-complaint' ), 'label' => __( 'Draft a complaint to your state department of insurance', 'myautotriage' ) ),
				array( 'slug' => 'insurance-late-payment-interest-calculator', 'label' => __( 'Paid late? Calculate the interest owed', 'myautotriage' ) ),
				array( 'slug' => 'what-the-adjuster-said', 'label' => __( 'What the adjuster said, decoded', 'myautotriage' ) ),
			),
		),

		'total-loss-valuation-checker' => array(
			'short' => __( 'A total loss offer should match your car\'s actual cash value: what comparable cars (same year, model, trim, mileage and condition) sell for near you, plus sales tax and fees in many states, minus your deductible. Most underpayments come from the comparables, condition ratings and price adjustments in the report, which this checker tests line by line.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'A report sets a base value of $16,400 from three comparables advertised at an average of $17,200, each cut by an average $800 "projected sold" adjustment. It takes $650 off for condition, includes no sales tax or fees, and subtracts a $500 deductible: an offer of $15,250.', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( 'Negotiation adjustments: $800 in question.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Condition deduction with no itemization: $650 in question.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Sales tax at 7% on $15,750: $1,102.50 missing, if your state requires tax on this kind of claim.', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Title and registration fees: missing, amount depends on your state.', 'myautotriage' ) . '</li>'
					. '</ul>'
					. '<p>' . __( 'Up to $2,552.50 is in question, so the opening counter-offer is $17,802.50 plus fees. The letter asks for a value of $17,200 plus tax and fees, and lists each point.', 'myautotriage' ) . '</p>',
			),
			'next' => array(
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'total-loss' ), 'label' => __( 'Send a total loss counter-offer letter', 'myautotriage' ) ),
				array( 'slug' => 'insurance-appraisal-clause', 'label' => __( 'Still can\'t agree on the value? How to invoke your policy\'s appraisal clause', 'myautotriage' ) ),
				array( 'slug' => 'total-loss-sales-tax-by-state', 'label' => __( 'Does your state make the insurer pay sales tax and fees?', 'myautotriage' ) ),
				array( 'slug' => 'totaled-car-payout-too-low-negotiate', 'label' => __( 'Read: how to negotiate a total loss payout that seems too low', 'myautotriage' ) ),
				array( 'slug' => 'gap-insurance-shortfall-calculator', 'label' => __( 'Still owe on a loan? Check your GAP shortfall', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'doi-complaint' ), 'label' => __( 'Draft a complaint to your state department of insurance', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'See your state\'s total loss rule, with citations', 'myautotriage' ) ),
			),
		),

		'insurance-late-payment-interest-calculator' => array(
			'short' => __( 'Many states make insurers pay interest when they owe a claim and pay it after the legal deadline. For claims with your own insurer, Texas adds 18% a year plus reasonable attorney\'s fees (Tex. Ins. Code § 542.060) and Michigan 12% a year; elsewhere the rate depends on the state\'s statute. Interest runs from the date payment was due to the date it was paid.', 'myautotriage' ),
			'example' => array(
				'title' => __( 'Worked example', 'myautotriage' ),
				'html'  => '<p>' . __( 'Your Texas insurer agreed to pay $8,500 and the payment was due on March 1, 2026, but it arrived on May 15, 2026: 75 days late.', 'myautotriage' ) . '</p>'
					. '<p>' . __( 'Interest at 18% a year: $8,500 × 18% × 75/365 = $314.38, on top of the claim and reasonable attorney\'s fees.', 'myautotriage' ) . '</p>',
			),
			'next' => array(
				array( 'slug' => 'claim-payment-deadline-by-state', 'label' => __( 'Work out when your claim payment was due', 'myautotriage' ) ),
				array( 'slug' => 'how-long-insurance-company-must-pay-claim', 'label' => __( 'Read: how long does an insurance company have to pay your claim?', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'doi-complaint' ), 'label' => __( 'Draft a complaint to your state department of insurance', 'myautotriage' ) ),
				array( 'slug' => 'car-insurance-claim-laws', 'label' => __( 'Claim laws by state, with citations', 'myautotriage' ) ),
			),
		),

		'demand-letter-generator' => array(
			'faqs' => array(
				array(
					'question' => __( 'How long should I give the insurer to respond?', 'myautotriage' ),
					'answer'   => __( "A deadline of 14 to 30 days is common and reasonable. Check your state's claim-handling deadlines too, since the insurer may already be required to respond sooner.", 'myautotriage' ),
				),
				array(
					'question' => __( 'Does sending a demand letter mean I am suing?', 'myautotriage' ),
					'answer'   => __( 'No. A demand letter is a formal written request that documents your claim and your number. It often settles the matter without court, and if it does not, it shows a judge you tried to resolve it first.', 'myautotriage' ),
				),
			),
			'next' => array(
				array( 'slug' => 'how-to-negotiate-insurance-adjuster', 'label' => __( 'Read: how to negotiate with an insurance adjuster', 'myautotriage' ) ),
				array( 'slug' => 'small-claims-court-vs-insurance-claim', 'label' => __( 'Read: small claims court vs. your insurance company', 'myautotriage' ) ),
				array( 'slug' => 'diminished-value-demand-letter-generator', 'label' => __( 'Repaired, but worth less? Send a diminished value demand letter', 'myautotriage' ) ),
				array( 'slug' => 'no-injury-demand-letter-generator', 'label' => __( 'Nobody hurt? Send a no-injury demand letter', 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'doi-complaint' ), 'label' => __( 'No answer? Draft a complaint to your state department of insurance', 'myautotriage' ) ),
			),
		),

		'appeal-letter-generator' => array(
			'example' => array(
				'title' => __( 'Example: answering a "late notice" denial', 'myautotriage' ),
				'html'  => '<p>' . __( 'Your claim was denied because the insurer says you reported the accident late. A strong appeal quotes the exact denial reason, then answers it with evidence:', 'myautotriage' ) . '</p>'
					. '<ul>'
					. '<li>' . __( 'The date and method you first notified the insurer (call log, app screenshot, email).', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'The policy wording on notice, and why your timing was reasonable (for example, injuries or the other driver\'s insurer being contacted first).', 'myautotriage' ) . '</li>'
					. '<li>' . __( 'Whether the delay actually harmed their investigation. In many states an insurer must show prejudice from late notice before denying for it.', 'myautotriage' ) . '</li>'
					. '</ul>',
			),
			'faqs' => array(
				array(
					'question' => __( 'How long do I have to appeal a denied claim?', 'myautotriage' ),
					'answer'   => __( 'Check your denial letter and policy for an internal appeal window, and act quickly either way. Separately, your state statute of limitations limits how long you have to take the dispute further.', 'myautotriage' ),
				),
				array(
					'question' => __( 'What if the internal appeal fails?', 'myautotriage' ),
					'answer'   => __( "You can file a complaint with your state department of insurance, use your policy's appraisal clause for value disputes, go to small claims court for smaller amounts, or talk to an attorney about bad faith if the denial had no reasonable basis.", 'myautotriage' ),
				),
			),
			'next' => array(
				array( 'slug' => 'car-insurance-claim-denied-what-to-do', 'label' => __( 'Read: car insurance claim denied? Here is what to do', 'myautotriage' ) ),
				array( 'slug' => 'claim-payment-deadline-by-state', 'label' => __( "Check your state's claim deadlines", 'myautotriage' ) ),
				array( 'slug' => 'demand-letter-generator', 'query' => array( 'type' => 'doi-complaint' ), 'label' => __( 'Appeal ignored? Draft a complaint to your state department of insurance', 'myautotriage' ) ),
			),
		),
	);
}

/**
 * The demand-letter variants share one template, so they share the main
 * generator's extras.
 */
function mat_tool_extras_key( $slug ) {
	if ( false !== strpos( $slug, 'demand-letter-generator' ) ) {
		return 'demand-letter-generator';
	}
	return $slug;
}

function mat_tool_extra_faqs( $slug ) {
	$extras = mat_get_tool_extras();
	$key    = mat_tool_extras_key( $slug );
	return isset( $extras[ $key ]['faqs'] ) ? $extras[ $key ]['faqs'] : array();
}

/**
 * The "Short answer" box above a tool, so the page answers the question
 * before asking for numbers.
 */
function mat_tool_short_answer( $slug ) {
	$extras = mat_get_tool_extras();
	$key    = mat_tool_extras_key( $slug );
	if ( empty( $extras[ $key ]['short'] ) ) {
		return;
	}
	echo '<div class="mat-short-answer"><p class="mat-short-answer__label">' . esc_html__( 'Short answer', 'myautotriage' ) . '</p><p>' . esc_html( $extras[ $key ]['short'] ) . '</p></div>';
}

/**
 * Resolve a slug to a URL: pages first, then posts. Returns '' when the
 * target doesn't exist, so a missing page never produces a dead link.
 */
function mat_url_for_slug( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return get_permalink( $page );
	}
	$posts = get_posts( array(
		'name'           => $slug,
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
	) );
	return $posts ? get_permalink( $posts[0] ) : '';
}

/**
 * Print the worked example and the next-step links for a tool page.
 */
function mat_tool_extras( $slug ) {
	mat_outcomes_cta();
	mat_tool_facts_block( $slug );
	$extras = mat_get_tool_extras();
	$key    = mat_tool_extras_key( $slug );
	if ( empty( $extras[ $key ] ) ) {
		return;
	}
	$tool = $extras[ $key ];

	if ( ! empty( $tool['example'] ) ) {
		echo '<section class="mat-page__content mat-tool-example">';
		echo '<h2>' . esc_html( $tool['example']['title'] ) . '</h2>';
		echo wp_kses_post( $tool['example']['html'] );
		echo '</section>';
	}

	if ( ! empty( $tool['next'] ) ) {
		$links = array();
		foreach ( $tool['next'] as $next ) {
			if ( $next['slug'] === $slug && empty( $next['query'] ) ) {
				continue;
			}
			$url = mat_url_for_slug( $next['slug'] );
			if ( $url && ! empty( $next['query'] ) ) {
				$url = add_query_arg( $next['query'], $url );
			}
			if ( $url ) {
				$links[] = '<li><a href="' . esc_url( $url ) . '">' . esc_html( $next['label'] ) . '</a></li>';
			}
		}
		if ( $links ) {
			echo '<section class="mat-page__content mat-next-steps" aria-label="' . esc_attr__( 'What to do next', 'myautotriage' ) . '">';
			echo '<h2>' . esc_html__( 'What to do next', 'myautotriage' ) . '</h2>';
			echo '<ul>' . implode( '', $links ) . '</ul>'; // phpcs:ignore -- escaped above
			echo '</section>';
		}
	}
}

/**
 * The state deadline data as a server-rendered table, so search engines
 * and answer engines can read it without running the lookup script.
 */
function mat_claim_deadline_table() {
	$file = MAT_DIR . '/assets/js/data/claim-deadlines.json';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$data = json_decode( file_get_contents( $file ), true ); // phpcs:ignore -- local theme file
	if ( empty( $data['states'] ) ) {
		return;
	}
	$states = $data['states'];
	uasort( $states, function ( $a, $b ) {
		return strcmp( $a['name'], $b['name'] );
	} );

	echo '<section class="mat-page__content">';
	echo '<h2>' . esc_html__( 'Claim deadlines by state', 'myautotriage' ) . '</h2>';
	echo '<p>' . esc_html__( 'These deadlines are written for claims with your own insurer. Some of them also bind the other driver\'s insurer and some don\'t: each state\'s page says what we have confirmed.', 'myautotriage' ) . '</p>';
	echo '<div class="mat-table-wrap"><table class="mat-table">';
	echo '<thead><tr><th scope="col">' . esc_html__( 'State', 'myautotriage' ) . '</th><th scope="col">' . esc_html__( 'Acknowledge your claim', 'myautotriage' ) . '</th><th scope="col">' . esc_html__( 'Accept or deny', 'myautotriage' ) . '</th><th scope="col">' . esc_html__( 'Pay after settlement', 'myautotriage' ) . '</th></tr></thead><tbody>';
	$hub_exists = (bool) get_page_by_path( MAT_STATE_HUB_SLUG );
	foreach ( $states as $state ) {
		$name = esc_html( $state['name'] );
		if ( $hub_exists ) {
			$name = '<a href="' . esc_url( mat_state_url( array( 'slug' => sanitize_title( $state['name'] ) ) ) ) . '">' . $name . '</a>';
		}
		echo '<tr><th scope="row">' . $name . '</th><td>' . esc_html( $state['acknowledge'] ) . '</td><td>' . esc_html( $state['decide'] ) . '</td><td>' . esc_html( $state['pay'] ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
	if ( ! empty( $data['default'] ) && count( $states ) < count( $data['all_states'] ) ) {
		echo '<p>' . esc_html__( 'Other states generally follow the NAIC model rules:', 'myautotriage' ) . ' '
			. esc_html( $data['default']['acknowledge'] ) . ' '
			. esc_html( $data['default']['decide'] ) . ' '
			. esc_html( $data['default']['pay'] ) . '</p>';
	}
	if ( ! empty( $data['source'] ) ) {
		echo '<p class="mat-field__hint">' . esc_html( $data['source'] ) . '</p>';
	}
	echo '</section>';
}

/**
 * Intro copy for category archives that have no description set in
 * wp-admin. The first sentence doubles as the meta description.
 */
function mat_category_intros() {
	return array(
		'accident-basics'             => __( 'What to do in the first hours and days after a car accident, in the order that protects your claim. These guides cover the scene, the police report, notifying insurers, and claims against uninsured drivers. Each one links to the free tools that help you put numbers and deadlines on your situation.', 'myautotriage' ),
		'filing-a-claim'              => __( 'How to decide whether to file a car insurance claim and how to file it well. These guides weigh the deductible against likely premium surcharges, explain what adjusters ask for, and show which documents make a claim easy to approve.', 'myautotriage' ),
		'claim-denials'               => __( 'What to do when a car insurance claim is denied. These guides explain common denial reasons, how to read a denial letter, how to write an appeal that answers the stated reason, and where to escalate if the appeal fails.', 'myautotriage' ),
		'total-loss-diminished-value' => __( 'Guides for totaled cars and lost resale value: how insurers decide a car is a total loss, how to challenge a low actual cash value, how GAP coverage works, and how to calculate and claim diminished value after repairs.', 'myautotriage' ),
		'negotiation'                 => __( 'How to negotiate a car insurance settlement without a lawyer. These guides cover building a specific, documented number, responding to lowball offers in writing, and the options you have when talks stall, including appraisal and small claims court.', 'myautotriage' ),
		'claim-timelines'             => __( 'How long car insurance claims take and what deadlines insurers must meet. These guides explain state claim-handling rules for acknowledging, deciding and paying claims, and what you can do when an insurer drags its feet.', 'myautotriage' ),
	);
}

function mat_category_intro( $term = null ) {
	$term = $term ?: get_queried_object();
	if ( ! $term || empty( $term->slug ) ) {
		return '';
	}
	$intros = mat_category_intros();
	return isset( $intros[ $term->slug ] ) ? $intros[ $term->slug ] : '';
}

/**
 * A second intro paragraph and the tools that fit each category, so a
 * category with only a few guides still gives the reader somewhere to go.
 */
function mat_category_extras() {
	return array(
		'accident-basics'             => array(
			'more'  => __( 'If someone else caused the crash, their insurer usually pays for your repairs, a rental and medical bills; if you caused it, your own collision coverage pays after the deductible. Keep the claim numbers, the adjuster\'s name and every promise in one place from day one, because your state\'s claim deadlines run from the dates you report the claim and send proof of loss.', 'myautotriage' ),
			'tools' => array( 'claim-triage', 'claim-diary', 'recorded-statement-checklist' ),
		),
		'filing-a-claim'              => array(
			'more'  => __( 'Before you file, compare the repair cost with your deductible and the premium surcharge an at-fault claim can bring for three to five years. Once you file, the insurer has a set number of days in most states to acknowledge and decide the claim, and you can hold it to those dates in writing.', 'myautotriage' ),
			'tools' => array( 'deductible-vs-premium-calculator', 'claim-triage', 'claim-payment-deadline-by-state' ),
		),
		'claim-denials'               => array(
			'more'  => __( 'A denial letter must give a reason, and a good appeal answers that reason point by point with documents. If the appeal fails, a complaint to your state insurance regulator is free and the insurer has to answer it in writing; for smaller amounts against another driver, small claims court is often faster than arguing with the insurer.', 'myautotriage' ),
			'tools' => array( 'appeal-letter-generator', 'claim-payment-deadline-by-state', 'claim-diary' ),
		),
		'total-loss-diminished-value' => array(
			'more'  => __( 'The two numbers that decide a total loss are your state\'s threshold and the actual cash value the insurer gives your car. Both can be checked: the threshold against the statute, and the value against comparable cars for sale near you. If the car was repaired instead, an accident on its history report can still cost you resale value that the at-fault insurer may owe.', 'myautotriage' ),
			'tools' => array( 'total-loss-threshold-calculator', 'total-loss-valuation-checker', 'gap-insurance-shortfall-calculator', 'diminished-value-calculator' ),
		),
		'negotiation'                 => array(
			'more'  => __( 'Adjusters move on evidence, not on frustration. A written counter-offer that names one number, shows how you got it and sets a reply date gets a considered answer far more often than phone calls do. Keep each round in writing so that, if talks stall, you can show a regulator or a judge exactly what was offered and why it fell short.', 'myautotriage' ),
			'tools' => array( 'demand-letter-generator', 'total-loss-valuation-checker', 'diminished-value-calculator' ),
		),
		'claim-timelines'             => array(
			'more'  => __( 'Most states give insurers a fixed number of days to acknowledge, decide and pay a claim, and some add interest when payment is late. Knowing your state\'s numbers turns "it\'s taking a while" into a dated, checkable delay you can put in a follow-up letter or a complaint.', 'myautotriage' ),
			'tools' => array( 'claim-payment-deadline-by-state', 'insurance-late-payment-interest-calculator', 'claim-diary' ),
		),
	);
}

/**
 * Links to the guide topics, so every category page can be reached from the
 * guides page and from the other topics.
 */
function mat_topic_links() {
	$current = is_category() ? get_queried_object_id() : 0;
	$links   = array();
	foreach ( get_categories( array( 'hide_empty' => true ) ) as $term ) {
		if ( (int) $term->term_id === (int) $current || ! isset( mat_category_intros()[ $term->slug ] ) ) {
			continue;
		}
		$links[] = '<li><a href="' . esc_url( get_category_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></li>';
	}
	if ( ! $links ) {
		return;
	}
	$heading = $current ? __( 'Other guide topics', 'myautotriage' ) : __( 'Guides by topic', 'myautotriage' );
	echo '<section class="mat-page__content mat-next-steps" aria-label="' . esc_attr( $heading ) . '">';
	echo '<h2>' . esc_html( $heading ) . '</h2><ul>' . implode( '', $links ) . '</ul>'; // phpcs:ignore -- escaped above
	echo '</section>';
}

/**
 * Print the category's second paragraph and its tool links.
 */
function mat_category_tools_block( $term = null ) {
	$term   = $term ?: get_queried_object();
	$extras = mat_category_extras();
	if ( ! $term || empty( $term->slug ) || empty( $extras[ $term->slug ] ) ) {
		return;
	}
	$links = array();
	foreach ( $extras[ $term->slug ]['tools'] as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$links[] = '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
		}
	}
	echo '<section class="mat-page__content mat-next-steps" aria-label="' . esc_attr__( 'Free tools for this', 'myautotriage' ) . '">';
	echo '<p>' . esc_html( $extras[ $term->slug ]['more'] ) . '</p>';
	if ( $links ) {
		echo '<h2>' . esc_html__( 'Free tools for this', 'myautotriage' ) . '</h2><ul>' . implode( '', $links ) . '</ul>'; // phpcs:ignore -- escaped above
	}
	echo '</section>';
}

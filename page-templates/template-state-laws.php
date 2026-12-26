<?php
/**
 * Template Name: State - Car Insurance Claim Laws
 *
 * One page per state, filled from the state data files (see
 * inc/state-laws.php).
 *
 * @package MyAutoTriage
 */

get_header();
$state = mat_current_state();
$meta  = mat_state_laws_meta();
?>
<div class="mat-tool">
	<div class="mat-container mat-narrow">
		<div class="mat-tool__intro">
			<h1><?php the_title(); ?></h1>
			<?php if ( $state ) : ?>
				<p>
					<?php
					/* translators: %s: state name */
					printf( esc_html__( 'Whether %1$s is a no-fault state, how long insurers have to handle your car insurance claim there, when a car counts as a total loss, and what to do if the insurer falls behind.', 'myautotriage' ), esc_html( $state['name'] ) );
					?>
				</p>
				<?php if ( $meta['reviewed'] ) : ?>
					<p class="mat-field__hint">
						<?php
						/* translators: 1: date, 2: editor's name */
						echo mat_editor_reviewed_line( __( 'Last reviewed %1$s by %2$s, MyAutoTriage editor.', 'myautotriage' ), $meta['reviewed'] ); // phpcs:ignore -- escaped in mat_editor_reviewed_line()
						if ( mat_reviewer_byline() ) {
							echo ' ' . mat_reviewer_byline() . '.'; // phpcs:ignore -- escaped in mat_reviewer_byline()
						}
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<?php if ( $state ) : ?>
			<?php $d = $state['deadlines']; ?>

			<div class="mat-short-answer">
				<p class="mat-short-answer__label"><?php esc_html_e( 'Short answer', 'myautotriage' ); ?></p>
				<p>
					<?php
					$mat_sys = mat_state_fault_system( $state );
					echo esc_html( preg_replace( '/^(Yes|No)\. /', '', $mat_sys['answer'] ) ) . ' ';
					$has_days = $d && ( preg_match( '/^\d/', $d['acknowledge'] ) || preg_match( '/^\d/', $d['decide'] ) || preg_match( '/^\d/', $d['pay'] ) );
					if ( $d && ! $has_days ) {
						/* translators: %s: state */
						printf( esc_html__( '%s law sets no fixed number of days for an insurer to acknowledge, decide or pay a car insurance claim; it must still act promptly and in good faith.', 'myautotriage' ), esc_html( $state['name'] ) );
						echo ' ';
					} elseif ( $d ) {
						/* translators: 1: state, 2: acknowledge, 3: decide, 4: pay */
						printf( esc_html__( 'On a claim with your own insurer in %1$s, it must acknowledge the claim %2$s, accept or deny it %3$s, and pay %4$s.', 'myautotriage' ), esc_html( $state['name'] ), esc_html( mat_state_within( $d['acknowledge'] ) ), esc_html( mat_state_within( $d['decide'] ) ), esc_html( mat_state_within( $d['pay'] ) ) );
						echo ' ';
					}
					if ( $state['total_loss'] ) {
						/* translators: %s: total loss rule */
						printf( esc_html__( 'Total loss rule: %s.', 'myautotriage' ), esc_html( lcfirst( mat_state_total_loss_rule( $state ) ) ) );
					}
					if ( ! empty( $state['facts']['lawsuit_deadline']['injury_years'] ) ) {
						echo ' ';
						/* translators: %s: years */
						printf( esc_html__( 'Deadline to file an injury lawsuit: %s.', 'myautotriage' ), esc_html( mat_years( $state['facts']['lawsuit_deadline']['injury_years'] ) ) );
					}
					?>
				</p>
			</div>

			<div class="mat-page__content">
				<h2>
					<?php
					/* translators: %s: state name */
					printf( esc_html__( 'Claim-handling deadlines in %s', 'myautotriage' ), esc_html( $state['name'] ) );
					?>
				</h2>
				<?php if ( $d ) : ?>
					<div class="mat-table-wrap">
						<table class="mat-table">
							<tbody>
								<tr><th scope="row"><?php esc_html_e( 'Acknowledge your claim', 'myautotriage' ); ?></th><td><?php echo esc_html( $d['acknowledge'] ); ?></td></tr>
								<tr><th scope="row"><?php esc_html_e( 'Accept or deny it', 'myautotriage' ); ?></th><td><?php echo esc_html( $d['decide'] ); ?></td></tr>
								<tr><th scope="row"><?php esc_html_e( 'Pay after agreement', 'myautotriage' ); ?></th><td><?php echo esc_html( $d['pay'] ); ?></td></tr>
							</tbody>
						</table>
					</div>
					<p><strong><?php echo esc_html( mat_state_deadline_scope( $state ) ); ?></strong></p>
					<?php if ( ! empty( $d['note'] ) ) : ?>
						<p><?php echo esc_html( $d['note'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $d['citation'] ) ) : ?>
						<p class="mat-field__hint">
							<?php
							if ( 0 === strpos( $d['citation'], 'No ' ) ) {
								echo esc_html( $d['citation'] ) . '.';
							} else {
								/* translators: %s: legal citation */
								printf( esc_html__( 'Rule: %s.', 'myautotriage' ), esc_html( $d['citation'] ) );
							}
							?>
						</p>
					<?php endif; ?>
				<?php elseif ( $meta['default'] ) : ?>
					<p><?php esc_html_e( 'We have not yet confirmed state-specific numbers here. Most states follow the NAIC model rules:', 'myautotriage' ); ?></p>
					<ul>
						<li><?php echo esc_html( $meta['default']['acknowledge'] ); ?></li>
						<li><?php echo esc_html( $meta['default']['decide'] ); ?></li>
						<li><?php echo esc_html( $meta['default']['pay'] ); ?></li>
					</ul>
				<?php endif; ?>
				<p><?php esc_html_e( 'The decision clock usually starts once the insurer has the proof of loss it asked for, not on the day of the accident. Ask the adjuster in writing what they still need, and keep a dated log of everything you send.', 'myautotriage' ); ?></p>

				<?php if ( $state['total_loss'] ) : ?>
					<h2>
						<?php
						/* translators: %s: state name */
						printf( esc_html__( 'When a car is totaled in %s', 'myautotriage' ), esc_html( $state['name'] ) );
						?>
					</h2>
					<p>
						<?php
						echo esc_html( mat_state_total_loss_rule( $state ) ) . '.';
						if ( ! empty( $state['total_loss']['note'] ) ) {
							echo ' ' . esc_html( $state['total_loss']['note'] );
						}
						?>
					</p>
					<?php
					$tl = $state['total_loss'];
					if ( 'percentage' === $tl['type'] && ! empty( $tl['threshold'] ) ) :
						$limit = 15000 * $tl['threshold'];
						?>
						<p>
							<?php
							if ( mat_state_total_loss_is_over( $state ) ) {
								/* translators: 1: percentage, 2: dollar amount */
								printf( esc_html__( 'Example: for a car worth $15,000, repairs must cost more than %2$s (%1$d%%) to meet this rule; exactly %2$s does not.', 'myautotriage' ), (int) round( $tl['threshold'] * 100 ), esc_html( '$' . number_format_i18n( $limit ) ) );
							} else {
								/* translators: 1: percentage, 2: dollar amount */
								printf( esc_html__( 'Example: for a car worth $15,000, repairs of %2$s or more (%1$d%%) meet this rule.', 'myautotriage' ), (int) round( $tl['threshold'] * 100 ), esc_html( '$' . number_format_i18n( $limit ) ) );
							}
							echo ' ';
							esc_html_e( 'The insurer can also total a car below that line when repairs plus salvage value come close to what the car is worth.', 'myautotriage' );
							?>
						</p>
					<?php elseif ( 'formula' === $tl['type'] ) : ?>
						<p><?php esc_html_e( 'Example: a car worth $15,000 with $3,000 of salvage value reaches the line at a repair estimate of about $12,000, because $12,000 + $3,000 equals its value.', 'myautotriage' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'In practice most insurers apply the total loss formula: a car worth $15,000 with $3,000 of salvage value is usually totaled once repairs reach about $12,000. Ask the adjuster which test they used and for the valuation report.', 'myautotriage' ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $tl['citation'] ) ) : ?>
						<p class="mat-field__hint">
							<?php
							/* translators: %s: legal citation */
							printf( esc_html__( 'Rule: %s.', 'myautotriage' ), esc_html( $tl['citation'] ) );
							?>
						</p>
					<?php endif; ?>
				<?php endif; ?>

				<h2><?php esc_html_e( 'If the insurer misses a deadline or lowballs you', 'myautotriage' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Send a short written follow-up that names the deadline and asks for a decision by a specific date.', 'myautotriage' ); ?></li>
					<li><?php esc_html_e( 'If the offer is low, answer with evidence: repair estimates, comparable cars for sale, receipts.', 'myautotriage' ); ?></li>
					<li>
						<?php
						$mat_reg_url = mat_state_complaint_url( $state );
						$mat_reg     = esc_html( mat_state_regulator_name( $state ) );
						/* translators: %s: state regulator */
						printf( esc_html__( 'Still stuck? File a free complaint with the %s.', 'myautotriage' ), $mat_reg_url ? '<a href="' . esc_url( $mat_reg_url ) . '" rel="noopener">' . $mat_reg . '</a>' : $mat_reg ); // phpcs:ignore WordPress.Security.EscapeOutput
						?>
					</li>
				</ol>

				<?php
				$facts = $state['facts'];
				$sol   = isset( $facts['lawsuit_deadline'] ) ? $facts['lawsuit_deadline'] : array();
				$small = isset( $facts['small_claims'] ) ? $facts['small_claims'] : array();
				if ( mat_state_fault_rule( $state ) || $sol ) :
					?>
					<h2>
						<?php
						/* translators: %s: state name */
						printf( esc_html__( 'If you have to sue the other driver in %s', 'myautotriage' ), esc_html( $state['name'] ) );
						?>
					</h2>
					<p><?php esc_html_e( 'Most claims settle without a lawsuit, but these rules decide how much leverage you have when you claim against the at-fault driver\'s insurer.', 'myautotriage' ); ?></p>
					<div class="mat-table-wrap">
						<table class="mat-table">
							<tbody>
								<?php if ( mat_state_fault_rule( $state ) ) : ?>
									<tr><th scope="row"><?php esc_html_e( 'If you were partly at fault', 'myautotriage' ); ?></th><td><?php echo esc_html( mat_state_fault_rule( $state ) ); ?></td></tr>
								<?php endif; ?>
								<?php if ( ! empty( $sol['injury_years'] ) ) : ?>
									<tr><th scope="row"><?php esc_html_e( 'Deadline to sue for injuries', 'myautotriage' ); ?></th><td><?php echo esc_html( mat_years( $sol['injury_years'] ) ); ?></td></tr>
								<?php endif; ?>
								<?php if ( ! empty( $sol['property_years'] ) ) : ?>
									<tr><th scope="row"><?php esc_html_e( 'Deadline to sue for car damage', 'myautotriage' ); ?></th><td><?php echo esc_html( mat_years( $sol['property_years'] ) ); ?></td></tr>
								<?php endif; ?>
								<?php if ( ! empty( $small['limit'] ) ) : ?>
									<tr><th scope="row"><?php esc_html_e( 'Small claims court limit', 'myautotriage' ); ?></th><td><?php echo esc_html( '$' . number_format_i18n( $small['limit'] ) ); ?><?php echo empty( $small['note'] ) ? '' : ' (' . esc_html( $small['note'] ) . ')'; ?></td></tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
					<?php if ( mat_state_fault_rule( $state ) ) : ?>
						<p>
							<?php
							echo esc_html( mat_state_fault_rule( $state, true ) );
							if ( ! empty( $facts['fault']['note'] ) ) {
								echo ' ' . esc_html( $facts['fault']['note'] );
							}
							?>
						</p>
					<?php endif; ?>
					<?php if ( $sol ) : ?>
						<p>
							<?php
							esc_html_e( 'The lawsuit deadline (statute of limitations) usually runs from the accident date, and an open insurance claim does not pause it.', 'myautotriage' );
							if ( ! empty( $sol['note'] ) ) {
								echo ' ' . esc_html( $sol['note'] );
							}
							?>
						</p>
					<?php endif; ?>
					<?php if ( ! empty( $small['limit'] ) ) : ?>
						<p><?php esc_html_e( 'Small claims court is a cheap way to recover a deductible, a rental bill or diminished value without a lawyer, as long as the amount fits under the limit.', 'myautotriage' ); ?></p>
					<?php endif; ?>
					<p class="mat-field__hint">
						<?php
						$cites = array();
						foreach ( array( 'fault', 'lawsuit_deadline', 'small_claims' ) as $key ) {
							if ( ! empty( $facts[ $key ]['citation'] ) ) {
								$cites[] = $facts[ $key ]['citation'];
							}
						}
						/* translators: %s: legal citations */
						printf( esc_html__( 'Rules: %s.', 'myautotriage' ), esc_html( implode( '; ', $cites ) ) );
						?>
					</p>
				<?php endif; ?>

				<?php if ( ! empty( $state['pip'] ) ) : ?>
					<h2>
						<?php
						/* translators: %s: state name */
						printf( esc_html__( 'PIP (no-fault) claim deadlines in %s', 'myautotriage' ), esc_html( $state['name'] ) );
						?>
					</h2>
					<ul>
						<?php foreach ( array( 'notice', 'pay', 'late', 'suit' ) as $mat_pip_key ) : ?>
							<?php if ( ! empty( $state['pip'][ $mat_pip_key ] ) ) : ?>
								<li><?php echo esc_html( $state['pip'][ $mat_pip_key ] ); ?></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
					<p class="mat-field__hint">
						<?php
						/* translators: %s: citation */
						printf( esc_html__( 'Law: %s.', 'myautotriage' ), esc_html( $state['pip']['cite'] ) );
						$mat_pip_url = mat_url_for_slug( 'pip-claim-deadlines-by-state' );
						if ( $mat_pip_url ) {
							echo ' <a href="' . esc_url( $mat_pip_url ) . '">' . esc_html__( 'PIP deadlines in other no-fault states', 'myautotriage' ) . '</a>';
						}
						?>
					</p>
				<?php endif; ?>

				<?php if ( ! empty( $state['tax_fees'] ) ) : ?>
					<h2>
						<?php
						/* translators: %s: state name */
						printf( esc_html__( 'Sales tax and fees on a total loss in %s', 'myautotriage' ), esc_html( $state['name'] ) );
						?>
					</h2>
					<p><?php echo esc_html( $state['tax_fees']['note'] ); ?><?php echo $state['tax_fees']['citation'] ? ' ' . esc_html( sprintf( /* translators: %s: citation */ __( 'Rule: %s.', 'myautotriage' ), $state['tax_fees']['citation'] ) ) : ''; ?></p>
					<?php $mat_tax_url = mat_url_for_slug( 'total-loss-sales-tax-by-state' ); ?>
					<?php if ( $mat_tax_url ) : ?>
						<p><a href="<?php echo esc_url( $mat_tax_url ); ?>"><?php esc_html_e( 'Total loss tax and fee rules in every state', 'myautotriage' ); ?></a></p>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( ! empty( $state['dv'] ) ) : ?>
					<h2>
						<?php
						/* translators: %s: state name */
						printf( esc_html__( 'Diminished value in %s', 'myautotriage' ), esc_html( $state['name'] ) );
						?>
					</h2>
					<ul>
						<li><strong><?php esc_html_e( 'From the at-fault driver\'s insurer:', 'myautotriage' ); ?></strong> <?php echo esc_html( mat_dv_status_label( $state['dv']['third_party'], 'third_party' ) . '. ' . $state['dv']['third_party_note'] ); ?></li>
						<li><strong><?php esc_html_e( 'From your own insurer:', 'myautotriage' ); ?></strong> <?php echo esc_html( mat_dv_status_label( $state['dv']['first_party'], 'first_party' ) . '. ' . $state['dv']['first_party_note'] ); ?></li>
					</ul>
					<?php $mat_dv_url = mat_url_for_slug( 'diminished-value-by-state' ); ?>
					<?php if ( $mat_dv_url ) : ?>
						<p><a href="<?php echo esc_url( $mat_dv_url ); ?>"><?php esc_html_e( 'Diminished value rules in every state', 'myautotriage' ); ?></a></p>
					<?php endif; ?>
				<?php endif; ?>

				<?php
				$neighbors = array();
				$laws      = mat_state_laws();
				$map       = mat_state_neighbors();
				foreach ( isset( $map[ $state['code'] ] ) ? $map[ $state['code'] ] : array() as $code ) {
					if ( isset( $laws[ $code ] ) ) {
						$neighbors[] = $laws[ $code ];
					}
				}
				if ( $neighbors ) :
					?>
					<h2><?php esc_html_e( 'Claim laws in nearby states', 'myautotriage' ); ?></h2>
					<p><?php esc_html_e( 'If the accident happened in another state, or the other driver is insured there, these rules may matter too:', 'myautotriage' ); ?></p>
					<ul>
						<?php foreach ( $neighbors as $neighbor ) : ?>
							<li>
								<a href="<?php echo esc_url( mat_state_url( $neighbor ) ); ?>"><?php echo esc_html( $neighbor['name'] ); ?></a>:
								<?php echo esc_html( mat_state_total_loss_label( $neighbor ) ); ?><?php echo $neighbor['deadlines'] ? esc_html( '; decision ' . mat_state_within( $neighbor['deadlines']['decide'] ) ) : ''; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<h2><?php esc_html_e( 'Free tools for your claim', 'myautotriage' ); ?></h2>
				<ul>
					<?php
					$tool_links = array(
						'total-loss-threshold-calculator' => __( 'Total loss threshold calculator', 'myautotriage' ),
						'claim-payment-deadline-by-state' => __( 'Claim deadline lookup for every state', 'myautotriage' ),
						'car-accident-lawsuit-deadline-calculator' => __( 'Lawsuit deadline calculator (statute of limitations)', 'myautotriage' ),
						'comparative-fault-calculator'    => __( 'Partly at fault? Comparative fault payout calculator', 'myautotriage' ),
						'demand-letter-generator'         => __( 'Demand letter generator', 'myautotriage' ),
						'appeal-letter-generator'         => __( 'Claim denial appeal letter generator', 'myautotriage' ),
						'diminished-value-calculator'     => __( 'Diminished value calculator', 'myautotriage' ),
						'gap-insurance-shortfall-calculator' => __( 'GAP shortfall calculator', 'myautotriage' ),
					);
					// Tools that only apply in one state go first on that state's page.
					$state_tools = array(
						'MI' => array( 'michigan-mini-tort-calculator' => __( 'Michigan mini-tort calculator (car damage up to $3,000)', 'myautotriage' ) ),
					);
					if ( isset( $state_tools[ $state['code'] ] ) ) {
						$tool_links = $state_tools[ $state['code'] ] + $tool_links;
					}
					foreach ( $tool_links as $slug => $label ) :
						$url = mat_url_for_slug( $slug );
						if ( ! $url ) {
							continue;
						}
						?>
						<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
					<li><a href="<?php echo esc_url( mat_state_hub_url() ); ?>"><?php esc_html_e( 'Claim laws in other states', 'myautotriage' ); ?></a></li>
				</ul>
			</div>

			<?php mat_tool_disclaimer( __( 'Some of these rules apply only to certain claim types.', 'myautotriage' ), 'page' ); ?>

			<?php mat_faq_block( mat_state_faqs( $state ) ); ?>

			<?php mat_render_sources( mat_state_sources( $state ) ); ?>
		<?php else : ?>
			<div class="mat-page__content"><?php the_content(); ?></div>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();

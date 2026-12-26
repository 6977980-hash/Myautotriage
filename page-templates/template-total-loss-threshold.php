<?php
/**
 * Template Name: Tool - Total Loss Threshold Calculator
 *
 * @package MyAutoTriage
 */

get_header();
wp_enqueue_script( 'mat-tlt', MAT_URI . '/assets/js/calculators/total-loss-threshold.js', array( 'mat-tools' ), MAT_VERSION, true );
?>
<div class="mat-tool">
	<div class="mat-container mat-narrow">
		<div class="mat-tool__intro">
			<h1><?php esc_html_e( 'Is My Car Totaled? Total Loss Threshold Calculator', 'myautotriage' ); ?></h1>
			<p><?php esc_html_e( "Is my car totaled? Enter the repair estimate and the car's value to see whether it is likely to be declared a total loss, using your state's actual rule: a percentage threshold, the Total Loss Formula, or (where state law sets no number) the test most insurers use.", 'myautotriage' ); ?></p>
		</div>
		<?php mat_tool_short_answer( 'total-loss-threshold-calculator' ); ?>

		<form id="mat-tlt-form" class="mat-tool-panel" data-json="<?php echo esc_url( MAT_URI . '/assets/js/data/total-loss-thresholds.json' ); ?>" data-hub-url="<?php echo esc_url( get_page_by_path( MAT_STATE_HUB_SLUG ) ? trailingslashit( mat_state_hub_url() ) : '' ); ?>" data-gap-url="<?php echo esc_url( mat_url_for_slug( 'gap-insurance-shortfall-calculator' ) ); ?>" novalidate>
			<?php mat_noscript_note(); ?>
			<div class="mat-field">
				<label for="mat-tlt-state"><?php esc_html_e( 'Your state', 'myautotriage' ); ?></label>
				<select id="mat-tlt-state" required>
					<option value=""><?php esc_html_e( 'Loading states…', 'myautotriage' ); ?></option>
				</select>
			</div>
			<div class="mat-field-row">
				<div class="mat-field">
					<label for="mat-tlt-acv"><?php esc_html_e( 'Actual cash value before the accident (USD)', 'myautotriage' ); ?></label>
					<input type="number" id="mat-tlt-acv" min="1" step="1" placeholder="e.g. 18000" required>
				</div>
				<div class="mat-field">
					<label for="mat-tlt-repair"><?php esc_html_e( 'Estimated repair cost (USD)', 'myautotriage' ); ?></label>
					<input type="number" id="mat-tlt-repair" min="0" step="1" placeholder="e.g. 14000" required>
					<span class="mat-field__hint"><?php esc_html_e( 'Some states leave items out. In Texas, leave out repainting and the sales tax on the repairs.', 'myautotriage' ); ?></span>
				</div>
			</div>
			<div class="mat-field">
				<label for="mat-tlt-salvage"><?php esc_html_e( 'Estimated salvage value (USD) — optional', 'myautotriage' ); ?></label>
				<input type="number" id="mat-tlt-salvage" min="0" step="1" placeholder="<?php esc_attr_e( 'Leave blank to use a default estimate', 'myautotriage' ); ?>">
				<span class="mat-field__hint"><?php esc_html_e( 'Shows whether the insurer may total the car on its own economics. If unsure, leave blank and we\'ll estimate around 18% of the vehicle value.', 'myautotriage' ); ?></span>
			</div>
			<div class="mat-tool-actions">
				<button type="submit" class="mat-btn mat-btn--primary mat-btn--lg"><?php esc_html_e( 'Check total loss status', 'myautotriage' ); ?></button>
			</div>
		</form>

		<div id="mat-tlt-result" class="mat-result-box" hidden></div>

		<?php mat_tool_disclaimer( __( 'Insurers use their own valuation software and repair estimate, which can differ from the numbers you enter here.', 'myautotriage' ) ); ?>

		<div class="mat-page__content"><?php the_content(); ?></div>

		<?php mat_tool_extras( 'total-loss-threshold-calculator' ); ?>

		<section class="mat-page__content">
			<h2><?php esc_html_e( 'Total loss threshold by state', 'myautotriage' ); ?></h2>
			<p><?php esc_html_e( 'The rule in each state\'s law. Many of these decide when a car needs a salvage title; the insurer can still total a car on its own economics. Open a state for the law behind it.', 'myautotriage' ); ?></p>
			<div class="mat-table-wrap">
				<table class="mat-table">
					<thead><tr>
						<th><?php esc_html_e( 'State', 'myautotriage' ); ?></th>
						<th><?php esc_html_e( 'Total loss or salvage title rule', 'myautotriage' ); ?></th>
					</tr></thead>
					<tbody>
						<?php foreach ( mat_state_laws() as $mat_state ) : ?>
							<?php
							$mat_rule = mat_state_total_loss_rule( $mat_state );
							if ( ! $mat_rule ) {
								continue;
							}
							?>
							<tr>
								<td><a href="<?php echo esc_url( mat_state_url( $mat_state ) ); ?>"><?php echo esc_html( $mat_state['name'] ); ?></a></td>
								<td><?php echo esc_html( $mat_rule ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>

		<?php mat_state_rules_block( __( 'Total loss rules by state', 'myautotriage' ) ); ?>

		<?php
		mat_faq_block( array_merge( array(
			array(
				'question' => __( "What's the difference between a percentage threshold and the Total Loss Formula?", 'myautotriage' ),
				'answer'   => __( 'A percentage threshold compares the repair cost with a share of the car\'s value, for example 75%. Some laws say "more than" that share, others "that share or more", and many of them decide when the car needs a salvage title rather than when the insurer must total it. The Total Loss Formula instead adds the repair cost to the salvage value and compares the sum with the car\'s full value. Where state law sets no number, the insurer decides when repairs are uneconomical, and most insurers use the Total Loss Formula.', 'myautotriage' ),
			),
			array(
				'question' => __( 'Can I ask my insurer to repair a car they want to total, or vice versa?', 'myautotriage' ),
				'answer'   => __( 'You can ask, but the insurer generally decides, and it can total a car below the state\'s threshold when repairs plus salvage value come close to the car\'s value. Challenge the numbers it used: an independent repair estimate, the salvage bid, and comparable cars for the value.', 'myautotriage' ),
			),
		), mat_tool_extra_faqs( 'total-loss-threshold-calculator' ) ) );
		?>
	</div>
</div>
<?php
get_footer();

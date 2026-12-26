<?php
/**
 * Template Name: State - Claim Laws Hub
 *
 * Lists every state with its key claim rules and links to the state pages.
 *
 * @package MyAutoTriage
 */

get_header();
$meta = mat_state_laws_meta();
?>
<div class="mat-tool">
	<div class="mat-container mat-narrow">
		<div class="mat-tool__intro">
			<h1><?php the_title(); ?></h1>
			<p><?php esc_html_e( 'Every state sets its own rules for how fast an insurer must handle a car insurance claim and when a damaged car counts as a total loss. Pick your state for its deadlines, total-loss rule, the law behind each one, and free tools to back up your claim.', 'myautotriage' ); ?></p>
			<?php if ( $meta['reviewed'] ) : ?>
				<p class="mat-field__hint">
					<?php
					/* translators: 1: date, 2: editor's name */
					echo mat_editor_reviewed_line( __( 'Last reviewed %1$s by %2$s, MyAutoTriage editor.', 'myautotriage' ), $meta['reviewed'] ); // phpcs:ignore -- escaped in mat_editor_reviewed_line()
					?>
				</p>
			<?php endif; ?>
		</div>

		<div class="mat-page__content">
			<?php the_content(); ?>
			<div class="mat-table-wrap">
				<table class="mat-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'State', 'myautotriage' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Accept or deny a claim', 'myautotriage' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Total loss rule', 'myautotriage' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Injury lawsuit deadline', 'myautotriage' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( mat_state_laws() as $state ) : ?>
							<?php $rule = mat_state_total_loss_label( $state ); ?>
							<tr>
								<th scope="row"><a href="<?php echo esc_url( mat_state_url( $state ) ); ?>"><?php echo esc_html( $state['name'] ); ?></a></th>
								<td><?php echo esc_html( $state['deadlines'] ? $state['deadlines']['decide'] : __( 'See state page', 'myautotriage' ) ); ?></td>
								<td><?php echo esc_html( $rule ); ?></td>
								<td><?php echo empty( $state['facts']['lawsuit_deadline']['injury_years'] ) ? '' : esc_html( mat_years( $state['facts']['lawsuit_deadline']['injury_years'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<h2><?php esc_html_e( 'How to use these rules', 'myautotriage' ); ?></h2>
			<p><?php esc_html_e( 'Deadlines usually run from the date the insurer receives your proof of loss, so send documents in writing and keep copies. If an insurer misses a deadline, a short written reminder that names the rule often gets things moving; if not, your state department of insurance takes complaints for free.', 'myautotriage' ); ?></p>
			<p><?php esc_html_e( '"Total loss formula" states total a car when the repair cost plus its salvage value reaches the car\'s actual cash value. Percentage states use a fixed share of the car\'s value instead, often only to decide when it needs a salvage title. The accept-or-deny deadlines are for claims with your own insurer; many do not cover the other driver\'s insurer. Where state law sets no number, the insurer decides when repairs are uneconomical, and most insurers use the formula.', 'myautotriage' ); ?></p>
		</div>

		<?php mat_tool_disclaimer( __( 'State rules change and some apply only to certain claim types. Confirm anything important with your state department of insurance or a licensed attorney.', 'myautotriage' ), 'page' ); ?>
	</div>
</div>
<?php
get_footer();

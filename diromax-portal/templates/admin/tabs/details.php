<?php
/**
 * Admin tab: case details, stages, status and deletion.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed>             $view
 * @var \Diromax\Portal\Data\CaseRecord $case
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Admin;
use Diromax\Portal\Admin\Form;
use Diromax\Portal\Domain\StageProgress;
use Diromax\Portal\Service\Labels;
use Diromax\Portal\Service\Stages;

defined( 'ABSPATH' ) || exit;

$form = new Form( $view['flash'], 'details' );
$view = array_merge( $view, array( 'managers' => $view['can_all'] ? $view['managers'] : array() ) );
$lead = null === $case->lead_id ? null : get_post( $case->lead_id );
?>
<?php if ( $lead instanceof WP_Post && current_user_can( 'edit_post', $lead->ID ) ) : ?>
	<p class="dxa-muted">
		<?php esc_html_e( 'התיק נפתח מליד:', 'diromax-portal' ); ?>
		<a href="<?php echo esc_url( (string) get_edit_post_link( $lead->ID ) ); ?>"><?php echo esc_html( get_the_title( $lead ) ); ?></a>
	</p>
<?php endif; ?>
<?php if ( ! $view['manager_phone'] ) : ?>
	<div class="notice notice-info inline">
		<p>
			<?php esc_html_e( 'למנהל הפרויקט של התיק לא הוגדר טלפון, ולכן הלקוחות רואים באזור האישי את הטלפון הכללי של האתר.', 'diromax-portal' ); ?>
			<?php if ( current_user_can( 'edit_user', $case->manager_id ) ) : ?>
				<a href="<?php echo esc_url( (string) get_edit_user_link( $case->manager_id ) ); ?>#dx_portal_phone"><?php esc_html_e( 'הוספת טלפון בפרופיל', 'diromax-portal' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
<?php endif; ?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="form-details">
	<input type="hidden" name="action" value="dx_portal_update_case">
	<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
	<?php wp_nonce_field( 'dx_portal_update_case_' . $case->id ); ?>
	<?php require __DIR__ . '/../parts/case-fields.php'; ?>

	<h2><?php esc_html_e( 'שלבי התהליך', 'diromax-portal' ); ?></h2>
	<div class="dxa-stages" id="dxa-stages">
		<?php foreach ( $view['stages']->names() as $number => $name ) : ?>
			<?php
			$dxa_state = $case->stages[ $number ] ?? array(
				'status'  => 'pending',
				'started' => null,
				'done'    => null,
				'due'     => null,
			);
			$dxa_when  = Labels::stage_when( $dxa_state );
			$dxa_late  = StageProgress::is_late( $dxa_state, (string) $view['today'] );
			?>
			<fieldset class="dxa-stage-row dxa-stage-row--<?php echo esc_attr( $dxa_state['status'] ); ?>">
				<legend>
					<span class="dxa-stage-row__n"><?php echo esc_html( $view['stages']->number( (int) $number ) ); ?></span>
					<?php echo esc_html( (string) $name ); ?>
					<?php if ( '' !== $dxa_when ) : ?>
						<span class="dxa-stage-row__when"><?php echo esc_html( $dxa_when ); ?></span>
					<?php endif; ?>
				</legend>
				<span class="dxa-seg">
					<?php foreach ( $view['stage_statuses'] as $dxa_value => $dxa_label ) : ?>
						<?php $dxa_id = 'dxa-stage-' . $number . '-' . $dxa_value; ?>
						<input type="radio" class="dxa-seg__in dxa-seg__in--<?php echo esc_attr( (string) $dxa_value ); ?>" id="<?php echo esc_attr( $dxa_id ); ?>" name="stage_status[<?php echo esc_attr( (string) $number ); ?>]" value="<?php echo esc_attr( (string) $dxa_value ); ?>"<?php checked( $dxa_state['status'], $dxa_value ); ?>>
						<label for="<?php echo esc_attr( $dxa_id ); ?>"><?php echo esc_html( (string) $dxa_label ); ?></label>
					<?php endforeach; ?>
				</span>
				<?php if ( null !== $dxa_state['due'] ) : ?>
					<span class="dxa-stage-row__due">
						<?php
						/* translators: %s: due date. */
						echo esc_html( sprintf( __( 'יעד: %s', 'diromax-portal' ), Labels::date( $dxa_state['due'] ) ) );
						?>
						<?php if ( $dxa_late ) : ?>
							<span class="dxa-late"><?php esc_html_e( 'עבר את היעד', 'diromax-portal' ); ?></span>
						<?php endif; ?>
					</span>
				<?php endif; ?>
			</fieldset>
		<?php endforeach; ?>
	</div>
	<?php $form->print_error( 'stages' ); ?>
	<?php submit_button( __( 'שמירת פרטי התיק', 'diromax-portal' ) ); ?>
</form>

<?php
$dx_edit  = new Form( $view['flash'], 'stages' );
$dx_set   = $view['stages']; // Stages of this case.
$dx_ids   = $dx_set->ids();
$dx_count = count( $dx_ids );

/**
 * One text field of the stage form, with its hidden label and its error.
 *
 * @param string $field Flat field ("{id}.name", "add.about", ...).
 * @param string $value Stored value.
 * @param string $label Accessible label.
 * @param int    $max   Longest value.
 */
$dx_stage_input = static function ( string $field, string $value, string $label, int $max ) use ( $dx_edit ): void {
	$id    = $dx_edit->id( $field );
	$error = $dx_edit->error( $field );
	$parts = explode( '.', $field );
	?>
	<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
	<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( 'stages[' . $parts[0] . '][' . $parts[1] . ']' ); ?>" value="<?php echo esc_attr( $dx_edit->old( $field, $value ) ); ?>" maxlength="<?php echo esc_attr( (string) $max ); ?>"<?php echo '' !== $error ? ' aria-invalid="true" aria-describedby="' . esc_attr( $id ) . '-error"' : ''; ?>>
	<?php if ( '' !== $error ) : ?>
		<p class="dxa-error" id="<?php echo esc_attr( $id ); ?>-error"><?php echo esc_html( $error ); ?></p>
	<?php endif; ?>
	<?php
};
?>
<h2 id="dxa-stage-edit"><?php esc_html_e( 'עריכת השלבים', 'diromax-portal' ); ?></h2>
<p class="description"><?php esc_html_e( 'שמות, תיאורים, סדר, הוספה והסרה של שלבים. השינוי חל על התיק הזה בלבד.', 'diromax-portal' ); ?></p>
<?php if ( 'closed' === $case->status->value ) : ?>
	<p class="dxa-muted"><?php esc_html_e( 'התיק סגור, ואי אפשר לשנות בו את השלבים.', 'diromax-portal' ); ?></p>
<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="form-stages" class="dxa-stage-edit">
		<input type="hidden" name="action" value="dx_portal_edit_stages">
		<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
		<?php wp_nonce_field( 'dx_portal_edit_stages_' . $case->id ); ?>
		<?php // The first submit button is what Enter in a field presses: saving, not moving a stage. ?>
		<p class="dxa-budget__top"><button type="submit" class="button button-primary"><?php esc_html_e( 'שמירת השלבים', 'diromax-portal' ); ?></button></p>
		<?php $dx_edit->print_error( 'stages' ); ?>
		<div class="dxa-scroll"><table class="widefat dxa-table dxa-stage-edit__table">
			<caption class="screen-reader-text"><?php esc_html_e( 'שלבי התיק', 'diromax-portal' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'שלב', 'diromax-portal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'שם', 'diromax-portal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'תיאור ללקוח', 'diromax-portal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'סדר', 'diromax-portal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'הסרה', 'diromax-portal' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $dx_ids as $dx_place => $dx_id ) : ?>
					<?php $dx_name = $dx_set->name( $dx_id ); ?>
					<tr>
						<td class="dxa-stage-edit__n"><?php echo esc_html( Stages::pad( $dx_place + 1 ) ); ?></td>
						<th scope="row">
							<?php
							/* translators: %s: stage number. */
							$dx_stage_input( $dx_id . '.name', $dx_name, sprintf( __( 'שם שלב %s', 'diromax-portal' ), Stages::pad( $dx_place + 1 ) ), Stages::NAME_MAX );
							?>
						</th>
						<td>
							<?php
							/* translators: %s: stage name. */
							$dx_stage_input( $dx_id . '.about', $dx_set->about( $dx_id ), sprintf( __( 'תיאור ללקוח: %s', 'diromax-portal' ), $dx_name ), Stages::ABOUT_MAX );
							?>
						</td>
						<td>
							<span class="dxa-budget__moves">
								<?php if ( $dx_place > 0 ) : ?>
									<button type="submit" class="button button-small" name="move" value="<?php echo esc_attr( $dx_id . ':up' ); ?>"><span aria-hidden="true">↑</span><span class="screen-reader-text">
									<?php
									/* translators: %s: stage name. */
									echo esc_html( sprintf( __( 'להקדים: %s', 'diromax-portal' ), $dx_name ) );
									?>
									</span></button>
								<?php endif; ?>
								<?php if ( $dx_place < $dx_count - 1 ) : ?>
									<button type="submit" class="button button-small" name="move" value="<?php echo esc_attr( $dx_id . ':down' ); ?>"><span aria-hidden="true">↓</span><span class="screen-reader-text">
									<?php
									/* translators: %s: stage name. */
									echo esc_html( sprintf( __( 'לדחות: %s', 'diromax-portal' ), $dx_name ) );
									?>
									</span></button>
								<?php endif; ?>
							</span>
						</td>
						<td>
							<?php if ( $dx_count > 1 ) : ?>
								<label><input type="checkbox" name="stages[<?php echo esc_attr( (string) $dx_id ); ?>][remove]" value="1"<?php checked( $dx_edit->old( $dx_id . '.remove' ), '1' ); ?>> <?php esc_html_e( 'להסיר', 'diromax-portal' ); ?><span class="screen-reader-text"> <?php echo esc_html( $dx_name ); ?></span></label>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<?php if ( $dx_count < Stages::MAX ) : ?>
				<tbody class="dxa-budget__new">
					<tr>
						<td class="dxa-stage-edit__n"><span aria-hidden="true">+</span></td>
						<th scope="row"><?php $dx_stage_input( 'add.name', '', __( 'שם השלב החדש', 'diromax-portal' ), Stages::NAME_MAX ); ?></th>
						<td><?php $dx_stage_input( 'add.about', '', __( 'תיאור השלב החדש ללקוח', 'diromax-portal' ), Stages::ABOUT_MAX ); ?></td>
						<td colspan="2"><small class="dxa-muted"><?php esc_html_e( 'שלב חדש נוסף בסוף. אחרי השמירה אפשר להזיז אותו.', 'diromax-portal' ); ?></small></td>
					</tr>
				</tbody>
			<?php endif; ?>
		</table></div>
		<p class="description"><?php esc_html_e( 'בשלב שמסירים, הצילומים, אבני הדרך והתשלומים שלו עוברים לשלב שלפניו (לשלב שאחריו, אם זה הראשון). עדכונים שכבר פורסמו נשארים עם השם הקודם.', 'diromax-portal' ); ?></p>
		<?php submit_button( __( 'שמירת השלבים', 'diromax-portal' ) ); ?>
	</form>
<?php endif; ?>

<h2><?php esc_html_e( 'סטטוס התיק', 'diromax-portal' ); ?></h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-inline">
	<input type="hidden" name="action" value="dx_portal_case_status">
	<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
	<?php wp_nonce_field( 'dx_portal_case_status_' . $case->id ); ?>
	<label for="dxa-status"><?php esc_html_e( 'סטטוס', 'diromax-portal' ); ?></label>
	<select id="dxa-status" name="status">
		<?php foreach ( $view['statuses'] as $value => $label ) : ?>
			<option value="<?php echo esc_attr( (string) $value ); ?>"<?php selected( $case->status->value, $value ); ?>><?php echo esc_html( (string) $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<button type="submit" class="button"><?php esc_html_e( 'עדכון סטטוס', 'diromax-portal' ); ?></button>
</form>

<?php if ( null !== $view['purge'] ) : ?>
	<?php
	$dx_purge  = $view['purge'];
	$dx_delete = new Form( $view['flash'], 'delete' );
	?>
	<div class="dxa-danger" id="dxa-delete">
		<h2><?php esc_html_e( 'מחיקת התיק לצמיתות', 'diromax-portal' ); ?></h2>
		<p><strong><?php esc_html_e( 'אי אפשר לשחזר.', 'diromax-portal' ); ?></strong> <?php esc_html_e( 'יימחקו:', 'diromax-portal' ); ?></p>
		<ul class="dxa-purge">
			<li>
				<?php
				/* translators: %d: number of ledger entries. */
				echo esc_html( sprintf( _n( '%d תנועה כספית, התקציב, העדכונים וההחלטות', '%d תנועות כספיות, התקציב, העדכונים וההחלטות', $dx_purge['entries'], 'diromax-portal' ), $dx_purge['entries'] ) );
				?>
			</li>
			<li>
				<?php
				/* translators: 1: documents, 2: photos, 3: messages. */
				echo esc_html( sprintf( __( '%1$d מסמכים, %2$d צילומים ו-%3$d הודעות', 'diromax-portal' ), $dx_purge['documents'], $dx_purge['photos'], $dx_purge['messages'] ) );
				?>
			</li>
			<?php if ( array() === $dx_purge['accounts'] ) : ?>
				<li><?php esc_html_e( 'אין חשבונות לקוח שיימחקו: לכל הלקוחות בתיק יש תיק נוסף, או שאין לקוחות.', 'diromax-portal' ); ?></li>
			<?php else : ?>
				<li>
					<?php esc_html_e( 'חשבונות הלקוח האלה, כי אין להם תיק אחר:', 'diromax-portal' ); ?>
					<ul>
						<?php foreach ( $dx_purge['accounts'] as $dx_account ) : ?>
							<li><?php echo esc_html( $dx_account['name'] ); ?> <span dir="ltr">&lt;<?php echo esc_html( $dx_account['email'] ); ?>&gt;</span></li>
						<?php endforeach; ?>
					</ul>
				</li>
			<?php endif; ?>
		</ul>
		<p class="description"><?php esc_html_e( 'חשבונות של אנשי צוות לא נמחקים לעולם. ביומן הפעולות נשאר רק מי מחק את התיק ומתי. רשומות כספיות חייבות לפעמים בשמירה לפי חוק: לפני המחיקה מורידים את ה-CSV ושומרים את הדוח.', 'diromax-portal' ); ?>
			<a href="
			<?php
			echo esc_url(
				wp_nonce_url(
					add_query_arg(
						array(
							'action'  => 'dx_portal_export',
							'case_id' => $case->id,
						),
						admin_url( 'admin-post.php' )
					),
					'dx_portal_export_' . $case->id
				)
			);
			?>
			"><?php esc_html_e( 'הורדת כל התנועות ל-CSV', 'diromax-portal' ); ?></a>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-inline" id="form-delete">
			<input type="hidden" name="action" value="dx_portal_delete_case">
			<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
			<?php wp_nonce_field( 'dx_portal_delete_case_' . $case->id ); ?>
			<label for="dxa-confirm">
				<?php
				/* translators: %s: case number. */
				echo esc_html( sprintf( __( 'לאישור, מקלידים את מספר התיק: %s', 'diromax-portal' ), $case->number ) );
				?>
			</label>
			<input type="text" id="dxa-confirm" name="confirm" autocomplete="off" dir="ltr"<?php echo '' !== $dx_delete->error( 'confirm' ) ? ' aria-invalid="true" aria-describedby="dxa-confirm-error"' : ''; ?>>
			<button type="submit" class="button button-link-delete"><?php esc_html_e( 'מחיקה לצמיתות', 'diromax-portal' ); ?></button>
			<?php if ( '' !== $dx_delete->error( 'confirm' ) ) : ?>
				<p class="dxa-error" id="dxa-confirm-error"><?php esc_html_e( 'מספר התיק לא תואם. התיק לא נמחק.', 'diromax-portal' ); ?></p>
			<?php endif; ?>
		</form>
	</div>
<?php endif; ?>

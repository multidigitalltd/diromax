<?php
/**
 * Admin tab "כספים" (spec 30): four numbers, the next payments, and the
 * payments made with their receipts. One "+ תשלום" form for every kind.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed>             $view
 * @var \Diromax\Portal\Data\CaseRecord $case
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Admin;
use Diromax\Portal\Admin\BudgetSelect;
use Diromax\Portal\Admin\Form;
use Diromax\Portal\Domain\CaseStatus;
use Diromax\Portal\Domain\EntryType;
use Diromax\Portal\Domain\Money;
use Diromax\Portal\Domain\PayTo;
use Diromax\Portal\Service\Labels;

defined( 'ABSPATH' ) || exit;

$board  = $view['board'];
$flash  = $view['flash'];
$open   = is_array( $flash ) && 'error' === $flash['type'] ? $flash['form'] : '';
$closed = CaseStatus::Closed === $case->status;
$form   = new Form( $flash, 'entry' );
$row    = null;
$prefix = 'dxa-new';
$tiles  = array(
	array( __( 'תקציב', 'diromax-portal' ), $board['tiles']['budget'] ),
	array( __( 'שולם', 'diromax-portal' ), $board['tiles']['paid'] ),
	array( __( 'צפוי לתשלום', 'diromax-portal' ), $board['tiles']['next'] ),
	array( __( 'נשאר בתקציב', 'diromax-portal' ), $board['tiles']['left'] ),
);
$hidden = static function ( string $action, int $case_id, int $entry_id, string $field = 'entry_id' ): void {
	?>
	<input type="hidden" name="action" value="<?php echo esc_attr( 'dx_portal_' . $action ); ?>">
	<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case_id ); ?>">
	<input type="hidden" name="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( (string) $entry_id ); ?>">
	<?php
	wp_nonce_field( 'dx_portal_' . $action . '_' . $case_id );
};
$adding = ( array() === $board['next'] && array() === $board['done'] ) || $form->failed() || ! empty( $view['adding'] );
?>
<datalist id="dxa-payees">
	<?php foreach ( $view['payees'] as $payee ) : ?>
		<option value="<?php echo esc_attr( $payee ); ?>"></option>
	<?php endforeach; ?>
</datalist>

<ul class="dxa-tiles dxa-tiles--money" aria-label="<?php esc_attr_e( 'סיכום', 'diromax-portal' ); ?>">
	<?php foreach ( $tiles as [ $label, $amount ] ) : ?>
		<li>
			<span class="dxa-tiles__k"><?php echo esc_html( $label ); ?></span>
			<span class="dxa-tiles__v" dir="ltr"><?php echo esc_html( Money::format( (int) $amount ) ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>

<details class="dxa-add" id="form-entry"<?php echo $adding ? ' open' : ''; ?><?php echo ! empty( $view['adding'] ) ? ' data-dxa-focus' : ''; ?>>
	<summary><?php esc_html_e( '+ תשלום', 'diromax-portal' ); ?></summary>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="dx_portal_add_entry">
		<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
		<?php wp_nonce_field( 'dx_portal_add_entry_' . $case->id ); ?>
		<?php require __DIR__ . '/../parts/entry-fields.php'; ?>
		<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'שמירה', 'diromax-portal' ); ?></button></p>
	</form>
</details>

<h2 id="dxa-next-title"><?php esc_html_e( 'תשלומים הבאים', 'diromax-portal' ); ?></h2>
<?php if ( array() === $board['next'] ) : ?>
	<p class="dxa-muted"><?php esc_html_e( 'אין תשלומים פתוחים.', 'diromax-portal' ); ?></p>
<?php else : ?>
<ul class="dxa-due" id="dxa-next" aria-labelledby="dxa-next-title">
	<?php foreach ( $board['next'] as $item ) : ?>
		<?php
		$ledger_row = $item['row'];
		$payment    = $item['plan'];
		$item_id    = null !== $ledger_row ? $ledger_row->entry->id : (int) ( $payment['id'] ?? 0 );
		?>
		<li class="dxa-due__item" id="<?php echo esc_attr( 'dxa-next-' . $item['kind'] . '-' . $item_id ); ?>">
			<span class="dxa-due__when<?php echo $item['overdue'] ? ' dxa-due__when--late' : ''; ?>">
				<?php
				/* translators: %s: due date. */
				echo esc_html( $item['overdue'] ? sprintf( __( 'באיחור · %s', 'diromax-portal' ), $item['when'] ) : $item['when'] );
				?>
			</span>
			<span class="dxa-due__what">
				<strong><?php echo esc_html( $item['title'] ); ?></strong>
				<?php if ( '' !== $item['sub'] ) : ?>
					<span class="dxa-muted"><?php echo esc_html( $item['sub'] ); ?></span>
				<?php endif; ?>
				<?php if ( null !== $ledger_row && $ledger_row->reminders_sent > 0 ) : ?>
					<span class="dxa-muted">
						<?php
						/* translators: 1: number of reminders, 2: date of the last one. */
						echo esc_html( sprintf( __( 'תזכורות: %1$d · אחרונה %2$s', 'diromax-portal' ), $ledger_row->reminders_sent, Labels::date( $ledger_row->last_reminder_on ) ) );
						?>
					</span>
				<?php endif; ?>
			</span>
			<span class="dxa-chip dxa-chip--<?php echo esc_attr( $item['tone'] ); ?>"><?php echo esc_html( $item['chip'] ); ?></span>
			<span class="dxa-due__amount dxa-num" dir="ltr"><?php echo esc_html( Money::format( (int) $item['amount'] ) ); ?></span>
			<div class="dxa-due__actions">
				<?php if ( 'request' === $item['kind'] && null !== $ledger_row ) : ?>
					<?php
					$entry       = $ledger_row->entry;
					$settle      = new Form( $flash, 'settle-' . $item_id );
					$settle_here = (int) ( $view['settle'] ?? 0 ) === $item_id;
					?>
					<details class="dxa-due__main" id="form-settle-<?php echo esc_attr( (string) $item_id ); ?>"<?php echo 'settle-' . $item_id === $open || $settle_here ? ' open' : ''; ?><?php echo $settle_here ? ' data-dxa-focus' : ''; ?>>
						<summary><?php esc_html_e( 'שולם', 'diromax-portal' ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $entry->description ); ?></span></summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php $hidden( 'settle_request', $case->id, $item_id ); ?>
							<p><label for="<?php echo esc_attr( $settle->id( 'entry_date' ) ); ?>"><?php esc_html_e( 'תאריך התשלום', 'diromax-portal' ); ?></label>
							<input type="date" <?php echo $settle->attrs( 'entry_date' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> value="<?php echo esc_attr( (string) $view['today'] ); ?>"><?php $settle->print_error( 'entry_date' ); ?></p>
							<?php if ( PayTo::Supplier === $entry->pay_to && '' === $entry->category ) : ?>
								<p><label for="<?php echo esc_attr( $settle->id( 'category' ) ); ?>"><?php esc_html_e( 'סעיף', 'diromax-portal' ); ?></label>
								<select <?php echo $settle->attrs( 'category' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?>>
									<?php echo BudgetSelect::options( $view['budget'], '', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in BudgetSelect::options(). ?>
								</select><?php $settle->print_error( 'category' ); ?></p>
							<?php elseif ( PayTo::Diromax === $entry->pay_to ) : ?>
								<p><label for="<?php echo esc_attr( $settle->id( 'method' ) ); ?>"><?php esc_html_e( 'אמצעי תשלום', 'diromax-portal' ); ?></label>
								<select <?php echo $settle->attrs( 'method' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?>>
									<?php foreach ( Labels::methods() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select></p>
							<?php endif; ?>
							<p><label for="<?php echo esc_attr( $settle->id( 'reference' ) ); ?>"><?php esc_html_e( 'אסמכתא', 'diromax-portal' ); ?></label>
							<input type="text" dir="ltr" <?php echo $settle->attrs( 'reference' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> maxlength="60"></p>
							<p><input type="checkbox" id="dxa-settle-notify-<?php echo esc_attr( (string) $item_id ); ?>" name="notify" value="1" checked> <label for="dxa-settle-notify-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'לעדכן את הלקוח במייל', 'diromax-portal' ); ?></label></p>
							<p><button type="submit" class="button button-primary"><?php esc_html_e( 'נרשם כשולם', 'diromax-portal' ); ?></button></p>
						</form>
					</details>
					<?php if ( $entry->visible && $ledger_row->last_reminder_on !== $view['today'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-inline">
							<?php $hidden( 'send_reminder', $case->id, $item_id ); ?>
							<button type="submit" class="button"><?php esc_html_e( 'תזכורת', 'diromax-portal' ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $entry->description ); ?></span></button>
						</form>
					<?php endif; ?>
					<?php require __DIR__ . '/../parts/entry-actions.php'; ?>
				<?php elseif ( 'commitment' === $item['kind'] && null !== $ledger_row ) : ?>
					<?php $pay = new Form( $flash, 'pay-' . $item_id ); ?>
					<details class="dxa-due__main" id="form-pay-<?php echo esc_attr( (string) $item_id ); ?>"<?php echo 'pay-' . $item_id === $open ? ' open' : ''; ?>>
						<summary><?php esc_html_e( 'שולם', 'diromax-portal' ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $ledger_row->entry->description ); ?></span></summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php $hidden( 'pay_commitment', $case->id, $item_id ); ?>
							<p><label for="<?php echo esc_attr( $pay->id( 'entry_date' ) ); ?>"><?php esc_html_e( 'תאריך התשלום', 'diromax-portal' ); ?></label>
							<input type="date" <?php echo $pay->attrs( 'entry_date' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> value="<?php echo esc_attr( $pay->old( 'entry_date', (string) $view['today'] ) ); ?>" max="<?php echo esc_attr( (string) $view['today'] ); ?>" required><?php $pay->print_error( 'entry_date' ); ?></p>
							<p><input type="checkbox" id="dxa-pay-notify-<?php echo esc_attr( (string) $item_id ); ?>" name="notify" value="1"> <label for="dxa-pay-notify-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'לעדכן את הלקוח במייל', 'diromax-portal' ); ?></label></p>
							<p><button type="submit" class="button button-primary"><?php esc_html_e( 'נרשם כשולם', 'diromax-portal' ); ?></button></p>
						</form>
					</details>
					<?php require __DIR__ . '/../parts/entry-actions.php'; ?>
				<?php elseif ( 'plan' === $item['kind'] && null !== $payment && ! $closed ) : ?>
					<?php if ( 'draft' === $payment['state'] ) : ?>
						<a class="button" href="<?php echo esc_url( Admin::case_url( $case->id, 'plan' ) . '#form-approve' . $item_id ); ?>"><?php esc_html_e( 'אישור ושליחה', 'diromax-portal' ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $item['title'] ); ?></span></a>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-inline">
							<?php $hidden( 'plan_draft', $case->id, $item_id, 'payment_id' ); ?>
							<button type="submit" class="button"><?php esc_html_e( 'הכנת דרישה', 'diromax-portal' ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $item['title'] ); ?></span></button>
						</form>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
<?php endif; ?>

<h2 id="dxa-done-title"><?php esc_html_e( 'תשלומים שבוצעו', 'diromax-portal' ); ?></h2>
<?php if ( array() === $board['done'] ) : ?>
	<p class="dxa-muted"><?php esc_html_e( 'עדיין לא נרשמו תשלומים.', 'diromax-portal' ); ?></p>
<?php else : ?>
	<?php
	/* translators: 1: rows shown, 2: all rows. Filled in by the browser. */
	$filter_count = __( 'מוצגים %1$d מתוך %2$d', 'diromax-portal' );
	$chips        = array(
		''         => __( 'הכל', 'diromax-portal' ),
		'supplier' => __( 'לספקים', 'diromax-portal' ),
		'client'   => __( 'מהלקוח', 'diromax-portal' ),
		'closed'   => __( 'דרישות שנסגרו', 'diromax-portal' ),
		'voided'   => __( 'מבוטלים', 'diromax-portal' ),
	);
	?>
<div class="dxa-filterbar" data-dxa-filter="dxa-ledger-table" data-dxa-count="<?php echo esc_attr( $filter_count ); ?>" hidden>
	<fieldset class="dxa-chips" data-dxa-filter-type>
		<legend class="screen-reader-text"><?php esc_html_e( 'הצגה', 'diromax-portal' ); ?></legend>
		<?php foreach ( $chips as $chip_value => $chip_label ) : ?>
			<?php $chip_id = 'dxa-filter-type-' . ( '' === $chip_value ? 'all' : $chip_value ); ?>
			<input type="radio" name="dxa_filter_type" id="<?php echo esc_attr( $chip_id ); ?>" value="<?php echo esc_attr( $chip_value ); ?>"<?php checked( '', $chip_value ); ?>>
			<label for="<?php echo esc_attr( $chip_id ); ?>"><?php echo esc_html( $chip_label ); ?></label>
		<?php endforeach; ?>
	</fieldset>
	<p class="dxa-field dxa-filterbar__search">
		<label for="dxa-filter-text" class="screen-reader-text"><?php esc_html_e( 'חיפוש בתשלומים', 'diromax-portal' ); ?></label>
		<input type="search" id="dxa-filter-text" data-dxa-filter-text placeholder="<?php esc_attr_e( 'חיפוש', 'diromax-portal' ); ?>">
	</p>
	<p class="dxa-muted dxa-filterbar__count" data-dxa-filter-count aria-live="polite"></p>
</div>
<div class="dxa-scroll"><table class="widefat dxa-table dxa-ledger" id="dxa-ledger-table" aria-labelledby="dxa-done-title">
	<thead><tr>
		<th scope="col"><?php esc_html_e( 'תאריך', 'diromax-portal' ); ?></th>
		<th scope="col"><?php esc_html_e( 'על מה', 'diromax-portal' ); ?></th>
		<th scope="col"><?php esc_html_e( 'סעיף', 'diromax-portal' ); ?></th>
		<th scope="col"><?php esc_html_e( 'סכום', 'diromax-portal' ); ?></th>
		<th scope="col"><?php esc_html_e( 'קבלה', 'diromax-portal' ); ?></th>
		<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'פעולות', 'diromax-portal' ); ?></span></th>
	</tr></thead>
	<tbody>
	<?php foreach ( $board['done'] as [ 'row' => $ledger_row, 'group' => $group ] ) : ?>
		<?php
		$entry    = $ledger_row->entry;
		$document = null === $entry->document_id ? null : ( $view['documents'][ $entry->document_id ] ?? null );
		$extra    = in_array( $group, array( 'closed', 'voided' ), true );
		$sign     = EntryType::Payment === $entry->type ? '+ ' : '';
		?>
		<tr class="<?php echo esc_attr( trim( ( $entry->voided ? 'dxa-voided ' : '' ) . ( 'client' === $group ? 'dxa-ledger__in' : '' ) ) ); ?>" data-dxa-row="<?php echo esc_attr( $group ); ?>"<?php echo $extra ? ' data-dxa-extra' : ''; ?>>
			<td dir="ltr" class="dxa-num"><?php echo esc_html( Labels::date( $entry->entry_date ) ); ?></td>
			<td>
				<strong><?php echo esc_html( $entry->description ); ?></strong>
				<?php if ( '' !== $entry->payee ) : ?>
					<span class="dxa-muted"><?php echo esc_html( '· ' . $entry->payee ); ?></span>
				<?php endif; ?>
				<?php if ( 'supplier' !== $group ) : ?>
					<span class="dxa-chip"><?php echo esc_html( 'closed' === $group ? __( 'דרישה ששולמה', 'diromax-portal' ) : Labels::entry_tag( $entry ) ); ?></span>
				<?php endif; ?>
				<?php if ( ! $entry->visible ) : ?>
					<span class="dxa-chip dxa-chip--muted"><?php esc_html_e( 'פנימי', 'diromax-portal' ); ?></span>
				<?php endif; ?>
				<?php if ( $entry->voided ) : ?>
					<br><span class="dxa-error">
						<?php
						/* translators: %s: reason. */
						echo esc_html( sprintf( __( 'בוטל: %s', 'diromax-portal' ), $ledger_row->void_reason ) );
						?>
					</span>
				<?php endif; ?>
				<?php if ( '' !== $ledger_row->internal_note ) : ?>
					<br><span class="dxa-note"><?php echo esc_html( $ledger_row->internal_note ); ?></span>
				<?php endif; ?>
			</td>
			<td><?php echo esc_html( EntryType::Expense === $entry->type || '' !== $entry->category ? Labels::budget_line( $view['budget'], $entry->category ) : '—' ); ?></td>
			<td dir="ltr" class="dxa-num"><?php echo esc_html( $sign . Money::format( $entry->total ) ); ?></td>
			<td>
				<?php if ( null !== $document ) : ?>
					<a href="
					<?php
					echo esc_url(
						wp_nonce_url(
							add_query_arg(
								array(
									'action'      => 'dx_portal_download',
									'document_id' => $document->id,
								),
								admin_url( 'admin-post.php' )
							),
							'dx_portal_download_' . $document->id
						)
					);
					?>
									"><?php echo esc_html( $document->title ); ?></a>
				<?php else : ?>
					<span class="dxa-muted" aria-hidden="true">—</span>
				<?php endif; ?>
			</td>
			<td class="dxa-actions">
				<?php if ( ! $extra ) : ?>
					<?php require __DIR__ . '/../parts/entry-actions.php'; ?>
				<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table></div>
<?php endif; ?>

<p class="dxa-links">
	<a href="<?php echo esc_url( Admin::case_url( $case->id, 'budget' ) ); ?>"><?php esc_html_e( 'תקציב לפי סעיפים', 'diromax-portal' ); ?></a>
	<a href="<?php echo esc_url( Admin::case_url( $case->id, 'plan' ) ); ?>"><?php esc_html_e( 'תוכנית התשלומים', 'diromax-portal' ); ?></a>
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
	"><?php esc_html_e( 'ייצוא CSV', 'diromax-portal' ); ?></a>
</p>

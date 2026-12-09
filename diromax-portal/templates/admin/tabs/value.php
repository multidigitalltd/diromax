<?php
/**
 * Admin tab: what the property is worth, estimate by estimate (spec 38).
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed>             $view
 * @var \Diromax\Portal\Data\CaseRecord $case
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Form;
use Diromax\Portal\Domain\Money;
use Diromax\Portal\Service\Labels;

defined( 'ABSPATH' ) || exit;

$estimates = (array) $view['value']['rows'];
$growth    = $view['value']['growth'];
$closed    = (bool) $view['closed'];
$adding    = new Form( $view['flash'], 'value' );

/**
 * Hidden fields every estimate form carries.
 *
 * @param string $action  Action key, without the prefix.
 * @param int    $case_id Case.
 * @param int    $id      Estimate, 0 for a new one.
 */
$dx_value_hidden = static function ( string $action, int $case_id, int $id = 0 ): void {
	?>
	<input type="hidden" name="action" value="<?php echo esc_attr( 'dx_portal_' . $action ); ?>">
	<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case_id ); ?>">
	<?php if ( 0 !== $id ) : ?>
		<input type="hidden" name="value_id" value="<?php echo esc_attr( (string) $id ); ?>">
	<?php endif; ?>
	<?php
	wp_nonce_field( 'dx_portal_' . $action . '_' . $case_id );
};

/**
 * The fields of an estimate, new or existing.
 *
 * @param Form                      $form     Form helper.
 * @param array<string, mixed>|null $estimate Estimate being edited.
 * @param string                    $today    Y-m-d.
 */
$dx_value_fields = static function ( Form $form, ?array $estimate, string $today ): void {
	$amount = null === $estimate ? '' : Money::plain( (int) $estimate['amount'] );
	?>
	<p class="dxa-field">
		<label for="<?php echo esc_attr( $form->id( 'valued_on' ) ); ?>"><?php esc_html_e( 'תאריך ההערכה', 'diromax-portal' ); ?></label>
		<input type="date" <?php echo $form->attrs( 'valued_on' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> value="<?php echo esc_attr( $form->old( 'valued_on', (string) ( $estimate['valued_on'] ?? $today ) ) ); ?>" max="<?php echo esc_attr( $today ); ?>" required>
		<?php $form->print_error( 'valued_on' ); ?>
	</p>
	<p class="dxa-field">
		<label for="<?php echo esc_attr( $form->id( 'amount' ) ); ?>"><?php esc_html_e( 'שווי הנכס (₪)', 'diromax-portal' ); ?></label>
		<input type="text" inputmode="decimal" <?php echo $form->attrs( 'amount' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> value="<?php echo esc_attr( $form->old( 'amount', $amount ) ); ?>" dir="ltr" required>
		<?php $form->print_error( 'amount' ); ?>
	</p>
	<p class="dxa-field">
		<label for="<?php echo esc_attr( $form->id( 'source' ) ); ?>"><?php esc_html_e( 'לפי (רשות)', 'diromax-portal' ); ?></label>
		<input type="text" <?php echo $form->attrs( 'source' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> value="<?php echo esc_attr( $form->old( 'source', (string) ( $estimate['source'] ?? '' ) ) ); ?>" maxlength="120" placeholder="<?php esc_attr_e( 'לדוגמה: שמאי מקרקעין, הערכת שוק', 'diromax-portal' ); ?>">
		<?php $form->print_error( 'source' ); ?>
	</p>
	<p class="dxa-field dxa-field--wide">
		<label for="<?php echo esc_attr( $form->id( 'note' ) ); ?>"><?php esc_html_e( 'הערה (רשות)', 'diromax-portal' ); ?></label>
		<input type="text" <?php echo $form->attrs( 'note' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> value="<?php echo esc_attr( $form->old( 'note', (string) ( $estimate['note'] ?? '' ) ) ); ?>" maxlength="300">
		<?php $form->print_error( 'note' ); ?>
	</p>
	<p class="dxa-field dxa-field--wide">
		<label><input type="checkbox" name="visible" value="1"<?php checked( $form->failed() ? '1' === $form->old( 'visible' ) : (bool) ( $estimate['visible'] ?? true ) ); ?>> <?php esc_html_e( 'הלקוח רואה את ההערכה', 'diromax-portal' ); ?></label>
	</p>
	<p class="dxa-field dxa-field--wide">
		<label><input type="checkbox" name="notify" value="1"<?php checked( $form->failed() && '1' === $form->old( 'notify' ) ); ?>> <?php esc_html_e( 'לעדכן את הלקוח במייל (כשהוא רואה אותה)', 'diromax-portal' ); ?></label>
	</p>
	<?php
};
?>

<?php if ( null !== $growth && count( $estimates ) > 1 ) : ?>
	<p class="dxa-value-growth">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: first value, 2: latest value, 3: percent. */
				__( 'מ-%1$s ל-%2$s (%3$s%%)', 'diromax-portal' ),
				Money::format( (int) $growth['first']['amount'] ),
				Money::format( (int) $growth['latest']['amount'] ),
				( $growth['percent'] > 0 ? '+' : '' ) . $growth['percent']
			)
		);
		?>
	</p>
<?php endif; ?>

<?php if ( ! $closed ) : ?>
	<details class="dxa-box dxa-box--add" id="form-value"<?php echo array() === $estimates || $adding->failed() || ! empty( $view['adding'] ) ? ' open' : ''; ?><?php echo ! empty( $view['adding'] ) ? ' data-dxa-focus' : ''; ?>>
		<summary><h2><?php esc_html_e( 'הערכת שווי חדשה', 'diromax-portal' ); ?></h2></summary>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-entry">
			<?php $dx_value_hidden( 'add_value', $case->id ); ?>
			<?php $dx_value_fields( $adding, null, (string) $view['today'] ); ?>
			<p class="submit dxa-field--wide"><button type="submit" class="button button-primary"><?php esc_html_e( 'שמירת ההערכה', 'diromax-portal' ); ?></button></p>
		</form>
	</details>
<?php else : ?>
	<p class="dxa-muted"><?php esc_html_e( 'התיק סגור, ולכן אי אפשר לשנות את הערכות השווי.', 'diromax-portal' ); ?></p>
<?php endif; ?>

<?php if ( array() === $estimates ) : ?>
	<p class="dxa-muted"><?php esc_html_e( 'עדיין אין הערכות שווי. הערכה ראשונה, של המצב לפני העבודה, היא נקודת ההתחלה של הגרף שהלקוח רואה.', 'diromax-portal' ); ?></p>
<?php else : ?>
	<table class="widefat striped dxa-values">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'תאריך', 'diromax-portal' ); ?></th>
				<th scope="col"><?php esc_html_e( 'שווי', 'diromax-portal' ); ?></th>
				<th scope="col"><?php esc_html_e( 'לפי', 'diromax-portal' ); ?></th>
				<th scope="col"><?php esc_html_e( 'הערה', 'diromax-portal' ); ?></th>
				<th scope="col"><?php esc_html_e( 'ללקוח', 'diromax-portal' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'פעולות', 'diromax-portal' ); ?></span></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( array_reverse( $estimates ) as $estimate ) : ?>
				<?php
				$value_id = (int) $estimate['id'];
				$editing  = new Form( $view['flash'], 'value' . $value_id );
				?>
				<tr id="<?php echo esc_attr( 'dxa-value-' . $value_id ); ?>">
					<td><?php echo esc_html( Labels::date( (string) $estimate['valued_on'] ) ); ?></td>
					<td class="dxa-num"><?php echo esc_html( Money::format( (int) $estimate['amount'] ) ); ?></td>
					<td><?php echo esc_html( (string) $estimate['source'] ); ?></td>
					<td><?php echo esc_html( (string) $estimate['note'] ); ?></td>
					<td><?php echo esc_html( $estimate['visible'] ? __( 'גלוי', 'diromax-portal' ) : __( 'פנימי', 'diromax-portal' ) ); ?></td>
					<td>
						<?php if ( ! $closed ) : ?>
							<details class="dxa-box" id="<?php echo esc_attr( 'form-value' . $value_id ); ?>"<?php echo $editing->failed() ? ' open' : ''; ?>>
								<summary>
									<?php esc_html_e( 'עריכה', 'diromax-portal' ); ?>
									<span class="screen-reader-text"><?php echo esc_html( ': ' . Labels::date( (string) $estimate['valued_on'] ) ); ?></span>
								</summary>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-entry">
									<?php $dx_value_hidden( 'update_value', $case->id, $value_id ); ?>
									<?php $dx_value_fields( $editing, $estimate, (string) $view['today'] ); ?>
									<p class="submit dxa-field--wide"><button type="submit" class="button button-primary"><?php esc_html_e( 'שמירת ההערכה', 'diromax-portal' ); ?></button></p>
								</form>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-inline">
									<?php $dx_value_hidden( 'delete_value', $case->id, $value_id ); ?>
									<button type="submit" class="button button-link-delete" data-dxa-confirm="<?php esc_attr_e( 'למחוק את הערכת השווי?', 'diromax-portal' ); ?>"><?php esc_html_e( 'מחיקה', 'diromax-portal' ); ?></button>
								</form>
							</details>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

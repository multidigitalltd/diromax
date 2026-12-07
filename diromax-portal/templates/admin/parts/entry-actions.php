<?php
/**
 * Edit and void forms of one ledger entry, for the money tab.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed>             $view
 * @var \Diromax\Portal\Data\CaseRecord $case
 * @var \Diromax\Portal\Data\LedgerRow  $ledger_row
 * @var string                           $open
 * @var array{type: string, message: string, fields: array<string, string>, old: array<string, string>, form: string}|null $flash
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Form;

defined( 'ABSPATH' ) || exit;

$entry_id = $ledger_row->entry->id;
$what     = $ledger_row->entry->description;
$form     = new Form( $flash, 'entry-' . $entry_id );
$row      = $ledger_row;
$prefix   = 'dxa-e' . $entry_id;
$void     = new Form( $flash, 'void-' . $entry_id );
?>
<details id="form-entry-<?php echo esc_attr( (string) $entry_id ); ?>"<?php echo 'entry-' . $entry_id === $open ? ' open' : ''; ?>>
	<summary><?php esc_html_e( 'עריכה', 'diromax-portal' ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $what ); ?></span></summary>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dx_portal_update_entry">
		<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
		<input type="hidden" name="entry_id" value="<?php echo esc_attr( (string) $entry_id ); ?>">
		<?php wp_nonce_field( 'dx_portal_update_entry_' . $case->id ); ?>
		<?php require __DIR__ . '/entry-fields.php'; ?>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'שמירה', 'diromax-portal' ); ?></button></p>
	</form>
</details>
<details id="form-void-<?php echo esc_attr( (string) $entry_id ); ?>"<?php echo 'void-' . $entry_id === $open ? ' open' : ''; ?>>
	<summary><?php esc_html_e( 'ביטול', 'diromax-portal' ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $what ); ?></span></summary>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dx_portal_void_entry">
		<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
		<input type="hidden" name="entry_id" value="<?php echo esc_attr( (string) $entry_id ); ?>">
		<?php wp_nonce_field( 'dx_portal_void_entry_' . $case->id ); ?>
		<p><label for="<?php echo esc_attr( $void->id( 'reason' ) ); ?>"><?php esc_html_e( 'סיבת הביטול', 'diromax-portal' ); ?></label>
		<input type="text" <?php echo $void->attrs( 'reason' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> maxlength="200" required><?php $void->print_error( 'reason' ); ?></p>
		<p><input type="checkbox" id="dxa-void-notify-<?php echo esc_attr( (string) $entry_id ); ?>" name="notify" value="1"> <label for="dxa-void-notify-<?php echo esc_attr( (string) $entry_id ); ?>"><?php esc_html_e( 'לעדכן את הלקוח במייל', 'diromax-portal' ); ?></label></p>
		<p><button type="submit" class="button button-link-delete"><?php esc_html_e( 'ביטול התשלום', 'diromax-portal' ); ?></button></p>
	</form>
</details>

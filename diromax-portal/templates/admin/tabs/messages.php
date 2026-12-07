<?php
/**
 * Admin tab: the conversation with the clients of the case (spec 17.3,
 * 18.1): their messages from the portal and their email replies, the
 * team's answers, and the form to answer. The open conversation comes
 * first; closed ones are folded under it (spec 29).
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed>             $view
 * @var \Diromax\Portal\Data\CaseRecord $case
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Form;
use Diromax\Portal\Service\MessageService;

defined( 'ABSPATH' ) || exit;

$form       = new Form( $view['flash'], 'message' );
$dx_chat    = (array) $view['chat'];
$dx_open    = (array) $dx_chat['open'];
$dx_closed  = (array) $dx_chat['closed'];
$dx_reasons = array(
	'type'        => __( 'סוג קובץ שלא מתקבל', 'diromax-portal' ),
	'too_large'   => __( 'גדול מדי', 'diromax-portal' ),
	'not_allowed' => __( 'השולח צופה בתיק ולא מעלה מסמכים', 'diromax-portal' ),
	'storage'     => __( 'השמירה נכשלה', 'diromax-portal' ),
);
?>
<section aria-labelledby="dxa-messages-title">
	<h2 id="dxa-messages-title"><?php esc_html_e( 'שיחה עם הלקוחות', 'diromax-portal' ); ?></h2>
	<p class="description">
		<?php
		if ( $view['enabled'] ) {
			esc_html_e( 'הודעות שהלקוחות כותבים באזור האישי, ותשובות שלהם למיילים מהאזור האישי, נשמרות כאן וגם מגיעות אליך במייל. קבצים שצורפו נשמרים במסמכי התיק.', 'diromax-portal' );
		} else {
			esc_html_e( 'הודעות שהלקוחות כותבים באזור האישי נשמרות כאן וגם מגיעות אליך במייל. קבלת תשובות במייל לתוך התיק עדיין לא הוגדרה באתר.', 'diromax-portal' );
		}
		?>
	</p>

	<?php if ( array() === $dx_open ) : ?>
		<p class="dxa-chat-empty"><?php echo esc_html( array() === $dx_closed ? __( 'עדיין אין הודעות בתיק.', 'diromax-portal' ) : __( 'אין שיחה פתוחה. הודעה חדשה, מכאן או מהלקוח, תפתח שיחה חדשה.', 'diromax-portal' ) ); ?></p>
	<?php else : ?>
		<?php
		$dx_list    = $dx_open;
		$dx_heading = 'h3';
		require __DIR__ . '/../parts/message-list.php';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-chat-close">
			<input type="hidden" name="action" value="dx_portal_close_conversation">
			<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
			<input type="hidden" name="up_to" value="<?php echo esc_attr( (string) $dx_chat['up_to'] ); ?>">
			<?php wp_nonce_field( 'dx_portal_close_conversation_' . $case->id ); ?>
			<button type="submit" class="button" aria-describedby="dxa-chat-close-help"><?php esc_html_e( 'סגירת השיחה', 'diromax-portal' ); ?></button>
			<span class="description" id="dxa-chat-close-help"><?php esc_html_e( 'השיחה תעבור לשיחות הקודמות, והודעה חדשה תפתח שיחה חדשה. לא נשלח מייל.', 'diromax-portal' ); ?></span>
		</form>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxa-box" id="form-message">
		<input type="hidden" name="action" value="dx_portal_reply_message">
		<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
		<?php wp_nonce_field( 'dx_portal_reply_message_' . $case->id ); ?>
		<p class="dxa-field dxa-field--wide">
			<label for="<?php echo esc_attr( $form->id( 'body' ) ); ?>"><?php esc_html_e( 'תשובה ללקוחות התיק', 'diromax-portal' ); ?></label>
			<textarea <?php echo $form->attrs( 'body' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form::attrs(). ?> rows="5" maxlength="<?php echo esc_attr( (string) MessageService::MAX_LENGTH ); ?>" required dir="auto"><?php echo esc_textarea( $form->old( 'body' ) ); ?></textarea>
			<?php $form->print_error( 'body' ); ?>
		</p>
		<p class="description"><?php esc_html_e( 'נשלחת במייל, במלואה, לכל לקוח בתיק שמקבל מיילים, ונשמרת כאן ובאזור האישי. הלקוח יכול להשיב למייל.', 'diromax-portal' ); ?></p>
		<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'שליחה ללקוחות', 'diromax-portal' ); ?></button></p>
	</form>

	<?php if ( array() !== $dx_closed ) : ?>
		<details class="dxa-box dxa-chat-past">
			<summary><h3><?php echo esc_html( sprintf( /* translators: %d: number of conversations. */ __( 'שיחות קודמות (%d)', 'diromax-portal' ), count( $dx_closed ) ) ); ?></h3></summary>
			<?php foreach ( $dx_closed as $dx_old ) : ?>
				<details class="dxa-chat-old">
					<summary>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: date of the first message, 2: date closed, 3: number of messages. */
								__( 'שיחה מ-%1$s, נסגרה %2$s · %3$d הודעות', 'diromax-portal' ),
								$dx_old['from'],
								$dx_old['when'],
								count( $dx_old['messages'] )
							)
						);
						?>
					</summary>
					<?php
					$dx_list    = $dx_old['messages'];
					$dx_heading = 'h4';
					require __DIR__ . '/../parts/message-list.php';
					?>
					<p class="dxa-chat-closed-by">
						<?php
						echo esc_html(
							'' === $dx_old['by']
								/* translators: %s: date and time. */
								? sprintf( __( 'השיחה נסגרה %s.', 'diromax-portal' ), $dx_old['when'] )
								/* translators: 1: who, 2: the team or the client, 3: date and time. */
								: sprintf( __( 'השיחה נסגרה על ידי %1$s (%2$s), %3$s.', 'diromax-portal' ), $dx_old['by'], $dx_old['staff'] ? __( 'צוות', 'diromax-portal' ) : __( 'לקוח', 'diromax-portal' ), $dx_old['when'] )
						);
						?>
					</p>
				</details>
			<?php endforeach; ?>
		</details>
	<?php endif; ?>
</section>

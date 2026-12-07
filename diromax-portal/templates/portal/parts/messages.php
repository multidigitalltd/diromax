<?php
/**
 * Portal part: the conversation with the project manager (spec 18.1),
 * oldest first, with the form at the end. Closed conversations are folded
 * under it, and the client may close the open one (spec 29).
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

use Diromax\Portal\Service\MessageService;

defined( 'ABSPATH' ) || exit;

$dx_chat    = (array) $view['chat'];
$dx_open    = (array) $dx_chat['open'];
$dx_closed  = (array) $dx_chat['closed'];
$dx_manager = is_array( $view['manager'] ?? null ) ? (string) ( $view['manager']['name'] ?? '' ) : '';
$dx_writes  = $view['can_write'] && ! $view['is_manager'];
?>
<section class="dxp-panel" aria-labelledby="dxp-msg-title">
	<h2 id="dxp-msg-title" class="dxp-sr"><?php esc_html_e( 'הודעות', 'diromax-portal' ); ?></h2>
	<?php if ( array() === $dx_open ) : ?>
		<p class="dxp-lead">
			<?php
			echo esc_html(
				array() === $dx_closed
					? __( 'כאן כותבים למנהל הפרויקט, ורואים את התשובות שלו. גם תשובה שלך למייל מהאזור האישי מופיעה כאן.', 'diromax-portal' )
					: __( 'אין שיחה פתוחה. הודעה חדשה תפתח שיחה חדשה עם מנהל הפרויקט.', 'diromax-portal' )
			);
			?>
		</p>
	<?php else : ?>
		<?php
		$dx_list = $dx_open;
		require __DIR__ . '/chat-list.php';
		?>
		<?php if ( $dx_writes ) : ?>
			<form class="dxp-chat__close" method="post" action="<?php echo esc_url( (string) $view['self'] ); ?>">
				<input type="hidden" name="dx_step" value="close_chat">
				<input type="hidden" name="up_to" value="<?php echo esc_attr( (string) $dx_chat['up_to'] ); ?>">
				<?php wp_nonce_field( 'dx_portal_close_chat_' . (int) $view['case_id'], '_dx_nonce', false ); ?>
				<button type="submit" class="dxp-btn dxp-btn--line" aria-describedby="dxp-chat-close-help"><?php esc_html_e( 'סגירת השיחה', 'diromax-portal' ); ?></button>
				<span class="dxp-hint" id="dxp-chat-close-help"><?php esc_html_e( 'כשהנושא סגור: השיחה תעבור לשיחות הקודמות, והודעה חדשה תפתח שיחה חדשה.', 'diromax-portal' ); ?></span>
			</form>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( $dx_writes ) : ?>
		<form class="dxp-form dxp-chat__form" method="post" action="<?php echo esc_url( (string) $view['self'] ); ?>">
			<input type="hidden" name="dx_step" value="message">
			<?php wp_nonce_field( 'dx_portal_message_' . (int) $view['case_id'], '_dx_nonce', false ); ?>
			<p class="dxp-field">
				<label for="dxp-msg-body">
					<?php
					echo esc_html(
						'' !== $dx_manager
							/* translators: %s: project manager name. */
							? sprintf( __( 'הודעה ל%s', 'diromax-portal' ), $dx_manager )
							: __( 'הודעה למנהל הפרויקט', 'diromax-portal' )
					);
					?>
				</label>
				<textarea id="dxp-msg-body" name="body" rows="5" maxlength="<?php echo esc_attr( (string) MessageService::MAX_LENGTH ); ?>" required dir="auto" aria-describedby="dxp-msg-help"></textarea>
				<span class="dxp-hint" id="dxp-msg-help"><?php esc_html_e( 'מנהל הפרויקט יקבל את ההודעה במייל, והתשובה תגיע אליך במייל וגם לכאן. מסמכים מעלים בלשונית „הסכם ומסמכים”.', 'diromax-portal' ); ?></span>
			</p>
			<button type="submit" class="dxp-btn dxp-btn--orange"><?php esc_html_e( 'שליחה', 'diromax-portal' ); ?></button>
		</form>
	<?php endif; ?>

	<?php if ( array() !== $dx_closed ) : ?>
		<details class="dxp-chat__past">
			<summary><?php echo esc_html( sprintf( /* translators: %d: number of conversations. */ __( 'שיחות קודמות (%d)', 'diromax-portal' ), count( $dx_closed ) ) ); ?></summary>
			<?php foreach ( $dx_closed as $dx_old ) : ?>
				<details class="dxp-chat__old">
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
					$dx_list = $dx_old['messages'];
					require __DIR__ . '/chat-list.php';
					?>
					<p class="dxp-chat__closed-by">
						<?php
						echo esc_html(
							'' === $dx_old['by']
								/* translators: %s: date and time. */
								? sprintf( __( 'השיחה נסגרה %s.', 'diromax-portal' ), $dx_old['when'] )
								/* translators: 1: who, 2: date and time. */
								: sprintf( __( 'השיחה נסגרה על ידי %1$s, %2$s.', 'diromax-portal' ), $dx_old['by'], $dx_old['when'] )
						);
						?>
					</p>
				</details>
			<?php endforeach; ?>
		</details>
	<?php endif; ?>
</section>

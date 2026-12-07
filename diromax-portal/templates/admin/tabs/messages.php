<?php
/**
 * Admin tab: the chat with the clients of the case (spec 17.3, 18.1, 31):
 * their messages from the portal and their email replies, the team's
 * answers, and the line to write in. The open conversation comes first;
 * closed ones are folded under it (spec 29). assets/js/chat.js makes it
 * live.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed>             $view
 * @var \Diromax\Portal\Data\CaseRecord $case
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Form;

defined( 'ABSPATH' ) || exit;

$form      = new Form( $view['flash'], 'message' );
$dx_chat   = (array) $view['chat'];
$dx_open   = (array) $dx_chat['open'];
$dx_closed = (array) $dx_chat['closed'];
$dx_key    = 'dxc-page';
?>
<section aria-labelledby="dxa-messages-title">
	<div class="dxc dxc--page" id="dxc" data-dxc="page" data-dxc-api="<?php echo esc_url( (string) $view['chat_api'] ); ?>" data-dxc-away="<?php echo esc_url( (string) $view['chat_away'] ); ?>" data-dxc-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>" data-dxc-after="<?php echo esc_attr( (string) $dx_chat['up_to'] ); ?>" data-dxc-seen="<?php echo esc_attr( (string) $dx_chat['seen'] ); ?>" data-dxc-sent="<?php esc_attr_e( 'נשלחה', 'diromax-portal' ); ?>" data-dxc-read="<?php esc_attr_e( 'נקראה', 'diromax-portal' ); ?>" data-dxc-failed="<?php esc_attr_e( 'ההודעה לא נשלחה. נסו שוב.', 'diromax-portal' ); ?>">
		<div class="dxc-head">
			<h2 class="dxc-title" id="dxa-messages-title"><?php esc_html_e( 'שיחה עם הלקוחות', 'diromax-portal' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxc-end" data-dxc-end<?php echo array() === $dx_open ? ' hidden' : ''; ?>>
				<input type="hidden" name="action" value="dx_portal_close_conversation">
				<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
				<input type="hidden" name="up_to" value="<?php echo esc_attr( (string) $dx_chat['up_to'] ); ?>" data-dxc-up-to>
				<?php wp_nonce_field( 'dx_portal_close_conversation_' . $case->id ); ?>
				<button type="submit" class="dxc-pill"><?php esc_html_e( 'סגירת השיחה', 'diromax-portal' ); ?></button>
			</form>
		</div>
		<div class="dxc-scroll" role="log" aria-labelledby="dxa-messages-title" tabindex="0" data-dxc-scroll>
			<p class="dxc-empty" data-dxc-empty<?php echo array() === $dx_open ? '' : ' hidden'; ?>><?php echo esc_html( array() === $dx_closed ? __( 'עדיין אין הודעות בתיק.', 'diromax-portal' ) : __( 'אין שיחה פתוחה.', 'diromax-portal' ) ); ?></p>
			<ol class="dxc-thread" data-dxc-list>
				<?php
				$dx_list = $dx_open;
				$dx_seen = (int) $dx_chat['seen'];
				require DX_PORTAL_DIR . 'templates/chat/thread.php';
				?>
			</ol>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dxc-form" id="form-message" data-dxc-form>
			<input type="hidden" name="action" value="dx_portal_reply_message">
			<input type="hidden" name="case_id" value="<?php echo esc_attr( (string) $case->id ); ?>">
			<?php
			wp_nonce_field( 'dx_portal_reply_message_' . $case->id );
			$dx_field = $form->attrs( 'body' );
			$dx_label = __( 'הודעה ללקוחות התיק', 'diromax-portal' );
			$dx_old   = $form->old( 'body' );
			require DX_PORTAL_DIR . 'templates/chat/composer.php';
			$form->print_error( 'body' );
			?>
		</form>
		<?php require DX_PORTAL_DIR . 'templates/chat/template.php'; ?>
	</div>

	<?php if ( array() !== $dx_closed ) : ?>
		<details class="dxa-box dxa-chat-past">
			<summary><h3><?php echo esc_html( sprintf( /* translators: %d: number of conversations. */ __( 'שיחות קודמות (%d)', 'diromax-portal' ), count( $dx_closed ) ) ); ?></h3></summary>
			<?php foreach ( $dx_closed as $dx_old_chat ) : ?>
				<details class="dxa-chat-old">
					<summary>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: date of the first message, 2: date closed, 3: number of messages. */
								__( 'שיחה מ-%1$s, נסגרה %2$s · %3$d הודעות', 'diromax-portal' ),
								$dx_old_chat['from'],
								$dx_old_chat['when'],
								count( $dx_old_chat['messages'] )
							)
						);
						?>
					</summary>
					<ol class="dxc-thread dxc-thread--past">
						<?php
						$dx_list = $dx_old_chat['messages'];
						$dx_seen = (int) $dx_chat['seen'];
						require DX_PORTAL_DIR . 'templates/chat/thread.php';
						?>
					</ol>
					<p class="dxa-chat-closed-by">
						<?php
						echo esc_html(
							'' === $dx_old_chat['by']
								/* translators: %s: date and time. */
								? sprintf( __( 'השיחה נסגרה %s.', 'diromax-portal' ), $dx_old_chat['when'] )
								/* translators: 1: who, 2: the team or the client, 3: date and time. */
								: sprintf( __( 'השיחה נסגרה על ידי %1$s (%2$s), %3$s.', 'diromax-portal' ), $dx_old_chat['by'], $dx_old_chat['staff'] ? __( 'צוות', 'diromax-portal' ) : __( 'לקוח', 'diromax-portal' ), $dx_old_chat['when'] )
						);
						?>
					</p>
				</details>
			<?php endforeach; ?>
		</details>
	<?php endif; ?>
</section>

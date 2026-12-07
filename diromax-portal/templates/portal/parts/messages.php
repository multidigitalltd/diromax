<?php
/**
 * Portal part: the chat with the project manager (spec 18.1, 31): the open
 * conversation as bubbles, with the line to write in at the bottom. Closed
 * conversations are folded under it, and the client may close the open
 * one (spec 29). assets/js/chat.js makes it live.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dx_chat    = (array) $view['chat'];
$dx_open    = (array) $dx_chat['open'];
$dx_closed  = (array) $dx_chat['closed'];
$dx_manager = is_array( $view['manager'] ?? null ) ? (string) ( $view['manager']['name'] ?? '' ) : '';
$dx_writes  = $view['can_write'] && ! $view['is_manager'];
$dx_key     = 'dxc-page';
$dx_title   = '' !== $dx_manager
	/* translators: %s: project manager name. */
	? sprintf( __( 'שיחה עם %s', 'diromax-portal' ), $dx_manager )
	: __( 'שיחה עם מנהל הפרויקט', 'diromax-portal' );
?>
<section class="dxp-panel" aria-labelledby="dxp-msg-title">
	<div class="dxc dxc--page" id="dxc" data-dxc="page" data-dxc-api="<?php echo esc_url( (string) $view['chat_api'] ); ?>" data-dxc-away="<?php echo esc_url( (string) $view['chat_away'] ); ?>" data-dxc-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>" data-dxc-after="<?php echo esc_attr( (string) $dx_chat['up_to'] ); ?>" data-dxc-seen="<?php echo esc_attr( (string) $dx_chat['seen'] ); ?>" data-dxc-sent="<?php esc_attr_e( 'נשלחה', 'diromax-portal' ); ?>" data-dxc-read="<?php esc_attr_e( 'נקראה', 'diromax-portal' ); ?>" data-dxc-failed="<?php esc_attr_e( 'ההודעה לא נשלחה. נסו שוב.', 'diromax-portal' ); ?>">
		<div class="dxc-head">
			<h2 class="dxc-title" id="dxp-msg-title"><?php echo esc_html( $dx_title ); ?></h2>
			<?php if ( $dx_writes ) : ?>
				<form class="dxc-end" method="post" action="<?php echo esc_url( (string) $view['self'] ); ?>" data-dxc-end<?php echo array() === $dx_open ? ' hidden' : ''; ?>>
					<input type="hidden" name="dx_step" value="close_chat">
					<input type="hidden" name="up_to" value="<?php echo esc_attr( (string) $dx_chat['up_to'] ); ?>" data-dxc-up-to>
					<?php wp_nonce_field( 'dx_portal_close_chat_' . (int) $view['case_id'], '_dx_nonce', false ); ?>
					<button type="submit" class="dxc-pill"><?php esc_html_e( 'סגירת השיחה', 'diromax-portal' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<div class="dxc-scroll" role="log" aria-labelledby="dxp-msg-title" tabindex="0" data-dxc-scroll>
			<p class="dxc-empty" data-dxc-empty<?php echo array() === $dx_open ? '' : ' hidden'; ?>>
				<?php
				echo esc_html(
					array() === $dx_closed
						? __( 'עדיין אין הודעות.', 'diromax-portal' )
						: __( 'אין שיחה פתוחה.', 'diromax-portal' )
				);
				?>
			</p>
			<ol class="dxc-thread" data-dxc-list>
				<?php
				$dx_list = $dx_open;
				$dx_seen = (int) $dx_chat['seen'];
				require DX_PORTAL_DIR . 'templates/chat/thread.php';
				?>
			</ol>
		</div>
		<?php if ( $dx_writes ) : ?>
			<form class="dxc-form" method="post" action="<?php echo esc_url( (string) $view['self'] ); ?>" data-dxc-form>
				<input type="hidden" name="dx_step" value="message">
				<?php
				wp_nonce_field( 'dx_portal_message_' . (int) $view['case_id'], '_dx_nonce', false );
				$dx_field = 'id="dxp-msg-body" name="body"';
				$dx_label = '' !== $dx_manager
					/* translators: %s: project manager name. */
					? sprintf( __( 'הודעה ל%s', 'diromax-portal' ), $dx_manager )
					: __( 'הודעה למנהל הפרויקט', 'diromax-portal' );
				$dx_old = '';
				require DX_PORTAL_DIR . 'templates/chat/composer.php';
				?>
			</form>
		<?php endif; ?>
		<?php require DX_PORTAL_DIR . 'templates/chat/template.php'; ?>
	</div>

	<?php if ( array() !== $dx_closed ) : ?>
		<details class="dxp-chat__past">
			<summary><?php echo esc_html( sprintf( /* translators: %d: number of conversations. */ __( 'שיחות קודמות (%d)', 'diromax-portal' ), count( $dx_closed ) ) ); ?></summary>
			<?php foreach ( $dx_closed as $dx_old_chat ) : ?>
				<details class="dxp-chat__old">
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
					<p class="dxp-chat__closed-by">
						<?php
						echo esc_html(
							'' === $dx_old_chat['by']
								/* translators: %s: date and time. */
								? sprintf( __( 'השיחה נסגרה %s.', 'diromax-portal' ), $dx_old_chat['when'] )
								/* translators: 1: who, 2: date and time. */
								: sprintf( __( 'השיחה נסגרה על ידי %1$s, %2$s.', 'diromax-portal' ), $dx_old_chat['by'], $dx_old_chat['when'] )
						);
						?>
					</p>
				</details>
			<?php endforeach; ?>
		</details>
	<?php endif; ?>
</section>

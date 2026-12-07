<?php
/**
 * Chat part: the line to write in, with the emoji button and the send
 * button (spec 31). Inside a form of the portal or the staff screens; the
 * emoji button shows once assets/js/chat.js runs.
 *
 * @package Diromax\Portal
 *
 * @var string $dx_field Attributes of the text box (id and name, and the error link), escaped.
 * @var string $dx_label What is written and to whom; also the box's hint.
 * @var string $dx_old   Text to put back after a failed send.
 * @var string $dx_key   Prefix for the element IDs of this chat.
 */

declare( strict_types = 1 );

use Diromax\Portal\Service\MessageService;

defined( 'ABSPATH' ) || exit;

// Everyday emoji for a renovation project; the phone's keyboard has the rest.
$dx_emoji = array( '😊', '🙂', '😀', '😁', '😂', '😅', '😉', '🤩', '🥳', '😎', '🤔', '😮', '😢', '😬', '🙈', '🙏', '👍', '👌', '👏', '🙌', '💪', '🤝', '👋', '✌️', '✅', '❌', '❓', '⭐', '🔥', '🎉', '💡', '⏰', '📅', '📌', '📷', '📄', '📞', '💰', '🔑', '🏠', '🛠️', '🔨', '🧱', '🎨', '🚿', '🚚', '☕', '🌞' );
?>
<div class="dxc-compose">
	<button type="button" class="dxc-icon dxc-emoji-btn" data-dxc-emoji-toggle aria-expanded="false" aria-controls="<?php echo esc_attr( $dx_key . '-emoji' ); ?>" hidden>
		<span aria-hidden="true">😊</span>
		<span class="dxc-sr"><?php esc_html_e( 'הוספת אימוג׳י', 'diromax-portal' ); ?></span>
	</button>
	<textarea <?php echo $dx_field; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller. ?> rows="1" maxlength="<?php echo esc_attr( (string) MessageService::MAX_LENGTH ); ?>" required dir="auto" aria-label="<?php echo esc_attr( $dx_label ); ?>" placeholder="<?php echo esc_attr( $dx_label ); ?>" data-dxc-field><?php echo esc_textarea( $dx_old ); ?></textarea>
	<button type="submit" class="dxc-icon dxc-send" data-dxc-send>
		<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M3.4 20.4 20.85 12.92a1 1 0 0 0 0-1.84L3.4 3.6a1 1 0 0 0-1.39.91L2 9.12c0 .5.37.93.87.99L17 12 2.87 13.88c-.5.07-.87.5-.87 1l.01 4.61c0 .71.73 1.2 1.39.91z" fill="currentColor"/></svg>
		<span class="dxc-sr"><?php esc_html_e( 'שליחה', 'diromax-portal' ); ?></span>
	</button>
</div>
<div class="dxc-emoji" id="<?php echo esc_attr( $dx_key . '-emoji' ); ?>" role="group" aria-label="<?php esc_attr_e( 'אימוג׳י', 'diromax-portal' ); ?>" data-dxc-emoji hidden>
	<?php foreach ( $dx_emoji as $dx_index => $dx_one ) : ?>
		<button type="button" tabindex="<?php echo 0 === $dx_index ? '0' : '-1'; ?>" data-dxc-pick><?php echo esc_html( $dx_one ); ?></button>
	<?php endforeach; ?>
</div>
<p class="dxc-error" role="alert" data-dxc-error></p>

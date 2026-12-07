<?php
/**
 * Chat part: the floating chat button and its window (spec 31), on every
 * screen of a case except the messages tab. Without JavaScript the button
 * is a link to that tab; with it, it opens the chat over the page.
 *
 * @package Diromax\Portal
 *
 * @var string $dx_api    The case's chat endpoint.
 * @var string $dx_away   Where the window says it closed.
 * @var int    $dx_last   Latest message of the case.
 * @var int    $dx_unread Messages the viewer has not seen.
 * @var string $dx_href   The messages tab.
 * @var string $dx_title  Who the chat is with.
 * @var string $dx_action Where the form posts without the endpoint; '' when the viewer only reads.
 * @var string $dx_hidden The form's hidden fields, escaped.
 * @var string $dx_label  What is written and to whom.
 * @var string $dx_empty  Shown while there is no message.
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dx_key = 'dxc-drawer';
?>
<a class="dxc-fab" href="<?php echo esc_url( $dx_href ); ?>" data-dxc-open="<?php echo esc_attr( $dx_key ); ?>" data-dxc-api="<?php echo esc_url( $dx_api ); ?>" data-dxc-last="<?php echo esc_attr( (string) $dx_last ); ?>">
	<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false"><path d="M12 3C6.9 3 3 6.6 3 11c0 2.2 1 4.2 2.6 5.6L5 21l4.3-2.2c.9.2 1.8.3 2.7.3 5.1 0 9-3.6 9-8.1S17.1 3 12 3z" fill="currentColor"/><circle cx="8.2" cy="11" r="1.2" fill="var(--c-fab, #1d3a8f)"/><circle cx="12" cy="11" r="1.2" fill="var(--c-fab, #1d3a8f)"/><circle cx="15.8" cy="11" r="1.2" fill="var(--c-fab, #1d3a8f)"/></svg>
	<span class="dxc-sr"><?php echo esc_html( $dx_title ); ?></span>
	<span class="dxc-fab__n" data-dxc-unread<?php echo $dx_unread > 0 ? '' : ' hidden'; ?>>
		<span data-dxc-unread-n><?php echo esc_html( (string) $dx_unread ); ?></span>
		<span class="dxc-sr"><?php esc_html_e( 'הודעות חדשות', 'diromax-portal' ); ?></span>
	</span>
</a>
<dialog class="dxc-drawer" id="<?php echo esc_attr( $dx_key ); ?>" aria-labelledby="<?php echo esc_attr( $dx_key . '-title' ); ?>">
	<div class="dxc dxc--drawer" data-dxc="drawer" data-dxc-api="<?php echo esc_url( $dx_api ); ?>" data-dxc-away="<?php echo esc_url( $dx_away ); ?>" data-dxc-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>" data-dxc-after="0" data-dxc-seen="0" data-dxc-sent="<?php esc_attr_e( 'נשלחה', 'diromax-portal' ); ?>" data-dxc-read="<?php esc_attr_e( 'נקראה', 'diromax-portal' ); ?>" data-dxc-failed="<?php esc_attr_e( 'ההודעה לא נשלחה. נסו שוב.', 'diromax-portal' ); ?>">
		<div class="dxc-head">
			<h2 class="dxc-title" id="<?php echo esc_attr( $dx_key . '-title' ); ?>"><?php echo esc_html( $dx_title ); ?></h2>
			<a class="dxc-all" href="<?php echo esc_url( $dx_href ); ?>"><?php esc_html_e( 'לכל השיחות', 'diromax-portal' ); ?></a>
			<button type="button" class="dxc-icon dxc-close" data-dxc-close>
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				<span class="dxc-sr"><?php esc_html_e( 'סגירת הצ׳אט', 'diromax-portal' ); ?></span>
			</button>
		</div>
		<div class="dxc-scroll" role="log" aria-labelledby="<?php echo esc_attr( $dx_key . '-title' ); ?>" tabindex="0" data-dxc-scroll>
			<p class="dxc-empty" data-dxc-empty hidden><?php echo esc_html( $dx_empty ); ?></p>
			<ol class="dxc-thread" data-dxc-list></ol>
		</div>
		<?php if ( '' !== $dx_action ) : ?>
			<form class="dxc-form" method="post" action="<?php echo esc_url( $dx_action ); ?>" data-dxc-form>
				<?php
				echo $dx_hidden; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller.
				$dx_field = 'id="' . esc_attr( $dx_key . '-body' ) . '" name="body"';
				$dx_old   = '';
				require __DIR__ . '/composer.php';
				?>
			</form>
		<?php endif; ?>
		<?php require __DIR__ . '/template.php'; ?>
	</div>
</dialog>

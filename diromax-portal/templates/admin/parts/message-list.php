<?php
/**
 * Admin part: a list of messages of the conversation with the clients,
 * oldest first (spec 18.1, 29).
 *
 * @package Diromax\Portal
 *
 * @var array<int, array<string, mixed>> $dx_list    Messages.
 * @var array<string, string>            $dx_reasons Why a file was not kept.
 * @var string                           $dx_heading Heading level of each message: h3, or h4 in a folded conversation.
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dx_h = tag_escape( $dx_heading ?? 'h3' );
?>
	<ol class="dxa-messages">
		<?php foreach ( $dx_list as $dx_message ) : ?>
			<li class="dxa-message<?php echo $dx_message['staff'] ? ' is-staff' : ''; ?>">
				<article aria-labelledby="dxa-message-<?php echo esc_attr( (string) $dx_message['id'] ); ?>">
					<<?php echo $dx_h; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tag_escape() above. ?> id="dxa-message-<?php echo esc_attr( (string) $dx_message['id'] ); ?>">
						<?php echo esc_html( (string) $dx_message['author'] ); ?>
						<?php if ( $dx_message['staff'] ) : ?>
							<span class="dxa-badge"><?php esc_html_e( 'צוות', 'diromax-portal' ); ?></span>
						<?php endif; ?>
					</<?php echo $dx_h; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tag_escape() above. ?>>
					<p class="dxa-muted">
						<?php if ( '' !== $dx_message['address'] ) : ?>
							<span dir="ltr"><?php echo esc_html( (string) $dx_message['address'] ); ?></span> ·
						<?php endif; ?>
						<?php echo esc_html( (string) $dx_message['when'] ); ?>
						<?php if ( $dx_message['email'] ) : ?>
							· <?php esc_html_e( 'תשובה במייל', 'diromax-portal' ); ?>
						<?php endif; ?>
						<?php if ( '' !== $dx_message['subject'] ) : ?>
							· <?php echo esc_html( (string) $dx_message['subject'] ); ?>
						<?php endif; ?>
					</p>
					<div class="dxa-message__body" dir="auto"><?php echo nl2br( esc_html( (string) $dx_message['body'] ) ); ?></div>
					<?php if ( array() !== $dx_message['files'] ) : ?>
						<ul class="dxa-message__files">
							<?php foreach ( $dx_message['files'] as $dx_file ) : ?>
								<li>
									<?php if ( '' !== $dx_file['url'] ) : ?>
										<a href="<?php echo esc_url( (string) $dx_file['url'] ); ?>" dir="auto"><?php echo esc_html( (string) $dx_file['name'] ); ?></a>
									<?php else : ?>
										<span dir="auto"><?php echo esc_html( (string) $dx_file['name'] ); ?></span>
										<span class="dxa-muted">· <?php echo esc_html( sprintf( /* translators: %s: reason. */ __( 'לא נשמר: %s', 'diromax-portal' ), $dx_reasons[ $dx_file['reason'] ] ?? $dx_reasons['storage'] ) ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</article>
			</li>
		<?php endforeach; ?>
	</ol>

<?php
/**
 * Portal part: a list of messages of the conversation with the project
 * manager, oldest first (spec 18.1, 29).
 *
 * @package Diromax\Portal
 *
 * @var array<int, array<string, mixed>> $dx_list Messages.
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;
?>
	<ol class="dxp-chat">
		<?php foreach ( $dx_list as $dx_message ) : ?>
			<li class="dxp-chat__msg<?php echo $dx_message['staff'] ? ' is-staff' : ''; ?><?php echo $dx_message['mine'] ? ' is-mine' : ''; ?>">
				<article aria-label="<?php echo esc_attr( sprintf( /* translators: 1: author, 2: date. */ __( 'הודעה מ%1$s, %2$s', 'diromax-portal' ), $dx_message['author'], $dx_message['when'] ) ); ?>">
					<p class="dxp-chat__who">
						<strong><?php echo esc_html( $dx_message['mine'] ? __( 'את/ה', 'diromax-portal' ) : $dx_message['author'] ); ?></strong>
						<?php if ( $dx_message['staff'] ) : ?>
							<span><?php esc_html_e( 'מנהל הפרויקט', 'diromax-portal' ); ?></span>
						<?php endif; ?>
						<time datetime="<?php echo esc_attr( (string) $dx_message['iso'] ); ?>" class="dxp-num"><?php echo esc_html( (string) $dx_message['when'] ); ?></time>
						<?php if ( $dx_message['email'] ) : ?>
							<span><?php esc_html_e( '(במייל)', 'diromax-portal' ); ?></span>
						<?php endif; ?>
					</p>
					<div class="dxp-chat__body" dir="auto"><?php echo nl2br( esc_html( (string) $dx_message['body'] ) ); ?></div>
					<?php if ( array() !== $dx_message['files'] ) : ?>
						<ul class="dxp-chat__files">
							<?php foreach ( $dx_message['files'] as $dx_file ) : ?>
								<li>
									<?php if ( '' !== $dx_file['url'] ) : ?>
										<a href="<?php echo esc_url( (string) $dx_file['url'] ); ?>" dir="auto"><?php echo esc_html( (string) $dx_file['name'] ); ?></a>
									<?php else : ?>
										<span dir="auto"><?php echo esc_html( (string) $dx_file['name'] ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</article>
			</li>
		<?php endforeach; ?>
	</ol>

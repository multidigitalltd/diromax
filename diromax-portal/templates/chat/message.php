<?php
/**
 * Chat part: one message bubble (spec 31). With $dx_message null it is the
 * empty copy inside a <template>, which assets/js/chat.js fills for new
 * messages.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed>|null $dx_message Message, or null for the template.
 * @var bool                      $dx_who     Show the author's name.
 * @var bool                      $dx_read    The other side saw it.
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dx_m       = $dx_message ?? array(
	'id'     => 0,
	'ours'   => false,
	'big'    => false,
	'mine'   => false,
	'author' => '',
	'label'  => '',
	'tag'    => '',
	'body'   => '',
	'files'  => array(),
	'note'   => '',
	'iso'    => '',
	'when'   => '',
	'time'   => '',
);
$dx_classes = 'dxc-msg ' . ( $dx_m['ours'] ? 'is-ours' : 'is-theirs' ) . ( $dx_m['big'] ? ' is-big' : '' );
?>
<li class="<?php echo esc_attr( $dx_classes ); ?>" data-dxc-id="<?php echo esc_attr( (string) $dx_m['id'] ); ?>" data-dxc-author="<?php echo esc_attr( (string) $dx_m['author'] ); ?>">
	<article class="dxc-bubble" aria-label="<?php echo esc_attr( (string) $dx_m['label'] ); ?>">
		<p class="dxc-who" data-dxc-who<?php echo null === $dx_message || ! $dx_who ? ' hidden' : ''; ?>><strong dir="auto"><?php echo esc_html( (string) $dx_m['author'] ); ?></strong> <span class="dxc-tag"><?php echo esc_html( (string) $dx_m['tag'] ); ?></span></p>
		<div class="dxc-body" dir="auto" data-dxc-body><?php echo esc_html( (string) $dx_m['body'] ); ?></div>
		<?php if ( array() !== $dx_m['files'] ) : ?>
			<ul class="dxc-files">
				<?php foreach ( $dx_m['files'] as $dx_file ) : ?>
					<li>
						<?php if ( '' !== $dx_file['url'] ) : ?>
							<a href="<?php echo esc_url( (string) $dx_file['url'] ); ?>" dir="auto"><?php echo esc_html( (string) $dx_file['name'] ); ?></a>
						<?php else : ?>
							<span dir="auto"><?php echo esc_html( (string) $dx_file['name'] ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $dx_file['note'] ) : ?>
							<span class="dxc-note"><?php echo esc_html( (string) $dx_file['note'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<p class="dxc-meta">
			<span class="dxc-note" dir="auto" data-dxc-note><?php echo esc_html( (string) $dx_m['note'] ); ?></span>
			<time datetime="<?php echo esc_attr( (string) $dx_m['iso'] ); ?>" title="<?php echo esc_attr( (string) $dx_m['when'] ); ?>" data-dxc-time><?php echo esc_html( (string) $dx_m['time'] ); ?></time>
			<span class="dxc-tick<?php echo $dx_read ? ' is-read' : ''; ?>" data-dxc-tick<?php echo $dx_m['ours'] || null === $dx_message ? '' : ' hidden'; ?>>
				<svg viewBox="0 0 18 12" width="18" height="12" aria-hidden="true" focusable="false"><path d="M1 6.5 4.5 10 11 2.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path class="dxc-tick__2" d="M7.5 10 17 2.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<span class="dxc-sr" data-dxc-tick-text><?php echo esc_html( $dx_read ? __( 'נקראה', 'diromax-portal' ) : __( 'נשלחה', 'diromax-portal' ) ); ?></span>
			</span>
		</p>
	</article>
</li>

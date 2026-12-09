<?php
/**
 * Portal part: the bottom of the case page (spec 35). The office's vision,
 * its last line in orange, and the line of the day on a handwritten note.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dx_vision = (array) ( $view['spirit']['vision'] ?? array() );
$dx_note   = (string) ( $view['spirit']['note'] ?? '' );

if ( array() === $dx_vision && '' === $dx_note ) {
	return;
}

$dx_last = array() === $dx_vision ? '' : (string) array_pop( $dx_vision );
?>
<section class="dxp-spirit"<?php echo '' === $dx_last ? ' aria-label="' . esc_attr__( 'משפט היום', 'diromax-portal' ) . '"' : ' aria-labelledby="dxp-spirit-title"'; ?>>
	<div class="dxp-wrap">
		<div class="dxp-spirit__in<?php echo '' === $dx_note ? ' dxp-spirit__in--solo' : ''; ?>">
			<?php if ( '' !== $dx_last ) : ?>
				<div class="dxp-spirit__say">
					<p class="dxp-eyebrow"><?php esc_html_e( 'החזון שלנו', 'diromax-portal' ); ?></p>
					<h2 class="dxp-spirit__t" id="dxp-spirit-title">
						<?php foreach ( $dx_vision as $dx_line ) : ?>
							<span class="dxp-spirit__l"><?php echo esc_html( (string) $dx_line ); ?></span>
						<?php endforeach; ?>
						<span class="dxp-spirit__l dxp-go"><?php echo esc_html( $dx_last ); ?></span>
					</h2>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $dx_note ) : ?>
				<figure class="dxp-memo">
					<blockquote class="dxp-memo__q"><p><?php echo esc_html( $dx_note ); ?></p></blockquote>
					<figcaption class="dxp-memo__by"><?php esc_html_e( 'צוות דירומקס', 'diromax-portal' ); ?></figcaption>
				</figure>
			<?php endif; ?>
		</div>
	</div>
</section>

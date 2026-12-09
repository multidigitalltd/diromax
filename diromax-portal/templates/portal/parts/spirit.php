<?php
/**
 * Portal part: the bottom of the case page (spec 35, 36). The office's
 * vision, its last line in orange, and handwritten notes that take turns,
 * today's note first. Without JavaScript only today's note shows.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

use Diromax\Portal\Portal\Icon;

defined( 'ABSPATH' ) || exit;

$dx_vision = (array) ( $view['spirit']['vision'] ?? array() );
$dx_notes  = array_values( (array) ( $view['spirit']['notes'] ?? array() ) );
$dx_count  = count( $dx_notes );

if ( array() === $dx_vision && 0 === $dx_count ) {
	return;
}

$dx_last = array() === $dx_vision ? '' : (string) array_pop( $dx_vision );
?>
<section class="dxp-spirit"<?php echo '' === $dx_last ? ' aria-label="' . esc_attr__( 'פתקים מצוות דירומקס', 'diromax-portal' ) . '"' : ' aria-labelledby="dxp-spirit-title"'; ?>>
	<div class="dxp-wrap">
		<div class="dxp-spirit__in<?php echo 0 === $dx_count ? ' dxp-spirit__in--solo' : ''; ?>">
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
			<?php if ( $dx_count > 0 ) : ?>
				<div class="dxp-notes<?php echo $dx_count > 1 ? ' dxp-notes--many' : ''; ?>" role="region" aria-roledescription="<?php esc_attr_e( 'פתקים מתחלפים', 'diromax-portal' ); ?>" aria-label="<?php esc_attr_e( 'פתקים מצוות דירומקס', 'diromax-portal' ); ?>"<?php echo $dx_count > 1 ? ' data-dxp-notes' : ''; ?>>
					<div class="dxp-notes__stack" aria-live="off">
						<?php foreach ( $dx_notes as $dx_at => $dx_note ) : ?>
							<figure class="dxp-memo<?php echo 0 === $dx_at ? ' is-on' : ''; ?>"<?php echo $dx_count > 1 ? ' role="group" aria-roledescription="' . esc_attr__( 'פתק', 'diromax-portal' ) . '" aria-label="' . esc_attr( sprintf( /* translators: 1: note, 2: notes. */ __( '%1$d מתוך %2$d', 'diromax-portal' ), $dx_at + 1, $dx_count ) ) . '"' : ''; ?>>
								<blockquote class="dxp-memo__q"><p><?php echo esc_html( (string) $dx_note ); ?></p></blockquote>
								<figcaption class="dxp-memo__by"><?php esc_html_e( 'צוות דירומקס', 'diromax-portal' ); ?></figcaption>
							</figure>
						<?php endforeach; ?>
					</div>
					<?php if ( $dx_count > 1 ) : ?>
						<div class="dxp-notes__nav" hidden>
							<button type="button" class="dxp-notes__btn" data-dxp-notes-play data-dxp-stop="<?php esc_attr_e( 'עצירת החלפת הפתקים', 'diromax-portal' ); ?>" data-dxp-start="<?php esc_attr_e( 'הפעלת החלפת הפתקים', 'diromax-portal' ); ?>" aria-label="<?php esc_attr_e( 'עצירת החלפת הפתקים', 'diromax-portal' ); ?>">
								<?php echo Icon::svg( 'pause', 20 ) . Icon::svg( 'play', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup from Icon. ?>
							</button>
							<button type="button" class="dxp-notes__btn" data-dxp-notes-prev aria-label="<?php esc_attr_e( 'הפתק הקודם', 'diromax-portal' ); ?>">
								<?php echo Icon::svg( 'prev', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup from Icon. ?>
							</button>
							<button type="button" class="dxp-notes__btn" data-dxp-notes-next aria-label="<?php esc_attr_e( 'הפתק הבא', 'diromax-portal' ); ?>">
								<?php echo Icon::svg( 'next', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup from Icon. ?>
							</button>
							<span class="dxp-notes__at" aria-hidden="true"><span class="dxp-num" data-dxp-notes-at>1</span> / <span class="dxp-num"><?php echo esc_html( (string) $dx_count ); ?></span></span>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

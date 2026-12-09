<?php
/**
 * Portal part: "our journey" (spec 37). What we did together, the first
 * and the latest photo side by side, and the moments of the case.
 *
 * Without JavaScript the two photos stand side by side; the script puts
 * them one over the other with a handle between them.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

use Diromax\Portal\Portal\Icon;
use Diromax\Portal\Service\Labels;

defined( 'ABSPATH' ) || exit;

$dx_story   = (array) $view['story'];
$dx_compare = $dx_story['compare'];
?>
<section class="dxp-panel dxp-story" aria-labelledby="dxp-story-title">
	<h2 id="dxp-story-title" class="dxp-sr"><?php esc_html_e( 'הדרך שלנו', 'diromax-portal' ); ?></h2>

	<section class="dxp-counts" aria-labelledby="dxp-counts-title">
		<h3 class="dxp-sec" id="dxp-counts-title"><?php esc_html_e( 'מה עשינו יחד', 'diromax-portal' ); ?></h3>
		<ul class="dxp-counts__list">
			<?php foreach ( (array) $dx_story['counters'] as $dx_counter ) : ?>
				<li class="dxp-count dxp-count--<?php echo esc_attr( (string) $dx_counter['key'] ); ?>">
					<span class="dxp-count__v dxp-num" data-dxp-count="<?php echo esc_attr( (string) $dx_counter['value'] ); ?>"><?php echo esc_html( number_format_i18n( (int) $dx_counter['value'] ) ); ?></span>
					<span class="dxp-count__k"><?php echo esc_html( (string) $dx_counter['label'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<?php if ( null !== $dx_compare ) : ?>
		<section class="dxp-ba" aria-labelledby="dxp-ba-title">
			<h3 class="dxp-sec" id="dxp-ba-title"><?php esc_html_e( 'לפני ואחרי', 'diromax-portal' ); ?></h3>
			<div class="dxp-ba__frame" data-dxp-ba>
				<?php
				foreach ( array( 'before', 'after' ) as $dx_side ) :
					$dx_photo = $dx_compare[ $dx_side ];
					?>
					<figure class="dxp-ba__side dxp-ba__side--<?php echo esc_attr( $dx_side ); ?>">
						<img src="<?php echo esc_url( (string) $dx_photo['thumb'] ); ?>" srcset="<?php echo esc_attr( esc_url( (string) $dx_photo['thumb'] ) . ' 640w, ' . esc_url( (string) $dx_photo['full'] ) . ' 2560w' ); ?>" sizes="(max-width: 1240px) 100vw, 1160px" width="<?php echo esc_attr( (string) $dx_photo['width'] ); ?>" height="<?php echo esc_attr( (string) $dx_photo['height'] ); ?>" alt="<?php echo esc_attr( (string) $dx_photo['alt'] ); ?>" decoding="async">
						<figcaption class="dxp-ba__tag">
							<?php echo esc_html( 'before' === $dx_side ? __( 'לפני', 'diromax-portal' ) : __( 'אחרי', 'diromax-portal' ) ); ?>
							<time class="dxp-num" datetime="<?php echo esc_attr( (string) $dx_photo['iso'] ); ?>"><?php echo esc_html( (string) $dx_photo['date'] ); ?></time>
						</figcaption>
					</figure>
				<?php endforeach; ?>
				<span class="dxp-ba__line" aria-hidden="true"><i></i></span>
				<input class="dxp-ba__range" type="range" min="0" max="100" value="50" step="1" aria-label="<?php esc_attr_e( 'הזזת הקו בין התמונה של לפני לתמונה של אחרי', 'diromax-portal' ); ?>" data-dxp-ba-text="<?php /* translators: %d: percent of the frame that shows the photo from before. */ esc_attr_e( '%d% מהתמונה של לפני', 'diromax-portal' ); ?>" hidden>
			</div>
		</section>
	<?php endif; ?>

	<section class="dxp-moments" aria-labelledby="dxp-moments-title">
		<h3 class="dxp-sec" id="dxp-moments-title"><?php esc_html_e( 'הרגעים שלנו', 'diromax-portal' ); ?></h3>
		<ol class="dxp-moments__list">
			<?php foreach ( (array) $dx_story['moments'] as $dx_moment ) : ?>
				<li class="dxp-moment dxp-moment--<?php echo esc_attr( (string) $dx_moment['kind'] ); ?>">
					<span class="dxp-moment__ico"><?php echo Icon::svg( (string) $dx_moment['icon'], 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
					<div class="dxp-moment__body">
						<time class="dxp-moment__d dxp-num" datetime="<?php echo esc_attr( (string) $dx_moment['date'] ); ?>"><?php echo esc_html( Labels::date( (string) $dx_moment['date'] ) ); ?></time>
						<p class="dxp-moment__t"><?php echo esc_html( (string) $dx_moment['title'] ); ?></p>
						<?php if ( '' !== $dx_moment['text'] ) : ?>
							<p class="dxp-moment__s"><?php echo esc_html( (string) $dx_moment['text'] ); ?></p>
						<?php endif; ?>
						<?php if ( null !== $dx_moment['photo'] ) : ?>
							<img class="dxp-moment__img" src="<?php echo esc_url( (string) $dx_moment['photo']['thumb'] ); ?>" width="<?php echo esc_attr( (string) $dx_moment['photo']['width'] ); ?>" height="<?php echo esc_attr( (string) $dx_moment['photo']['height'] ); ?>" alt="<?php echo esc_attr( (string) $dx_moment['photo']['alt'] ); ?>" loading="lazy" decoding="async">
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
			<li class="dxp-moment dxp-moment--now">
				<span class="dxp-moment__ico"><?php echo Icon::svg( 'spark', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
				<div class="dxp-moment__body">
					<p class="dxp-moment__d"><?php esc_html_e( 'היום', 'diromax-portal' ); ?></p>
					<p class="dxp-moment__t"><?php echo esc_html( $dx_story['finished'] ? __( 'הגשמנו את החלום יחד', 'diromax-portal' ) : __( 'ממשיכים יחד, צעד אחרי צעד, אל החלום', 'diromax-portal' ) ); ?></p>
				</div>
			</li>
		</ol>
	</section>
</section>

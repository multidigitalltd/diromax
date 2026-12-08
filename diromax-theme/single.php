<?php
/**
 * A single article: the design's opening block with the date, the image,
 * the text at a readable width, then the previous and next articles and the
 * way to the property check.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	get_template_part(
		'template-parts/page-head',
		null,
		array(
			'title' => get_the_title(),
			'meta'  => dx_post_date(),
		)
	);
	?>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<article class="dx-text">
					<?php
					if ( has_post_thumbnail() ) {
						the_post_thumbnail(
							'large',
							array(
								'class'         => 'dx-post-img',
								'loading'       => 'eager',
								'fetchpriority' => 'high',
							)
						);
					}
					the_content();
					?>
				</article>

				<?php $dx_adjacent = dx_adjacent_posts(); ?>
				<?php if ( $dx_adjacent ) : ?>
					<nav class="dx-pager" aria-label="<?php esc_attr_e( 'מאמרים נוספים', 'diromax' ); ?>">
						<?php foreach ( $dx_adjacent as $dx_link ) : ?>
							<a class="btn btn-g" href="<?php echo esc_url( $dx_link['url'] ); ?>"><?php echo esc_html( $dx_link['label'] . ': ' . $dx_link['title'] ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

				<div class="dx-actions">
					<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-o"><?php dx_text( 'general.post_1' ); ?></a>
				</div>
			</div>
		</section>
	<?php
endwhile;

get_footer();

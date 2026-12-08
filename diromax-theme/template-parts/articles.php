<?php
/**
 * The articles page of the design (articles.html) with real posts.
 *
 * The grid repeats the design's pattern of six (docs/design-v4/build-notes.md §8): a leading
 * card with excerpt, four small cards, one wide card with excerpt. Each card
 * links to its article; a post without an image keeps the placeholder box,
 * without its caption. The design's suggested topics and its work note are
 * not printed: no article is shown that was not written.
 *
 * Expects $args['query'] (WP_Query) and $args['title'] (the h1).
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dx_query = isset( $args['query'] ) && $args['query'] instanceof WP_Query ? $args['query'] : $GLOBALS['wp_query'];
$dx_title = isset( $args['title'] ) ? (string) $args['title'] : __( 'איך חושבים על נכס שיש לו עוד מה לתת.', 'diromax' );

/*
 * The three card shapes of the design: the card's classes and style, the
 * image box style, the text box style, the title style, and whether the
 * excerpt shows.
 */
$dx_shapes      = array(
	'feat'  => array( 'dx-feat card rv', 'display:flex;flex-direction:column;padding:12px 12px 28px;border-color:rgba(29,58,143,0.22)', 'flex:1 1 auto;min-height:240px;border-radius:18px', 'padding:24px clamp(10px,1.6vw,20px) 0;display:flex;flex-direction:column;gap:12px;align-items:flex-start', 'font-size:clamp(24px,2.6vw,36px);font-weight:800;line-height:1.15;letter-spacing:-0.01em', 'font-size:17px;max-width:52ch' ),
	'small' => array( 's3 card rv', 'display:flex;flex-direction:column;padding:10px 10px 24px', 'height:112px', 'padding:18px 10px 0;display:flex;flex-direction:column;gap:12px;flex:1;align-items:flex-start', 'font-size:19.5px;font-weight:800;line-height:1.25', '' ),
	'wide'  => array( 's12 card rv', 'display:flex;flex-wrap:wrap;align-items:stretch;padding:12px;gap:8px clamp(16px,3vw,40px)', 'flex:1 1 280px;min-height:170px;border-radius:18px', 'flex:2 1 340px;padding:clamp(14px,2vw,28px) clamp(8px,1.4vw,18px);display:flex;flex-direction:column;justify-content:center;gap:12px;align-items:flex-start', 'font-size:clamp(22px,2.2vw,30px);font-weight:800;line-height:1.2', 'max-width:56ch' ),
);
$dx_default_cat = (int) get_option( 'default_category' );
?>
		<section class="sec" style="padding-top:clamp(48px,6.4vw,104px);padding-bottom:clamp(36px,4.4vw,64px)">
			<div class="dots" aria-hidden="true"></div>
			<div class="wrap">
				<h1 class="h1 rv" style="max-width:16ch">
					<?php echo esc_html( $dx_title ); ?>
				</h1>
			</div>
		</section>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<?php if ( $dx_query->post_count > 0 ) : ?>
					<div class="dx-grid">
						<?php
						$dx_index = 0;
						while ( $dx_query->have_posts() ) :
							$dx_query->the_post();
							$dx_slot  = $dx_index % 6;
							$dx_shape = $dx_shapes[ 0 === $dx_slot ? 'feat' : ( 5 === $dx_slot ? 'wide' : 'small' ) ];
							$dx_cats  = array_values(
								array_filter(
									get_the_category(),
									static fn( $cat ) => $cat->term_id !== $dx_default_cat
								)
							);
							++$dx_index;
							?>
							<article class="<?php echo esc_attr( $dx_shape[0] ); ?>" style="<?php echo esc_attr( $dx_shape[1] ); ?>">
								<?php if ( has_post_thumbnail() ) : ?>
									<div class="ph dx-ph-img" style="<?php echo esc_attr( $dx_shape[2] ); ?>"><?php the_post_thumbnail( 'large', array( 'class' => 'dx-card-img' ) ); ?></div>
								<?php else : ?>
									<div class="ph" style="<?php echo esc_attr( $dx_shape[2] ); ?>" aria-hidden="true"></div>
								<?php endif; ?>
								<div style="<?php echo esc_attr( $dx_shape[3] ); ?>">
									<?php if ( $dx_cats ) : ?>
										<span class="tag"><?php echo esc_html( $dx_cats[0]->name ); ?></span>
									<?php endif; ?>
									<h2 style="<?php echo esc_attr( $dx_shape[4] ); ?>"><a class="dx-stretch" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
									<?php if ( '' !== $dx_shape[5] && has_excerpt() ) : ?>
										<p class="body" style="<?php echo esc_attr( $dx_shape[5] ); ?>"><?php echo esc_html( get_the_excerpt() ); ?></p>
									<?php endif; ?>
								</div>
							</article>
							<?php
						endwhile;
						wp_reset_postdata();
						?>
					</div>
					<?php
					$dx_pages = (int) $dx_query->max_num_pages;
					$dx_paged = max( 1, (int) get_query_var( 'paged' ) );
					if ( $dx_pages > 1 ) :
						?>
						<nav class="dx-pager" aria-label="<?php esc_attr_e( 'עמודי המאמרים', 'diromax' ); ?>">
							<?php if ( $dx_paged > 1 ) : ?>
								<a class="btn btn-g" href="<?php echo esc_url( get_pagenum_link( $dx_paged - 1 ) ); ?>"><?php esc_html_e( 'מאמרים חדשים יותר', 'diromax' ); ?></a>
							<?php endif; ?>
							<?php if ( $dx_paged < $dx_pages ) : ?>
								<a class="btn btn-g" href="<?php echo esc_url( get_pagenum_link( $dx_paged + 1 ) ); ?>"><?php esc_html_e( 'מאמרים קודמים', 'diromax' ); ?></a>
							<?php endif; ?>
						</nav>
					<?php endif; ?>
				<?php else : ?>
					<p style="font-size:14.5px;color:var(--mut)"><?php esc_html_e( 'עוד אין כאן מאמרים.', 'diromax' ); ?></p>
				<?php endif; ?>
			</div>
		</section>

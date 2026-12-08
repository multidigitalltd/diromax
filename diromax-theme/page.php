<?php
/**
 * A text page (privacy policy, terms and the like): the design's opening
 * block, then the page content at a readable width.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-head', null, array( 'title' => get_the_title() ) );
	?>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-text">
					<?php the_content(); ?>
				</div>
			</div>
		</section>
	<?php
endwhile;

get_footer();

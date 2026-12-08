<?php
/**
 * Page not found: the design's opening block and the two ways on.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part(
	'template-parts/page-head',
	null,
	array(
		'title' => dx_content( 'general.e404_title' ),
		'lead'  => dx_content( 'general.e404_lead' ),
	)
);
?>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-actions" style="margin-top:0">
					<a href="<?php echo esc_url( dx_view_url( 'improve' ) ); ?>" class="btn btn-o"><?php dx_text( 'general.e404_1' ); ?></a>
					<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-g"><?php dx_text( 'general.e404_2' ); ?></a>
				</div>
			</div>
		</section>
<?php
get_footer();

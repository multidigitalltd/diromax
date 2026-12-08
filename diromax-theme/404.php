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
		'title' => __( 'הגעת לכתובת שלא קיימת.', 'diromax' ),
		'lead'  => __( 'אבל אם יש לך נכס עם פוטנציאל — הגעת למקום הנכון.', 'diromax' ),
	)
);
?>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-actions" style="margin-top:0">
					<a href="<?php echo esc_url( dx_view_url( 'improve' ) ); ?>" class="btn btn-o">לעמוד השבחת נכסים</a>
					<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-g">צור קשר</a>
				</div>
			</div>
		</section>
<?php
get_footer();

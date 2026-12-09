<?php
/**
 * Template Name: דף נחיתה · בדיקת פוטנציאל
 *
 * The campaign landing page "לא מוכרים לפני שבודקים", exactly as approved
 * (handoff-landing/reference/site/landing.html). It prints the whole document
 * itself: its own top bar and footer, never the site's header.php and
 * footer.php, and its own stylesheet and script (inc/landing.php). The page's
 * text is fixed in the template parts; the editor's content is not used.
 *
 * Added without a visible change: wp_head/body_class/wp_footer, the skip link
 * and the id on <main>, the form's hidden fields. Added where the standard
 * requires it on every page: the legal line and credit in the footer, the
 * accessibility toolbar and the first-visit privacy notice, as on the site.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?><!DOCTYPE html>
<html <?php language_attributes(); ?><?php dx_landing_html_class(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="dx-skip" href="#dx-main"><?php esc_html_e( 'דלג לתוכן הראשי', 'diromax' ); ?></a>
<div dir="rtl" class="lp2" style="position:relative;background:#f4f7fd;color:#111a3a;font-family:'Ploni Round',sans-serif;min-height:100vh;text-wrap:pretty;overflow-x:clip">

<?php get_template_part( 'template-parts/landing/01-header' ); ?>

	<main id="dx-main">

<?php
foreach ( array( '02-hero', '03-moment', '04-potential', '05-too-late', '06-steps', '07-faq', '08-closing' ) as $dx_part ) {
	get_template_part( 'template-parts/landing/' . $dx_part );
	echo "\n";
}
?>
	</main>

<?php get_template_part( 'template-parts/landing/09-footer' ); ?>

<?php get_template_part( 'template-parts/landing/10-check-form' ); ?>

<?php dx_a11y_toolbar(); ?>
<?php get_template_part( 'template-parts/privacy-notice' ); ?>
</div>
<?php wp_footer(); ?>
</body>
</html>

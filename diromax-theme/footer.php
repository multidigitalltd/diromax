<?php
/**
 * Footer: closes <main>, then the footer, the WhatsApp button, the bottom bar
 * on phones and the page wrapper opened in header.php.
 *
 * Markup copied from the approved design (Diromax v4). Added: the legal links
 * and the Multi Digital credit on the bottom line, the accessibility toolbar
 * and the privacy notice.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	</main>

	<footer class="foot dk sc sc-end">
		<svg class="fsky" viewBox="0 0 1200 120" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path class="fo" pathLength="100" d="M270 68 V46 H390 V68"></path><path class="fo" pathLength="100" d="M510 54 V32 H610 V54"></path><path class="fo" pathLength="100" d="M756 64 V42 H866 V64"></path><path class="fo" pathLength="100" d="M1010 58 V36 H1130 V58"></path><path class="fb" d="M40 120 V60 H130 V120 M150 120 V36 H220 V120 M270 120 V68 H390 V120 M410 120 V28 H490 V120 M510 120 V54 H610 V120 M660 120 V40 H736 V120 M756 120 V64 H866 V120 M886 120 V32 H970 V120 M1010 120 V58 H1130 V120 M1140 120 V42 H1190 V120"></path><path class="fw" d="M58 72 h10 v8 h-10 Z M80 72 h10 v8 h-10 Z M102 72 h10 v8 h-10 Z M58 94 h10 v8 h-10 Z M80 94 h10 v8 h-10 Z M102 94 h10 v8 h-10 Z M168 48 h10 v8 h-10 Z M192 48 h10 v8 h-10 Z M168 70 h10 v8 h-10 Z M192 70 h10 v8 h-10 Z M168 92 h10 v8 h-10 Z M192 92 h10 v8 h-10 Z M289 80 h10 v8 h-10 Z M313 80 h10 v8 h-10 Z M337 80 h10 v8 h-10 Z M361 80 h10 v8 h-10 Z M289 102 h10 v8 h-10 Z M313 102 h10 v8 h-10 Z M337 102 h10 v8 h-10 Z M361 102 h10 v8 h-10 Z M432 40 h10 v8 h-10 Z M458 40 h10 v8 h-10 Z M432 62 h10 v8 h-10 Z M458 62 h10 v8 h-10 Z M432 84 h10 v8 h-10 Z M458 84 h10 v8 h-10 Z M530 66 h10 v8 h-10 Z M555 66 h10 v8 h-10 Z M580 66 h10 v8 h-10 Z M530 88 h10 v8 h-10 Z M555 88 h10 v8 h-10 Z M580 88 h10 v8 h-10 Z M680 52 h10 v8 h-10 Z M706 52 h10 v8 h-10 Z M680 74 h10 v8 h-10 Z M706 74 h10 v8 h-10 Z M680 96 h10 v8 h-10 Z M706 96 h10 v8 h-10 Z M778 76 h10 v8 h-10 Z M806 76 h10 v8 h-10 Z M834 76 h10 v8 h-10 Z M778 98 h10 v8 h-10 Z M806 98 h10 v8 h-10 Z M834 98 h10 v8 h-10 Z M902 44 h10 v8 h-10 Z M923 44 h10 v8 h-10 Z M944 44 h10 v8 h-10 Z M902 66 h10 v8 h-10 Z M923 66 h10 v8 h-10 Z M944 66 h10 v8 h-10 Z M902 88 h10 v8 h-10 Z M923 88 h10 v8 h-10 Z M944 88 h10 v8 h-10 Z M1029 70 h10 v8 h-10 Z M1053 70 h10 v8 h-10 Z M1077 70 h10 v8 h-10 Z M1101 70 h10 v8 h-10 Z M1029 92 h10 v8 h-10 Z M1053 92 h10 v8 h-10 Z M1077 92 h10 v8 h-10 Z M1101 92 h10 v8 h-10 Z M1152 54 h10 v8 h-10 Z M1168 54 h10 v8 h-10 Z M1152 76 h10 v8 h-10 Z M1168 76 h10 v8 h-10 Z M1152 98 h10 v8 h-10 Z M1168 98 h10 v8 h-10 Z M246 120 V104 M237 98 a9 9 0 1 0 18 0 a9 9 0 1 0 -18 0 M632 120 V104 M623 98 a9 9 0 1 0 18 0 a9 9 0 1 0 -18 0 M992 120 V104 M983 98 a9 9 0 1 0 18 0 a9 9 0 1 0 -18 0"></path></svg>
		<div class="wrap fgrid">
			<div class="f-brand">
				<div class="f-logo">
					<svg class="lg-m lg-ft" viewBox="0 0 63 94" role="img" aria-label="דירומקס"><path class="lg-fl" d="M5 0 H49 A14 14 0 0 1 63 14 V21 A3 3 0 0 1 60 24 H3 A3 3 0 0 1 0 21 V5 A5 5 0 0 1 5 0 Z" fill="#ee7c1a"></path><path d="M5 30 H31 A32 32 0 0 1 31 94 H5 A5 5 0 0 1 0 89 V35 A5 5 0 0 1 5 30 Z" fill="#ffffff"></path></svg>
					<span class="lg-n"><b>דירומקס</b><i>DIROMAX</i></span>
				</div>
				<p class="lead" style="max-width:36ch;margin-bottom:26px"><?php dx_text( 'general.footer_1' ); ?></p>
				<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-o btn-sm"><?php dx_text( 'general.footer_2' ); ?></a>
			</div>
			<div>
				<div class="f-h"><?php dx_text( 'general.footer_3' ); ?></div>
				<div class="f-list">
<?php dx_footer_nav_links(); ?>
				</div>
			</div>
			<div>
				<div class="f-h"><?php dx_text( 'general.footer_4' ); ?></div>
				<div class="f-list">
					<a href="<?php echo esc_url( 'tel:' . dx_phone_tel() ); ?>" style="font-family:'Archivo',sans-serif;font-size:22px;font-weight:800;color:var(--hi);direction:ltr"><?php echo esc_html( dx_phone() ); ?></a>
					<a href="<?php echo esc_url( 'mailto:' . dx_email() ); ?>" style="font-size:17px;color:var(--hi);direction:ltr"><?php echo esc_html( dx_email() ); ?></a>
					<a href="<?php echo esc_url( dx_wa_url() ); ?>" target="_blank" rel="noopener" style="font-size:17px;color:var(--hi)"><?php dx_text( 'general.footer_5' ); ?></a>
				</div>
			</div>
		</div>
		<div class="wrap">
			<div class="f-legal">
				<span><?php dx_text( 'general.footer_6' ); ?></span>
				<span><?php dx_text( 'general.footer_7' ); ?></span>
				<?php dx_footer_legal(); ?>
			</div>
		</div>
	</footer>

	<a class="wa" href="<?php echo esc_url( dx_wa_url() ); ?>" target="_blank" rel="noopener" aria-label="<?php dx_attr( 'general.footer_8' ); ?>">
		<span class="wa-t"><?php dx_text( 'general.footer_9' ); ?></span>
		<span class="wa-i"><?php dx_wa_icon(); ?></span>
	</a>
	<div class="dock dk">
		<a class="dock-tel" href="<?php echo esc_url( 'tel:' . dx_phone_tel() ); ?>"><?php dx_text( 'general.footer_10' ); ?></a>
		<a class="dock-wa" href="<?php echo esc_url( dx_wa_url() ); ?>" target="_blank" rel="noopener"><?php dx_wa_icon(); ?><span><?php dx_text( 'general.footer_11' ); ?></span></a>
		<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-o" style="flex:1.3;padding:13px 10px;font-size:15.5px;box-shadow:none"><?php dx_text( 'general.footer_12' ); ?></a>
	</div>
	<div style="position:relative;z-index:1;height:84px;background:#12235f"></div>

<?php dx_a11y_toolbar(); ?>
<?php get_template_part( 'template-parts/privacy-notice' ); ?>
</div>
<?php wp_footer(); ?>
</body>
</html>

<?php
/**
 * Landing page: The page's own top bar: logo (not a link), phone, "בדיקה חינם". No navigation, no menu.
 *
 * Markup copied from the approved landing page (handoff-landing/reference/site/landing.html).
 * Only file paths and contact details come from the theme.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	<div class="sky" aria-hidden="true"></div>
	<div class="cur" aria-hidden="true"><i class="cur-r"></i><i class="cur-x"></i><i class="cur-d"></i></div>
	<div class="dx-progress" aria-hidden="true"></div>

	<header style="position:sticky;top:0;z-index:50;padding:12px clamp(10px,2vw,24px) 0">
		<div class="bar">
			<div class="logo-b" style="cursor:default">
				<svg class="lg-m lg-hd" viewBox="0 0 63 94" role="img" aria-label="דירומקס"><path class="lg-fl" d="M5 0 H49 A14 14 0 0 1 63 14 V21 A3 3 0 0 1 60 24 H3 A3 3 0 0 1 0 21 V5 A5 5 0 0 1 5 0 Z" fill="#ee7c1a"></path><path d="M5 30 H31 A32 32 0 0 1 31 94 H5 A5 5 0 0 1 0 89 V35 A5 5 0 0 1 5 30 Z" fill="#1d3a8f"></path></svg>
				<span class="lg-t"><span class="lg-n"><b>דירומקס</b><i>DIROMAX</i></span><span class="lg-s">מגיע לכם את המקסימום</span></span>
			</div>
			<div class="lp-act">
				<a class="lp-tel" href="<?php echo esc_url( 'tel:' . dx_phone_tel() ); ?>"><span>רוצים לדבר?</span><b><?php echo esc_html( dx_phone() ); ?></b></a>
				<button type="button" data-lp-open class="btn btn-o btn-sm" style="white-space:nowrap;flex:0 0 auto">בדיקה חינם</button>
			</div>
		</div>
	</header>

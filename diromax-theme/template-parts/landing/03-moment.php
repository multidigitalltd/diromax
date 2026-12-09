<?php
/**
 * Landing page: "ברגע שחתמתם, ההרחבה של הקונה." and the rooftop band.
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
		<!-- ===== ברגע שחתמתם ===== -->
		<section class="sec" style="padding-bottom:0">
			<div class="wrap sc">
				<p class="mega dx-fill">
					ברגע שחתמתם,<br><span class="go" style="white-space:nowrap">ההרחבה של הקונה.</span>
				</p>
				<div class="st-row">
					<p class="st-a rv">
						את הבדיקה הזאת עושים רק בזמן אחד: לפני שמוכרים.
					</p>
					<div class="st-b rv d1">
						<p class="body">
							היום האופציה להרחבה שייכת לכם, עם כל מה שהיא שווה. ביום שחותמים על חוזה היא עוברת לקונה יחד עם הדירה, ומי שירוויח ממנה הוא כבר לא אתם.
						</p>
						<button type="button" data-lp-open class="btn btn-o">בדקו את הדירה שלי, חינם</button>
					</div>
				</div>
			</div>
			<div class="wrap sc" style="margin-top:clamp(40px,5vw,76px)">
				<div class="band rv rv-zoom">
					<div class="band-in"><img src="<?php echo esc_url( dx_img( 'band-rooftop.webp' ) ); ?>" width="1200" height="515" alt="גג שטוח של בניין עירוני בשעת שקיעה" decoding="async" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block"><svg class="bov" viewBox="0 0 1200 515" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
						<g class="nf-plan">
							<path class="nf-floor" d="M0 398 H492 L592 515 H0 Z"></path>
							<path class="nf-dash" d="M200 398 L114 515 M360 398 L405 515 M162 450 H380"></path>
						</g>
						<g class="nf-wall">
							<path class="nf-w" d="M-10 352 H490 V236 H-10 Z"></path>
							<path class="nf-w nf-w2" d="M490 352 L801 515 V204 L490 236 Z"></path>
							<path class="nf-win" d="M50 262 H170 V332 H50 Z M215 262 H335 V332 H215 Z M370 262 H465 V332 H370 Z M540 345.8 L640 384.4 V266.8 L540 263.3 Z M680 399.9 L770 434.6 V271.4 L680 268.2 Z"></path>
							<path class="nf-mul" d="M110 262 V332 M275 262 V332 M417 262 V332 M590 365 V265 M725 417 V270"></path>
							<path class="nf-slab" d="M-10 224 H490 L801 192 V204 L490 236 H-10 Z"></path>
						</g>
						<path class="nf-edge" pathLength="100" d="M-10 236 H490 L801 204 M490 236 V352"></path>
					</svg></div>
					<div class="nf-tag"><i></i>לפעמים זו קומה שלמה</div>
				</div>
			</div>
		</section>

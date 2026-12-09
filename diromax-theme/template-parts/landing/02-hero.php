<?php
/**
 * Landing page: Opening: question, headline, campaign line, address bar, ticks, and the photo with its 10-second story.
 *
 * Markup copied from the approved landing page (handoff-landing/reference/site/landing.html).
 * Only file paths and contact details come from the theme. Added: the line
 * with the phone and WhatsApp shown without JavaScript (dx_landing_noscript()).
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		<!-- ===== פתיחה ===== -->
		<section class="sec hero dk">
			<div class="wrap">
				<div class="l2-hero-g">
					<div>
						<p class="l2-kick rv">מוכרים דירה עם אופציה להרחבה?</p>
						<h1 class="h1 l2-h1">
							<span class="rv rv-line d1" style="display:inline-block">לא מוכרים</span><br><span class="rv rv-line d2 go" style="display:inline-block">לפני שבודקים.</span>
						</h1>
						<p class="l2-say rv d3">ייתכן שאתם מפסידים <b>מאות אלפי שקלים!</b></p>
						<form class="l2-start rv d4" novalidate data-lp-start>
							<label><span>עיר</span><input type="text" name="city" autocomplete="address-level2" required placeholder="באיזו עיר הדירה?"></label>
							<label><span>רחוב ומספר בית</span><input type="text" name="street" autocomplete="address-line1" required placeholder="הכתובת של הדירה"></label>
							<button type="submit" class="btn btn-o">בדקו את הדירה שלי</button>
						</form>
						<?php dx_landing_noscript(); ?>
						<ul class="lp-ticks rv d5">
							<li><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4.5 10.5 l3.6 3.6 L15.5 6.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path></svg>בדיקה חינם</li>
							<li><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4.5 10.5 l3.6 3.6 L15.5 6.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path></svg>דוח אישי על הדירה שלכם</li>            </ul>
					</div>

					<div class="hero-vis sc l2-vis">
						<div class="hero-glow" aria-hidden="true"></div>
						<div class="hero-frame rv rv-zoom d2">
							<?php /* As on the home page: phones show the photo as a centred square (diromax-landing.css, max-width 700px), so they get that square alone, 58 KB instead of 99 KB. It is the first thing a phone paints (LCP, standard 9.1). */ ?>
							<picture>
								<source media="(max-width: 700px)" srcset="<?php echo esc_url( dx_img( 'hero-building-square.webp' ) ); ?>" width="608" height="608">
								<img src="<?php echo esc_url( dx_img( 'hero-building.webp' ) ); ?>" width="608" height="760" alt="בניין מגורים בן ארבע קומות בחזית אבן, עם קומת גג" decoding="async" fetchpriority="high" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block">
							</picture>
							<svg class="ov" viewBox="0 0 608 760" preserveAspectRatio="none" aria-hidden="true">
						<g class="ov-plan">
							<rect class="ov-bg" x="93" y="168" width="425" height="118"></rect>
							<path class="ov-grid" d="M93 198 H518 M93 228 H518 M93 258 H518 M123 168 V286 M153 168 V286 M183 168 V286 M213 168 V286 M243 168 V286 M273 168 V286 M303 168 V286 M333 168 V286 M363 168 V286 M393 168 V286 M423 168 V286 M453 168 V286 M483 168 V286 M513 168 V286"></path>
							<path class="ov-sk" d="M137 200 H318 V284 H137 Z M227 200 V284 M374 200 H486 V284 H374 Z M430 200 V284 M93 244 H518"></path>
							<rect class="ov-dash" x="93" y="168" width="425" height="118"></rect>
						</g>
						<path class="ov-line" pathLength="100" d="M93 286 V168 H518 V286 Z"></path>
						<path class="ov-dim" d="M550 286 V168 M542 181 l8 -13 l8 13 M542 273 l8 13 l8 -13"></path>
					</svg>
							<div class="ov-tag">האופציה להרחבה</div>
							<div class="l2-worth"><span class="w1">יכולה להיות שווה<b>מאות אלפי ₪</b></span><span class="w2">ועכשיו היא<b>של הקונה</b></span></div>
							<div class="l2-stamp" aria-hidden="true">נמכר</div>
						</div>
					</div>
				</div>
			</div>
		</section>

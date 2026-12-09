<?php
/**
 * Landing page: Closing: second address bar and the contract drawing (wide screens only).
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
		<!-- ===== סיום ===== -->
		<section class="sec" style="padding-top:0;padding-bottom:0">
			<div class="wrap">
				<div class="cta dk cta-in sc">
					<div class="l2-end">
						<div class="l2-end-t">
						<p class="l2-kick rv">רגע לפני שחותמים:</p>
						<h2 class="h2 rv d1">בדקו כמה הדירה שלכם <span class="go">שווה באמת.</span></h2>
						<form class="l2-start rv d2" novalidate data-lp-start>
							<label><span>עיר</span><input type="text" name="city" autocomplete="address-level2" required placeholder="באיזו עיר הדירה?"></label>
							<label><span>רחוב ומספר בית</span><input type="text" name="street" autocomplete="address-line1" required placeholder="הכתובת של הדירה"></label>
							<button type="submit" class="btn btn-o">בדקו את הדירה שלי</button>
						</form>
						<?php dx_landing_noscript(); ?>
						<ul class="lp-ticks rv d3">
							<li><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4.5 10.5 l3.6 3.6 L15.5 6.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path></svg>בדיקה חינם</li>
							<li><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4.5 10.5 l3.6 3.6 L15.5 6.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path></svg>דוח אישי על הדירה שלכם</li>            </ul>
						</div>
						<div class="l2-deal rv rv-zoom d2" aria-hidden="true">
							<i class="dl-back"></i>
							<div class="dl-sheet">
								<div class="dl-top"><b>חוזה מכר</b><span>טיוטה</span></div>
								<div class="dl-row"><span>הדירה</span><i></i></div>
								<div class="dl-row"><span>המחיר</span><i class="s"></i></div>
								<div class="dl-miss"><b>האופציה להרחבה</b><em>לא נבדקה</em></div>
								<div class="dl-sign"><span>חתימת המוכר</span><i></i>
									<svg class="dl-pen" viewBox="0 0 125 105"><g transform="translate(10 10) rotate(38)"><path d="M0 0 L24 -7.5 V7.5 Z" fill="#0c1330"></path><rect x="24" y="-8" width="9" height="16" rx="2" fill="#c9d3ee"></rect><rect x="33" y="-8.5" width="84" height="17" rx="4" fill="#ee7c1a"></rect><rect x="33" y="-8.5" width="84" height="6" rx="3" fill="#ff9d42"></rect><rect x="113" y="-8.5" width="19" height="17" rx="6" fill="#0c1330"></rect></g></svg>
								</div>
								<div class="dl-stamp">קודם בודקים</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>

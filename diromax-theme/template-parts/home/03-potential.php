<?php
/**
 * Home page, section 03-potential.
 *
 * Markup copied from the approved design (Diromax v4, index.html). The texts come
 * from the content registry (inc/content-schema.php, editable under
 * "תוכן האתר"); links, contact details, asset paths and the form plumbing
 * are PHP too.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		<section class="sec">
			<div class="wrap">
				<h2 class="h2 rv" style="max-width:20ch;margin-bottom:clamp(36px,4.4vw,64px)">
					<?php dx_text( 'home.potential_1' ); ?>
				</h2>
				<div class="pot sc">
				<div class="pot-vis rv rv-zoom" aria-hidden="true">
					<svg class="bld" viewBox="0 0 520 410">
						<rect class="nb" x="28" y="250" width="92" height="138" rx="2"></rect>
						<rect class="nb" x="420" y="214" width="76" height="174" rx="2"></rect>
						<rect class="env" x="150" y="124" width="220" height="66" rx="2"></rect>
						<path class="env" d="M394 190 V124 M388 133 l6 -9 l6 9 M388 181 l6 9 l6 -9"></path>
						<rect class="ex" x="150" y="190" width="220" height="198" rx="2"></rect>
						<path class="ex" d="M142 190 H378"></path>
						<path class="exl" d="M150 256 H370 M150 322 H370 M176 204 h40 v34 h-40 Z M304 204 h40 v34 h-40 Z M250 204 h20 v34 h-20 Z M176 270 h40 v34 h-40 Z M304 270 h40 v34 h-40 Z M250 270 h20 v34 h-20 Z M176 336 h40 v34 h-40 Z M304 336 h40 v34 h-40 Z M244 388 v-46 h32 v46"></path>
						<g class="g1">
							<rect class="ad" x="150" y="124" width="220" height="66" rx="2"></rect>
							<path class="ad" d="M142 124 H378"></path>
							<path class="adl" d="M176 138 h40 v34 h-40 Z M304 138 h40 v34 h-40 Z M250 138 h20 v34 h-20 Z"></path>
						</g>
						<g class="g2">
							<rect class="ad" x="370" y="322" width="46" height="66" rx="2"></rect>
							<path class="adl" d="M382 336 h22 v18 h-22 Z M386 388 v-22 h14 v22"></path>
						</g>
						<g class="g3">
							<rect class="ad" x="114" y="212" width="36" height="26" rx="2"></rect>
							<rect class="ad" x="114" y="278" width="36" height="26" rx="2"></rect>
							<path class="adl" d="M123 212 v26 M132 212 v26 M141 212 v26 M123 278 v26 M132 278 v26 M141 278 v26"></path>
						</g>
						<path class="gr" d="M12 388 H508"></path>
					</svg>
				</div>
				<div class="pot-list">
					<div class="pot-i p1 rv">
						<h3 class="h3"><?php dx_text( 'home.potential_2' ); ?></h3>
						<p class="body"><?php dx_text( 'home.potential_3' ); ?></p>
					</div>
					<div class="pot-i p2 rv">
						<h3 class="h3"><?php dx_text( 'home.potential_4' ); ?></h3>
						<p class="body"><?php dx_text( 'home.potential_5' ); ?></p>
					</div>
					<div class="pot-i p3 rv">
						<h3 class="h3"><?php dx_text( 'home.potential_6' ); ?></h3>
						<p class="body"><?php dx_text( 'home.potential_7' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		</section>

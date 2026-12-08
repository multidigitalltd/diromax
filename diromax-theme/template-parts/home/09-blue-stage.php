<?php
/**
 * Home page, section 09-blue-stage.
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
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="bluep dk">
					<h2 class="rv" style="font-size:clamp(32px,5vw,76px);font-weight:800;line-height:1.03;letter-spacing:-0.025em;max-width:24ch;margin-bottom:clamp(40px,5.4vw,80px)">
						<?php dx_text( 'home.stage_1' ); ?><br><?php dx_text( 'home.stage_2' ); ?>
					</h2>
					<div class="dx-grid" style="gap:clamp(28px,4vw,56px) clamp(24px,3.4vw,56px)">
						<div class="s4 bcol rv">
							<svg class="ti tw" viewBox="0 0 120 84" aria-hidden="true"><circle class="fx" cx="52" cy="44" r="29"></circle><circle cx="52" cy="44" r="17"></circle><circle cx="52" cy="44" r="4"></circle><path class="mvl t-draw" d="M104 14 L56 42 M56 42 l13 -1 M56 42 l5 -12" stroke-width="2.8" stroke-dasharray="86" style="--len:86"></path></svg>
							<h3 class="h3" style="font-size:24px"><?php dx_text( 'home.stage_3' ); ?></h3>
							<p class="body" style="color:var(--tx2)"><?php dx_text( 'home.stage_4' ); ?></p>
						</div>
						<div class="s4 bcol rv">
							<svg class="ti tw" viewBox="0 0 120 84" aria-hidden="true"><rect class="fx" x="24" y="14" width="18" height="18" rx="2"></rect><rect class="fx" x="51" y="14" width="18" height="18" rx="2"></rect><rect class="fx" x="78" y="14" width="18" height="18" rx="2"></rect><path d="M33 32 L56 56 M60 32 V54 M87 32 L64 56"></path><circle class="mv t-drop" cx="60" cy="64" r="11"></circle></svg>
							<h3 class="h3" style="font-size:24px"><?php dx_text( 'home.stage_5' ); ?></h3>
							<p class="body" style="color:var(--tx2)"><?php dx_text( 'home.stage_6' ); ?></p>
						</div>
						<div class="s4 bcol rv">
							<svg class="ti tw" viewBox="0 0 120 84" aria-hidden="true"><circle class="fx" cx="60" cy="42" r="29"></circle><path class="mvl t-draw" d="M46 43 l10 10 l19 -21" stroke-width="3.4" stroke-dasharray="46" style="--len:46"></path></svg>
							<h3 class="h3" style="font-size:24px"><?php dx_text( 'home.stage_7' ); ?></h3>
							<p class="body" style="color:var(--tx2)"><?php dx_text( 'home.stage_8' ); ?></p>
						</div>
					</div>
				</div>
			</div>
		</section>

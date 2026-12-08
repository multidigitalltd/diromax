<?php
/**
 * Home page, section 06-process.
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
		<section id="process" class="sec" style="scroll-margin-top:100px;padding-top:0">
			<div class="wrap">
				<div class="dx-grid" style="gap:clamp(28px,3vw,48px) clamp(20px,3.4vw,56px)">
					<div class="s4 dx-sticky">
						<h2 class="h2 rv" style="margin-bottom:20px">
							<?php dx_text( 'home.process_1' ); ?>
						</h2>
						<p class="lead rv d1" style="max-width:30ch"><?php dx_text( 'home.process_2' ); ?></p>
					</div>

					<div class="s8 steps sc">
						<div class="rail" aria-hidden="true"><span class="rail-fill"></span></div>
						<div class="step sc rv">
							<span class="node" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16 L20.5 20.5"></path></svg></span>
							<h3 class="h3"><?php dx_text( 'home.process_3' ); ?></h3>
							<p class="body"><?php dx_text( 'home.process_4' ); ?></p>
						</div>
						<div class="step sc rv">
							<span class="node" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><circle cx="5.5" cy="19" r="2"></circle><circle cx="18.5" cy="5" r="2"></circle><path d="M7.5 19 H14.5 a3.5 3.5 0 0 0 0 -7 H9.5 a3.5 3.5 0 0 1 0 -7 H16.5"></path></svg></span>
							<h3 class="h3"><?php dx_text( 'home.process_5' ); ?></h3>
							<p class="body"><?php dx_text( 'home.process_6' ); ?></p>
						</div>
						<div class="step sc rv">
							<span class="node" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M4 20 l1 -4.5 L16.5 4 a1.6 1.6 0 0 1 2.3 0 l1.2 1.2 a1.6 1.6 0 0 1 0 2.3 L8.5 19 Z"></path><path d="M14.5 6 l3.5 3.5"></path></svg></span>
							<h3 class="h3"><?php dx_text( 'home.process_7' ); ?></h3>
							<p class="body"><?php dx_text( 'home.process_8' ); ?></p>
						</div>
						<div class="step sc rv">
							<span class="node" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.2"></circle><path d="M3 20 v-1 a6 6 0 0 1 12 0 v1"></path><path d="M16 5.2 a3.2 3.2 0 0 1 0 5.6"></path><path d="M17.5 14.2 a6 6 0 0 1 3.5 4.8 v1"></path></svg></span>
							<h3 class="h3"><?php dx_text( 'home.process_9' ); ?></h3>
							<p class="body"><?php dx_text( 'home.process_10' ); ?></p>
						</div>
						<div class="step sc rv">
							<span class="node" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M7 3 h7 l4 4 v13 a1 1 0 0 1 -1 1 H7 a1 1 0 0 1 -1 -1 V4 a1 1 0 0 1 1 -1 Z"></path><path d="M14 3 v4 h4"></path><path d="M9 14 l2.2 2.2 L15.5 12"></path></svg></span>
							<h3 class="h3"><?php dx_text( 'home.process_11' ); ?></h3>
							<p class="body"><?php dx_text( 'home.process_12' ); ?></p>
						</div>
						<div class="step sc rv">
							<span class="node" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 9.7 H21 M3 14.3 H21 M9 5 V9.7 M15 9.7 V14.3 M9 14.3 V19"></path></svg></span>
							<h3 class="h3"><?php dx_text( 'home.process_13' ); ?></h3>
							<p class="body"><?php dx_text( 'home.process_14' ); ?></p>
						</div>
						<div class="step sc rv" style="border-bottom:none">
							<span class="node node-o" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M3 17 l6 -6 l4 4 l8 -8"></path><path d="M15 7 h6 v6"></path></svg></span>
							<h3 class="h3"><?php dx_text( 'home.process_15' ); ?></h3>
							<p class="body"><?php dx_text( 'home.process_16' ); ?></p>
						</div>
					</div>
				</div>
			</div>
		</section>

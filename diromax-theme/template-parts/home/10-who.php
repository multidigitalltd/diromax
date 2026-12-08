<?php
/**
 * Home page, section 10-who.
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
				<h2 class="h2 rv" style="max-width:18ch;margin-bottom:clamp(32px,4vw,56px)">
					<?php dx_text( 'home.who_1' ); ?>
				</h2>
				<div class="who-grid">
				<div class="who card rv">
					<svg class="ti wi" viewBox="0 0 120 84" aria-hidden="true"><path d="M16 78 H104"></path><rect class="fx" x="36" y="38" width="48" height="40" rx="1.5"></rect><path d="M46 48 h10 v9 h-10 Z M64 48 h10 v9 h-10 Z M54 78 v-13 h12 v13"></path><path class="mvl t-draw" d="M36 38 V16 H84 V38" stroke-width="2.6" stroke-dasharray="94" style="--len:94"></path></svg>
					<div>
						<h3 class="h3"><?php dx_text( 'home.who_2' ); ?></h3>
						<p class="body"><?php dx_text( 'home.who_3' ); ?></p>
					</div>
				</div>
				<div class="who card rv">
					<svg class="ti wi" viewBox="0 0 120 84" aria-hidden="true"><path d="M16 78 H104"></path><path class="fx" d="M40 78 V54 L60 40 L80 54 V78 Z"></path><path d="M54 78 v-12 h12 v12"></path><path d="M38 24 L52 42 M60 20 V36 M82 24 L68 42" stroke-dasharray="3 4" opacity="0.6"></path><g class="mv t-drop"><circle cx="36" cy="17" r="6.5"></circle><circle cx="60" cy="12" r="6.5"></circle><circle cx="84" cy="17" r="6.5"></circle></g></svg>
					<div>
						<h3 class="h3"><?php dx_text( 'home.who_4' ); ?></h3>
						<p class="body"><?php dx_text( 'home.who_5' ); ?></p>
					</div>
				</div>
				<div class="who card rv">
					<svg class="ti wi" viewBox="0 0 120 84" aria-hidden="true"><path d="M16 78 H104"></path><path class="fx" d="M24 78 V52 L42 38 L60 52 V78 Z"></path><path d="M36 78 v-12 h12 v12"></path><path d="M84 78 V44"></path><rect class="mv t-slide" x="69" y="24" width="30" height="20" rx="2"></rect></svg>
					<div>
						<h3 class="h3"><?php dx_text( 'home.who_6' ); ?></h3>
						<p class="body"><?php dx_text( 'home.who_7' ); ?></p>
					</div>
				</div>
				<div class="who card rv">
					<svg class="ti wi" viewBox="0 0 120 84" aria-hidden="true"><path d="M16 78 H104"></path><path d="M28 78 V70 H92 V78" stroke-dasharray="4 5" opacity="0.55"></path><path class="mvl t-draw" d="M36 70 V30 H84 V70 M46 42 h10 v9 h-10 Z M64 42 h10 v9 h-10 Z" stroke-width="2.6" stroke-dasharray="210" style="--len:210"></path></svg>
					<div>
						<h3 class="h3"><?php dx_text( 'home.who_8' ); ?></h3>
						<p class="body"><?php dx_text( 'home.who_9' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		</section>

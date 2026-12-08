<?php
/**
 * Broker page (tivuch).
 *
 * Markup copied from the approved design (Diromax v4, tivuch.html). The texts come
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
		<section class="sec" style="padding-top:clamp(48px,6.4vw,104px);padding-bottom:clamp(44px,5.4vw,80px)">
			<div class="dots" aria-hidden="true"></div>
			<div class="wrap">
				<h1 class="h1 rv" style="max-width:16ch;margin-bottom:clamp(22px,3vw,36px)">
					<?php dx_text( 'broker.s1_1' ); ?>
				</h1>
				<p class="lead rv d1" style="max-width:50ch">
					<?php dx_text( 'broker.s1_2' ); ?>
				</p>
			</div>
		</section>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-grid">
					<div class="s4 card rv">
						<div class="ico" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M4 11 L12 4 l8 7"></path><path d="M6 10 V20 H18 V10"></path></svg></div>
						<h3 class="h3" style="font-size:24px"><?php dx_text( 'broker.s2_1' ); ?></h3>
						<p class="body"><?php dx_text( 'broker.s2_2' ); ?></p>
					</div>
					<div class="s4 card rv">
						<div class="ico" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16 L20.5 20.5"></path></svg></div>
						<h3 class="h3" style="font-size:24px"><?php dx_text( 'broker.s2_3' ); ?></h3>
						<p class="body"><?php dx_text( 'broker.s2_4' ); ?></p>
					</div>
					<div class="s4 card rv">
						<div class="ico ico-o" aria-hidden="true"><svg class="ic" viewBox="0 0 24 24"><path d="M3 17 l6 -6 l4 4 l8 -8"></path><path d="M15 7 h6 v6"></path></svg></div>
						<h3 class="h3" style="font-size:24px"><?php dx_text( 'broker.s2_5' ); ?></h3>
						<p class="body"><?php dx_text( 'broker.s2_6' ); ?></p>
					</div>
				</div>
			</div>
		</section>
		<section class="sec" style="padding-top:0;padding-bottom:0">
			<div class="wrap sc">
				<div class="cta dk cta-in" style="display:flex;flex-wrap:wrap;gap:28px clamp(28px,4vw,64px);align-items:center;justify-content:space-between">
					<p class="rv" style="font-family:'Anomalia','Ploni Round',sans-serif;font-size:clamp(24px,3.2vw,46px);font-weight:800;line-height:1.15;letter-spacing:-0.015em;max-width:22ch">
						<?php dx_text( 'broker.s3_1' ); ?>
					</p>
					<a href="<?php echo esc_url( dx_view_url( 'improve' ) ); ?>" class="btn btn-o"><?php dx_text( 'broker.s3_2' ); ?></a>
				</div>
			</div>
		</section>

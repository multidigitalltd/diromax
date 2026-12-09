<?php
/**
 * Home page, section 01-hero.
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
		<section class="sec hero dk">
			<div class="dots" aria-hidden="true"></div>
			<div class="wrap">
				<div class="dx-grid" style="gap:clamp(40px,5vw,64px) clamp(20px,4vw,72px);align-items:center">
					<div class="s7">
						<h1 class="h1" style="margin-bottom:30px">
							<span class="rv rv-line" style="display:inline-block"><?php dx_text( 'home.hero_1' ); ?></span><br><span class="rv rv-line d2 go" style="display:inline-block"><?php dx_text( 'home.hero_2' ); ?></span>
						</h1>
						<p class="lead rv d3" style="max-width:46ch;margin-bottom:14px">
							<?php dx_text( 'home.hero_3' ); ?>
						</p>
						<p class="rv d4" style="font-size:clamp(17px,1.5vw,21px);line-height:1.55;font-weight:700;color:var(--hi);max-width:46ch;margin-bottom:40px">
							<?php dx_text( 'home.hero_4' ); ?>
						</p>
						<div class="rv d5 hero-cta" style="display:flex;flex-wrap:wrap;gap:12px">
							<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-o"><?php dx_text( 'home.hero_5' ); ?></a>
							<a href="#process" class="btn btn-g"><?php dx_text( 'home.hero_6' ); ?></a>
						</div>
					</div>
					<div class="s5 hero-vis sc">
						<div class="hero-glow" aria-hidden="true"></div>
						
						<div class="hero-frame rv rv-zoom d2">
							<?php /* Phones show the photo as a centred square (diromax.css, max-width 700px), so they get that square alone: 58 KB instead of 99 KB, the first thing a phone paints (LCP, standard 9.1). */ ?>
							<picture>
								<source media="(max-width: 700px)" srcset="<?php echo esc_url( dx_img( 'hero-building-square.webp' ) ); ?>" width="608" height="608">
								<img src="<?php echo esc_url( dx_img( 'hero-building.webp' ) ); ?>" width="608" height="760" alt="<?php dx_attr( 'home.hero_7' ); ?>" decoding="async" fetchpriority="high" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block">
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
					<div class="ov-tag"><?php dx_text( 'home.hero_8' ); ?></div>
						</div>
						
					</div>
				</div>
			</div>
		</section>

<?php
/**
 * Header: the page wrapper, the background layers, the sticky bar and the
 * full-screen mobile menu.
 *
 * Markup copied from the approved design (Diromax v4). Added without a visible
 * change: wp_head/body_class, the skip link and the id on <main>.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="dx-skip" href="#dx-main"><?php esc_html_e( 'דלג לתוכן הראשי', 'diromax' ); ?></a>
<div dir="rtl" style="position:relative;background:#f4f7fd;color:#111a3a;font-family:'Ploni Round',sans-serif;min-height:100vh;text-wrap:pretty;overflow-x:clip">

	<div class="sky" aria-hidden="true"></div>
	<div class="cur" aria-hidden="true"><i class="cur-r"></i><i class="cur-x"></i><i class="cur-d"></i></div>
	<div class="dx-progress" aria-hidden="true"></div>

	<header style="position:sticky;top:0;z-index:50;padding:12px clamp(10px,2vw,24px) 0">
		<div class="bar">
			<a href="<?php echo esc_url( dx_view_url( 'improve' ) ); ?>" class="logo-b">
				<svg class="lg-m lg-hd" viewBox="0 0 63 94" role="img" aria-label="דירומקס"><path class="lg-fl" d="M5 0 H49 A14 14 0 0 1 63 14 V21 A3 3 0 0 1 60 24 H3 A3 3 0 0 1 0 21 V5 A5 5 0 0 1 5 0 Z" fill="#ee7c1a"></path><path d="M5 30 H31 A32 32 0 0 1 31 94 H5 A5 5 0 0 1 0 89 V35 A5 5 0 0 1 5 30 Z" fill="#1d3a8f"></path></svg>
				<span class="lg-t"><span class="lg-n"><b>דירומקס</b><i>DIROMAX</i></span><span class="lg-s">מגיע לכם את המקסימום</span></span>
			</a>

			<nav class="dx-nav">
<?php dx_header_nav_links(); ?>
			</nav>

			<a href="<?php echo esc_url( dx_view_url( 'contact' ) ); ?>" class="btn btn-o btn-sm" style="white-space:nowrap;flex:0 0 auto"><?php dx_text( 'general.header_1' ); ?></a>
			<button class="mb" type="button" aria-label="תפריט" aria-expanded="false" aria-controls="dx-mnav"><i></i><i></i><i></i></button>
		</div>
		<div class="mnav" id="dx-mnav">
			<div class="mnav-in">
				<nav class="mn-list" aria-label="תפריט ראשי">
<?php dx_mobile_nav_links(); ?>
				</nav>
				<div class="mn-ct">
					<a class="mn-tel" href="<?php echo esc_url( 'tel:' . dx_phone_tel() ); ?>"><?php echo esc_html( dx_phone() ); ?></a>
					<a class="mn-mail" href="<?php echo esc_url( 'mailto:' . dx_email() ); ?>"><?php echo esc_html( dx_email() ); ?></a>
				</div>
				<svg class="mn-sky" viewBox="0 0 360 96" aria-hidden="true"><path class="ms-b" pathLength="100" d="M0 92 H360 M8 92 V48 H58 V92 M66 92 V26 H104 V92 M116 92 V54 H176 V92 M186 92 V20 H226 V92 M236 92 V44 H292 V92 M302 92 V58 H352 V92"></path><path class="ms-w" d="M20 60 h9 v9 h-9 z M37 60 h9 v9 h-9 z M77 38 h8 v8 h-8 z M77 56 h8 v8 h-8 z M130 66 h9 v9 h-9 z M153 66 h9 v9 h-9 z M198 32 h8 v8 h-8 z M198 50 h8 v8 h-8 z M198 68 h8 v8 h-8 z M250 56 h9 v9 h-9 z M270 56 h9 v9 h-9 z M316 70 h9 v9 h-9 z"></path><rect class="ms-f" x="116" y="36" width="60" height="18" rx="2"></rect><rect class="ms-f ms-f2" x="236" y="26" width="56" height="18" rx="2"></rect></svg>
			</div>
		</div>
	</header>

	<main id="dx-main">

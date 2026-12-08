<?php
/**
 * SEO output: social meta and JSON-LD.
 *
 * When an SEO plugin is active it owns the social meta and the site-level
 * schema, so this file steps aside and emits only what the plugin cannot know:
 * the FAQ content, which lives in the theme rather than in post content.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is a known SEO plugin handling meta output?
 *
 * @return bool
 */
function dx_seo_plugin_active() {
	return (
		defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'SEOPRESS_VERSION' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
	);
}

/**
 * A short, human description of the current view.
 *
 * @return string
 */
function dx_meta_description() {
	if ( is_singular() && ! is_front_page() ) {
		$post = get_queried_object();

		if ( $post instanceof WP_Post ) {
			$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( $post->post_content );
			$text = preg_replace( '/\s+/u', ' ', $text );
			$text = is_string( $text ) ? trim( $text ) : '';

			if ( '' !== $text ) {
				return wp_html_excerpt( $text, 155, '…' );
			}
		}
	}

	// The designed pages: the description of each reference page (Diromax v4).
	$per_view = array(
		'improve'  => __( 'אנחנו בודקים מה מותר לבנות על הנכס שלך, מוציאים היתר, מנהלים את הביצוע — ומוכרים בשווי החדש.', 'diromax' ),
		'broker'   => __( 'אנחנו מוכרים וקונים נכסים כל יום — ובודקים אותם בעין של יזם.', 'diromax' ),
		'faq'      => __( 'כל מה שבעל נכס צריך לדעת לפני שמתחילים.', 'diromax' ),
		'articles' => __( 'איך חושבים על נכס שיש לו עוד מה לתת.', 'diromax' ),
		'contact'  => __( 'ספר לנו איפה הנכס ומה מצבו, ונחזור אליך עם תמונת מצב ראשונית — ללא עלות וללא התחייבות.', 'diromax' ),
	);

	$view = dx_current_view();

	return $per_view[ $view ] ?? get_bloginfo( 'description' );
}

/**
 * Sharing image for the current view: the post's own image, or the logo the
 * client set in the Customizer. No sharing image was designed (OPEN-ITEMS
 * #14) and the old brand kit carries the previous logo, so otherwise none.
 *
 * @return string URL, or an empty string.
 */
function dx_social_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$src = wp_get_attachment_image_src( (int) get_post_thumbnail_id(), 'full' );

		if ( $src ) {
			return $src[0];
		}
	}

	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo ) {
		$src = wp_get_attachment_image_src( $logo, 'full' );

		if ( $src ) {
			return $src[0];
		}
	}

	return '';
}

/**
 * Document title as in the design: "דירומקס · תיווך". The five designed pages
 * use their menu name; any other page its own title.
 *
 * @param array<string,string> $parts Title parts.
 * @return array<string,string>
 */
function dx_document_title_parts( $parts ) {
	if ( dx_seo_plugin_active() || is_404() || is_search() ) {
		return $parts;
	}

	$names = array(
		'improve'  => __( 'ניהול השבחת נכסים', 'diromax' ),
		'broker'   => __( 'תיווך', 'diromax' ),
		'faq'      => __( 'שאלות ותשובות', 'diromax' ),
		'articles' => __( 'מאמרים', 'diromax' ),
		'contact'  => __( 'צור קשר', 'diromax' ),
	);
	$view  = dx_current_view();
	$title = isset( $names[ $view ] ) && ! is_singular( 'post' ) && ! is_archive() ? $names[ $view ] : (string) ( $parts['title'] ?? '' );

	return array(
		'site'  => get_bloginfo( 'name' ),
		'title' => $title,
	);
}
add_filter( 'document_title_parts', 'dx_document_title_parts' );

/**
 * The design separates the parts with a middle dot.
 *
 * @return string
 */
function dx_document_title_separator() {
	return '·';
}
add_filter( 'document_title_separator', 'dx_document_title_separator' );

/**
 * Canonical-ish URL for the current view, built from the query rather than from
 * REQUEST_URI, so nothing user-supplied reaches the markup.
 *
 * @return string
 */
function dx_current_url() {
	if ( is_singular() ) {
		return (string) get_permalink();
	}

	if ( is_home() ) {
		$blog = (int) get_option( 'page_for_posts' );

		return $blog ? (string) get_permalink( $blog ) : home_url( '/' );
	}

	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		$link = $term instanceof WP_Term ? get_term_link( $term ) : '';

		return is_string( $link ) && '' !== $link ? $link : home_url( '/' );
	}

	return home_url( '/' );
}

/**
 * Open Graph and Twitter meta.
 *
 * @return void
 */
function dx_social_meta() {
	if ( dx_seo_plugin_active() ) {
		return;
	}

	$title = wp_get_document_title();
	$image = dx_social_image();
	$url   = dx_current_url();

	$tags = array(
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:locale'      => str_starts_with( get_locale(), 'he' ) ? get_locale() : 'he_IL',
		'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
		'og:title'       => $title,
		'og:description' => dx_meta_description(),
		'og:url'         => $url,
		'og:image'       => $image,
	);

	printf( '<meta name="description" content="%s">' . "\n", esc_attr( dx_meta_description() ) );

	foreach ( $tags as $property => $content ) {
		if ( '' === (string) $content ) {
			continue;
		}

		printf(
			'<meta property="%1$s" content="%2$s">' . "\n",
			esc_attr( $property ),
			esc_attr( $content )
		);
	}

	printf( '<meta name="twitter:card" content="%s">' . "\n", '' === $image ? 'summary' : 'summary_large_image' );
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( dx_meta_description() ) );

	if ( '' !== $image ) {
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );
	}
}
add_action( 'wp_head', 'dx_social_meta', 5 );

/**
 * The business itself. Emitted once, on the front page.
 *
 * @return array<string,mixed>
 */
function dx_schema_organization() {
	$schema = array(
		'@type'       => 'RealEstateAgent',
		'@id'         => home_url( '/#organization' ),
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'description' => __( 'יזמות וניהול השבחת נכסים.', 'diromax' ),
		'logo'        => dx_img( 'favicon-512.png' ),
	);

	$image = dx_social_image();
	if ( '' !== $image ) {
		$schema['image'] = $image;
	}

	$phone = dx_phone_tel();
	if ( '' !== $phone ) {
		$schema['telephone'] = $phone;
	}

	$email = dx_email();
	if ( is_email( $email ) ) {
		$schema['email'] = $email;
	}

	$area = dx_area();
	if ( '' !== $area ) {
		$schema['areaServed'] = $area;
	}

	return $schema;
}

/**
 * Breadcrumb trail for inner pages.
 *
 * @return array<string,mixed>|null
 */
function dx_schema_breadcrumbs() {
	if ( is_front_page() ) {
		return null;
	}

	$items = array(
		array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => __( 'ראשי', 'diromax' ),
			'item'     => home_url( '/' ),
		),
	);

	if ( is_singular( 'post' ) ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => __( 'מאמרים', 'diromax' ),
			'item'     => dx_view_url( 'articles' ),
		);
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 3,
			'name'     => get_the_title(),
		);
	} elseif ( is_singular() ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => get_the_title(),
		);
	} else {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => wp_get_document_title(),
		);
	}

	return array(
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	);
}

/**
 * Article schema for a single post.
 *
 * @return array<string,mixed>|null
 */
function dx_schema_article() {
	if ( ! is_singular( 'post' ) ) {
		return null;
	}

	$schema = array(
		'@type'            => 'Article',
		'headline'         => get_the_title(),
		'description'      => dx_meta_description(),
		'datePublished'    => dx_post_date( DATE_W3C ),
		'dateModified'     => get_the_modified_date( DATE_W3C ),
		'mainEntityOfPage' => get_permalink(),
		'inLanguage'       => get_bloginfo( 'language' ),
		'publisher'        => array( '@id' => home_url( '/#organization' ) ),
		'author'           => array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
		),
	);

	if ( has_post_thumbnail() ) {
		$src = wp_get_attachment_image_src( (int) get_post_thumbnail_id(), 'full' );

		if ( $src ) {
			$schema['image'] = $src[0];
		}
	}

	return $schema;
}

/**
 * FAQ schema, from the same questions and answers as the FAQ page.
 *
 * @return array<string,mixed>|null
 */
function dx_schema_faq() {
	if ( ! dx_is_template( 'template-faq.php' ) ) {
		return null;
	}

	$entities = array();
	foreach ( dx_faq_items() as $item ) {
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $item['q'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $item['a'],
			),
		);
	}

	if ( ! $entities ) {
		return null;
	}

	return array(
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);
}

/**
 * Print the JSON-LD graph for the current view.
 *
 * @return void
 */
function dx_schema_output() {
	$graph = array();

	// The FAQ list is theme content; no SEO plugin can see it, so it always ships.
	$faq = dx_schema_faq();
	if ( $faq ) {
		$graph[] = $faq;
	}

	if ( ! dx_seo_plugin_active() ) {
		if ( is_front_page() ) {
			$graph[] = dx_schema_organization();
			$graph[] = array(
				'@type'      => 'WebSite',
				'@id'        => home_url( '/#website' ),
				'url'        => home_url( '/' ),
				'name'       => get_bloginfo( 'name' ),
				'inLanguage' => get_bloginfo( 'language' ),
				'publisher'  => array( '@id' => home_url( '/#organization' ) ),
			);
		}

		$crumbs = dx_schema_breadcrumbs();
		if ( $crumbs ) {
			$graph[] = $crumbs;
		}

		$article = dx_schema_article();
		if ( $article ) {
			$graph[] = $article;
		}
	}

	if ( ! $graph ) {
		return;
	}

	/*
	 * Slashes stay escaped on purpose: it makes a literal </script> impossible
	 * inside the block, whatever an editor types into a title or an excerpt.
	 */
	$payload = wp_json_encode(
		array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		),
		JSON_UNESCAPED_UNICODE
	);

	if ( false === $payload ) {
		return;
	}

	echo '<script type="application/ld+json">' . $payload . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode output, printed inside a JSON-LD script block.
}
add_action( 'wp_head', 'dx_schema_output', 20 );

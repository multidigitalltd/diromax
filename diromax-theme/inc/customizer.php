<?php
/**
 * Customizer — the values the client edits without touching code.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register sections, settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function dx_customize_register( $wp_customize ) {
	/*
	 * Contact details
	 */
	$wp_customize->add_section(
		'dx_contact',
		array(
			'title'       => __( 'דירומקס — פרטי קשר', 'diromax' ),
			'description' => __( 'הפרטים האלה מופיעים בתפריט, בפוטר, בעמוד הבית, בעמוד צור קשר, בסרגל התחתון, בכפתור הוואטסאפ ובסימון למנועי חיפוש (Schema).', 'diromax' ),
			'priority'    => 20,
		)
	);

	$text_fields = array(
		'dx_phone'    => array(
			'label'    => __( 'טלפון להצגה', 'diromax' ),
			'default'  => '03-5008802',
			'sanitize' => 'sanitize_text_field',
		),
		'dx_whatsapp' => array(
			'label'    => __( 'וואטסאפ (פורמט בינלאומי, לדוגמה 972541234567)', 'diromax' ),
			'default'  => '97235008802',
			'sanitize' => 'sanitize_text_field',
		),
		'dx_email'    => array(
			'label'    => __( 'דוא״ל', 'diromax' ),
			'default'  => 'ddiromax@gmail.com',
			'sanitize' => 'sanitize_email',
		),
		'dx_area'     => array(
			'label'    => __( 'אזור פעילות (ריק = הכרטיס לא מוצג בעמוד צור קשר)', 'diromax' ),
			'default'  => '',
			'sanitize' => 'sanitize_text_field',
		),
		'dx_lead_to'  => array(
			'label'    => __( 'כתובת לקבלת לידים (ריק = מייל המנהל)', 'diromax' ),
			'default'  => '',
			'sanitize' => 'sanitize_email',
		),
	);

	foreach ( $text_fields as $id => $args ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $args['default'],
				'sanitize_callback' => $args['sanitize'],
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $args['label'],
				'section' => 'dx_contact',
				'type'    => 'sanitize_email' === $args['sanitize'] ? 'email' : 'text',
			)
		);
	}

	/*
	 * Accessibility
	 */
	$wp_customize->add_section(
		'dx_a11y',
		array(
			'title'       => __( 'דירומקס — נגישות', 'diromax' ),
			'description' => __( 'הפרטים כאן מוזנים אוטומטית להצהרת הנגישות, כנדרש בתקנות.', 'diromax' ),
			'priority'    => 22,
		)
	);

	$wp_customize->add_setting(
		'dx_a11y_toolbar',
		array(
			'default'           => '1',
			'sanitize_callback' => 'dx_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'dx_a11y_toolbar',
		array(
			'label'       => __( 'סרגל נגישות באתר', 'diromax' ),
			'description' => __( 'ברירת המחדל באתרי Multi Digital. כיבוי רק עם חריגה מאושרת.', 'diromax' ),
			'section'     => 'dx_a11y',
			'type'        => 'checkbox',
		)
	);

	$a11y_fields = array(
		'dx_a11y_name'    => array(
			'label'    => __( 'שם רכז/ת הנגישות', 'diromax' ),
			'default'  => '',
			'sanitize' => 'sanitize_text_field',
			'type'     => 'text',
		),
		'dx_a11y_phone'   => array(
			'label'    => __( 'טלפון רכז/ת הנגישות (ריק = הטלפון הראשי)', 'diromax' ),
			'default'  => '',
			'sanitize' => 'sanitize_text_field',
			'type'     => 'text',
		),
		'dx_a11y_email'   => array(
			'label'    => __( 'דוא״ל לפניות נגישות (ריק = הדוא״ל הראשי)', 'diromax' ),
			'default'  => '',
			'sanitize' => 'sanitize_email',
			'type'     => 'email',
		),
		'dx_a11y_updated' => array(
			'label'    => __( 'תאריך עדכון ההצהרה', 'diromax' ),
			'default'  => '',
			'sanitize' => 'sanitize_text_field',
			'type'     => 'date',
		),
	);

	foreach ( $a11y_fields as $id => $args ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $args['default'],
				'sanitize_callback' => $args['sanitize'],
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $args['label'],
				'section' => 'dx_a11y',
				'type'    => $args['type'],
			)
		);
	}

	/*
	 * Privacy, leads and credit (Multi Digital standard 15.2, 15.4, 15.6)
	 */
	$wp_customize->add_section(
		'dx_privacy',
		array(
			'title'       => __( 'דירומקס — פרטיות ולידים', 'diromax' ),
			'description' => __( 'מדיניות הפרטיות נבחרת בהגדרות ← פרטיות. הודעת הפרטיות באתר מקשרת אליה.', 'diromax' ),
			'priority'    => 22,
		)
	);

	$wp_customize->add_setting(
		'dx_terms_page',
		array(
			'default'           => '0',
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'dx_terms_page',
		array(
			'label'   => __( 'עמוד תנאי שימוש (מקושר מהפוטר)', 'diromax' ),
			'section' => 'dx_privacy',
			'type'    => 'dropdown-pages',
		)
	);

	$wp_customize->add_setting(
		'dx_lead_retention',
		array(
			'default'           => '24',
			'sanitize_callback' => static fn( $value ) => max( 1, min( 120, absint( $value ) ) ),
		)
	);
	$wp_customize->add_control(
		'dx_lead_retention',
		array(
			'label'       => __( 'תקופת שמירת לידים (חודשים)', 'diromax' ),
			'description' => __( 'ליד ישן יותר נמחק אוטומטית, והמחיקה נרשמת ביומן הלידים.', 'diromax' ),
			'section'     => 'dx_privacy',
			'type'        => 'number',
			'input_attrs' => array(
				'min' => 1,
				'max' => 120,
			),
		)
	);

	$wp_customize->add_setting(
		'dx_credit',
		array(
			'default'           => '1',
			'sanitize_callback' => 'dx_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'dx_credit',
		array(
			'label'       => __( 'קרדיט Multi Digital בפוטר', 'diromax' ),
			'description' => __( 'להסרה רק אם סוכם כך עם Multi Digital.', 'diromax' ),
			'section'     => 'dx_privacy',
			'type'        => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'dx_customize_register' );

/**
 * Checkbox sanitiser.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function dx_sanitize_bool( $value ) {
	return ( isset( $value ) && (bool) $value );
}

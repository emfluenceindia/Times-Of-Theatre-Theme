<?php
/**
 * Homepage hero slides: Appearance > Customize > Hero Slides.
 *
 * The slides are one Customizer setting (theme mod "tot_hero_slides"): a JSON
 * list of { image: attachment ID, link: string, label: string }, in order.
 *
 * - Never saved on this site: the theme's bundled slides are shown
 *   (assets/images/hero/hero-0N.jpeg with their default links).
 * - Saved with no slides: the hero is hidden.
 * - One slide: no dots, no autoplay.
 *
 * @package timesoftheatre
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bundled slides, used until slides are saved in the Customizer. Links within
 * the site are stored without the domain ("/path/"), so they work on every
 * copy of it. "?course=" pre-selects (and locks) that course in the
 * admissions form; it must match an option value of "Available Courses".
 *
 * @return array[] List of array( file relative to assets/images/, link, link text ).
 */
function timesoftheatre_hero_slide_defaults() {
	$admissions = '/tot-school-of-drama/academics-admissions/?course=';

	return array(
		array( 'hero/hero-01.jpeg', $admissions . 'shruti-theke-betarey', __( 'Shruti Theke Betarey (Offline): apply now', 'timesoftheatre' ) ),
		array( 'hero/hero-02.jpeg', $admissions . 'shruti-natoker-masterclass', __( 'Shruti Natoker Masterclass', 'timesoftheatre' ) ),
		array( 'hero/hero-03.jpeg', $admissions . 'masterclass-with-urmimala-basu', __( 'Masterclass with Urmimala Basu', 'timesoftheatre' ) ),
	);
}

/**
 * Sanitizes the slides setting: a JSON list of slides. Slides without a
 * valid image are dropped.
 *
 * @param string $value JSON from the Customizer.
 * @return string JSON list.
 */
function timesoftheatre_sanitize_hero_slides( $value ) {
	$items  = is_array( $value ) ? $value : json_decode( (string) $value, true );
	$slides = array();

	foreach ( (array) $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$image = isset( $item['image'] ) ? absint( $item['image'] ) : 0;

		if ( ! $image || ! wp_attachment_is_image( $image ) ) {
			continue;
		}

		$slides[] = array(
			'image' => $image,
			// Keeps "/path/?query" as a path; full URLs must use an allowed protocol.
			'link'  => isset( $item['link'] ) ? esc_url_raw( trim( (string) $item['link'] ) ) : '',
			'label' => isset( $item['label'] ) ? sanitize_text_field( $item['label'] ) : '',
		);
	}

	return wp_json_encode( $slides );
}

/**
 * Turns a stored link into a full URL: paths get this site's address.
 *
 * @param string $link Stored link.
 * @return string
 */
function timesoftheatre_hero_slide_url( $link ) {
	$link = trim( (string) $link );

	if ( 0 === strpos( $link, '/' ) && 0 !== strpos( $link, '//' ) ) {
		return home_url( $link );
	}

	return $link;
}

/**
 * Returns the slides to show, in order.
 *
 * @return array[] List of { image: int attachment ID (0 for a bundled file),
 *                 file: string bundled file, url: string, label: string }.
 */
function timesoftheatre_hero_slides() {
	$saved  = get_theme_mod( 'tot_hero_slides', '' );
	$slides = array();

	if ( '' === $saved || false === $saved ) {
		foreach ( timesoftheatre_hero_slide_defaults() as $default ) {
			$slides[] = array(
				'image' => 0,
				'file'  => $default[0],
				'url'   => timesoftheatre_hero_slide_url( $default[1] ),
				'label' => $default[2],
			);
		}

		return $slides;
	}

	foreach ( (array) json_decode( (string) $saved, true ) as $item ) {
		$image = isset( $item['image'] ) ? absint( $item['image'] ) : 0;

		if ( ! $image || ! wp_attachment_is_image( $image ) ) {
			continue;
		}

		$slides[] = array(
			'image' => $image,
			'file'  => '',
			'url'   => timesoftheatre_hero_slide_url( isset( $item['link'] ) ? $item['link'] : '' ),
			'label' => isset( $item['label'] ) ? trim( (string) $item['label'] ) : '',
		);
	}

	return $slides;
}

/**
 * Lets the hero's srcset go up to 2560px wide (WordPress stops at 2048).
 *
 * @return int
 */
function timesoftheatre_hero_max_srcset_width() {
	return 2560;
}

/**
 * Returns the <img> HTML of a slide.
 *
 * @param array $slide Slide from timesoftheatre_hero_slides().
 * @param int   $index Position of the slide, from 0.
 * @return string
 */
function timesoftheatre_hero_slide_image( $slide, $index ) {
	// The link's text names the slide, so the image itself is decorative,
	// unless there is no link text: then the image's own alt text is used.
	$use_alt = ! ( $slide['url'] && $slide['label'] );

	if ( $slide['image'] ) {
		add_filter( 'max_srcset_image_width', 'timesoftheatre_hero_max_srcset_width' );

		$html = wp_get_attachment_image(
			$slide['image'],
			'full',
			false,
			array(
				'class'         => 'slide-image',
				'alt'           => $use_alt ? (string) get_post_meta( $slide['image'], '_wp_attachment_image_alt', true ) : '',
				// Hidden slides never trigger lazy loading, so load them normally at low priority.
				'loading'       => 'eager',
				'fetchpriority' => 0 === $index ? 'high' : 'low',
				// Full screen width: the browser picks the matching size.
				'sizes'         => '100vw',
			)
		);

		remove_filter( 'max_srcset_image_width', 'timesoftheatre_hero_max_srcset_width' );

		return $html;
	}

	$file = get_template_directory() . '/assets/images/' . $slide['file'];
	$size = file_exists( $file ) ? wp_getimagesize( $file ) : false;

	if ( ! $size ) {
		return '';
	}

	return sprintf(
		'<img src="%1$s" width="%2$d" height="%3$d" class="slide-image" alt="" loading="eager" fetchpriority="%4$s">',
		esc_url( get_template_directory_uri() . '/assets/images/' . $slide['file'] ),
		(int) $size[0],
		(int) $size[1],
		0 === $index ? 'high' : 'low'
	);
}

/**
 * Registers the Hero Slides section, setting and control.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function timesoftheatre_hero_slides_customize_register( $wp_customize ) {
	require_once get_template_directory() . '/inc/class-tot-hero-slides-control.php';

	$wp_customize->add_section(
		'tot_hero_slides',
		array(
			'title'       => __( 'Hero Slides', 'timesoftheatre' ),
			'description' => __( 'The slides at the top of the homepage. Each slide is an image that can link to a page. Slides change every 9 seconds.', 'timesoftheatre' ),
			'priority'    => 29,
		)
	);

	$wp_customize->add_setting(
		'tot_hero_slides',
		array(
			'default'           => '',
			'sanitize_callback' => 'timesoftheatre_sanitize_hero_slides',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		new TOT_Hero_Slides_Control(
			$wp_customize,
			'tot_hero_slides',
			array(
				'label'   => __( 'Slides', 'timesoftheatre' ),
				'section' => 'tot_hero_slides',
			)
		)
	);
}
add_action( 'customize_register', 'timesoftheatre_hero_slides_customize_register' );

/**
 * Loads the Hero Slides control's script and styles in the Customizer.
 */
function timesoftheatre_hero_slides_customize_assets() {
	wp_enqueue_media();

	wp_enqueue_style(
		'timesoftheatre-customizer-hero-slides',
		get_template_directory_uri() . '/assets/css/customizer-hero-slides.css',
		array(),
		timesoftheatre_asset_version( '/assets/css/customizer-hero-slides.css' )
	);

	wp_enqueue_script(
		'timesoftheatre-customizer-hero-slides',
		get_template_directory_uri() . '/assets/js/customizer-hero-slides.js',
		array( 'customize-controls', 'jquery-ui-sortable', 'media-views' ),
		timesoftheatre_asset_version( '/assets/js/customizer-hero-slides.js' ),
		true
	);
}
add_action( 'customize_controls_enqueue_scripts', 'timesoftheatre_hero_slides_customize_assets' );

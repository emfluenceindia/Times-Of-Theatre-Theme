<?php
/**
 * Homepage images: slot registry, Customizer controls and output helper.
 *
 * Every image on the homepage is a "slot". Each slot has a bundled default
 * (a licensed photo in assets/images/) that can be replaced from the
 * dashboard: Appearance > Customize > Homepage Images.
 *
 * @package timesoftheatre
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the image sizes used by the homepage slots.
 */
function timesoftheatre_image_sizes() {
	add_image_size( 'tot-hero', 1920, 960, true );
	add_image_size( 'tot-wide', 1600, 520, true );
	add_image_size( 'tot-quick', 800, 450, true );
	add_image_size( 'tot-card', 640, 360, true );
}
add_action( 'after_setup_theme', 'timesoftheatre_image_sizes' );

/**
 * Returns the homepage image slots.
 *
 * @return array[] key => array( label, group, default file, image size ).
 */
function timesoftheatre_home_slots() {
	return array(
		'hero-1'            => array( __( 'Slide 1: Times of Theatre', 'timesoftheatre' ), 'hero', 'hero/hero-01.jpeg', 'tot-hero' ),
		'hero-2'            => array( __( 'Slide 2: TOT Radio & Audio Theatre', 'timesoftheatre' ), 'hero', 'hero/hero-02.jpeg', 'tot-hero' ),
		'hero-3'            => array( __( 'Slide 3: TOT School of Drama', 'timesoftheatre' ), 'hero', 'hero/hero-03.jpeg', 'tot-hero' ),

		'quick-school'      => array( __( 'TOT School of Drama', 'timesoftheatre' ), 'quick', 'home/quick-school.jpg', 'tot-quick' ),
		'quick-space'       => array( __( 'The TOT Space', 'timesoftheatre' ), 'quick', 'home/quick-space.jpg', 'tot-quick' ),
		'quick-studio'      => array( __( 'The TOT Studio', 'timesoftheatre' ), 'quick', 'home/quick-studio.jpg', 'tot-quick' ),

		'what-radio'        => array( __( 'TOT Radio & Audio Theatre', 'timesoftheatre' ), 'what', 'home/what-radio.jpg', 'tot-card' ),
		'what-school'       => array( __( 'TOT School of Drama', 'timesoftheatre' ), 'what', 'home/what-school.jpg', 'tot-card' ),
		'what-club'         => array( __( 'TOT Radio Drama Club', 'timesoftheatre' ), 'what', 'home/what-club.jpg', 'tot-card' ),
		'what-events'       => array( __( 'Events & Competitions', 'timesoftheatre' ), 'what', 'home/what-events.jpg', 'tot-card' ),

		'band'              => array( __( 'Wide image band', 'timesoftheatre' ), 'band', 'home/band.jpg', 'tot-wide' ),

		'explore-about'     => array( __( 'About TOT', 'timesoftheatre' ), 'explore', 'home/explore-about.jpg', 'tot-card' ),
		'explore-school'    => array( __( 'TOT School of Drama', 'timesoftheatre' ), 'explore', 'home/explore-school.jpg', 'tot-card' ),
		'explore-space'     => array( __( 'The TOT Space', 'timesoftheatre' ), 'explore', 'home/explore-space.jpg', 'tot-card' ),
		'explore-studio'    => array( __( 'The TOT Studio', 'timesoftheatre' ), 'explore', 'home/explore-studio.jpg', 'tot-card' ),
		'explore-workshops' => array( __( 'Workshops', 'timesoftheatre' ), 'explore', 'home/explore-workshops.jpg', 'tot-card' ),
		'explore-youtube'   => array( __( 'TOT on YouTube', 'timesoftheatre' ), 'explore', 'home/explore-youtube.jpg', 'tot-card' ),
		'explore-gallery'   => array( __( 'Gallery', 'timesoftheatre' ), 'explore', 'home/explore-gallery.jpg', 'tot-card' ),
		'explore-contact'   => array( __( 'Contact', 'timesoftheatre' ), 'explore', 'home/explore-contact.jpg', 'tot-card' ),
	);
}

/**
 * Returns the <img> HTML for a homepage slot: the image chosen in the
 * Customizer, or the bundled default. Images are decorative (empty alt).
 *
 * @param string $key  Slot key.
 * @param string $args Optional. Extra attributes: class, loading, fetchpriority.
 * @return string
 */
function timesoftheatre_home_image( $key, $args = array() ) {
	$slots = timesoftheatre_home_slots();

	if ( ! isset( $slots[ $key ] ) ) {
		return '';
	}

	$args = wp_parse_args(
		$args,
		array(
			'class'         => '',
			'loading'       => 'lazy',
			'decoding'      => 'async',
			'fetchpriority' => '',
			'sizes'         => '',
		)
	);

	$attachment_id = absint( get_theme_mod( 'tot_img_' . $key, 0 ) );

	if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
		$attr = array(
			'class'   => $args['class'],
			'alt'     => '',
			'loading' => $args['loading'],
		);

		if ( $args['decoding'] ) {
			$attr['decoding'] = $args['decoding'];
		}

		if ( $args['fetchpriority'] ) {
			$attr['fetchpriority'] = $args['fetchpriority'];
		}

		if ( $args['sizes'] ) {
			$attr['sizes'] = $args['sizes'];
		}

		$html = wp_get_attachment_image( $attachment_id, $slots[ $key ][3], false, $attr );

		if ( $html ) {
			return $html;
		}
	}

	$file = get_template_directory() . '/assets/images/' . $slots[ $key ][2];
	$size = file_exists( $file ) ? wp_getimagesize( $file ) : false;

	if ( ! $size ) {
		return '';
	}

	$srcset = $args['sizes'] ? timesoftheatre_home_image_srcset( $slots[ $key ][2], (int) $size[0] ) : '';

	return sprintf(
		'<img src="%1$s" width="%2$d" height="%3$d" class="%4$s" alt="" loading="%5$s"%6$s%7$s%8$s>',
		esc_url( get_template_directory_uri() . '/assets/images/' . $slots[ $key ][2] ),
		(int) $size[0],
		(int) $size[1],
		esc_attr( $args['class'] ),
		esc_attr( $args['loading'] ),
		$args['decoding'] ? ' decoding="' . esc_attr( $args['decoding'] ) . '"' : '',
		$args['fetchpriority'] ? ' fetchpriority="' . esc_attr( $args['fetchpriority'] ) . '"' : '',
		$srcset ? ' srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $args['sizes'] ) . '"' : ''
	);
}

/**
 * Builds a srcset for a bundled image from its smaller copies, so browsers
 * download the size that suits the screen. The copies live in a
 * "responsive" folder next to the image, named after it with their width:
 * hero/hero-01.jpeg -> hero/responsive/hero-01-768.jpeg, -1366, ...
 *
 * @param string $file       Image path relative to assets/images/.
 * @param int    $full_width Width of the original image.
 * @return string srcset value, or '' when the image has no copies.
 */
function timesoftheatre_home_image_srcset( $file, $full_width ) {
	$dir    = dirname( $file );
	$name   = pathinfo( $file, PATHINFO_FILENAME );
	$ext    = pathinfo( $file, PATHINFO_EXTENSION );
	$base   = get_template_directory() . '/assets/images/' . $dir . '/responsive/';
	$copies = glob( $base . $name . '-*.' . $ext );
	$set    = array();

	foreach ( (array) $copies as $copy ) {
		if ( preg_match( '/-(\d+)\.' . preg_quote( $ext, '/' ) . '$/', $copy, $match ) ) {
			$set[ (int) $match[1] ] = get_template_directory_uri() . '/assets/images/' . $dir . '/responsive/' . basename( $copy );
		}
	}

	if ( ! $set ) {
		return '';
	}

	$set[ $full_width ] = get_template_directory_uri() . '/assets/images/' . $file;
	ksort( $set );

	$parts = array();
	foreach ( $set as $width => $url ) {
		$parts[] = esc_url( $url ) . ' ' . $width . 'w';
	}

	return implode( ', ', $parts );
}

/**
 * Default link and link text of each hero slide. Links within the site are
 * stored without the domain ("/path/"), so they work on every copy of it.
 * "?course=" pre-selects (and locks) that course in the admissions form;
 * the value must match an option value of its "Available Courses" dropdown.
 *
 * @return array[] Slot key => array( link, link text ).
 */
function timesoftheatre_hero_link_defaults() {
	$admissions = '/tot-school-of-drama/academics-admissions/?course=';

	return array(
		'hero-1' => array( $admissions . 'shruti-theke-betarey', __( 'Shruti Theke Betarey (Offline): apply now', 'timesoftheatre' ) ),
		'hero-2' => array( $admissions . 'shruti-natoker-masterclass', __( 'Shruti Natoker Masterclass', 'timesoftheatre' ) ),
		'hero-3' => array( $admissions . 'masterclass-with-urmimala-basu', __( 'Masterclass with Urmimala Basu', 'timesoftheatre' ) ),
	);
}

/**
 * Returns a hero slide's link, as set in the Customizer (or the default).
 *
 * @param string $key Slot key, e.g. "hero-1".
 * @return array { url: string full URL or '' for no link, label: string }
 */
function timesoftheatre_hero_link( $key ) {
	$defaults = timesoftheatre_hero_link_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : array( '', '' );
	$url      = trim( (string) get_theme_mod( 'tot_hero_link_' . $key, $default[0] ) );
	$label    = trim( (string) get_theme_mod( 'tot_hero_label_' . $key, $default[1] ) );

	if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
		$url = home_url( $url );
	}

	return array(
		'url'   => $url,
		'label' => $label,
	);
}

/**
 * Sanitizes a hero slide link: a full URL, or a path within the site.
 *
 * @param string $value Entered link.
 * @return string
 */
function timesoftheatre_sanitize_hero_link( $value ) {
	// Keeps "/path/?query" as a path; full URLs must use an allowed protocol.
	return esc_url_raw( trim( (string) $value ) );
}

/**
 * Default text of the wide image band.
 *
 * @return string
 */
function timesoftheatre_band_text_default() {
	return __( 'A creative hub for theatre enthusiasts, performers, voice artists and radio play listeners.', 'timesoftheatre' );
}

/**
 * Registers the Customizer section, image pickers and band text.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function timesoftheatre_customize_register( $wp_customize ) {
	$groups = array(
		'hero'    => __( 'Hero slides', 'timesoftheatre' ),
		'quick'   => __( 'Quick links', 'timesoftheatre' ),
		'what'    => __( 'What We Do', 'timesoftheatre' ),
		'band'    => __( 'Wide image band', 'timesoftheatre' ),
		'explore' => __( 'Explore', 'timesoftheatre' ),
	);

	$wp_customize->add_panel(
		'tot_home',
		array(
			'title'       => __( 'Homepage Images', 'timesoftheatre' ),
			'description' => __( 'Replace any homepage image. Leave a slot empty to use the bundled photo. Recommended: landscape images at least 1600 pixels wide; they are cropped to fit.', 'timesoftheatre' ),
			'priority'    => 30,
		)
	);

	foreach ( $groups as $group => $title ) {
		$wp_customize->add_section(
			'tot_home_' . $group,
			array(
				'title' => $title,
				'panel' => 'tot_home',
			)
		);
	}

	foreach ( timesoftheatre_home_slots() as $key => $slot ) {
		$wp_customize->add_setting(
			'tot_img_' . $key,
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);

		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'tot_img_' . $key,
				array(
					'label'     => $slot[0],
					'section'   => 'tot_home_' . $slot[1],
					'mime_type' => 'image',
				)
			)
		);

		// Hero slides: where the slide links to, and its name for screen readers.
		if ( 'hero' === $slot[1] ) {
			$link_defaults = timesoftheatre_hero_link_defaults();
			$link_default  = isset( $link_defaults[ $key ] ) ? $link_defaults[ $key ] : array( '', '' );

			$wp_customize->add_setting(
				'tot_hero_link_' . $key,
				array(
					'default'           => $link_default[0],
					'sanitize_callback' => 'timesoftheatre_sanitize_hero_link',
				)
			);
			$wp_customize->add_control(
				'tot_hero_link_' . $key,
				array(
					'label'       => __( 'Slide link', 'timesoftheatre' ),
					'description' => __( 'Leave empty for no link. Add ?course=<option value> to a link to the admissions page to pre-select that course.', 'timesoftheatre' ),
					'section'     => 'tot_home_hero',
					'type'        => 'text',
				)
			);

			$wp_customize->add_setting(
				'tot_hero_label_' . $key,
				array(
					'default'           => $link_default[1],
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				'tot_hero_label_' . $key,
				array(
					'label'       => __( 'Slide link text', 'timesoftheatre' ),
					'description' => __( 'Read out by screen readers; not shown on the slide.', 'timesoftheatre' ),
					'section'     => 'tot_home_hero',
					'type'        => 'text',
				)
			);
		}
	}

	$wp_customize->add_setting(
		'tot_band_text',
		array(
			'default'           => timesoftheatre_band_text_default(),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);

	$wp_customize->add_control(
		'tot_band_text',
		array(
			'label'   => __( 'Text over the wide image', 'timesoftheatre' ),
			'section' => 'tot_home_band',
			'type'    => 'text',
		)
	);
}
add_action( 'customize_register', 'timesoftheatre_customize_register' );

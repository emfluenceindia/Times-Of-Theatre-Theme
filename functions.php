<?php
/**
 * Times of Theatre theme functions and definitions.
 *
 * @package timesoftheatre
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TIMESOFTHEATRE_VERSION', '1.0.0' );

define( 'YOUTUBE_CHANNEL_ID', 'UCI2qLHD-x_c_98F-pKHwsKA' );
define( 'TOTCAST_PLAYLIST_ID', 'PLAPADsFEPg98' );
define( 'MONK_PLAYLIST_ID', 'PLxVGnYPngHqHz5cogGzwosdk9VYBKxm1L' );
define( 'AUDIO_PLAYLIST_ID', 'PLQmVNTZRuEDk' );
define( 'ADDA_PLAYLIST_ID', 'PLxVGnYPngHqHpf8gRKGUQPR1DOvxCLMOA' );
define( 'YOUTUBE_DATA_API', 'AIzaSyA9HsS-UGQvrbN5fiqvlikk28m2tY5f0lw' ); // Project: YouTube API Handeler

if ( ! function_exists( 'timesoftheatre_setup' ) ) :
	/**
	 * Sets up theme defaults and registers support for WordPress features.
	 */
	function timesoftheatre_setup() {
		load_theme_textdomain( 'timesoftheatre', get_template_directory() . '/languages' );

		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
			)
		);
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 100,
				'width'       => 275,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		register_nav_menus(
			array(
				'primary' => esc_html__( 'Primary Menu', 'timesoftheatre' ),
				'social'  => esc_html__( 'Social Links', 'timesoftheatre' ),
				'footer'  => esc_html__( 'Footer Menu', 'timesoftheatre' ),
			)
		);
	}
endif;
add_action( 'after_setup_theme', 'timesoftheatre_setup' );

require get_template_directory() . '/inc/class-tot-nav-walker.php';
require get_template_directory() . '/inc/template-functions.php';
require get_template_directory() . '/inc/home-images.php';
require get_template_directory() . '/inc/hero-slides.php';
require get_template_directory() . '/inc/breadcrumb.php';
require get_template_directory() . '/inc/fluentform.php';
require get_template_directory() . '/inc/youtube.php';

/**
 * Sets the content width in pixels.
 */
function timesoftheatre_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'timesoftheatre_content_width', 1200 );
}
add_action( 'after_setup_theme', 'timesoftheatre_content_width', 0 );

/**
 * Returns a cache-busting version for one of the theme's own assets: the
 * file's modification time, so browsers reload it whenever it changes.
 *
 * @param string $path Path relative to the theme root, with a leading slash.
 * @return string
 */
function timesoftheatre_asset_version( $path ) {
	$file = get_template_directory() . $path;

	return file_exists( $file ) ? (string) filemtime( $file ) : TIMESOFTHEATRE_VERSION;
}

/**
 * Enqueues theme styles and scripts.
 */
function timesoftheatre_scripts() {
	$assets = get_template_directory_uri() . '/assets';

	wp_enqueue_style( 'timesoftheatre-bootstrap-grid', $assets . '/vendor/bootstrap/bootstrap-grid.min.css', array(), '5.3.8' );
	wp_enqueue_style( 'timesoftheatre-fontawesome', $assets . '/vendor/fontawesome/css/all.min.css', array(), '7.3.1' );

	// style.css only carries the theme header; all styles live in totmain.css.
	wp_enqueue_style(
		'timesoftheatre-totmain',
		$assets . '/css/totmain.css',
		array( 'timesoftheatre-bootstrap-grid', 'timesoftheatre-fontawesome' ),
		timesoftheatre_asset_version( '/assets/css/totmain.css' )
	);

	wp_enqueue_script(
		'timesoftheatre-main',
		$assets . '/js/main.js',
		array(),
		timesoftheatre_asset_version( '/assets/js/main.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'timesoftheatre_scripts' );

/** Masonry assets **/

/**
 * Whether a parsed block is a Gallery block with the "masonry-lightbox" class.
 *
 * @param array $block Parsed block.
 * @return bool
 */
function timesoftheatre_masonry_is_gallery( $block ) {
	if ( empty( $block['blockName'] ) || 'core/gallery' !== $block['blockName'] || empty( $block['attrs']['className'] ) ) {
		return false;
	}

	$classes = preg_split( '/\s+/', trim( $block['attrs']['className'] ) );

	return in_array( 'masonry-lightbox', $classes, true );
}

/**
 * Registers the masonry gallery assets: GLightbox, and the theme's own CSS/JS.
 * In the editor only the layout is needed, so the CSS does not depend on
 * GLightbox there.
 */
function timesoftheatre_masonry_register_assets() {
	$assets  = get_template_directory_uri() . '/assets';
	$css     = '/assets/masonry-lightbox/masonry-lightbox.css';
	$js      = '/assets/masonry-lightbox/masonry-lightbox.js';
	$in_head = ! is_admin();

	wp_register_style( 'timesoftheatre-glightbox', $assets . '/vendor/glightbox/glightbox.min.css', array(), '3.3.1' );
	wp_register_script( 'timesoftheatre-glightbox', $assets . '/vendor/glightbox/glightbox.min.js', array(), '3.3.1', array( 'in_footer' => true, 'strategy' => 'defer' ) );

	wp_register_style(
		'timesoftheatre-masonry-lightbox',
		get_template_directory_uri() . $css,
		$in_head ? array( 'timesoftheatre-glightbox' ) : array(),
		timesoftheatre_asset_version( $css )
	);
	wp_register_script(
		'timesoftheatre-masonry-lightbox',
		get_template_directory_uri() . $js,
		$in_head ? array( 'timesoftheatre-glightbox' ) : array(),
		timesoftheatre_asset_version( $js ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Front end: grid, lightbox and GLightbox.
 */
function timesoftheatre_masonry_enqueue_front() {
	if ( ! wp_style_is( 'timesoftheatre-masonry-lightbox', 'registered' ) ) {
		timesoftheatre_masonry_register_assets();
	}

	wp_enqueue_style( 'timesoftheatre-masonry-lightbox' );
	wp_enqueue_script( 'timesoftheatre-masonry-lightbox' );
}

/**
 * Loads the assets in <head> when the page or post being viewed uses the
 * class, so the grid is styled from the first paint. Galleries elsewhere
 * (widgets, archives) still get them from timesoftheatre_masonry_render_gallery().
 */
function timesoftheatre_masonry_front_assets() {
	timesoftheatre_masonry_register_assets();

	$post = is_singular() ? get_post() : null;

	if ( $post && has_block( 'core/gallery', $post ) && false !== strpos( $post->post_content, 'masonry-lightbox' ) ) {
		timesoftheatre_masonry_enqueue_front();
	}
}
add_action( 'wp_enqueue_scripts', 'timesoftheatre_masonry_front_assets' );

/**
 * Block editor: the layout only, loaded inside the editor canvas, so the
 * masonry grid shows as soon as the class is added and on every later visit.
 */
function timesoftheatre_masonry_editor_assets() {
	if ( ! is_admin() ) {
		return;
	}

	timesoftheatre_masonry_register_assets();
	wp_enqueue_style( 'timesoftheatre-masonry-lightbox' );
	wp_enqueue_script( 'timesoftheatre-masonry-lightbox' );
}
add_action( 'enqueue_block_assets', 'timesoftheatre_masonry_editor_assets' );

/**
 * Turns off WordPress's own "Expand on click" lightbox for the images of a
 * masonry gallery, so only this gallery's lightbox opens.
 *
 * @param array $parsed_block Parsed block.
 * @return array
 */
function timesoftheatre_masonry_disable_core_lightbox( $parsed_block ) {
	if ( timesoftheatre_masonry_is_gallery( $parsed_block ) && ! empty( $parsed_block['innerBlocks'] ) ) {
		foreach ( $parsed_block['innerBlocks'] as $i => $inner ) {
			if ( isset( $inner['blockName'] ) && 'core/image' === $inner['blockName'] ) {
				$parsed_block['innerBlocks'][ $i ]['attrs']['lightbox'] = array( 'enabled' => false );
			}
		}
	}

	return $parsed_block;
}
add_filter( 'render_block_data', 'timesoftheatre_masonry_disable_core_lightbox' );

/**
 * For a masonry gallery: makes sure the assets load, and gives each image a
 * data-ml-full attribute with its full-size file for the lightbox.
 *
 * @param string $block_content Rendered gallery.
 * @param array  $block         Parsed block.
 * @return string
 */
function timesoftheatre_masonry_render_gallery( $block_content, $block ) {
	if ( is_admin() || ! timesoftheatre_masonry_is_gallery( $block ) ) {
		return $block_content;
	}

	timesoftheatre_masonry_enqueue_front();

	$tags = new WP_HTML_Tag_Processor( $block_content );

	while ( $tags->next_tag( 'img' ) ) {
		$id = (int) $tags->get_attribute( 'data-id' );

		if ( ! $id && preg_match( '/\bwp-image-(\d+)\b/', (string) $tags->get_attribute( 'class' ), $match ) ) {
			$id = (int) $match[1];
		}

		$full = $id ? wp_get_attachment_image_url( $id, 'full' ) : false;

		if ( $full ) {
			$tags->set_attribute( 'data-ml-full', $full );
		}
	}

	return $tags->get_updated_html();
}
add_filter( 'render_block_core/gallery', 'timesoftheatre_masonry_render_gallery', 10, 2 );

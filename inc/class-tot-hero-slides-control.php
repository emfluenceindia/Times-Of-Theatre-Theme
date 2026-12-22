<?php
/**
 * Customizer control: a list of hero slides that can be added, removed and
 * reordered. Each slide has an image (cropped to 2:1), a link and link text.
 * The list is built by assets/js/customizer-hero-slides.js.
 *
 * @package timesoftheatre
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hero slides list control.
 */
class TOT_Hero_Slides_Control extends WP_Customize_Control {

	/**
	 * Control type.
	 *
	 * @var string
	 */
	public $type = 'tot_hero_slides';

	/**
	 * Sends the slides' thumbnails and the control's text to the script.
	 */
	public function to_json() {
		parent::to_json();

		$images = array();
		$saved  = json_decode( (string) $this->value(), true );

		foreach ( (array) $saved as $item ) {
			$id = isset( $item['image'] ) ? absint( $item['image'] ) : 0;

			if ( $id && wp_attachment_is_image( $id ) ) {
				$thumb         = wp_get_attachment_image_src( $id, 'medium_large' );
				$images[ $id ] = array(
					'thumb' => $thumb ? $thumb[0] : '',
					'name'  => wp_basename( get_attached_file( $id ) ),
				);
			}
		}

		$this->json['images']       = (object) $images;
		$this->json['usingDefault'] = '' === $this->value() || false === $this->value();
		$this->json['l10n']         = array(
			'slide'        => __( 'Slide %d', 'timesoftheatre' ),
			'addSlide'     => __( 'Add slide', 'timesoftheatre' ),
			'removeSlide'  => __( 'Remove slide', 'timesoftheatre' ),
			'moveUp'       => __( 'Move up', 'timesoftheatre' ),
			'moveDown'     => __( 'Move down', 'timesoftheatre' ),
			'dragHint'     => __( 'Drag to reorder', 'timesoftheatre' ),
			'selectImage'  => __( 'Select image', 'timesoftheatre' ),
			'changeImage'  => __( 'Change image', 'timesoftheatre' ),
			'noImage'      => __( 'No image selected. Slides without an image are not shown.', 'timesoftheatre' ),
			'link'         => __( 'Slide link', 'timesoftheatre' ),
			'linkHelp'     => __( 'Leave empty for no link. Add ?course=<option value> to a link to the admissions page to pre-select that course.', 'timesoftheatre' ),
			'label'        => __( 'Slide link text', 'timesoftheatre' ),
			'labelHelp'    => __( 'Read out by screen readers; not shown on the slide.', 'timesoftheatre' ),
			'frameTitle'   => __( 'Choose a slide image', 'timesoftheatre' ),
			'frameButton'  => __( 'Select and crop', 'timesoftheatre' ),
			'empty'        => __( 'No slides: the hero is hidden on the homepage.', 'timesoftheatre' ),
			'usingDefault' => __( 'The theme\'s built-in slides are showing. Add a slide to use your own instead.', 'timesoftheatre' ),
		);
	}

	/**
	 * Outputs the control's shell; the script fills in the slides.
	 */
	public function render_content() {
		?>
		<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
		<span class="description customize-control-description">
			<?php esc_html_e( 'Images are cropped to 2:1 (width twice the height). Best at 2560 x 1280 pixels or larger.', 'timesoftheatre' ); ?>
		</span>
		<p class="tot-hs-notice" hidden></p>
		<ol class="tot-hs-list"></ol>
		<button type="button" class="button tot-hs-add"><?php esc_html_e( 'Add slide', 'timesoftheatre' ); ?></button>
		<?php
	}
}

/**
 * Customizer: Hero Slides control.
 *
 * Builds the list of slides from the "tot_hero_slides" setting (a JSON list
 * of { image, link, label }) and writes every change back to it. Slides can
 * be added, removed and reordered (drag, or the up/down buttons). Images are
 * chosen from the Media Library and cropped to 2:1 by WordPress's cropper,
 * at their full resolution.
 */
( function ( api, $ ) {
	'use strict';

	// Width : height of the hero (assets/css/totmain.css .hero-carousel).
	var RATIO = 2;
	// Images within 1% of 2:1 may skip the crop.
	var RATIO_TOLERANCE = 0.01;
	// Smallest crop allowed, in image pixels (when the image is large enough).
	var MIN_CROP_WIDTH = 1200;

	/**
	 * Initial crop: the largest centred 2:1 area of the image.
	 *
	 * @param {wp.media.model.Attachment} attachment Image being cropped.
	 * @param {wp.media.controller.Cropper} controller Cropper state.
	 * @return {Object} imgAreaSelect options.
	 */
	function cropOptions( attachment, controller ) {
		var width = attachment.get( 'width' );
		var height = attachment.get( 'height' );
		var cropWidth = width;
		var cropHeight = Math.round( width / RATIO );
		var minWidth;

		if ( width / height > RATIO ) {
			cropHeight = height;
			cropWidth = Math.round( height * RATIO );
		}

		minWidth = Math.min( cropWidth, MIN_CROP_WIDTH );

		controller.set( 'canSkipCrop', Math.abs( width / height - RATIO ) / RATIO <= RATIO_TOLERANCE );

		var x1 = Math.round( ( width - cropWidth ) / 2 );
		var y1 = Math.round( ( height - cropHeight ) / 2 );

		return {
			handles: true,
			keys: true,
			instance: true,
			persistent: true,
			imageWidth: width,
			imageHeight: height,
			aspectRatio: RATIO + ':1',
			minWidth: minWidth,
			minHeight: Math.round( minWidth / RATIO ),
			x1: x1,
			y1: y1,
			x2: x1 + cropWidth,
			y2: y1 + cropHeight
		};
	}

	/**
	 * Thumbnail of an attachment from the media modal.
	 *
	 * @param {Object} attachment Attachment data.
	 * @return {string}
	 */
	function thumbOf( attachment ) {
		var sizes = attachment.sizes || {};
		var size = sizes.medium_large || sizes.medium || sizes.large || sizes.full;

		return size ? size.url : attachment.url;
	}

	function element( tag, className, text ) {
		var node = document.createElement( tag );

		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}

		return node;
	}

	function iconButton( className, icon, label ) {
		var button = element( 'button', 'button-link tot-hs-icon ' + className );
		var glyph = element( 'span', 'dashicons ' + icon );

		button.type = 'button';
		button.title = label;
		button.setAttribute( 'aria-label', label );
		glyph.setAttribute( 'aria-hidden', 'true' );
		button.appendChild( glyph );

		return button;
	}

	api.controlConstructor.tot_hero_slides = api.Control.extend( {
		ready: function () {
			var control = this;

			control.l10n = control.params.l10n;
			control.images = $.extend( {}, control.params.images );
			control.slides = control.read();
			control.list = control.container.find( '.tot-hs-list' );
			control.notice = control.container.find( '.tot-hs-notice' );
			control.usingDefault = !! control.params.usingDefault;

			control.container.find( '.tot-hs-add' ).on( 'click', function () {
				control.slides.push( { image: 0, link: '', label: '' } );
				control.usingDefault = false;
				control.save();
				control.render();
				control.openFrame( control.slides.length - 1 );
			} );

			control.list.sortable( {
				handle: '.tot-hs-handle',
				axis: 'y',
				update: function () {
					var order = control.list.children().map( function () {
						return parseInt( this.getAttribute( 'data-index' ), 10 );
					} ).get();

					control.slides = order.map( function ( index ) {
						return control.slides[ index ];
					} );
					control.save();
					control.render();
				}
			} );

			control.render();
		},

		// The setting's slides, as a list.
		read: function () {
			var value = this.setting.get();
			var slides;

			try {
				slides = value ? JSON.parse( value ) : [];
			} catch ( error ) {
				slides = [];
			}

			return Array.isArray( slides ) ? slides.map( function ( slide ) {
				return {
					image: parseInt( slide.image, 10 ) || 0,
					link: slide.link || '',
					label: slide.label || ''
				};
			} ) : [];
		},

		save: function () {
			this.setting.set( JSON.stringify( this.slides ) );
		},

		move: function ( from, to ) {
			if ( to < 0 || to >= this.slides.length ) {
				return;
			}

			this.slides.splice( to, 0, this.slides.splice( from, 1 )[ 0 ] );
			this.save();
			this.render();
			// Keep the keyboard on the same button, now on the moved slide.
			this.list.children().eq( to ).find( from > to ? '.tot-hs-up' : '.tot-hs-down' ).trigger( 'focus' );
		},

		remove: function ( index ) {
			this.slides.splice( index, 1 );
			this.save();
			this.render();
			this.container.find( '.tot-hs-add' ).trigger( 'focus' );
		},

		setImage: function ( attachment ) {
			var index = this.editing;

			if ( ! attachment || ! this.slides[ index ] ) {
				return;
			}

			attachment = attachment.toJSON ? attachment.toJSON() : attachment;

			this.images[ attachment.id ] = { thumb: thumbOf( attachment ), name: attachment.filename || '' };
			this.slides[ index ].image = attachment.id;
			this.save();
			this.render();
		},

		// Media Library, then the 2:1 cropper.
		openFrame: function ( index ) {
			var control = this;

			control.editing = index;

			if ( ! control.frame ) {
				control.frame = wp.media( {
					button: {
						text: control.l10n.frameButton,
						close: false
					},
					states: [
						new wp.media.controller.Library( {
							title: control.l10n.frameTitle,
							library: wp.media.query( { type: 'image' } ),
							multiple: false,
							date: false,
							priority: 20,
							suggestedWidth: 2560,
							suggestedHeight: 1280
						} ),
						new wp.media.controller.CustomizeImageCropper( {
							imgSelectOptions: cropOptions,
							// Flexible both ways: the crop is saved at its full size.
							control: {
								id: control.id,
								params: { flex_width: true, flex_height: true }
							}
						} )
					]
				} );

				control.frame.on( 'select', function () {
					control.frame.setState( 'cropper' );
				} );
				control.frame.on( 'cropped', function ( image ) {
					control.setImage( image );
				} );
				control.frame.on( 'skippedcrop', function ( image ) {
					control.setImage( image );
					control.frame.close();
				} );
			}

			control.frame.setState( 'library' ).open();
		},

		render: function () {
			var control = this;
			var l10n = control.l10n;
			var timer = 0;

			control.list.empty();

			control.slides.forEach( function ( slide, index ) {
				var item = element( 'li', 'tot-hs-item' );
				var head = element( 'div', 'tot-hs-head' );
				var handle = element( 'span', 'tot-hs-handle dashicons dashicons-menu' );
				var title = element( 'strong', 'tot-hs-title', l10n.slide.replace( '%d', index + 1 ) );
				var up = iconButton( 'tot-hs-up', 'dashicons-arrow-up-alt2', l10n.moveUp );
				var down = iconButton( 'tot-hs-down', 'dashicons-arrow-down-alt2', l10n.moveDown );
				var remove = iconButton( 'tot-hs-remove', 'dashicons-trash', l10n.removeSlide );
				var media = element( 'div', 'tot-hs-media' );
				var image = slide.image && control.images[ slide.image ];
				var pick = element( 'button', 'button tot-hs-pick', image ? l10n.changeImage : l10n.selectImage );

				item.setAttribute( 'data-index', index );
				handle.title = l10n.dragHint;
				handle.setAttribute( 'aria-hidden', 'true' );
				up.disabled = 0 === index;
				down.disabled = index === control.slides.length - 1;

				head.append( handle, title, up, down, remove );

				if ( image && image.thumb ) {
					var thumb = element( 'img', 'tot-hs-thumb' );

					thumb.src = image.thumb;
					thumb.alt = image.name || '';
					media.appendChild( thumb );
				} else {
					media.appendChild( element( 'p', 'tot-hs-missing', l10n.noImage ) );
				}

				pick.type = 'button';
				media.appendChild( pick );

				item.append(
					head,
					media,
					control.field( index, 'link', l10n.link, l10n.linkHelp ),
					control.field( index, 'label', l10n.label, l10n.labelHelp )
				);

				up.addEventListener( 'click', function () {
					control.move( index, index - 1 );
				} );
				down.addEventListener( 'click', function () {
					control.move( index, index + 1 );
				} );
				remove.addEventListener( 'click', function () {
					control.remove( index );
				} );
				pick.addEventListener( 'click', function () {
					control.openFrame( index );
				} );

				control.list.append( item );
			} );

			// Typing: update the setting after a short pause, so the preview
			// does not reload on every key.
			control.list.find( 'input' ).on( 'input change', function ( event ) {
				var input = this;

				control.slides[ input.getAttribute( 'data-index' ) ][ input.getAttribute( 'data-key' ) ] = input.value;
				window.clearTimeout( timer );

				if ( 'change' === event.type ) {
					control.save();
				} else {
					timer = window.setTimeout( function () {
						control.save();
					}, 600 );
				}
			} );

			if ( control.usingDefault && ! control.slides.length ) {
				control.notice.text( l10n.usingDefault ).prop( 'hidden', false );
			} else if ( ! control.slides.length ) {
				control.notice.text( l10n.empty ).prop( 'hidden', false );
			} else {
				control.notice.prop( 'hidden', true );
			}

			control.list.sortable( 'refresh' );
		},

		field: function ( index, key, labelText, helpText ) {
			var id = this.id + '-' + key + '-' + index;
			var wrap = element( 'p', 'tot-hs-field' );
			var label = element( 'label', '', labelText );
			var input = element( 'input', 'widefat' );
			var help = element( 'span', 'description customize-control-description', helpText );

			label.htmlFor = id;
			input.id = id;
			input.type = 'text';
			input.value = this.slides[ index ][ key ];
			input.setAttribute( 'data-index', index );
			input.setAttribute( 'data-key', key );
			help.id = id + '-help';
			input.setAttribute( 'aria-describedby', help.id );

			wrap.append( label, input, help );

			return wrap;
		}
	} );
}( wp.customize, jQuery ) );

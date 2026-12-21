/**
 * Masonry lightbox gallery.
 *
 * Turns every Gallery block with the class "masonry-lightbox" into a masonry
 * grid. On the front end, clicking an image opens it in a lightbox (GLightbox)
 * with its alt text underneath; each gallery is its own lightbox, so you only
 * move between the images of the gallery you clicked.
 *
 * The same file runs inside the block editor, where it only lays out the
 * grid: GLightbox is not loaded there, so nothing opens on click. The editor
 * adds and removes the class as you type, so the script watches the page and
 * sets up or tears down each gallery as its class comes and goes.
 */
( function () {
	'use strict';

	var GALLERY = 'figure.wp-block-gallery.masonry-lightbox';
	var ITEM = 'figure.wp-block-image';
	var CLASS_NAME = 'masonry-lightbox';

	// GLightbox is only enqueued on the front end.
	var interactive = typeof window.GLightbox === 'function';

	// Galleries set up so far, and what each one needs to tear itself down.
	var galleries = new Map();

	/* ----------------------------------------------------------------------
	   Masonry layout
	   ---------------------------------------------------------------------- */

	function columnGap( gallery ) {
		var gap = parseFloat( window.getComputedStyle( gallery ).columnGap );

		return isNaN( gap ) ? 0 : gap;
	}

	// Rows are 1px tall: each child spans its own height plus one gap.
	function layout( gallery ) {
		var gap = columnGap( gallery );
		var children = gallery.children;

		for ( var i = 0; i < children.length; i++ ) {
			var height = children[ i ].getBoundingClientRect().height;
			var span = String( Math.max( 1, Math.ceil( height + gap ) ) );

			if ( children[ i ].style.getPropertyValue( '--ml-span' ) !== span ) {
				children[ i ].style.setProperty( '--ml-span', span );
			}
		}

		if ( ! gallery.hasAttribute( 'data-masonry-ready' ) ) {
			gallery.setAttribute( 'data-masonry-ready', '' );
		}
	}

	function setUp( gallery ) {
		var state = { frame: 0, observed: new Set() };

		// Re-measure whenever the gallery's width or any image's height
		// changes (resizing the window, an image finishing loading).
		state.observer = new ResizeObserver( function () {
			if ( state.frame ) {
				return;
			}
			state.frame = window.requestAnimationFrame( function () {
				state.frame = 0;
				layout( gallery );
			} );
		} );

		galleries.set( gallery, state );
		syncChildren( gallery );

		if ( interactive ) {
			enableLightbox( gallery, state );
		}
	}

	// Observe children that were added since the last look (the editor adds
	// image blocks one by one), and stop observing removed ones.
	function syncChildren( gallery ) {
		var state = galleries.get( gallery );
		var current = new Set( gallery.children );

		state.observer.observe( gallery );

		current.forEach( function ( child ) {
			if ( ! state.observed.has( child ) ) {
				state.observer.observe( child );
			}
		} );
		state.observed.forEach( function ( child ) {
			if ( ! current.has( child ) ) {
				state.observer.unobserve( child );
			}
		} );
		state.observed = current;
	}

	function tearDown( gallery ) {
		var state = galleries.get( gallery );

		state.observer.disconnect();
		if ( state.frame ) {
			window.cancelAnimationFrame( state.frame );
		}
		if ( state.cleanup ) {
			state.cleanup();
		}

		gallery.removeAttribute( 'data-masonry-ready' );
		Array.prototype.forEach.call( gallery.children, function ( child ) {
			child.style.removeProperty( '--ml-span' );
		} );

		galleries.delete( gallery );
	}

	/* ----------------------------------------------------------------------
	   Lightbox (front end only)
	   ---------------------------------------------------------------------- */

	function escapeHtml( text ) {
		var div = document.createElement( 'div' );

		div.textContent = text;

		return div.innerHTML;
	}

	function items( gallery ) {
		return Array.prototype.filter.call( gallery.children, function ( child ) {
			return child.matches( ITEM ) && child.querySelector( 'img' );
		} );
	}

	// The image to show in the lightbox: the full-size file that
	// functions.php writes into data-ml-full, else the file the image links
	// to, else the displayed image without its "-1024x768" size suffix.
	function fullSource( figure, img ) {
		if ( img.dataset.mlFull ) {
			return img.dataset.mlFull;
		}

		var link = figure.querySelector( 'a[href]' );

		if ( link && /\.(jpe?g|png|gif|webp|avif|svg)(\?.*)?$/i.test( link.getAttribute( 'href' ) ) ) {
			return link.href;
		}

		var src = img.currentSrc || img.src;

		return src.replace( /-\d+x\d+(\.[a-z0-9]+)(\?.*)?$/i, '$1$2' );
	}

	// Alt text, then the image caption if it has one that says something
	// else. Either is left out when empty; with neither there is no text box.
	function description( figure, img ) {
		var alt = ( img.getAttribute( 'alt' ) || '' ).trim();
		var caption = figure.querySelector( 'figcaption' );
		var captionText = caption ? caption.textContent.trim() : '';
		var html = '';

		if ( alt ) {
			html += '<p class="ml-alt">' + escapeHtml( alt ) + '</p>';
		}
		if ( captionText && captionText !== alt ) {
			html += '<p class="ml-caption">' + escapeHtml( captionText ) + '</p>';
		}

		return html;
	}

	function slides( figures ) {
		return figures.map( function ( figure ) {
			var img = figure.querySelector( 'img' );

			return {
				href: fullSource( figure, img ),
				type: 'image',
				alt: img.getAttribute( 'alt' ) || '',
				title: '',
				description: description( figure, img ),
			};
		} );
	}

	function updateCounter( lightbox, index ) {
		var counter = document.querySelector( '.ml-lightbox .ml-counter' );

		if ( counter ) {
			counter.textContent = lightbox.elements.length > 1
				? ( index + 1 ) + ' / ' + lightbox.elements.length
				: '';
		}
	}

	function enableLightbox( gallery, state ) {
		var lightbox = null;
		var lastTrigger = null;
		var figures = items( gallery );

		gallery.setAttribute( 'data-masonry-lightbox', '' );

		// Images that are not links get a tab stop of their own; linked ones
		// are already reachable through their link.
		figures.forEach( function ( figure, i ) {
			if ( ! figure.querySelector( 'a[href]' ) ) {
				var alt = figure.querySelector( 'img' ).getAttribute( 'alt' );

				figure.setAttribute( 'tabindex', '0' );
				figure.setAttribute( 'role', 'button' );
				figure.setAttribute(
					'aria-label',
					'Open image ' + ( i + 1 ) + ' of ' + figures.length + ( alt ? ': ' + alt : '' )
				);
			}
		} );

		function getLightbox() {
			if ( ! lightbox ) {
				// One GLightbox per gallery: it only ever holds this gallery's images.
				lightbox = window.GLightbox( {
					elements: [],
					loop: true,
					touchNavigation: true,
					keyboardNavigation: true,
					closeButton: true,
					closeOnOutsideClick: true,
					descPosition: 'bottom',
					zoomable: false,
					draggable: true,
				} );

				lightbox.on( 'open', function () {
					var container = document.getElementById( 'glightbox-body' );

					if ( container ) {
						container.classList.add( 'ml-lightbox' );
						if ( ! container.querySelector( '.ml-counter' ) ) {
							var counter = document.createElement( 'div' );

							counter.className = 'ml-counter';
							counter.setAttribute( 'aria-live', 'polite' );
							container.querySelector( '.gcontainer' ).appendChild( counter );
						}
					}
					updateCounter( lightbox, lightbox.index || 0 );
				} );

				lightbox.on( 'slide_changed', function ( data ) {
					updateCounter( lightbox, data.current.index );
				} );

				// Back to the image that was clicked.
				lightbox.on( 'close', function () {
					if ( lastTrigger && document.contains( lastTrigger ) ) {
						lastTrigger.focus( { preventScroll: true } );
					}
				} );
			}

			return lightbox;
		}

		function open( figure ) {
			var current = items( gallery );
			var index = current.indexOf( figure );

			if ( index < 0 ) {
				return;
			}

			lastTrigger = figure.getAttribute( 'tabindex' ) === '0'
				? figure
				: figure.querySelector( 'a[href]' );

			var box = getLightbox();

			box.setElements( slides( current ) );
			box.openAt( index );
		}

		function figureFor( target ) {
			var figure = target.closest( ITEM );

			return figure && figure.parentElement === gallery ? figure : null;
		}

		function onClick( event ) {
			var figure = figureFor( event.target );

			if ( figure ) {
				event.preventDefault();
				open( figure );
			}
		}

		function onKeydown( event ) {
			if ( event.key !== 'Enter' && event.key !== ' ' ) {
				return;
			}

			var figure = figureFor( event.target );

			// Links already turn Enter into a click.
			if ( figure && event.target === figure ) {
				event.preventDefault();
				open( figure );
			}
		}

		gallery.addEventListener( 'click', onClick );
		gallery.addEventListener( 'keydown', onKeydown );

		state.cleanup = function () {
			gallery.removeEventListener( 'click', onClick );
			gallery.removeEventListener( 'keydown', onKeydown );
			gallery.removeAttribute( 'data-masonry-lightbox' );
			if ( lightbox ) {
				lightbox.destroy();
			}
		};
	}

	/* ----------------------------------------------------------------------
	   Find galleries, now and as the page (or the editor) changes
	   ---------------------------------------------------------------------- */

	function scan() {
		// Galleries that lost the class, or left the page.
		galleries.forEach( function ( state, gallery ) {
			if ( ! gallery.isConnected || ! gallery.classList.contains( CLASS_NAME ) ) {
				tearDown( gallery );
			}
		} );

		document.querySelectorAll( GALLERY ).forEach( function ( gallery ) {
			if ( galleries.has( gallery ) ) {
				syncChildren( gallery );
			} else {
				setUp( gallery );
			}
		} );
	}

	var pending = 0;

	function scheduleScan() {
		if ( ! pending ) {
			pending = window.requestAnimationFrame( function () {
				pending = 0;
				scan();
			} );
		}
	}

	function start() {
		scan();

		// Class names typed in the editor, images added or removed, content
		// loaded later: look again on the next frame.
		new MutationObserver( scheduleScan ).observe( document.body, {
			childList: true,
			subtree: true,
			attributes: true,
			attributeFilter: [ 'class' ],
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );

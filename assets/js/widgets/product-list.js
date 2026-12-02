/**
 * ویجت لیست محصولات — همگام‌سازی با سربرگ‌ها.
 *
 * همان قرارداد اسلایدر (product-slider.js): رویداد tekto:sync با شناسهٔ
 * همگام‌سازی، ادغام فیلترها، درخواست به همان endpoint، و رویداد
 * tekto:sync-loaded پس از بارگذاری. کاشی «مشاهده همه» سر جایش می‌ماند.
 */
( function () {
	'use strict';

	var lists = [];

	function List( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-pl' ) || '{}' );
		this.sync = el.getAttribute( 'data-tk-sync' ) || '';
		this.grid = el.querySelector( '.tk-pl__grid' );
		this.empty = el.querySelector( '.tk-pl__empty' );
		this.state = {};
		this.request = 0;
	}

	List.prototype.reload = function ( filters ) {
		var self = this;
		var id = ++this.request;
		var params = new URLSearchParams();
		var key;

		for ( key in filters || {} ) {
			this.state[ key ] = filters[ key ];
		}

		params.set( 'post_id', this.cfg.post );
		params.set( 'element_id', this.cfg.element );
		( this.state.categories || [] ).forEach( function ( cat ) {
			params.append( 'categories[]', cat );
		} );
		if ( this.state.orderby ) {
			params.set( 'orderby', this.state.orderby );
		}
		if ( this.state.on_sale ) {
			params.set( 'on_sale', '1' );
		}
		if ( this.cfg.context ) {
			params.set( 'context', this.cfg.context ); // «دستهٔ محصول فعلی»
		}

		this.el.classList.add( 'is-loading' );
		this.el.setAttribute( 'aria-busy', 'true' );

		var url = this.cfg.rest + ( this.cfg.rest.indexOf( '?' ) === -1 ? '?' : '&' ) + params.toString();

		return fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error( 'HTTP ' + res.status );
				}
				return res.json();
			} )
			.then( function ( data ) {
				if ( id !== self.request ) {
					return;
				}
				self.addStyles( data.styles );
				self.replace( data.html || '' );
				self.empty.hidden = data.count > 0;
				self.el.classList.toggle( 'tk-pl--empty', ! data.count );
				document.dispatchEvent( new CustomEvent( 'tekto:sync-loaded', {
					detail: { sync: self.sync, element: self.cfg.element, count: data.count || 0 },
				} ) );
			} )
			.catch( function () {} )
			.then( function () {
				if ( id === self.request ) {
					self.el.classList.remove( 'is-loading' );
					self.el.removeAttribute( 'aria-busy' );
				}
			} );
	};

	/** کارت‌های تازه جای قبلی‌ها، پیش از کاشی «مشاهده همه» */
	List.prototype.replace = function ( html ) {
		var more = this.grid.querySelector( '.tk-pl__more' );
		Array.prototype.forEach.call( this.grid.querySelectorAll( ':scope > .tk-pl__item' ), function ( item ) {
			item.remove();
		} );

		var tpl = document.createElement( 'template' );
		tpl.innerHTML = html;
		var nodes = Array.prototype.slice.call( tpl.content.children );
		var grid = this.grid;
		nodes.forEach( function ( node ) {
			grid.insertBefore( node, more );
		} );

		var EF = window.elementorFrontend;
		if ( EF && EF.elementsHandler && window.jQuery ) {
			nodes.forEach( function ( node ) {
				Array.prototype.forEach.call( node.querySelectorAll( '.elementor-element' ), function ( el ) {
					try {
						EF.elementsHandler.runReadyTrigger( window.jQuery( el ) );
					} catch ( e ) {}
				} );
			} );
		}
	};

	List.prototype.addStyles = function ( html ) {
		if ( ! html ) {
			return;
		}
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = html;
		Array.prototype.forEach.call( tpl.content.querySelectorAll( 'link[rel="stylesheet"], style' ), function ( node ) {
			var exists = ( node.id && document.getElementById( node.id ) ) ||
				( node.href && document.querySelector( 'link[href="' + node.getAttribute( 'href' ) + '"]' ) );
			if ( ! exists ) {
				document.head.appendChild( node );
			}
		} );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		lists = lists.filter( function ( l ) {
			return document.contains( l.el );
		} );
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-pl[data-tk-pl]' ), function ( el ) {
			if ( ! el.tektoList ) {
				try {
					el.tektoList = new List( el );
					lists.push( el.tektoList );
				} catch ( e ) {}
			}
		} );
	}

	document.addEventListener( 'tekto:sync', function ( e ) {
		var d = e.detail || {};
		lists.forEach( function ( l ) {
			if ( d.sync && l.sync === d.sync && document.contains( l.el ) ) {
				l.reload( d.filters || {} );
			}
		} );
	} );

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-list.default', function ( $scope ) {
				init( $scope[ 0 ] );
			} );
		}
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	window.tektoProductList = { init: init };
}() );

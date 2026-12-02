/**
 * مشخصات فنی — ویژگی‌های گونه‌ساز و کد محصول همگام با گونهٔ انتخاب‌شده
 * (وضعیت مشترک محصول)، و دکمهٔ «همه مشخصات».
 */
( function () {
	'use strict';

	function json( text, fallback ) {
		try {
			return JSON.parse( text ) || fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	function Specs( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-sp' ), {} );
		this.rows = Array.prototype.slice.call( root.querySelectorAll( '.tk-sp__row[data-attr], .tk-sp__row[data-live]' ) ).map( function ( row ) {
			var value = row.querySelector( '.tk-sp__value' );
			return { row: row, value: value, html: value.innerHTML, attr: row.getAttribute( 'data-attr' ), live: row.getAttribute( 'data-live' ), options: json( row.getAttribute( 'data-options' ), {} ) };
		} );
		var self = this;
		var more = root.querySelector( '.tk-sp__more' );
		if ( more ) {
			more.addEventListener( 'click', function () {
				var open = ! root.classList.contains( 'is-open' );
				root.classList.toggle( 'is-open', open );
				more.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				more.querySelector( '.tk-sp__more-text' ).textContent = more.getAttribute( open ? 'data-less' : 'data-more' );
			} );
		}
		this.sync();
	}

	Specs.prototype.apply = function ( st, animate ) {
		var v = st.variation;
		this.rows.forEach( function ( r ) {
			var next = null;
			if ( r.attr ) {
				var slug = st.attributes[ r.attr ];
				next = slug && r.options[ slug ] ? r.options[ slug ] : null;
			} else if ( r.live === 'sku' ) {
				next = v && v.sku ? v.sku : null;
			}
			var html = next === null ? r.html : document.createTextNode( next ).textContent.replace( /[&<>"]/g, function ( c ) {
				return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
			} );
			if ( r.value.innerHTML !== html ) {
				r.value.innerHTML = html;
				if ( animate ) {
					r.value.classList.remove( 'is-changed' );
					void r.value.offsetWidth;
					r.value.classList.add( 'is-changed' );
				}
			}
		} );
	};

	Specs.prototype.sync = function () {
		var self = this;
		var id = this.cfg.product;
		if ( ! id || ! this.rows.length ) {
			return;
		}
		var attach = function ( store ) {
			if ( self.store || ! store ) {
				return;
			}
			self.store = store;
			store.on( function ( st, changed ) {
				if ( changed.indexOf( 'attributes' ) > -1 || changed.indexOf( 'variation' ) > -1 ) {
					self.apply( st, true );
				}
			} );
			self.apply( store.state(), false );
		};
		attach( window.tektoProduct && window.tektoProduct.get( id ) );
		document.addEventListener( 'tekto:product-ready', function ( e ) {
			if ( e.detail && e.detail.id === id ) {
				attach( e.detail.store );
			}
		} );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var sel = '.tk-sp[data-tk-sp], .tk-sc[data-tk-sp]'; // جدول مشخصات و کارت‌های مشخصات
		var nodes = scope.matches && scope.matches( sel ) ? [ scope ] : scope.querySelectorAll( sel );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoSpecs ) {
				el.tektoSpecs = new Specs( el );
			}
		} );
	}

	window.tektoProductSpecs = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			[ 'tekto-product-specs', 'tekto-product-spec-cards' ].forEach( function ( name ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + name + '.default', function ( $scope ) {
					if ( window.tektoProduct ) {
						window.tektoProduct.scan( $scope[ 0 ] );
					}
					init( $scope[ 0 ] );
				} );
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
}() );

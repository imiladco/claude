/**
 * «انتخاب گونه محصول» (.tk-pv) — فقط با وضعیت مشترک محصول حرف می‌زند
 * (tektoProduct)؛ پس با گالری، قیمت، تایمر، فرم ووکامرس و هر نمونهٔ دیگرِ
 * همین ویجت در لحظه هماهنگ است.
 *
 * - کلیک: انتخاب (دوباره‌کلیک = برداشتن، اگر مجاز باشد)
 * - گزینه‌ای که با بقیهٔ انتخاب‌ها گونه ندارد: کم‌رنگ/پنهان؛ کلیک روی آن
 *   انتخاب‌های ناسازگارِ دیگر را برمی‌دارد تا کاربر گیر نکند
 * - ناموجود: خط مورب (یا غیرفعال)
 * - نشانگر روی گزینه: نام آن در عنوان پیش‌نمایش می‌شود
 * - صفحه‌کلید: پیکان‌ها بین گزینه‌ها (راست‌به‌چپ)، Home/End
 */
( function () {
	'use strict';

	function json( s, d ) {
		try {
			return JSON.parse( s ) || d;
		} catch ( e ) {
			return d;
		}
	}

	function each( list, fn ) {
		Array.prototype.forEach.call( list, fn );
	}

	function Variations( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-pv' ), {} );
		this.store = null;
		this.groups = [];
		var self = this;
		each( root.querySelectorAll( '.tk-pv__attr[data-attr]' ), function ( el ) {
			self.groups.push( {
				el: el,
				name: el.getAttribute( 'data-attr' ),
				value: el.querySelector( '.tk-pv__value' ),
				opts: Array.prototype.slice.call( el.querySelectorAll( '.tk-pv__opt[data-value]' ) ),
			} );
		} );
		this.status = root.querySelector( '.tk-pv__status' );
		this.resetBtn = root.querySelector( '.tk-pv__reset' );
		this.events();
		this.connect();
	}

	/** «اول گونه را انتخاب کنید» (از ویجت سبد): ویژگی‌های انتخاب‌نشده چشمک بزنند */
	Variations.prototype.attention = function ( missing ) {
		var first = null;
		this.groups.forEach( function ( g ) {
			var on = missing.indexOf( g.name ) > -1;
			g.el.classList.remove( 'is-missing' );
			if ( on ) {
				void g.el.offsetWidth; // eslint-disable-line no-void
				g.el.classList.add( 'is-missing' );
				first = first || g.el;
			}
		} );
		if ( first && first.getBoundingClientRect ) {
			var r = first.getBoundingClientRect();
			if ( ( r.top < 0 || r.bottom > window.innerHeight ) && first.scrollIntoView ) {
				first.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		}
		return !! first;
	};

	Variations.prototype.connect = function () {
		var self = this;
		var id = parseInt( this.cfg.product, 10 );
		var attach = function ( store ) {
			if ( ! store || self.store === store ) {
				return;
			}
			self.store = store;
			store.on( function ( st, changed, origin ) {
				if ( changed.indexOf( 'attributes' ) > -1 || changed.indexOf( 'variation' ) > -1 ) {
					self.paint( origin );
				}
			} );
			self.paint();
		};
		if ( ! id ) {
			attach( this.local() ); // نمونهٔ ویرایشگر: بی‌محصول هم کلیک‌پذیر
			return;
		}
		document.addEventListener( 'tekto:product-attention', function ( e ) {
			if ( e.detail && e.detail.id === id && self.root.isConnected !== false && self.attention( e.detail.missing || [] ) ) {
				e.detail.handled = true;
			}
		} );
		attach( window.tektoProduct && window.tektoProduct.get( id ) );
		document.addEventListener( 'tekto:product-ready', function ( e ) {
			if ( e.detail && e.detail.id === id ) {
				attach( e.detail.store );
			}
		} );
	};

	/** وضعیت محلی برای نمونهٔ ویرایشگر (همهٔ گزینه‌ها موجود) */
	Variations.prototype.local = function () {
		var fns = [];
		var st = {
			data: { variations: [] },
			attributes: {},
			variation: null,
			fits: function () {
				return true;
			},
			complete: function () {
				return false;
			},
			choices: function ( name ) {
				var out = {};
				this.groups.forEach( function ( g ) {
					if ( g.name === name ) {
						g.opts.forEach( function ( o ) {
							out[ o.getAttribute( 'data-value' ) ] = true;
						} );
					}
				} );
				return out;
			}.bind( this ),
			on: function ( fn ) {
				fns.push( fn );
			},
			selectAll: function ( attrs, origin ) {
				Object.keys( attrs ).forEach( function ( k ) {
					st.attributes[ k ] = attrs[ k ] || '';
				} );
				fns.forEach( function ( fn ) {
					fn( st, [ 'attributes' ], origin );
				} );
			},
			select: function ( k, v, origin ) {
				var a = {};
				a[ k ] = v;
				st.selectAll( a, origin );
			},
			reset: function ( origin ) {
				var a = {};
				Object.keys( st.attributes ).forEach( function ( k ) {
					a[ k ] = '';
				} );
				st.selectAll( a, origin );
			},
		};
		this.groups.forEach( function ( g ) {
			var on = g.opts.filter( function ( o ) {
				return o.classList.contains( 'is-selected' );
			} )[ 0 ];
			st.attributes[ g.name ] = on ? on.getAttribute( 'data-value' ) : '';
		} );
		return st;
	};

	Variations.prototype.group = function ( el ) {
		var attr = el.closest( '.tk-pv__attr' );
		return this.groups.filter( function ( g ) {
			return g.el === attr;
		} )[ 0 ] || null;
	};

	Variations.prototype.events = function () {
		var self = this;
		this.root.addEventListener( 'click', function ( e ) {
			var opt = e.target.closest( '.tk-pv__opt' );
			if ( opt && self.root.contains( opt ) ) {
				e.preventDefault();
				self.choose( opt );
				return;
			}
			if ( e.target.closest( '.tk-pv__reset' ) && self.store ) {
				e.preventDefault();
				self.store.reset( 'variations' );
				var g = self.groups[ 0 ];
				var first = g && g.opts.filter( function ( o ) {
					return ! o.classList.contains( 'is-hidden' );
				} )[ 0 ];
				if ( first ) {
					first.focus();
				}
			}
		} );

		this.root.addEventListener( 'keydown', function ( e ) {
			var opt = e.target.closest( '.tk-pv__opt' );
			if ( ! opt ) {
				return;
			}
			var g = self.group( opt );
			var list = g.opts.filter( function ( o ) {
				return ! o.classList.contains( 'is-hidden' );
			} );
			var i = list.indexOf( opt );
			var rtl = window.getComputedStyle( self.root ).direction === 'rtl' || ( ! window.getComputedStyle( self.root ).direction && !! self.root.closest( '[dir="rtl"]' ) );
			var next = null;
			switch ( e.key ) {
				case 'ArrowRight':
					next = list[ ( i + ( rtl ? -1 : 1 ) + list.length ) % list.length ];
					break;
				case 'ArrowLeft':
					next = list[ ( i + ( rtl ? 1 : -1 ) + list.length ) % list.length ];
					break;
				case 'ArrowDown':
					next = list[ ( i + 1 ) % list.length ];
					break;
				case 'ArrowUp':
					next = list[ ( i - 1 + list.length ) % list.length ];
					break;
				case 'Home':
					next = list[ 0 ];
					break;
				case 'End':
					next = list[ list.length - 1 ];
					break;
				default:
					return;
			}
			e.preventDefault();
			if ( next ) {
				g.opts.forEach( function ( o ) {
					o.setAttribute( 'tabindex', o === next ? '0' : '-1' );
				} );
				next.focus();
			}
		} );

		// پیش‌نمایش نام در عنوان
		var preview = function ( opt, on ) {
			var g = self.group( opt );
			if ( ! g || ! g.value ) {
				return;
			}
			if ( on ) {
				g.value.textContent = opt.getAttribute( 'data-label' ) || '';
				g.value.classList.remove( 'is-empty' );
				g.value.classList.toggle( 'is-preview', ! opt.classList.contains( 'is-selected' ) );
			} else {
				self.head( g );
			}
		};
		this.root.addEventListener( 'mouseover', function ( e ) {
			var opt = e.target.closest( '.tk-pv__opt' );
			if ( opt && ! ( e.relatedTarget && opt.contains( e.relatedTarget ) ) ) {
				preview( opt, true );
			}
		} );
		this.root.addEventListener( 'mouseout', function ( e ) {
			var opt = e.target.closest( '.tk-pv__opt' );
			if ( opt && ! ( e.relatedTarget && opt.contains( e.relatedTarget ) ) ) {
				preview( opt, false );
			}
		} );
	};

	Variations.prototype.choose = function ( opt ) {
		var store = this.store;
		var g = this.group( opt );
		if ( ! store || ! g || opt.classList.contains( 'is-hidden' ) || opt.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}
		var value = opt.getAttribute( 'data-value' );
		if ( store.attributes[ g.name ] === value ) {
			if ( this.cfg.deselect ) {
				store.select( g.name, '', 'variations' );
			}
			return;
		}
		// گزینه با بقیهٔ انتخاب‌ها گونه ندارد: انتخاب‌های ناسازگار برداشته شوند
		var next = {};
		next[ g.name ] = value;
		if ( ! ( value in store.choices( g.name ) ) ) {
			var probe = {};
			Object.keys( store.attributes ).forEach( function ( k ) {
				probe[ k ] = k === g.name ? value : '';
			} );
			Object.keys( store.attributes ).forEach( function ( k ) {
				if ( k === g.name || ! store.attributes[ k ] ) {
					return;
				}
				var test = Object.assign( {}, probe );
				test[ k ] = store.attributes[ k ];
				var ok = ( store.data.variations || [] ).some( function ( v ) {
					return store.fits( v, test );
				} );
				if ( ok ) {
					probe[ k ] = store.attributes[ k ]; // سازگار: بماند
				} else {
					next[ k ] = '';
				}
			} );
		}
		opt.classList.remove( 'is-pop' );
		void opt.offsetWidth; // eslint-disable-line no-void
		opt.classList.add( 'is-pop' );
		store.selectAll( next, 'variations' );
	};

	Variations.prototype.head = function ( g ) {
		if ( ! g.value ) {
			return;
		}
		var cur = this.store ? this.store.attributes[ g.name ] : '';
		var sel = g.opts.filter( function ( o ) {
			return o.getAttribute( 'data-value' ) === cur;
		} )[ 0 ];
		g.value.classList.remove( 'is-preview' );
		g.value.classList.toggle( 'is-empty', ! sel );
		g.value.textContent = sel ? sel.getAttribute( 'data-label' ) : ( this.cfg.placeholder || '' );
	};

	/** همهٔ نشانه‌ها از روی وضعیت مشترک */
	Variations.prototype.paint = function () {
		var store = this.store;
		if ( ! store ) {
			return;
		}
		var cfg = this.cfg;
		var self = this;
		var any = false;
		this.groups.forEach( function ( g ) {
			var cur = store.attributes[ g.name ] || '';
			var choices = store.choices( g.name );
			var focusable = null;
			any = any || !! cur;
			g.el.classList.toggle( 'is-chosen', !! cur );
			if ( cur ) {
				g.el.classList.remove( 'is-missing' );
			}
			g.opts.forEach( function ( o ) {
				var v = o.getAttribute( 'data-value' );
				var on = v === cur;
				var exists = v in choices;
				var oos = exists && ! choices[ v ];
				o.classList.toggle( 'is-selected', on );
				o.setAttribute( 'aria-checked', on ? 'true' : 'false' );
				o.classList.toggle( 'is-hidden', ! exists && cfg.unavailable === 'hide' && ! on );
				o.classList.toggle( 'is-off', ! exists && cfg.unavailable !== 'hide' );
				o.classList.toggle( 'is-oos', oos );
				var disabled = oos && cfg.oos === 'disable' && ! on;
				o.classList.toggle( 'is-disabled', disabled );
				if ( disabled ) {
					o.setAttribute( 'aria-disabled', 'true' );
				} else {
					o.removeAttribute( 'aria-disabled' );
				}
				var label = o.getAttribute( 'data-label' ) || '';
				var tip = o.querySelector( '.tk-pv__tip' );
				var text = oos ? label + ' — ' + ( cfg.oosText || '' ) : label;
				if ( o.classList.contains( 'tk-pv__opt--swatch' ) ) {
					o.setAttribute( 'aria-label', text );
					if ( tip ) {
						tip.textContent = text;
					}
				} else if ( oos ) {
					o.setAttribute( 'title', text );
				} else {
					o.removeAttribute( 'title' );
				}
				if ( on ) {
					focusable = o;
				}
			} );
			if ( ! focusable ) {
				focusable = g.opts.filter( function ( o ) {
					return ! o.classList.contains( 'is-hidden' );
				} )[ 0 ];
			}
			var active = document.activeElement;
			var keep = active && g.opts.indexOf( active ) > -1 && ! active.classList.contains( 'is-hidden' ) ? active : focusable;
			g.opts.forEach( function ( o ) {
				o.setAttribute( 'tabindex', o === keep ? '0' : '-1' );
			} );
			self.head( g );
		} );

		if ( this.resetBtn ) {
			this.resetBtn.hidden = ! any;
		}
		if ( this.status ) {
			var none = store.complete() && ! store.variation;
			var out = store.variation && store.variation.in_stock === false;
			var msg = none ? cfg.noMatch || '' : ( out ? cfg.oosText || '' : '' );
			this.status.classList.toggle( 'is-oos', !! out );
			if ( this.status.textContent !== msg ) {
				this.status.textContent = msg;
			}
			this.status.hidden = ! msg;
		}
		this.root.classList.toggle( 'is-complete', !! store.variation );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-pv[data-tk-pv]' ) ? [ scope ] : scope.querySelectorAll( '.tk-pv[data-tk-pv]' );
		each( nodes, function ( el ) {
			if ( ! el.tektoVariations ) {
				el.tektoVariations = new Variations( el );
			}
		} );
	}

	window.tektoProductVariations = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-variations.default', function ( $scope ) {
				if ( window.tektoProduct ) {
					window.tektoProduct.scan( $scope[ 0 ] );
				}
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
}() );

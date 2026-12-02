/**
 * «افزودن به سبد خرید» (.tk-pc) — رفتار دیجی‌کالا:
 *   پیش از افزودن: دکمه؛ پس از افزودن: کادر تعداد (+ | عدد | − یا حذف) که
 *   مستقیم تعداد همان کالا/گونه را در سبد عوض می‌کند.
 *
 * سبد فقط با Store API رسمی ووکامرس (wc/store/v1) تغییر می‌کند و یک مدل
 * مشترک (tektoCart) دارد؛ پس چند نمونهٔ ویجت، تغییر گونه (tektoProduct) و
 * سبد کوچک قالب همیشه با هم هماهنگ‌اند.
 */
( function () {
	'use strict';

	var FA = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];

	function digits( n, persian ) {
		return persian ? String( n ).replace( /[0-9]/g, function ( d ) {
			return FA[ d ];
		} ) : String( n );
	}

	function json( s, d ) {
		try {
			return JSON.parse( s ) || d;
		} catch ( e ) {
			return d;
		}
	}

	function plain( html ) {
		var el = document.createElement( 'div' );
		el.innerHTML = String( html || '' );
		return ( el.textContent || '' ).trim();
	}

	function jq() {
		return window.jQuery || null;
	}

	/* ================= مدل مشترک سبد ================= */

	var Cart = {
		api: '',
		nonce: '',
		items: [],
		listeners: [],
		own: 0,

		setup: function ( cfg ) {
			if ( ! this.api && cfg.api ) {
				this.api = cfg.api;
				this.nonce = cfg.nonce || '';
			}
		},

		/** سطرهای سرور (پیش از اولین پاسخ API) */
		seed: function ( lines ) {
			var self = this;
			( lines || [] ).forEach( function ( l ) {
				if ( ! self.items.some( function ( x ) {
					return x.key === l.key;
				} ) ) {
					self.items.push( { key: l.key, id: l.id, qty: l.qty, min: 0, max: 0, step: 1, attrs: l.attrs || {} } );
				}
			} );
		},

		on: function ( fn ) {
			this.listeners.push( fn );
		},

		emit: function () {
			var self = this;
			this.listeners.forEach( function ( fn ) {
				try {
					fn( self.items );
				} catch ( e ) {
					if ( window.console ) {
						window.console.error( e );
					}
				}
			} );
		},

		/** پاسخ Store API ← سطرهای ساده */
		apply: function ( cart ) {
			if ( ! cart || ! Array.isArray( cart.items ) ) {
				return;
			}
			this.items = cart.items.map( function ( it ) {
				var lim = it.quantity_limits || {};
				var attrs = {};
				( it.variation || [] ).forEach( function ( v ) {
					attrs[ v.raw_attribute || v.attribute ] = v.value;
				} );
				return {
					key: it.key,
					id: it.id,
					qty: it.quantity,
					min: lim.minimum || 1,
					max: lim.maximum || 0,
					step: lim.multiple_of || 1,
					attrs: attrs,
				};
			} );
			this.emit();
			document.dispatchEvent( new CustomEvent( 'tekto:cart', { detail: { cart: cart } } ) );
		},

		request: function ( method, path, body, retried ) {
			var self = this;
			var headers = { Accept: 'application/json' };
			if ( method !== 'GET' ) {
				headers[ 'Content-Type' ] = 'application/json';
				headers.Nonce = this.nonce;
			}
			return window.fetch( this.api + path, {
				method: method,
				credentials: 'same-origin',
				headers: headers,
				body: body ? JSON.stringify( body ) : undefined,
			} ).then( function ( res ) {
				var n = res.headers && res.headers.get( 'Nonce' );
				if ( n ) {
					self.nonce = n;
				}
				return res.json().catch( function () {
					return {};
				} ).then( function ( data ) {
					if ( res.ok ) {
						return data;
					}
					var code = String( data.code || '' );
					// nonce کهنه (صفحهٔ کش‌شده): یک بار nonce تازه و دوباره
					if ( ! retried && method !== 'GET' && ( res.status === 401 || res.status === 403 ) && code.indexOf( 'nonce' ) > -1 ) {
						return self.request( 'GET', 'cart' ).then( function () {
							return self.request( method, path, body, true );
						} );
					}
					var err = new Error( plain( data.message ) || '' );
					err.code = code;
					err.data = data;
					throw err;
				} );
			} );
		},

		/** تغییر سبد + تازه کردن سبد کوچک قالب */
		change: function ( path, body ) {
			var self = this;
			return this.request( 'POST', path, body ).then( function ( cart ) {
				self.own = Date.now();
				self.apply( cart );
				var $ = jq();
				if ( $ ) {
					$( document.body ).trigger( 'wc_fragment_refresh' );
				}
				return cart;
			}, function ( err ) {
				// سبد واقعی را دوباره بخوان تا نمایش از سرور جدا نماند
				if ( err && err.data && err.data.data && err.data.data.cart ) {
					self.apply( err.data.data.cart );
				}
				throw err;
			} );
		},

		add: function ( id, qty, variation ) {
			var body = { id: id, quantity: qty };
			if ( variation && variation.length ) {
				body.variation = variation;
			}
			return this.change( 'cart/add-item', body );
		},

		update: function ( key, qty ) {
			return this.change( 'cart/update-item', { key: key, quantity: qty } );
		},

		remove: function ( key ) {
			return this.change( 'cart/remove-item', { key: key } );
		},

		refresh: function () {
			var self = this;
			if ( ! this.api ) {
				return;
			}
			this.request( 'GET', 'cart' ).then( function ( cart ) {
				self.apply( cart );
			}, function () {} );
		},
	};

	// تغییر سبد از جای دیگر (سبد کوچک، دکمه‌های فهرست…) ← تازه کردن
	function external() {
		if ( Date.now() - Cart.own > 2500 ) {
			Cart.refresh();
		}
	}
	if ( jq() ) {
		jq()( document.body ).on( 'added_to_cart removed_from_cart', external );
	}
	window.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted ) {
			Cart.refresh();
		}
	} );

	/* ================= ویجت ================= */

	function Widget( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-pc' ), {} );
		this.store = null;
		this.pending = null;
		this.sending = false;
		this.busy = false;
		this.local = null; // ویرایشگر
		this.chosen = 0; // تعداد انتخابی پیش از افزودن (حالت «همیشه»)
		this.wasIn = root.classList.contains( 'is-in-cart' );

		this.bar = root.querySelector( '.tk-pc__bar' );
		this.form = root.querySelector( '.tk-pc__form' );
		this.add = root.querySelector( 'button.tk-pc__add' );
		this.addText = root.querySelector( '.tk-pc__add-text' );
		this.qty = root.querySelector( '.tk-pc__qty' );
		this.num = root.querySelector( '.tk-pc__num-text' );
		this.plus = root.querySelector( '.tk-pc__step--plus' );
		this.minus = root.querySelector( '.tk-pc__step--minus' );
		this.toastEl = root.querySelector( '.tk-pc__toast' );
		this.serverOff = !! ( this.add && this.add.disabled );

		if ( this.cfg.editor ) {
			var self0 = this;
			if ( root.classList.contains( 'is-in-cart' ) ) {
				this.local = { key: 'editor', id: this.cfg.product, qty: parseInt( this.num.textContent.replace( /[۰-۹]/g, function ( d ) {
					return FA.indexOf( d );
				} ), 10 ) || 1, min: 0, max: 0, step: 1, attrs: {} };
			}
			setTimeout( function () {
				self0.paint();
			} );
		} else {
			Cart.setup( this.cfg );
			Cart.seed( this.cfg.lines );
		}

		this.bind();
		this.connect();
		this.fixed();
		var self = this;
		Cart.on( function () {
			self.paint();
		} );
	}

	Widget.prototype.connect = function () {
		var self = this;
		var id = parseInt( this.cfg.product, 10 );
		var attach = function ( store ) {
			if ( ! store || self.store === store ) {
				return;
			}
			self.store = store;
			store.on( function ( st, changed ) {
				if ( changed.indexOf( 'variation' ) > -1 || changed.indexOf( 'attributes' ) > -1 ) {
					self.pending = null;
					self.paint();
				}
			} );
			self.paint();
		};
		if ( id ) {
			attach( window.tektoProduct && window.tektoProduct.get( id ) );
			document.addEventListener( 'tekto:product-ready', function ( e ) {
				if ( e.detail && e.detail.id === id ) {
					attach( e.detail.store );
				}
			} );
		}
	};

	/** always: کادر تعداد همیشه (طرح دسکتاپ) | cart: دیجی‌کالا (طرح موبایل) */
	Widget.prototype.mode = function () {
		var m = window.getComputedStyle ? window.getComputedStyle( this.root ).getPropertyValue( '--tk-pc-mode' ).trim() : '';
		return m === 'always' ? 'always' : 'cart';
	};

	/** تعداد انتخابی پیش از افزودن، در محدودهٔ کالای فعلی */
	Widget.prototype.pick = function ( t ) {
		var min = t.min || 1;
		var n = Math.max( min, this.chosen || min );
		return t.max ? Math.min( n, Math.max( min, t.max ) ) : n;
	};

	Widget.prototype.variable = function () {
		return this.cfg.type === 'variable';
	};

	/** کالای فعلی: { id, ready, available, min, max, missing[] } */
	Widget.prototype.target = function () {
		var c = this.cfg;
		var st = this.store;
		if ( ! this.variable() ) {
			var base = st ? st.data.base : null;
			return {
				id: c.product,
				ready: true,
				available: base && ! c.editor ? base.in_stock && base.purchasable !== false : ! this.serverOff,
				min: ( base && base.min ) || c.min || 1,
				max: ( base && base.max ) || c.max || 0,
				missing: [],
			};
		}
		if ( ! st ) {
			return { id: 0, ready: false, available: true, min: c.min || 1, max: 0, missing: [], noState: true };
		}
		var v = st.variation;
		var missing = ( st.data.attributes || [] ).filter( function ( a ) {
			return ! st.attributes[ a.name ];
		} );
		if ( missing.length ) {
			return { id: 0, ready: false, available: true, min: 1, max: 0, missing: missing };
		}
		return {
			id: v ? v.id : 0,
			ready: !! v,
			available: !! v && v.in_stock && v.purchasable !== false,
			min: ( v && v.min ) || 1,
			max: ( v && v.max ) || 0,
			missing: [],
		};
	};

	/** سطر سبدِ کالای فعلی */
	Widget.prototype.line = function ( t ) {
		if ( this.cfg.editor ) {
			return this.local;
		}
		t = t || this.target();
		if ( ! t.id ) {
			return null;
		}
		var lines = Cart.items.filter( function ( l ) {
			return l.id === t.id;
		} );
		if ( lines.length < 2 || ! this.store ) {
			return lines[ 0 ] || null;
		}
		// چند سطر از یک گونه (ویژگی «هر کدام»): همان که با انتخاب‌ها جور است
		var st = this.store;
		var labels = {};
		( st.data.attributes || [] ).forEach( function ( a ) {
			a.options.forEach( function ( o ) {
				if ( o.value === st.attributes[ a.name ] ) {
					labels[ a.name ] = o.label;
				}
			} );
		} );
		var norm = function ( s ) {
			return String( s || '' ).trim().toLowerCase();
		};
		return lines.filter( function ( l ) {
			return Object.keys( l.attrs || {} ).every( function ( k ) {
				var key = k.indexOf( 'attribute_' ) === 0 ? k : 'attribute_' + k;
				if ( ! ( key in st.attributes ) ) {
					return true;
				}
				var v = norm( l.attrs[ k ] );
				return v === norm( st.attributes[ key ] ) || v === norm( labels[ key ] );
			} );
		} )[ 0 ] || lines[ 0 ];
	};

	Widget.prototype.paint = function () {
		var t = this.target();
		var l = this.line( t );
		var inCart = !! l;
		var root = this.root;

		root.classList.toggle( 'is-in-cart', inCart );
		if ( this.add ) {
			var off = ! inCart && t.ready && ! t.available;
			this.add.disabled = off;
			if ( off ) {
				this.add.setAttribute( 'aria-disabled', 'true' );
			} else {
				this.add.removeAttribute( 'aria-disabled' );
			}
			root.classList.toggle( 'is-unavailable', off );
			if ( this.addText ) {
				var inText = this.add.getAttribute( 'data-text-in' );
				this.addText.textContent = off && this.cfg.offText ? this.cfg.offText : ( inCart && inText ? inText : this.add.getAttribute( 'data-text' ) || this.addText.textContent );
			}
		}
		if ( inCart !== this.wasIn && this.mode() === 'cart' ) {
			var el = inCart ? this.qty : this.add;
			if ( el ) {
				el.classList.remove( 'is-enter' );
				void el.offsetWidth; // eslint-disable-line no-void
				el.classList.add( 'is-enter' );
			}
		}
		this.wasIn = inCart;
		if ( ! this.qty ) {
			return;
		}
		if ( ! inCart ) {
			// پیش از افزودن: انتخاب تعداد خرید (منفی در کمترین تعداد غیرفعال)
			var c = this.pick( t );
			this.setNum( c );
			this.plus.disabled = ( !! t.max && c + 1 > t.max ) || ( t.ready && ! t.available );
			this.minus.disabled = c <= ( t.min || 1 );
			this.minus.classList.remove( 'is-trash' );
			this.minus.setAttribute( 'aria-label', this.minus.getAttribute( 'data-label-minus' ) || '' );
			return;
		}
		this.minus.disabled = false;
		var n = this.pending !== null ? this.pending : l.qty;
		var min = l.min || t.min || 1;
		var max = l.max || t.max || 0;
		this.setNum( n );
		this.plus.disabled = !! max && n + ( l.step || 1 ) > max;
		var trash = n - ( l.step || 1 ) < min;
		this.minus.classList.toggle( 'is-trash', trash && this.cfg.trash !== false );
		this.minus.setAttribute( 'aria-label', this.minus.getAttribute( trash ? 'data-label-trash' : 'data-label-minus' ) || '' );
	};

	Widget.prototype.setNum = function ( n ) {
		var text = digits( n, this.cfg.persian );
		if ( this.num.textContent !== text ) {
			this.num.textContent = text;
			this.num.classList.remove( 'is-bump' );
			void this.num.offsetWidth; // eslint-disable-line no-void
			this.num.classList.add( 'is-bump' );
		}
	};

	Widget.prototype.bind = function () {
		var self = this;
		if ( this.form ) {
			this.form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				self.onAdd();
			} );
		}
		if ( this.plus ) {
			this.plus.addEventListener( 'click', function () {
				self.step( 1 );
			} );
			this.minus.addEventListener( 'click', function () {
				self.step( -1 );
			} );
		}
		if ( this.toastEl ) {
			this.toastEl.addEventListener( 'mouseenter', function () {
				clearTimeout( self.toastTimer );
			} );
			this.toastEl.addEventListener( 'mouseleave', function () {
				if ( self.toastEl.classList.contains( 'is-shown' ) ) {
					self.toastTimer = setTimeout( function () {
						self.hideToast();
					}, 1500 );
				}
			} );
			this.toastEl.addEventListener( 'click', function ( e ) {
				if ( ! e.target.closest( 'a' ) ) {
					self.hideToast();
				}
			} );
		}
	};

	Widget.prototype.loading = function ( on ) {
		this.busy = on;
		if ( this.add ) {
			this.add.classList.toggle( 'is-loading', on );
			this.add.setAttribute( 'aria-busy', on ? 'true' : 'false' );
		}
		if ( this.qty ) {
			this.qty.classList.toggle( 'is-busy', on );
		}
	};

	Widget.prototype.nudge = function () {
		if ( this.add ) {
			this.add.classList.remove( 'is-nudge' );
			void this.add.offsetWidth; // eslint-disable-line no-void
			this.add.classList.add( 'is-nudge' );
		}
	};

	Widget.prototype.onAdd = function () {
		var self = this;
		var c = this.cfg;
		if ( this.busy ) {
			return;
		}
		var t = this.target();

		// کالا در سبد است (حالت «همیشه»: دکمه = مشاهده سبد)
		if ( this.line( t ) ) {
			if ( ! c.editor && c.cart ) {
				window.location.href = c.cart;
			}
			return;
		}
		if ( c.editor ) {
			this.local = { key: 'editor', id: c.product, qty: this.pick( t ), min: 0, max: 0, step: 1, attrs: {} };
			this.chosen = 0;
			this.paint();
			this.toast( null );
			return;
		}
		if ( t.noState ) {
			window.location.href = this.form ? this.form.action : window.location.href;
			return;
		}
		if ( t.missing.length ) {
			var names = t.missing.map( function ( a ) {
				return a.label;
			} );
			var ev = new CustomEvent( 'tekto:product-attention', { detail: { id: c.product, missing: t.missing.map( function ( a ) {
				return a.name;
			} ), handled: false } } );
			document.dispatchEvent( ev );
			if ( ! ev.detail.handled ) {
				var form = document.querySelector( 'form.variations_form[data-product_id="' + c.product + '"]' );
				if ( form && form.scrollIntoView ) {
					form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				}
			}
			this.nudge();
			this.toast( String( c.select || '' ).replace( '{attrs}', names.join( c.persian ? '، ' : ', ' ) ), true );
			return;
		}
		if ( ! t.ready || ! t.available ) {
			this.nudge();
			return;
		}

		var variation = [];
		if ( this.variable() && this.store ) {
			Object.keys( this.store.attributes ).forEach( function ( k ) {
				variation.push( { attribute: k.replace( /^attribute_/, '' ), value: self.store.attributes[ k ] } );
			} );
		}
		this.loading( true );
		Cart.add( t.id, this.pick( t ), variation ).then( function () {
			self.loading( false );
			self.chosen = 0;
			self.paint();
			if ( c.after === 'cart' && c.cart ) {
				window.location.href = c.cart;
				return;
			}
			if ( c.after === 'checkout' && c.checkout ) {
				window.location.href = c.checkout;
				return;
			}
			self.toast( null );
			if ( self.mode() === 'cart' && self.plus && document.activeElement === self.add ) {
				self.plus.focus();
			}
		}, function ( err ) {
			self.loading( false );
			self.paint();
			self.toast( ( err && err.message ) || c.error, true );
		} );
	};

	/** + / − (در کمترین تعداد: حذف) */
	Widget.prototype.step = function ( dir ) {
		var self = this;
		var t = this.target();
		var l = this.line( t );
		if ( this.busy ) {
			return;
		}
		if ( ! l ) {
			var c = this.pick( t ) + dir;
			if ( c >= ( t.min || 1 ) && ( ! t.max || c <= t.max ) ) {
				this.chosen = c;
				this.paint();
			}
			return;
		}
		var step = l.step || 1;
		var cur = this.pending !== null ? this.pending : l.qty;
		var min = l.min || t.min || 1;
		var max = l.max || t.max || 0;
		var next = cur + dir * step;

		if ( dir < 0 && next < min ) {
			this.removeLine( l );
			return;
		}
		if ( max && next > max ) {
			return;
		}
		if ( this.cfg.editor ) {
			l.qty = next;
			this.paint();
			return;
		}
		this.pending = next;
		this.paint();
		clearTimeout( this.debounce );
		this.debounce = setTimeout( function () {
			self.flush();
		}, 400 );
	};

	/** تغییرهای پشت‌سرهم یک درخواست؛ آخرین مقدار برنده است */
	Widget.prototype.flush = function () {
		var self = this;
		var l = this.line();
		if ( this.sending || this.pending === null || ! l ) {
			return;
		}
		var want = this.pending;
		if ( want === l.qty ) {
			this.pending = null;
			this.paint();
			return;
		}
		this.sending = true;
		this.qty.classList.add( 'is-busy' );
		Cart.update( l.key, want ).then( function () {
			self.sending = false;
			self.qty.classList.remove( 'is-busy' );
			if ( self.pending === want ) {
				self.pending = null;
			}
			self.paint();
			if ( self.pending !== null ) {
				self.flush();
			}
		}, function ( err ) {
			self.sending = false;
			self.pending = null;
			self.qty.classList.remove( 'is-busy' );
			self.paint();
			self.toast( ( err && err.message ) || self.cfg.error, true );
		} );
	};

	Widget.prototype.removeLine = function ( l ) {
		var self = this;
		clearTimeout( this.debounce );
		this.pending = null;
		if ( this.cfg.editor ) {
			this.local = null;
			this.paint();
			return;
		}
		this.loading( true );
		Cart.remove( l.key ).then( function () {
			self.loading( false );
			self.paint();
			if ( self.add && self.mode() === 'cart' ) {
				self.add.focus();
			}
		}, function ( err ) {
			self.loading( false );
			self.paint();
			self.toast( ( err && err.message ) || self.cfg.error, true );
		} );
	};

	/* ---------- پیام ---------- */

	Widget.prototype.toast = function ( message, error ) {
		var el = this.toastEl;
		var self = this;
		if ( ! el || ( ! error && ! this.cfg.toast ) ) {
			return;
		}
		var text = el.querySelector( '.tk-pc__toast-text' );
		if ( error ) {
			text.textContent = message || '';
		} else {
			text.innerHTML = text.getAttribute( 'data-added' ) || ''; // HTML ساختهٔ سرور (escaped)
		}
		el.classList.toggle( 'is-error', !! error );
		el.style.setProperty( '--tk-pc-time', ( this.cfg.time || 4 ) + 's' );
		el.hidden = false;
		el.classList.remove( 'is-running' );
		void el.offsetWidth; // eslint-disable-line no-void
		el.classList.add( 'is-shown', 'is-running' );
		clearTimeout( this.toastTimer );
		this.toastTimer = setTimeout( function () {
			self.hideToast();
		}, ( this.cfg.time || 4 ) * 1000 );
	};

	Widget.prototype.hideToast = function () {
		var el = this.toastEl;
		if ( ! el || this.root.classList.contains( 'is-editor-toast' ) ) {
			return;
		}
		clearTimeout( this.toastTimer );
		el.classList.remove( 'is-shown', 'is-running' );
		setTimeout( function () {
			if ( ! el.classList.contains( 'is-shown' ) ) {
				el.hidden = true;
			}
		}, 300 );
	};

	/* ---------- نوار چسبیده به پایین ---------- */

	Widget.prototype.fixed = function () {
		var self = this;
		var bar = this.bar;
		if ( ! bar || this.cfg.editor ) {
			return;
		}
		var mine = false;
		var pad = function () {
			var on = window.getComputedStyle( bar ).position === 'fixed' && window.getComputedStyle( self.root ).display !== 'none';
			var h = on ? bar.offsetHeight : 0;
			self.root.style.setProperty( '--tk-pc-bar-h', h + 'px' );
			if ( on ) {
				document.body.style.paddingBottom = h + 'px';
				document.documentElement.classList.add( 'tk-pc-has-bar' );
				mine = true;
			} else if ( mine ) {
				document.body.style.paddingBottom = '';
				document.documentElement.classList.remove( 'tk-pc-has-bar' );
				mine = false;
			}
		};
		pad();
		window.addEventListener( 'resize', pad );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( pad ).observe( bar );
		}
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-pc[data-tk-pc]' ) ? [ scope ] : scope.querySelectorAll( '.tk-pc[data-tk-pc]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoCart ) {
				el.tektoCart = new Widget( el );
			}
		} );
	}

	window.tektoCart = Cart;
	window.tektoProductCart = { init: init, digits: digits };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-cart.default', function ( $scope ) {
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

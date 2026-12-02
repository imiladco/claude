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

	/*
	 * ================= مدل مشترک سبد =================
	 *
	 * کلیک‌های پشت‌سرهم و چند ویجت هم‌زمان:
	 * - همهٔ تغییرها در یک صف و یکی‌یکی فرستاده می‌شوند. سشن ووکامرس در پایان
	 *   هر درخواست کل سبد را ذخیره می‌کند؛ دو درخواست هم‌زمان یعنی آخری
	 *   تغییر اولی را پاک می‌کند (lost update). سبد بلوکی خود ووکامرس هم
	 *   درخواست‌ها را پشت‌سرهم می‌فرستد.
	 * - هر تغییر یک «نسخه» دارد؛ پاسخ خواندنی (GET) که پیش از تغییری دیگر
	 *   شروع شده کهنه است و اعمال نمی‌شود.
	 * - قطع شبکه/پایان مهلت روی تغییر: شاید سرور انجامش داده باشد؛ پس به‌جای
	 *   تکرار کورکورانه (که می‌تواند دو بار اضافه کند) سبد واقعی خوانده می‌شود.
	 * - ۴۲۹ (محدودیت نرخ Store API): یک بار پس از Retry-After دوباره.
	 * - تازه کردن سبد کوچک قالب (fragments) با تأخیر و یک بار پس از خالی شدن صف.
	 * - تب‌های دیگر همین سایت با BroadcastChannel باخبر می‌شوند.
	 */

	var Cart = {
		api: '',
		nonce: '',
		items: [],
		listeners: [],
		own: 0,
		rev: 0, // شمارندهٔ تغییرها
		queued: 0, // تغییرهای در صف/در راه
		chain: Promise.resolve(),
		synced: Date.now(),
		texts: {},

		setup: function ( cfg ) {
			if ( ! this.api && cfg.api ) {
				this.api = cfg.api;
				this.nonce = cfg.nonce || '';
			}
			if ( cfg.offline ) {
				this.texts = { offline: cfg.offline, timeout: cfg.timeout };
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
			this.synced = Date.now();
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

		/**
		 * یک درخواست به Store API.
		 * opts: { retried, limited, keepalive }
		 */
		request: function ( method, path, body, opts ) {
			var self = this;
			opts = opts || {};
			var headers = { Accept: 'application/json' };
			if ( window.navigator && window.navigator.onLine === false ) {
				var off = new Error( this.texts.offline || '' );
				off.network = true;
				off.offline = true;
				return Promise.reject( off );
			}
			var ctrl = window.AbortController && ! opts.keepalive ? new window.AbortController() : null;
			var timer = ctrl ? setTimeout( function () {
				ctrl.abort();
			}, 20000 ) : 0;
			if ( method !== 'GET' ) {
				headers[ 'Content-Type' ] = 'application/json';
				headers.Nonce = this.nonce;
			}
			return window.fetch( this.api + path, {
				method: method,
				credentials: 'same-origin',
				headers: headers,
				body: body ? JSON.stringify( body ) : undefined,
				signal: ctrl ? ctrl.signal : undefined,
				keepalive: !! opts.keepalive,
			} ).then( function ( res ) {
				clearTimeout( timer );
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
					if ( ! opts.retried && method !== 'GET' && ( res.status === 401 || res.status === 403 ) && code.indexOf( 'nonce' ) > -1 ) {
						return self.request( 'GET', 'cart' ).then( function () {
							return self.request( method, path, body, { retried: true, limited: opts.limited } );
						} );
					}
					// محدودیت نرخ: یک بار پس از Retry-After (حداکثر ۵ ثانیه)
					if ( res.status === 429 && ! opts.limited ) {
						var wait = Math.min( 5, parseFloat( res.headers && res.headers.get( 'Retry-After' ) ) || 1 ) * 1000;
						return new Promise( function ( r ) {
							setTimeout( r, wait );
						} ).then( function () {
							return self.request( method, path, body, { retried: opts.retried, limited: true } );
						} );
					}
					var err = new Error( plain( data.message ) || '' );
					err.code = code;
					err.status = res.status;
					err.data = data;
					throw err;
				} );
			}, function ( e ) {
				clearTimeout( timer );
				// قطع شبکه یا پایان مهلت
				var err = new Error( e && e.name === 'AbortError' ? self.texts.timeout || '' : self.texts.offline || '' );
				err.network = true;
				throw err;
			} );
		},

		/** صف تغییرها: هر تغییر پس از پایان قبلی */
		enqueue: function ( fn ) {
			var self = this;
			this.queued++;
			this.rev++;
			var run = this.chain.then( fn );
			this.chain = run.then( function () {}, function () {} ).then( function () {
				self.queued--;
				if ( ! self.queued ) {
					self.settled();
				}
			} );
			return run;
		},

		/** صف خالی شد: سبد کوچک قالب و تب‌های دیگر */
		settled: function () {
			var self = this;
			if ( ! this.dirty ) {
				return;
			}
			this.dirty = false;
			clearTimeout( this.fragT );
			this.fragT = setTimeout( function () {
				if ( self.queued ) {
					self.dirty = true;
					return;
				}
				var $ = jq();
				if ( $ ) {
					$( document.body ).trigger( 'wc_fragment_refresh' );
				}
				if ( self.channel ) {
					try {
						self.channel.postMessage( { type: 'cart-changed' } );
					} catch ( e ) {}
				}
			}, 250 );
		},

		/** تغییر سبد (در صف) */
		change: function ( path, body ) {
			var self = this;
			return this.enqueue( function () {
				return self.request( 'POST', path, body ).then( function ( cart ) {
					self.own = Date.now();
					self.dirty = true;
					self.apply( cart );
					return cart;
				}, function ( err ) {
					if ( err && err.data && err.data.data && err.data.data.cart ) {
						// خطای ووکامرس همراه سبد واقعی (مثلاً سقف موجودی)
						self.apply( err.data.data.cart );
					} else if ( err && err.network && ! err.offline ) {
						// شاید انجام شده باشد: سبد واقعی را بخوان، تکرار نکن
						self.dirty = true;
						return self.request( 'GET', 'cart' ).then( function ( cart ) {
							self.apply( cart );
							err.reconciled = true;
							throw err;
						}, function () {
							throw err;
						} );
					}
					throw err;
				} );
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

		/** آخرین تعداد پیش از ترک صفحه (keepalive؛ بیرون از صف چون صفحه می‌رود) */
		beacon: function ( key, qty ) {
			if ( this.api && key ) {
				this.request( 'POST', 'cart/update-item', { key: key, quantity: qty }, { keepalive: true } ).catch( function () {} );
			}
		},

		/** خواندن سبد واقعی؛ اگر در این فاصله تغییری شروع شد، پاسخ کهنه است */
		refresh: function () {
			var self = this;
			if ( ! this.api || this.queued ) {
				return;
			}
			var rev = this.rev;
			this.request( 'GET', 'cart' ).then( function ( cart ) {
				if ( rev === self.rev && ! self.queued ) {
					self.apply( cart );
				}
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
	// برگشتن به تب پس از مدتی: سبد شاید در تب دیگری عوض شده باشد
	document.addEventListener( 'visibilitychange', function () {
		if ( document.visibilityState === 'visible' && Date.now() - Cart.synced > 30000 ) {
			Cart.refresh();
		}
	} );
	if ( window.BroadcastChannel ) {
		try {
			Cart.channel = new window.BroadcastChannel( 'tekto-cart' );
			Cart.channel.onmessage = function ( e ) {
				if ( e.data && e.data.type === 'cart-changed' ) {
					Cart.refresh();
				}
			};
		} catch ( e ) {}
	}

	/* ================= ویجت ================= */

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	/** «۱۲» / «١٢» / «12» ← 12 */
	function toInt( s ) {
		var n = parseInt( String( s || '' ).replace( /[۰-۹]/g, function ( d ) {
			return FA.indexOf( d );
		} ).replace( /[٠-٩]/g, function ( d ) {
			return '٠١٢٣٤٥٦٧٨٩'.indexOf( d );
		} ).replace( /[^0-9]/g, '' ), 10 );
		return isNaN( n ) ? null : n;
	}

	function Widget( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-pc' ), {} );
		this.store = null;
		this.pending = null;
		this.sending = false;
		this.busy = false;
		this.local = null; // ویرایشگر
		this.chosen = 0; // تعداد انتخابی برای افزودن (پیش از افزودن، یا حالت «افزودن می‌ماند»)
		this.flashing = false;
		this.wasIn = root.classList.contains( 'is-in-cart' );

		this.bar = root.querySelector( '.tk-pc__bar' );
		this.form = root.querySelector( '.tk-pc__form' );
		this.add = root.querySelector( 'button.tk-pc__add' );
		this.addText = root.querySelector( '.tk-pc__add-text' );
		this.qty = root.querySelector( '.tk-pc__qty' );
		this.num = root.querySelector( '.tk-pc__num-text' );
		this.plus = root.querySelector( '.tk-pc__step--plus' );
		this.minus = root.querySelector( '.tk-pc__step--minus' );
		this.note = root.querySelector( '.tk-pc__note' );
		this.toastEl = root.querySelector( '.tk-pc__toast' );
		this.serverOff = !! ( this.add && this.add.disabled );

		if ( this.cfg.editor ) {
			var self0 = this;
			if ( root.classList.contains( 'is-in-cart' ) ) {
				this.local = { key: 'editor', id: this.cfg.product, qty: toInt( this.num.value ) || 1, min: 0, max: 0, step: 1, attrs: {} };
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
		// ترک صفحه با تغییری که هنوز فرستاده نشده: آخرین عدد با keepalive
		var selfU = this;
		window.addEventListener( 'pagehide', function () {
			var l = selfU.pending !== null && ! selfU.sending ? selfU.line() : null;
			if ( l ) {
				Cart.beacon( l.key, selfU.pending );
			}
		} );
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

	/** کادر تعداد، تعدادِ همین کالا در سبد را عوض می‌کند؟ (وگرنه تعداد افزودن بعدی است) */
	Widget.prototype.edits = function ( l ) {
		return !! l && ( this.mode() === 'cart' || this.cfg.inCart !== 'add' );
	};

	/** بیشترین تعداد قابل انتخاب برای افزودن (۰ = بی‌سقف، -۱ = سقف پر) */
	Widget.prototype.room = function ( t, l ) {
		var max = ( l && l.max ) || t.max || 0;
		if ( ! max ) {
			return 0;
		}
		var left = max - ( l ? l.qty : 0 );
		return left > 0 ? left : -1;
	};

	/** تعداد انتخابی در محدودهٔ مجاز */
	Widget.prototype.pick = function ( t, l ) {
		var min = t.min || 1;
		var room = this.room( t, l || null );
		var n = Math.max( min, this.chosen || min );
		return room > 0 ? Math.min( n, Math.max( 1, room ) ) : n;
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
		var c = this.cfg;
		var t = this.target();
		var l = this.line( t );
		var inCart = !! l;
		var edit = this.edits( l );
		var room = this.room( t, edit ? null : l );
		var root = this.root;
		var note = '';

		root.classList.toggle( 'is-in-cart', inCart );
		root.classList.toggle( 'is-adding', inCart && ! edit );

		if ( this.add ) {
			var off = ! edit && t.ready && ! t.available;
			var full = ! off && ! edit && inCart && room === -1;
			this.add.disabled = off || full;
			if ( off || full ) {
				this.add.setAttribute( 'aria-disabled', 'true' );
			} else {
				this.add.removeAttribute( 'aria-disabled' );
			}
			root.classList.toggle( 'is-unavailable', off );
			root.classList.toggle( 'is-full', full );
			if ( this.addText && ! this.flashing ) {
				var inText = this.add.getAttribute( 'data-text-in' );
				var text = this.add.getAttribute( 'data-text' ) || this.addText.textContent;
				if ( off && c.offText ) {
					text = c.offText;
				} else if ( full && c.maxText ) {
					text = c.maxText.replace( '{n}', digits( ( l && l.max ) || t.max, c.persian ) );
				} else if ( edit && inText && this.mode() === 'always' ) {
					text = inText;
				}
				this.addText.textContent = text;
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

		if ( ! edit ) {
			// انتخاب تعداد افزودن (منفی در کمترین تعداد غیرفعال، نه حذف)
			var n = this.pick( t, l );
			var min = t.min || 1;
			this.setNum( n );
			var cap = room > 0 && n >= room;
			this.plus.disabled = cap || room === -1 || ( t.ready && ! t.available );
			this.minus.disabled = n <= min;
			this.minus.classList.remove( 'is-trash' );
			this.minus.setAttribute( 'aria-label', this.minus.getAttribute( 'data-label-minus' ) || '' );
			if ( inCart && c.note ) {
				note = esc( c.note ).replace( '{n}', '<b>' + digits( l.qty, c.persian ) + '</b>' ).replace( '{cart}', c.cart ? '<a class="tk-pc__note-link" href="' + esc( c.cart ) + '">' + esc( c.cartText || '' ) + '</a>' : esc( c.cartText || '' ) );
			}
			if ( cap && this.hitMax && c.maxText ) {
				note = esc( c.maxText.replace( '{n}', digits( ( l && l.max ) || t.max, c.persian ) ) );
			}
		} else {
			this.minus.disabled = false;
			var q = this.pending !== null ? this.pending : l.qty;
			var lmin = l.min || t.min || 1;
			var lmax = l.max || t.max || 0;
			var stepN = l.step || 1;
			this.setNum( q );
			this.plus.disabled = !! lmax && q + stepN > lmax;
			var trash = q - stepN < lmin;
			this.minus.classList.toggle( 'is-trash', trash && c.trash !== false );
			this.minus.setAttribute( 'aria-label', this.minus.getAttribute( trash ? 'data-label-trash' : 'data-label-minus' ) || '' );
			if ( this.plus.disabled && this.hitMax && c.maxText ) {
				note = esc( c.maxText.replace( '{n}', digits( lmax, c.persian ) ) );
			}
		}
		if ( this.note ) {
			if ( this.note.innerHTML !== note ) {
				this.note.innerHTML = note;
			}
			this.note.hidden = ! note;
		}
	};

	Widget.prototype.setNum = function ( n ) {
		if ( this.typing ) {
			return; // کاربر در حال تایپ است
		}
		var text = digits( n, this.cfg.persian );
		if ( this.num.value !== text ) {
			this.num.value = text;
			var box = this.num.parentNode;
			box.classList.remove( 'is-bump' );
			void box.offsetWidth; // eslint-disable-line no-void
			box.classList.add( 'is-bump' );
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
			[ [ this.plus, 1 ], [ this.minus, -1 ] ].forEach( function ( pair ) {
				var btn = pair[ 0 ];
				var dir = pair[ 1 ];
				btn.addEventListener( 'click', function () {
					if ( self.repeated ) {
						self.repeated = false;
						return;
					}
					self.step( dir );
				} );
				// نگه داشتن: تکرار با شتاب (بدون رسیدن به حذف)
				btn.addEventListener( 'pointerdown', function ( e ) {
					if ( e.button > 0 ) {
						return;
					}
					self.repeated = false;
					clearTimeout( self.holdT );
					clearInterval( self.holdI );
					self.holdT = setTimeout( function () {
						var every = 140;
						var tick = function () {
							if ( btn.disabled || ! self.step( dir, true ) ) {
								clearInterval( self.holdI );
								return;
							}
							self.repeated = true;
							if ( every > 50 ) {
								every -= 15;
								clearInterval( self.holdI );
								self.holdI = setInterval( tick, every );
							}
						};
						self.holdI = setInterval( tick, every );
					}, 450 );
				} );
				[ 'pointerup', 'pointerleave', 'pointercancel', 'blur' ].forEach( function ( ev ) {
					btn.addEventListener( ev, function () {
						clearTimeout( self.holdT );
						clearInterval( self.holdI );
					} );
				} );
			} );
			this.bindInput();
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

	/** تایپ تعداد: فقط رقم (فارسی/انگلیسی)، ثبت با Enter یا خروج، پیکان‌ها = +/− */
	Widget.prototype.bindInput = function () {
		var self = this;
		var input = this.num;
		if ( ! input || input.readOnly ) {
			return;
		}
		input.addEventListener( 'focus', function () {
			setTimeout( function () {
				if ( document.activeElement === input && input.select ) {
					input.select();
				}
			} );
		} );
		input.addEventListener( 'input', function () {
			self.typing = true;
			var n = toInt( input.value );
			var clean = n === null ? '' : digits( n, self.cfg.persian );
			if ( input.value !== clean ) {
				input.value = clean;
			}
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				self.commit();
				input.blur();
			} else if ( e.key === 'ArrowUp' || e.key === 'ArrowDown' ) {
				e.preventDefault();
				self.commit();
				self.step( e.key === 'ArrowUp' ? 1 : -1 );
			} else if ( e.key === 'Escape' ) {
				self.typing = false;
				self.paint();
				input.blur();
			}
		} );
		input.addEventListener( 'blur', function () {
			self.commit();
		} );
	};

	Widget.prototype.commit = function () {
		if ( ! this.typing ) {
			return;
		}
		this.typing = false;
		var n = toInt( this.num.value );
		var t = this.target();
		var l = this.line( t );
		if ( n === null ) {
			this.paint();
			return;
		}
		if ( this.edits( l ) ) {
			var min = l.min || t.min || 1;
			var max = l.max || t.max || 0;
			if ( n === 0 ) {
				this.removeLine( l );
				return;
			}
			n = Math.max( min, max ? Math.min( n, max ) : n );
			this.hitMax = !! max && n === max;
			if ( this.cfg.editor ) {
				l.qty = n;
				this.paint();
				return;
			}
			this.pending = n;
			this.paint();
			this.flush();
			return;
		}
		var room = this.room( t, l );
		this.hitMax = room > 0 && n >= room;
		this.chosen = Math.max( t.min || 1, room > 0 ? Math.min( n, room ) : n );
		this.paint();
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
		this.root.classList.toggle( 'is-busy', on );
	};

	Widget.prototype.nudge = function () {
		if ( this.add ) {
			this.add.classList.remove( 'is-nudge' );
			void this.add.offsetWidth; // eslint-disable-line no-void
			this.add.classList.add( 'is-nudge' );
		}
	};

	/** دکمه لحظه‌ای «به سبد اضافه شد» با تیک */
	Widget.prototype.flash = function () {
		var self = this;
		if ( ! this.add || ! this.cfg.added || this.mode() !== 'always' ) {
			return;
		}
		this.flashing = true;
		this.add.classList.add( 'is-added' );
		this.addText.textContent = this.cfg.added;
		clearTimeout( this.flashT );
		this.flashT = setTimeout( function () {
			self.flashing = false;
			self.add.classList.remove( 'is-added' );
			self.paint();
		}, 1600 );
	};

	Widget.prototype.onAdd = function () {
		var self = this;
		var c = this.cfg;
		if ( this.busy || this.flashing ) {
			return;
		}
		this.commit();
		var t = this.target();
		var l = this.line( t );

		// در سبد و کادر = تعداد سبد: دکمه یعنی «مشاهده سبد خرید»
		if ( l && this.edits( l ) ) {
			if ( ! c.editor && c.cart ) {
				window.location.href = c.cart;
			}
			return;
		}
		var qty = this.pick( t, l );
		if ( c.editor ) {
			if ( l ) {
				l.qty += qty;
			} else {
				this.local = { key: 'editor', id: c.product, qty: qty, min: 0, max: 0, step: 1, attrs: {} };
			}
			if ( c.reset !== false || this.mode() === 'cart' ) {
				this.chosen = 0;
			}
			this.paint();
			this.flash();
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
		if ( ! t.ready || ! t.available || this.room( t, l ) === -1 ) {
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
		var before = l ? l.qty : 0;
		var done = function () {
			self.loading( false );
			if ( c.reset !== false || self.mode() === 'cart' ) {
				self.chosen = 0;
			}
			self.hitMax = false;
			if ( c.after === 'cart' && c.cart ) {
				window.location.href = c.cart;
				return;
			}
			if ( c.after === 'checkout' && c.checkout ) {
				window.location.href = c.checkout;
				return;
			}
			self.paint();
			self.flash();
			self.toast( null );
			if ( self.mode() === 'cart' && self.plus && document.activeElement === self.add ) {
				self.plus.focus();
			}
		};
		Cart.add( t.id, qty, variation ).then( done, function ( err ) {
			// پاسخ گم شد ولی سبد واقعی نشان می‌دهد اضافه شده: موفق
			var now = self.line( t );
			if ( err && err.reconciled && now && now.qty >= before + qty ) {
				done();
				return;
			}
			self.loading( false );
			self.paint();
			self.toast( ( err && err.message ) || c.error, true );
		} );
	};

	/**
	 * + / − ؛ $hold: از نگه داشتن دکمه (در کمترین تعداد حذف نمی‌کند).
	 * برمی‌گرداند آیا تغییری انجام شد.
	 */
	Widget.prototype.step = function ( dir, hold ) {
		var self = this;
		var t = this.target();
		var l = this.line( t );
		if ( this.busy ) {
			return false;
		}
		if ( ! this.edits( l ) ) {
			var room = this.room( t, l );
			var n = this.pick( t, l ) + dir;
			if ( dir > 0 && room > 0 && n > room ) {
				this.hitMax = true;
				this.paint();
				return false;
			}
			if ( n < ( t.min || 1 ) || room === -1 ) {
				return false;
			}
			this.hitMax = dir > 0 && room > 0 && n >= room;
			this.chosen = n;
			this.paint();
			return true;
		}
		var stepN = l.step || 1;
		var cur = this.pending !== null ? this.pending : l.qty;
		var min = l.min || t.min || 1;
		var max = l.max || t.max || 0;
		var next = cur + dir * stepN;

		if ( dir < 0 && next < min ) {
			if ( ! hold ) {
				this.removeLine( l );
			}
			return false;
		}
		if ( max && next > max ) {
			this.hitMax = true;
			this.paint();
			return false;
		}
		this.hitMax = dir > 0 && !! max && next >= max;
		if ( this.cfg.editor ) {
			l.qty = next;
			this.paint();
			return true;
		}
		// کلیک‌های پشت‌سرهم: یک درخواست با آخرین عدد، ۴۰۰ms پس از آخرین کلیک؛
		// ولی در کلیک‌های طولانی هر ۱.۲ ثانیه یک بار (تا سبد عقب نماند)
		if ( this.pending === null ) {
			this.pendSince = Date.now();
		}
		this.pending = next;
		this.paint();
		clearTimeout( this.debounce );
		this.debounce = setTimeout( function () {
			self.flush();
		}, Date.now() - this.pendSince > 1200 ? 0 : 400 );
		return true;
	};

	/** تغییرهای پشت‌سرهم یک درخواست؛ آخرین مقدار برنده است */
	Widget.prototype.flush = function () {
		var self = this;
		var l = this.line();
		clearTimeout( this.debounce );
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
		this.hitMax = false;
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

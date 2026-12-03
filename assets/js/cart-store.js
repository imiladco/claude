/**
 * مدل مشترک سبد خرید (window.tektoCart) — همهٔ ویجت‌های سبد (افزودن به سبد،
 * صفحهٔ سبد…) فقط از این‌جا سبد را می‌خوانند و تغییر می‌دهند؛ یک صف، یک
 * nonce، یک منبع حقیقت.
 *
 *   tektoCart.add( id, qty, variation ) / update( key, qty ) / remove( key ) → Promise( cart )
 *   tektoCart.on( fn )   tektoCart.items (سطرهای ساده)   tektoCart.raw (پاسخ Store API)
 */
( function () {
	'use strict';

	if ( window.tektoCart ) {
		return;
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
			this.raw = cart; // پاسخ کامل Store API (صفحهٔ سبد: قیمت‌ها، جمع‌ها، خطاها)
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

	window.tektoCart = Cart;
}() );

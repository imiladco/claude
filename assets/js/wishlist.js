/**
 * فروشگاه مشترک علاقه‌مندی‌ها — window.tektoWishlist
 *
 *   has(id) · list() (تازه‌ترین اول) · count() · set(id, on) · toggle(id) · on(fn)
 *
 * مهمان: کوکی را مستقیم می‌نویسد (بی‌درخواست؛ سرور همان کوکی را می‌خواند).
 * واردشده: خوش‌بینانه نمایش می‌دهد و با REST در دیتابیس ذخیره می‌کند؛
 * کلیک‌های پیاپی ۲۵۰ میلی‌ثانیه جمع می‌شوند، درخواست‌ها پشت سر هم (نه
 * هم‌زمان) و فقط آخرین خواستهٔ هر محصول فرستاده می‌شود (رفت‌وبرگشت = هیچ)؛
 * بستن صفحه خواستهٔ مانده را فوری با keepalive می‌فرستد و خطا وضعیت را به
 * آخرین حالت تأییدشده برمی‌گرداند. تب‌های دیگر با BroadcastChannel و
 * بازگشت به صفحه (bfcache) هم‌گام می‌شوند.
 *
 * رویداد: document → 'tekto:wishlist' { ids, id, saved, error }
 */
( function () {
	'use strict';

	if ( window.tektoWishlist ) {
		return;
	}

	var cfg = window.tektoWishlistConfig || {};
	var cookie = cfg.cookie || { name: 'tekto_wishlist', path: '/' };
	var max = cfg.max || 200;
	var confirmed = []; // قدیمی‌ترین اول: آنچه ذخیره شده
	var pending = {}; // id → خواستهٔ فرستاده‌نشده
	var waiters = {}; // id → [{ ok, fail }]
	var busy = false;
	var timer = 0;
	var DELAY = 250;
	var listeners = [];
	var channel = null;

	function editor() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	function clean( list ) {
		var out = [];
		( list || [] ).forEach( function ( v ) {
			var id = parseInt( v, 10 );
			if ( id > 0 && out.indexOf( id ) < 0 ) {
				out.push( id );
			}
		} );
		return out.slice( -max );
	}

	function readCookie() {
		var parts = document.cookie ? document.cookie.split( /;\s*/ ) : [];
		for ( var i = 0; i < parts.length; i++ ) {
			var eq = parts[ i ].indexOf( '=' );
			if ( parts[ i ].slice( 0, eq ) === cookie.name ) {
				var v = decodeURIComponent( parts[ i ].slice( eq + 1 ) );
				return /^[0-9.]*$/.test( v ) ? clean( v.split( '.' ) ) : [];
			}
		}
		return [];
	}

	function writeCookie( list ) {
		var v = list.join( '.' );
		document.cookie = cookie.name + '=' + v
			+ '; path=' + ( cookie.path || '/' )
			+ ( cookie.domain ? '; domain=' + cookie.domain : '' )
			+ '; max-age=' + ( v ? 31536000 : 0 )
			+ '; SameSite=Lax'
			+ ( location.protocol === 'https:' ? '; Secure' : '' );
	}

	/** لیست نمایشی: تأییدشده + خواسته‌های در راه */
	function view() {
		var ids = confirmed.slice();
		Object.keys( pending ).forEach( function ( k ) {
			var id = Number( k );
			var at = ids.indexOf( id );
			if ( pending[ k ] && at < 0 ) {
				ids.push( id );
			} else if ( ! pending[ k ] && at > -1 ) {
				ids.splice( at, 1 );
			}
		} );
		return ids.slice( -max );
	}

	function emit( detail ) {
		detail = detail || {};
		detail.ids = api.list();
		listeners.slice().forEach( function ( fn ) {
			try {
				fn( detail );
			} catch ( e ) {}
		} );
		document.dispatchEvent( new CustomEvent( 'tekto:wishlist', { detail: detail } ) );
	}

	function same( a, b ) {
		return a.length === b.length && a.every( function ( v, i ) {
			return v === b[ i ];
		} );
	}

	function settle( id, err, saved ) {
		var list = waiters[ id ] || [];
		delete waiters[ id ];
		list.forEach( function ( w ) {
			if ( err ) {
				w.fail( err );
			} else {
				w.ok( saved );
			}
		} );
	}

	function broadcast() {
		if ( channel ) {
			try {
				channel.postMessage( { ids: confirmed } );
			} catch ( e ) {}
		}
	}

	/* ---------- درخواست (واردشده) ---------- */

	function post( body, retried ) {
		var ctrl = window.AbortController ? new AbortController() : null;
		var timer = ctrl ? setTimeout( function () {
			ctrl.abort();
		}, 15000 ) : 0;
		return window.fetch( cfg.rest, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
			body: JSON.stringify( body ),
			signal: ctrl ? ctrl.signal : undefined,
			keepalive: true, // بستن یا ترک صفحه درخواست را نیمه‌کاره نکند
		} ).then( function ( res ) {
			clearTimeout( timer );
			return res.json().catch( function () {
				return {};
			} ).then( function ( data ) {
				// nonce کهنه (تب مدت‌ها باز مانده): یک بار nonce تازه و تکرار
				if ( res.status === 403 && data.code === 'rest_cookie_invalid_nonce' && ! retried && cfg.ajax ) {
					return window.fetch( cfg.ajax + '?action=rest-nonce', { credentials: 'same-origin' } ).then( function ( r ) {
						return r.ok ? r.text() : '';
					} ).then( function ( nonce ) {
						if ( ! nonce || nonce === '0' ) {
							throw new Error( data.message || '' );
						}
						cfg.nonce = nonce.trim();
						return post( body, true );
					} );
				}
				if ( ! res.ok ) {
					var err = new Error( data.message || '' );
					err.status = res.status;
					throw err;
				}
				return data;
			} );
		}, function ( err ) {
			clearTimeout( timer );
			throw err;
		} );
	}

	function schedule() {
		clearTimeout( timer );
		timer = setTimeout( flush, DELAY );
	}

	function flush() {
		clearTimeout( timer );
		if ( busy ) {
			return;
		}
		var id = 0;
		Object.keys( pending ).some( function ( k ) {
			if ( pending[ k ] === ( confirmed.indexOf( Number( k ) ) > -1 ) ) {
				// خواسته همان وضعیت ذخیره‌شده است (مثلاً دو کلیک پیاپی)
				delete pending[ k ];
				settle( Number( k ), null, confirmed.indexOf( Number( k ) ) > -1 );
				return false;
			}
			id = Number( k );
			return true;
		} );
		if ( ! id ) {
			return;
		}
		var want = pending[ id ];
		busy = true;
		post( { id: id, op: want ? 'add' : 'remove' } ).then( function ( data ) {
			busy = false;
			var before = view();
			confirmed = clean( data.ids );
			if ( pending[ id ] === want ) {
				delete pending[ id ];
				settle( id, null, want );
			}
			broadcast();
			if ( ! same( before, view() ) ) {
				emit( { sync: true } );
			}
			flush();
		}, function ( err ) {
			busy = false;
			var saved = confirmed.indexOf( id ) > -1;
			delete pending[ id ];
			emit( { id: id, saved: saved, error: err } );
			settle( id, err );
			flush();
		} );
	}

	/* ---------- API ---------- */

	var api = {
		user: !! cfg.user,

		has: function ( id ) {
			return view().indexOf( Number( id ) ) > -1;
		},

		/** تازه‌ترین افزوده اول */
		list: function () {
			return view().reverse();
		},

		count: function () {
			return view().length;
		},

		/** @return Promise<boolean> وضعیت نهایی */
		set: function ( id, on ) {
			id = parseInt( id, 10 );
			on = !! on;
			if ( ! ( id > 0 ) ) {
				return Promise.reject( new Error( 'id' ) );
			}
			if ( api.has( id ) === on && ! ( id in pending ) ) {
				return Promise.resolve( on );
			}

			if ( ! cfg.user || editor() ) {
				var ids = confirmed.filter( function ( v ) {
					return v !== id;
				} );
				if ( on ) {
					ids.push( id );
				}
				confirmed = clean( ids );
				if ( ! editor() ) {
					writeCookie( confirmed );
					broadcast();
				}
				emit( { id: id, saved: on } );
				return Promise.resolve( on );
			}

			pending[ id ] = on;
			emit( { id: id, saved: on } );
			var promise = new Promise( function ( ok, fail ) {
				( waiters[ id ] = waiters[ id ] || [] ).push( { ok: ok, fail: fail } );
			} );
			schedule();
			return promise;
		},

		toggle: function ( id ) {
			return api.set( id, ! api.has( id ) );
		},

		/** @return function لغو */
		on: function ( fn ) {
			listeners.push( fn );
			return function () {
				listeners = listeners.filter( function ( f ) {
					return f !== fn;
				} );
			};
		},

		/** دوباره خواندن وضعیت (تب دیگر، بازگشت به صفحه) */
		refresh: function () {
			var before = view();
			if ( ! cfg.user ) {
				confirmed = readCookie();
				if ( ! same( before, view() ) ) {
					emit( { sync: true } );
				}
				return Promise.resolve( api.list() );
			}
			return window.fetch( cfg.rest, {
				credentials: 'same-origin',
				headers: { Accept: 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
			} ).then( function ( res ) {
				return res.ok ? res.json() : null;
			} ).then( function ( data ) {
				if ( data && data.user ) {
					confirmed = clean( data.ids );
					if ( ! same( before, view() ) ) {
						emit( { sync: true } );
					}
				}
				return api.list();
			}, function () {
				return api.list();
			} );
		},
	};

	confirmed = cfg.user ? clean( cfg.ids ) : readCookie();

	if ( window.BroadcastChannel ) {
		try {
			channel = new BroadcastChannel( 'tekto-wishlist' );
			channel.onmessage = function ( e ) {
				var before = view();
				confirmed = cfg.user ? clean( e.data && e.data.ids ) : readCookie();
				if ( ! same( before, view() ) ) {
					emit( { sync: true } );
				}
			};
		} catch ( e ) {
			channel = null;
		}
	}

	// ترک صفحه: خواستهٔ مانده همین حالا (keepalive)
	window.addEventListener( 'pagehide', flush );

	window.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted ) {
			api.refresh();
		}
	} );

	// مرورگر بدون BroadcastChannel: مهمان با برگشتن به تب کوکی را دوباره بخواند
	document.addEventListener( 'visibilitychange', function () {
		if ( document.visibilityState === 'visible' && ! cfg.user && ! channel ) {
			api.refresh();
		}
	} );

	window.tektoWishlist = api;
}() );

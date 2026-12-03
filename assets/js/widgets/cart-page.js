/**
 * «صفحهٔ سبد خرید» (.tk-cart) — روی مدل مشترک سبد (assets/js/cart-store.js):
 * صف درخواست‌ها، nonce، هماهنگی با تب‌های دیگر و سبد کوچک قالب همان‌جاست.
 *
 * - تعداد: عدد، قیمت سطر و جمع‌ها همان لحظه (خوش‌بینانه)؛ یک درخواست با آخرین
 *   عدد پس از مکث؛ پاسخ سرور حرف آخر را می‌زند.
 * - حذف: سطر به «… حذف شد — بازگردانی» تبدیل می‌شود؛ بازگردانی همان کالا/گونه
 *   را با همان تعداد برمی‌گرداند.
 * - سبد خالی، خطاهای موجودی (ثبت سفارش غیرفعال)، کشوی «جزییات پرداخت» موبایل.
 */
( function () {
	'use strict';

	var FA = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];

	function json( s, d ) {
		try {
			return JSON.parse( s ) || d;
		} catch ( e ) {
			return d;
		}
	}

	function digits( s, persian ) {
		return persian ? String( s ).replace( /[0-9]/g, function ( d ) {
			return FA[ d ];
		} ) : String( s );
	}

	function toInt( s ) {
		var n = parseInt( String( s || '' ).replace( /[۰-۹]/g, function ( d ) {
			return FA.indexOf( d );
		} ).replace( /[٠-٩]/g, function ( d ) {
			return '٠١٢٣٤٥٦٧٨٩'.indexOf( d );
		} ).replace( /[^0-9]/g, '' ), 10 );
		return isNaN( n ) ? null : n;
	}

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function Page( root ) {
		var self = this;
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-cart' ), {} );
		this.store = window.tektoCart;
		this.list = root.querySelector( '.tk-cart__list' );
		this.alert = root.querySelector( '.tk-cart__alert' );
		this.alertText = this.alert ? this.alert.textContent : '';
		this.empty = root.querySelector( '.tk-cart__empty' );
		this.summary = root.querySelector( '.tk-cart__summary' );
		this.bar = root.querySelector( '.tk-cart__bar' );
		this.backdrop = root.querySelector( '.tk-cart__backdrop' );
		this.toggle = root.querySelector( '.tk-cart__bar-toggle' );
		this.rows = {};
		this.undos = 0;
		// اختلاف «جمع نهایی − جمع کالاها» (ارسال، کوپن…) برای جمع خوش‌بینانه
		this.extra = null;

		Array.prototype.forEach.call( root.querySelectorAll( '.tk-cart__item[data-key]' ), function ( li ) {
			self.adopt( li );
		} );
		this.extra = this.serverExtra();

		if ( ! this.cfg.editor && this.store ) {
			this.store.setup( this.cfg );
			this.store.seed( Object.keys( this.rows ).map( function ( k ) {
				var r = self.rows[ k ];
				return { key: k, id: r.data.id, qty: r.qty, attrs: {} };
			} ) );
			this.store.on( function () {
				if ( self.store.raw ) {
					self.sync( self.store.raw );
				}
			} );
		}
		this.bind();
		this.barPad();
		this.sticky();
		this.wish = root.querySelector( '.tk-cart__wish' );
		if ( this.wish ) {
			this.bindWish();
		}
	}

	/* ---------- چسبیدن جزییات پرداخت ---------- */

	/**
	 * کارت جزییات کنار کالاها می‌چسبد:
	 * - زیر هدر چسبان و منوی بخش‌ها (تشخیص خودکار) + فاصلهٔ اضافه
	 * - کارت بلندتر از صفحه: از پایین بچسبد تا دکمهٔ ثبت سفارش دیده شود
	 * - قالبی که با overflow جلوی position: sticky را می‌گیرد: همان رفتار با
	 *   جابه‌جایی (transform) در محدودهٔ ستون
	 * - زیر هم (ستون باریک) یا حالت نوار: کاری نمی‌کند
	 */
	Page.prototype.sticky = function () {
		var self = this;
		var cfg = this.cfg.sticky;
		var sum = this.summary;
		if ( ! cfg || ! sum || this.cfg.editor ) {
			return;
		}
		var broken = false;
		for ( var n = sum.parentElement; n && n !== document.body; n = n.parentElement ) {
			var cs = window.getComputedStyle( n );
			if ( /(auto|scroll|hidden|clip)/.test( cs.overflow + cs.overflowY ) ) {
				broken = true;
				break;
			}
		}
		var ticking = false;
		var run = function () {
			ticking = false;
			var col = self.root.querySelector( '.tk-cart__col' );
			// کنار هم = افقی روی هم نیفتاده‌اند (offsetTop عنصر چسبان با اسکرول عوض می‌شود)
			var sr = sum.getBoundingClientRect();
			var cr = col ? col.getBoundingClientRect() : null;
			var beside = cr && ! sum.hidden && self.mode() !== 'bar' && ( sr.right <= cr.left + 1 || sr.left >= cr.right - 1 );
			var css = window.getComputedStyle( sum ).position;
			if ( ! beside || ( css !== 'sticky' && ! broken ) ) {
				sum.style.top = '';
				sum.style.transform = '';
				return;
			}
			var top = ( cfg.header && window.tektoJump ? window.tektoJump.topSpace() : 0 ) + cfg.top;
			var h = sum.offsetHeight;
			if ( top + h + cfg.bottom > window.innerHeight ) {
				top = window.innerHeight - h - cfg.bottom; // بلند: از پایین
			}
			if ( ! broken ) {
				sum.style.top = Math.round( top ) + 'px';
				return;
			}
			// جایگزین: جابه‌جایی در محدودهٔ ستون
			var prev = sum.style.transform;
			sum.style.transform = '';
			var natural = sum.getBoundingClientRect().top;
			var box = self.root.getBoundingClientRect();
			var shift = Math.max( 0, Math.min( top - natural, box.bottom - natural - h ) );
			sum.style.transform = shift ? 'translateY(' + Math.round( shift ) + 'px)' : '';
			if ( prev === sum.style.transform ) {
				return;
			}
		};
		var on = function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( run );
			}
		};
		if ( broken ) {
			sum.style.position = 'relative';
			sum.style.willChange = 'transform';
		}
		window.addEventListener( 'scroll', on, { passive: true } );
		window.addEventListener( 'resize', on );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( on ).observe( sum );
		}
		on();
	};

	/* ---------- علاقه‌مندی‌ها (window.tektoWishlist) ---------- */

	Page.prototype.bindWish = function () {
		var self = this;
		var wish = this.wish;
		var sheet = wish.querySelector( '.tk-cart__sort-sheet' );
		this.wishCfg = json( wish.getAttribute( 'data-wish' ), {} );

		// برداشته‌شده از جای دیگر (دکمهٔ ذخیره، تب دیگر): کارتش هم برود
		if ( window.tektoWishlist && ! this.cfg.editor ) {
			window.tektoWishlist.on( function () {
				Array.prototype.forEach.call( wish.querySelectorAll( '.tk-cart__card:not(.is-leaving)' ), function ( card ) {
					var id = Number( card.getAttribute( 'data-id' ) );
					if ( id && ! window.tektoWishlist.has( id ) ) {
						self.dropCard( card );
					}
				} );
			} );
		}

		wish.addEventListener( 'click', function ( e ) {
			var t = e.target;
			var tab = t.closest( '.tk-cart__sort, .tk-cart__sort-opt' );
			if ( tab ) {
				self.sortWish( tab.getAttribute( 'data-sort' ) );
				if ( sheet && ! sheet.hidden ) {
					self.sortSheet( false );
				}
				return;
			}
			if ( t.closest( '.tk-cart__sort-btn' ) ) {
				self.sortSheet( true );
				return;
			}
			if ( sheet && ( t === sheet || t.closest( '.tk-cart__sort-close' ) ) ) {
				self.sortSheet( false );
				return;
			}
			var rm = t.closest( '.tk-cart__card-remove' );
			if ( rm ) {
				self.removeWish( rm.closest( '.tk-cart__card' ) );
			}
		} );
		wish.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && sheet && ! sheet.hidden ) {
				self.sortSheet( false );
			}
			// تب‌ها: پیکان‌ها
			var tab = e.target.closest && e.target.closest( '.tk-cart__sort' );
			if ( tab && ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) ) {
				var tabs = Array.prototype.slice.call( wish.querySelectorAll( '.tk-cart__sort' ) );
				var rtl = !! wish.closest( '[dir="rtl"]' ) || window.getComputedStyle( wish ).direction === 'rtl';
				var i = tabs.indexOf( tab ) + ( ( e.key === 'ArrowLeft' ) === rtl ? 1 : -1 );
				var next = tabs[ ( i + tabs.length ) % tabs.length ];
				next.focus();
				self.sortWish( next.getAttribute( 'data-sort' ) );
				e.preventDefault();
			}
		} );
	};

	Page.prototype.sortSheet = function ( open ) {
		var sheet = this.wish.querySelector( '.tk-cart__sort-sheet' );
		if ( ! sheet ) {
			return;
		}
		sheet.hidden = ! open;
		document.documentElement.style.overflow = open ? 'hidden' : '';
		var btn = this.wish.querySelector( '.tk-cart__sort-btn' );
		if ( open ) {
			// تمرکز روی خود کشو (نه گزینه) تا قاب تمرکز روی گزینهٔ فعال نیفتد
			var panel = sheet.querySelector( '.tk-cart__sort-panel' );
			if ( panel ) {
				panel.focus( { preventScroll: true } );
			}
		} else if ( btn ) {
			btn.focus();
		}
	};

	/** مرتب‌سازی کارت‌ها (همان قاعدهٔ Cart_Page::sort_cards) */
	Page.prototype.sortWish = function ( key ) {
		var track = this.wish.querySelector( '.tk-cart__wish-track' );
		if ( ! track || ! key ) {
			return;
		}
		var num = function ( el, a ) {
			return Number( el.getAttribute( 'data-' + a ) ) || 0;
		};
		var cards = Array.prototype.slice.call( track.querySelectorAll( '.tk-cart__card' ) );
		cards.sort( function ( a, b ) {
			var by = function ( x, y ) {
				return x === y ? num( a, 'order' ) - num( b, 'order' ) : x - y;
			};
			switch ( key ) {
				case 'sale':
					return by( num( b, 'sale' ), num( a, 'sale' ) );
				case 'newest':
					return by( num( b, 'date' ), num( a, 'date' ) );
				case 'cheap':
					return by( num( a, 'price' ), num( b, 'price' ) );
				case 'expensive':
					return by( num( b, 'price' ), num( a, 'price' ) );
				default:
					return num( a, 'order' ) - num( b, 'order' );
			}
		} );
		cards.forEach( function ( c ) {
			track.appendChild( c );
		} );
		track.scrollLeft = 0;
		this.wishCfg.sort = key;
		Array.prototype.forEach.call( this.wish.querySelectorAll( '[data-sort]' ), function ( b ) {
			var on = b.getAttribute( 'data-sort' ) === key;
			b.classList.toggle( 'is-active', on );
			b.setAttribute( b.getAttribute( 'role' ) === 'tab' ? 'aria-selected' : 'aria-checked', on ? 'true' : 'false' );
		} );
	};

	Page.prototype.paintWishCount = function () {
		var wish = this.wish;
		var n = wish.querySelectorAll( '.tk-cart__card:not(.is-leaving)' ).length;
		var count = wish.querySelector( '.tk-cart__wish-count' );
		if ( count ) {
			count.textContent = String( count.getAttribute( 'data-format' ) || '' ).replace( '{n}', this.n( n ) );
		}
		var badge = this.root.querySelector( '.tk-cart__corner-badge[data-auto]' );
		if ( badge ) {
			badge.textContent = this.n( n );
		}
		var empty = ! n;
		wish.classList.toggle( 'is-empty', empty );
		[ '.tk-cart__wish-track', '.tk-cart__sorts', '.tk-cart__sort-btn' ].forEach( function ( sel ) {
			var el = wish.querySelector( sel );
			if ( el ) {
				el.hidden = empty;
			}
		} );
		var msg = wish.querySelector( '.tk-cart__wish-empty' );
		if ( msg ) {
			msg.hidden = ! empty;
		}
	};

	Page.prototype.dropCard = function ( card ) {
		if ( ! card || card.classList.contains( 'is-leaving' ) ) {
			return;
		}
		card.classList.add( 'is-leaving' );
		this.paintWishCount();
		card.tektoLeave = setTimeout( function () {
			if ( card.parentNode && card.classList.contains( 'is-leaving' ) ) {
				card.parentNode.removeChild( card );
			}
		}, 300 );
	};

	Page.prototype.removeWish = function ( card ) {
		var self = this;
		var store = window.tektoWishlist;
		if ( ! card || card.classList.contains( 'is-leaving' ) ) {
			return;
		}
		var id = Number( card.getAttribute( 'data-id' ) );
		if ( this.cfg.editor || ! store || ! id ) {
			this.dropCard( card );
			return;
		}
		// خوش‌بینانه: کارت همین حالا می‌رود؛ اگر ذخیره نشد برمی‌گردد
		var next = card.nextSibling;
		var parent = card.parentNode;
		this.dropCard( card );
		store.set( id, false ).catch( function ( err ) {
			clearTimeout( card.tektoLeave );
			card.classList.remove( 'is-leaving' );
			if ( ! card.parentNode && parent ) {
				parent.insertBefore( card, next && next.parentNode === parent ? next : null );
			}
			self.paintWishCount();
			self.flashError( ( err && err.status && err.message ) || self.cfg.wishError );
		} );
	};

	/* ---------- سطرها ---------- */

	Page.prototype.adopt = function ( li ) {
		var data = json( li.getAttribute( 'data-line' ), {} );
		var input = li.querySelector( '.tk-cart__num-input' );
		this.rows[ data.key ] = {
			el: li,
			data: data,
			qty: toInt( input && input.value ) || 1,
			pending: null,
			sending: false,
			input: input,
			plus: li.querySelector( '.tk-cart__step--plus' ),
			minus: li.querySelector( '.tk-cart__step--minus' ),
		};
	};

	Page.prototype.rowOf = function ( el ) {
		var li = el.closest( '.tk-cart__item' );
		return li ? this.rows[ li.getAttribute( 'data-key' ) ] || null : null;
	};

	/* ---------- قالب‌بندی ---------- */

	Page.prototype.fmt = function ( v ) {
		var f = this.cfg.format || {};
		var num = Number( v ) || 0;
		var parts = Math.abs( num ).toFixed( f.decimals || 0 ).split( '.' );
		var whole = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, f.thousandSep === undefined ? ',' : f.thousandSep );
		return digits( ( num < 0 ? '-' : '' ) + whole + ( parts[ 1 ] ? ( f.decimalSep || '.' ) + parts[ 1 ] : '' ), f.persian );
	};

	Page.prototype.n = function ( v ) {
		return digits( v, ( this.cfg.format || {} ).persian );
	};

	function setText( el, text ) {
		if ( el && el.textContent !== text ) {
			el.textContent = text;
			el.classList.remove( 'is-bump' );
			void el.offsetWidth; // eslint-disable-line no-void
			el.classList.add( 'is-bump' );
		}
	}

	/** یک سطر: عدد، قیمت، دکمه‌ها */
	Page.prototype.paintRow = function ( r ) {
		var q = r.pending !== null ? r.pending : r.qty;
		var d = r.data;
		var mul = this.cfg.mode === 'unit' ? 1 : q;
		var sale = d.regular > d.price;
		if ( r.input && document.activeElement !== r.input ) {
			r.input.value = this.n( q );
		}
		var now = r.el.querySelector( '.tk-cart__now .tk-cart__amount' );
		setText( now, this.fmt( d.price * mul ) );
		var oldGroup = r.el.querySelector( '.tk-cart__old-group' );
		if ( oldGroup ) {
			oldGroup.hidden = ! sale;
			setText( oldGroup.querySelector( '.tk-cart__old .tk-cart__amount' ), this.fmt( d.regular * mul ) );
			var pct = sale && d.regular > 0 ? Math.round( ( d.regular - d.price ) / d.regular * 100 ) : 0;
			oldGroup.querySelector( '.tk-cart__badge' ).textContent = String( this.cfg.badge || '%{percent}' ).replace( '{percent}', this.n( pct ) );
		}
		var atMin = q - ( d.step || 1 ) < ( d.min || 1 );
		r.minus.classList.toggle( 'is-trash', atMin && this.cfg.trash !== false );
		r.minus.setAttribute( 'aria-label', r.minus.getAttribute( atMin ? 'data-label-trash' : 'data-label-minus' ) || '' );
		r.plus.disabled = !! d.max && q + ( d.step || 1 ) > d.max;
	};

	/** جمع‌ها از سطرهای نمایش (خوش‌بینانه)؛ سرور با sync جایگزین می‌کند */
	Page.prototype.localTotals = function () {
		var self = this;
		var t = { count: 0, regular: 0, items: 0 };
		Object.keys( this.rows ).forEach( function ( k ) {
			var r = self.rows[ k ];
			var q = r.pending !== null ? r.pending : r.qty;
			t.count += q;
			t.regular += r.data.regular * q;
			t.items += r.data.price * q;
		} );
		var extra = this.extra || { coupon: 0, shipping: null, fees: 0, offset: 0 };
		t.coupon = extra.coupon;
		t.shipping = extra.shipping;
		t.fees = extra.fees;
		t.total = Math.max( 0, t.items + extra.offset );
		t.savings = Math.max( 0, t.regular - t.items ) + t.coupon;
		return t;
	};

	/** «ارسال/کوپن/کارمزد» فعلی از مارکاپ سرور (برای جمع خوش‌بینانه) */
	Page.prototype.serverExtra = function () {
		var self = this;
		var read = function ( key ) {
			var el = self.root.querySelector( '.tk-cart__row-value[data-row="' + key + '"] .tk-cart__amount' );
			var row = el && el.closest( '.tk-cart__row' );
			return el && row && ! row.hidden ? toInt( el.textContent ) || 0 : 0;
		};
		var items = 0;
		Object.keys( this.rows ).forEach( function ( k ) {
			items += self.rows[ k ].data.price * self.rows[ k ].qty;
		} );
		var total = read( 'total' );
		return { coupon: read( 'coupon' ), shipping: null, fees: read( 'fees' ), offset: total ? total - items : 0 };
	};

	Page.prototype.paintTotals = function ( t ) {
		var self = this;
		var set = function ( key, value, hide, text ) {
			var dd = self.root.querySelector( '.tk-cart__row-value[data-row="' + key + '"]' );
			if ( ! dd ) {
				return;
			}
			dd.closest( '.tk-cart__row' ).hidden = !! hide;
			var amount = dd.querySelector( '.tk-cart__amount' );
			var cur = dd.querySelector( '.tk-cart__currency' );
			if ( text ) {
				setText( amount, text );
				if ( cur ) {
					cur.hidden = true;
				}
			} else {
				setText( amount, self.fmt( value ) );
				if ( cur ) {
					cur.hidden = false;
				}
			}
		};
		set( 'regular', t.regular );
		var label = this.root.querySelector( '.tk-cart__row--regular .tk-cart__row-text' );
		if ( label ) {
			label.textContent = String( this.cfg.rowItems || '' ).replace( '{n}', this.n( t.count ) );
		}
		set( 'coupon', t.coupon, ! this.cfg.extra || t.coupon <= 0 );
		set( 'shipping', t.shipping || 0, ! this.cfg.extra || t.shipping === null, t.shipping === 0 ? this.cfg.free : '' );
		set( 'fees', t.fees, ! this.cfg.extra || t.fees <= 0 );
		set( 'savings', t.savings, ! this.cfg.savings || t.savings <= 0 );
		set( 'total', t.total );
		var pct = this.root.querySelector( '.tk-cart__save-pct' );
		if ( pct ) {
			pct.textContent = this.n( t.regular > 0 ? Math.round( t.savings / t.regular * 100 ) : 0 ) + '٪';
		}
		var tc = this.root.querySelector( '.tk-cart__title-count' );
		if ( tc ) {
			tc.textContent = this.n( t.count );
			tc.hidden = ! t.count;
		}
		var barTotal = this.root.querySelector( '.tk-cart__bar-total .tk-cart__amount' );
		setText( barTotal, this.fmt( t.total ) );
		var barCount = this.root.querySelector( '.tk-cart__bar-count-text' );
		if ( barCount ) {
			barCount.textContent = String( this.cfg.barCount || '' ).replace( '{n}', this.n( t.count ) );
		}
	};

	Page.prototype.paintEmpty = function () {
		var has = Object.keys( this.rows ).length > 0;
		var empty = ! has && ! this.undos;
		this.root.classList.toggle( 'is-empty', empty );
		if ( this.empty ) {
			this.empty.hidden = ! empty;
		}
		if ( this.summary ) {
			this.summary.hidden = ! has;
		}
		if ( this.bar ) {
			this.bar.hidden = ! has;
		}
		if ( ! has ) {
			this.sheet( false );
		}
		this.barPad();
	};

	Page.prototype.paintErrors = function ( count, message ) {
		var errors = count > 0;
		this.root.classList.toggle( 'has-errors', errors );
		if ( this.alert ) {
			this.alert.hidden = ! errors && ! message;
			this.alert.textContent = message || this.alertText;
		}
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-cart__checkout' ), function ( a ) {
			a.classList.toggle( 'is-disabled', errors );
			if ( errors ) {
				a.setAttribute( 'aria-disabled', 'true' );
			} else {
				a.removeAttribute( 'aria-disabled' );
			}
		} );
	};

	Page.prototype.flashError = function ( msg ) {
		var self = this;
		if ( ! this.alert || ! msg ) {
			return;
		}
		this.alert.textContent = msg;
		this.alert.hidden = false;
		clearTimeout( this.alertT );
		this.alertT = setTimeout( function () {
			self.paintErrors( self.root.classList.contains( 'has-errors' ) ? 1 : 0 );
		}, 6000 );
	};

	Page.prototype.repaint = function () {
		var self = this;
		Object.keys( this.rows ).forEach( function ( k ) {
			self.paintRow( self.rows[ k ] );
		} );
		this.paintTotals( this.localTotals() );
		this.paintEmpty();
	};

	/* ---------- پاسخ سرور (Store API) ---------- */

	Page.prototype.sync = function ( cart ) {
		var self = this;
		var minor = function ( v, m ) {
			return ( Number( v ) || 0 ) / Math.pow( 10, m || 0 );
		};
		var byKey = {};
		( cart.items || [] ).forEach( function ( it ) {
			byKey[ it.key ] = it;
		} );
		var unknown = ( cart.items || [] ).some( function ( it ) {
			return ! self.rows[ it.key ] && ! self.restoring;
		} );
		if ( unknown && ! this.cfg.editor ) {
			// کالایی از جای دیگر (تب دیگر) آمد که سطرش را نداریم: صفحه را تازه کن
			window.location.reload();
			return;
		}
		Object.keys( this.rows ).forEach( function ( k ) {
			var r = self.rows[ k ];
			var it = byKey[ k ];
			if ( ! it ) {
				if ( ! r.removing ) {
					self.drop( r, false ); // در جای دیگری حذف شد
				}
				return;
			}
			var p = it.prices || {};
			var m = p.currency_minor_unit;
			var lim = it.quantity_limits || {};
			r.qty = it.quantity;
			r.data.price = minor( p.price, m );
			r.data.regular = Math.max( r.data.price, minor( p.regular_price, m ) );
			r.data.min = lim.minimum || 1;
			r.data.max = lim.maximum && lim.maximum < 9999 ? lim.maximum : 0;
			r.data.step = lim.multiple_of || 1;
			if ( r.pending === r.qty ) {
				r.pending = null;
			}
			// خطای سطر (ناموجودی) پس از اصلاح تعداد برداشته شود
			var err = r.el.querySelector( '.tk-cart__error' );
			if ( err && ! err.hidden && ( ! r.data.max || r.qty <= r.data.max ) ) {
				err.hidden = true;
				r.el.classList.remove( 'has-error' );
			}
			self.paintRow( r );
		} );

		var tt = cart.totals || {};
		var m = tt.currency_minor_unit;
		var t = this.localTotals();
		t.coupon = minor( tt.total_discount, m ) + minor( tt.total_discount_tax, m );
		t.shipping = tt.total_shipping === null || tt.total_shipping === undefined ? null : minor( tt.total_shipping, m ) + minor( tt.total_shipping_tax, m );
		t.fees = minor( tt.total_fees, m ) + minor( tt.total_fees_tax, m );
		t.total = minor( tt.total_price, m );
		t.savings = Math.max( 0, t.regular - t.items ) + t.coupon;
		if ( typeof cart.items_count === 'number' ) {
			t.count = cart.items_count;
		}
		this.extra = { coupon: t.coupon, shipping: t.shipping, fees: t.fees, offset: t.total - t.items };
		this.paintTotals( t );

		var rowErrors = this.root.querySelectorAll( '.tk-cart__item.has-error' ).length;
		this.paintErrors( ( cart.errors || [] ).length + rowErrors, ( cart.errors || [] ).map( function ( e ) {
			var d = document.createElement( 'div' );
			d.innerHTML = e.message || '';
			return d.textContent;
		} ).join( ' ' ) );
		this.paintEmpty();
	};

	/* ---------- تعداد ---------- */

	Page.prototype.step = function ( r, dir ) {
		var self = this;
		var d = r.data;
		var cur = r.pending !== null ? r.pending : r.qty;
		var next = cur + dir * ( d.step || 1 );
		if ( dir < 0 && next < ( d.min || 1 ) ) {
			this.remove( r );
			return;
		}
		if ( d.max && next > d.max ) {
			return;
		}
		this.set( r, next );
		if ( r.input ) {
			r.input.value = self.n( next );
		}
	};

	Page.prototype.set = function ( r, n ) {
		var self = this;
		if ( r.pending === null ) {
			r.since = Date.now();
		}
		r.pending = n;
		this.paintRow( r );
		this.paintTotals( this.localTotals() );
		if ( this.cfg.editor ) {
			r.qty = n;
			r.pending = null;
			return;
		}
		clearTimeout( r.debounce );
		r.debounce = setTimeout( function () {
			self.flush( r );
		}, Date.now() - r.since > 1200 ? 0 : 400 );
	};

	Page.prototype.flush = function ( r ) {
		var self = this;
		clearTimeout( r.debounce );
		if ( r.sending || r.pending === null || r.removing ) {
			return;
		}
		var want = r.pending;
		if ( want === r.qty ) {
			r.pending = null;
			return;
		}
		r.sending = true;
		r.el.classList.add( 'is-busy' );
		this.store.update( r.data.key, want ).then( function () {
			r.sending = false;
			r.el.classList.remove( 'is-busy' );
			if ( r.pending === want ) {
				r.pending = null;
			}
			if ( r.pending !== null ) {
				self.flush( r );
			}
		}, function ( err ) {
			r.sending = false;
			r.pending = null;
			r.el.classList.remove( 'is-busy' );
			self.repaint();
			self.flashError( ( err && err.message ) || self.cfg.error );
		} );
	};

	/* ---------- حذف و بازگردانی ---------- */

	/** سطر از صفحه برود؛ $undo: جای «بازگردانی» بماند */
	Page.prototype.drop = function ( r, undo ) {
		var self = this;
		delete this.rows[ r.data.key ];
		var li = r.el;
		li.classList.add( 'is-leaving' );
		var place = null;
		if ( undo ) {
			place = document.createElement( 'li' );
			place.className = 'tk-cart__undo';
			place.setAttribute( 'role', 'status' );
			place.innerHTML = '<span class="tk-cart__undo-text">' + esc( String( this.cfg.undoText || '' ).replace( '{name}', r.data.name || '' ) ) + '</span><button type="button" class="tk-cart__undo-btn">' + esc( this.cfg.undoBtn || '' ) + '</button>';
			this.undos++;
		}
		setTimeout( function () {
			if ( place && li.parentNode ) {
				li.parentNode.replaceChild( place, li );
			} else if ( li.parentNode ) {
				li.parentNode.removeChild( li );
			}
			self.paintEmpty();
		}, 250 );
		this.paintTotals( this.localTotals() );
		this.paintEmpty();
		if ( ! place ) {
			return null;
		}
		var timer = setTimeout( function () {
			self.closeUndo( place );
		}, ( this.cfg.undoTime || 6 ) * 1000 );
		place.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.tk-cart__undo-btn' ) ) {
				clearTimeout( timer );
				self.restore( r, li, place );
			}
		} );
		return place;
	};

	Page.prototype.closeUndo = function ( place ) {
		if ( place.parentNode ) {
			place.parentNode.removeChild( place );
			this.undos = Math.max( 0, this.undos - 1 );
			this.paintEmpty();
		}
	};

	Page.prototype.remove = function ( r ) {
		var self = this;
		if ( r.removing ) {
			return;
		}
		r.removing = true;
		clearTimeout( r.debounce );
		var qty = r.pending !== null ? r.pending : r.qty;
		r.restoreQty = qty;
		var place = this.drop( r, !! this.cfg.undo );
		if ( this.cfg.editor ) {
			return;
		}
		this.store.remove( r.data.key ).then( null, function ( err ) {
			// حذف نشد: سطر برگردد
			if ( place ) {
				self.closeUndo( place );
			}
			r.removing = false;
			r.el.classList.remove( 'is-leaving' );
			self.rows[ r.data.key ] = r;
			self.list.appendChild( r.el );
			self.repaint();
			self.flashError( ( err && err.message ) || self.cfg.error );
		} );
	};

	Page.prototype.restore = function ( r, li, place ) {
		var self = this;
		var btn = place.querySelector( '.tk-cart__undo-btn' );
		if ( btn ) {
			btn.disabled = true;
		}
		var back = function ( key ) {
			r.removing = false;
			r.data.key = key;
			li.setAttribute( 'data-key', key );
			li.classList.remove( 'is-leaving' );
			if ( place.parentNode ) {
				place.parentNode.replaceChild( li, place );
			}
			self.undos = Math.max( 0, self.undos - 1 );
			self.rows[ key ] = r;
			r.qty = r.restoreQty || r.qty;
			r.pending = null;
			self.repaint();
		};
		if ( this.cfg.editor ) {
			back( r.data.key );
			return;
		}
		var before = ( this.store.items || [] ).map( function ( l ) {
			return l.key;
		} );
		this.restoring = true;
		this.store.add( r.data.id, r.restoreQty || 1, r.data.variation || [] ).then( function ( cart ) {
			self.restoring = false;
			var items = cart.items || [];
			var added = items.filter( function ( it ) {
				return before.indexOf( it.key ) === -1;
			} )[ 0 ] || items.filter( function ( it ) {
				return it.id === r.data.id;
			} )[ 0 ];
			back( added ? added.key : r.data.key );
			self.sync( cart );
		}, function ( err ) {
			self.restoring = false;
			if ( btn ) {
				btn.disabled = false;
			}
			self.flashError( ( err && err.message ) || self.cfg.error );
		} );
	};

	/* ---------- رویدادها ---------- */

	Page.prototype.bind = function () {
		var self = this;
		var root = this.root;

		root.addEventListener( 'click', function ( e ) {
			var t = e.target;
			var step = t.closest( '.tk-cart__step' );
			if ( step && ! step.disabled ) {
				var r = self.rowOf( step );
				if ( r && ! r.removing ) {
					self.step( r, step.classList.contains( 'tk-cart__step--plus' ) ? 1 : -1 );
				}
				return;
			}
			var co = t.closest( '.tk-cart__checkout' );
			if ( co && co.classList.contains( 'is-disabled' ) ) {
				e.preventDefault();
				var bad = root.querySelector( '.tk-cart__item.has-error' ) || self.alert;
				self.sheet( false );
				if ( bad && bad.scrollIntoView ) {
					bad.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				}
				return;
			}
			if ( co && self.pendingAny() ) {
				// پیش از رفتن به تسویه، آخرین تعدادها ثبت شوند
				e.preventDefault();
				self.flushAll().then( function () {
					window.location.href = co.href;
				} );
				return;
			}
			if ( t.closest( '.tk-cart__bar-toggle' ) ) {
				self.sheet( ! root.classList.contains( 'is-sheet' ) );
				return;
			}
			if ( t.closest( '.tk-cart__sheet-close' ) || t.closest( '.tk-cart__backdrop' ) ) {
				self.sheet( false );
			}
		} );

		root.addEventListener( 'keydown', function ( e ) {
			var input = e.target.closest && e.target.closest( '.tk-cart__num-input' );
			if ( e.key === 'Escape' && root.classList.contains( 'is-sheet' ) ) {
				self.sheet( false );
				return;
			}
			if ( ! input ) {
				return;
			}
			var r = self.rowOf( input );
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				input.blur();
			} else if ( e.key === 'ArrowUp' || e.key === 'ArrowDown' ) {
				e.preventDefault();
				self.step( r, e.key === 'ArrowUp' ? 1 : -1 );
			}
		} );
		root.addEventListener( 'input', function ( e ) {
			var input = e.target.closest && e.target.closest( '.tk-cart__num-input' );
			if ( input ) {
				var n = toInt( input.value );
				var clean = n === null ? '' : self.n( n );
				if ( input.value !== clean ) {
					input.value = clean;
				}
			}
		} );
		root.addEventListener( 'focusout', function ( e ) {
			var input = e.target.closest && e.target.closest( '.tk-cart__num-input' );
			if ( ! input ) {
				return;
			}
			var r = self.rowOf( input );
			if ( ! r ) {
				return;
			}
			var n = toInt( input.value );
			var cur = r.pending !== null ? r.pending : r.qty;
			if ( n === null || n === cur ) {
				input.value = self.n( cur );
				return;
			}
			if ( n === 0 ) {
				self.remove( r );
				return;
			}
			n = Math.max( r.data.min || 1, r.data.max ? Math.min( n, r.data.max ) : n );
			input.value = self.n( n );
			self.set( r, n );
		} );
		root.addEventListener( 'focusin', function ( e ) {
			var input = e.target.closest && e.target.closest( '.tk-cart__num-input' );
			if ( input ) {
				setTimeout( function () {
					if ( document.activeElement === input && input.select ) {
						input.select();
					}
				} );
			}
		} );

		window.addEventListener( 'resize', function () {
			self.barPad();
			if ( self.mode() !== 'bar' ) {
				self.sheet( false );
			}
		} );
		window.addEventListener( 'pagehide', function () {
			Object.keys( self.rows ).forEach( function ( k ) {
				var r = self.rows[ k ];
				if ( r.pending !== null && ! r.sending && self.store ) {
					self.store.beacon( k, r.pending );
				}
			} );
		} );
	};

	Page.prototype.pendingAny = function () {
		var self = this;
		return Object.keys( this.rows ).some( function ( k ) {
			return self.rows[ k ].pending !== null;
		} );
	};

	Page.prototype.flushAll = function () {
		var self = this;
		Object.keys( this.rows ).forEach( function ( k ) {
			self.flush( self.rows[ k ] );
		} );
		return this.store ? this.store.chain : Promise.resolve();
	};

	Page.prototype.mode = function () {
		return window.getComputedStyle( this.root ).getPropertyValue( '--tk-cart-mode' ).trim() === 'bar' ? 'bar' : 'card';
	};

	/** کشوی «جزییات پرداخت» (فقط حالت نوار) */
	Page.prototype.sheet = function ( open ) {
		if ( open && this.mode() !== 'bar' ) {
			return;
		}
		var was = this.root.classList.contains( 'is-sheet' );
		if ( was === !! open ) {
			return;
		}
		this.root.classList.toggle( 'is-sheet', !! open );
		if ( this.toggle ) {
			this.toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( this.backdrop ) {
			this.backdrop.hidden = ! open;
		}
		document.documentElement.style.overflow = open ? 'hidden' : '';
		if ( open ) {
			var close = this.root.querySelector( '.tk-cart__sheet-close' );
			if ( close ) {
				close.focus();
			}
		} else if ( was && this.toggle ) {
			this.toggle.focus();
		}
	};

	/** نوار پایین: انتهای صفحه به اندازهٔ نوار جا باز شود */
	Page.prototype.barPad = function () {
		if ( this.cfg.editor ) {
			return;
		}
		var on = this.bar && ! this.bar.hidden && this.mode() === 'bar' && window.getComputedStyle( this.bar ).position === 'fixed';
		document.body.style.paddingBottom = on ? this.bar.offsetHeight + 'px' : '';
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-cart[data-tk-cart]' ) ? [ scope ] : scope.querySelectorAll( '.tk-cart[data-tk-cart]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoCartPage ) {
				el.tektoCartPage = new Page( el );
			}
		} );
	}

	window.tektoCartPage = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-cart-page.default', function ( $scope ) {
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

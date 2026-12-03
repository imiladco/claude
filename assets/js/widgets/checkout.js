/**
 * «صفحهٔ پرداخت» (.tk-co) — رفتارهای سمت کاربر کنار checkout.js خود ووکامرس.
 *
 * ثبت سفارش، به‌روزرسانی جمع‌ها، تغییر روش ارسال/پرداخت و اعتبارسنجی
 * فیلدها کار خود ووکامرس است (wc-checkout). این‌جا فقط:
 *  - برچسب شناور لیست‌ها (is-filled) و تبدیل ارقام فارسی شماره و کد پستی
 *  - دفترچهٔ آدرس (انتخاب ← پرکردن فیلدها، حذف با REST)
 *  - کد تخفیف (همان wc-ajax=apply_coupon / remove_coupon ووکامرس)
 *  - تغییر تعداد و حذف کالا (tektoCart) ← update_checkout
 *  - تاشو، نوار و کشوی موبایل، حالت بارگذاری، پیام‌های درون‌خطی
 */
( function () {
	'use strict';

	var FA = '۰۱۲۳۴۵۶۷۸۹';
	var AR = '٠١٢٣٤٥٦٧٨٩';

	function latin( s ) {
		return String( s == null ? '' : s ).replace( /[۰-۹]/g, function ( d ) {
			return FA.indexOf( d );
		} ).replace( /[٠-٩]/g, function ( d ) {
			return AR.indexOf( d );
		} );
	}

	function json( s, d ) {
		try {
			return s ? JSON.parse( s ) : d;
		} catch ( e ) {
			return d;
		}
	}

	function jq() {
		return window.jQuery || null;
	}

	function trigger( name ) {
		var $ = jq();
		if ( $ ) {
			$( document.body ).trigger( name );
		}
	}

	function plain( html ) {
		var el = document.createElement( 'div' );
		el.innerHTML = String( html || '' );
		Array.prototype.forEach.call( el.querySelectorAll( 'script,style' ), function ( n ) {
			n.remove();
		} );
		return ( el.textContent || '' ).replace( /\s+/g, ' ' ).trim();
	}

	function Checkout( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-co' ), {} );
		this.form = root.querySelector( 'form.tk-co__form' );
		this.side = root.querySelector( '.tk-co__side' );
		this.store = window.tektoCart || null;
		this.pending = {};
		this.timers = {};
		if ( this.store && ! this.cfg.editor ) {
			this.store.setup( this.cfg );
		}
		this.bind();
		this.syncFilled();
		this.syncChecked();
		if ( this.cfg.editor && this.cfg.sheet ) {
			this.sheet( true );
		}
	}

	/* ================= رویدادها ================= */

	Checkout.prototype.bind = function () {
		var self = this;
		var root = this.root;

		root.addEventListener( 'click', function ( e ) {
			var t = e.target.closest ? e.target : e.target.parentElement;
			var el;
			if ( ( el = t.closest( '.tk-co__fold-btn' ) ) ) {
				self.fold( el );
			} else if ( ( el = t.closest( '.tk-co__addr-del' ) ) ) {
				self.deleteAddress( el.closest( '.tk-co__addr' ) );
			} else if ( ( el = t.closest( '.tk-co__addr-pick' ) ) ) {
				self.pickAddress( el.closest( '.tk-co__addr' ) );
			} else if ( ( el = t.closest( '.tk-co__coupon-apply' ) ) ) {
				self.applyCoupon();
			} else if ( ( el = t.closest( '.tk-co__chip-x' ) ) ) {
				self.removeCoupon( el.getAttribute( 'data-coupon' ) || '', el );
			} else if ( ( el = t.closest( '.tk-co__step' ) ) ) {
				self.step( el );
			} else if ( t.closest( '.tk-co__bar-toggle' ) ) {
				self.sheet( ! root.classList.contains( 'is-sheet' ) );
			} else if ( t.closest( '.tk-co__sheet-close' ) || t.closest( '.tk-co__backdrop' ) ) {
				self.sheet( false );
			} else if ( t.closest( '.tk-co__sheet' ) && ! t.closest( '.tk-co__sheet-panel' ) ) {
				self.sheet( false );
			}
		} );

		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' && e.target.classList && e.target.classList.contains( 'tk-co__coupon-input' ) ) {
				// نه ثبت سفارش: اعمال کد
				e.preventDefault();
				self.applyCoupon();
			} else if ( e.key === 'Escape' && root.classList.contains( 'is-sheet' ) ) {
				self.sheet( false );
			}
		} );

		root.addEventListener( 'input', function ( e ) {
			var t = e.target;
			if ( t.hasAttribute && t.hasAttribute( 'data-latin' ) ) {
				var v = latin( t.value );
				if ( v !== t.value ) {
					var pos = t.selectionStart;
					t.value = v;
					try {
						t.setSelectionRange( pos, pos );
					} catch ( err ) {}
				}
			}
			if ( t.classList && t.classList.contains( 'tk-co__coupon-input' ) ) {
				self.couponMsg( '' );
			}
			self.filled( t );
			// تغییر دستی آدرس انتخاب‌شده ← هنوز همان آدرس (به‌روز می‌شود)
		} );

		root.addEventListener( 'change', function ( e ) {
			var t = e.target;
			self.filled( t );
			if ( t.name === 'payment_method' || ( t.name && t.name.indexOf( 'shipping_method' ) === 0 ) ) {
				self.syncChecked();
			}
		} );

		var $ = jq();
		if ( $ && ! this.cfg.editor ) {
			$( document.body ).on( 'update_checkout', function () {
				if ( self.side ) {
					self.side.classList.add( 'is-loading' );
				}
			} );
			$( document.body ).on( 'updated_checkout', function () {
				if ( self.side ) {
					self.side.classList.remove( 'is-loading' );
				}
				self.syncChecked();
				self.syncFilled();
			} );
			$( document.body ).on( 'checkout_error', function () {
				// ووکامرس پیام‌های زیر فیلد را بعد از این رویداد می‌گذارد
				setTimeout( function () {
					self.inlineErrors();
				}, 0 );
			} );
			// selectWoo/select2 (ووکامرس فارسی و افزونه‌ها) رویداد change جی‌کوئری می‌فرستند
			$( root ).on( 'change', 'select', function () {
				self.filled( this );
			} );
			// پردازش ثبت: حالت دکمه‌ها
			$( this.form ).on( 'checkout_place_order', function () {
				root.classList.add( 'is-processing' );
				return true;
			} );
			$( document.body ).on( 'checkout_error updated_checkout', function () {
				root.classList.remove( 'is-processing' );
			} );
		}
	};

	/* ================= فیلدها ================= */

	Checkout.prototype.filled = function ( el ) {
		if ( ! el || ! el.closest ) {
			return;
		}
		var row = el.closest( '.tk-co__field' );
		if ( row && ( el.tagName === 'SELECT' || el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' ) && el.type !== 'hidden' ) {
			// «-1» = «انتخاب کنید» لیست شهرهای ووکامرس فارسی
			row.classList.toggle( 'is-filled', String( el.value || '' ) !== '' && el.value !== '-1' );
		}
	};

	Checkout.prototype.syncFilled = function () {
		var self = this;
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-co__field select, .tk-co__field input, .tk-co__field textarea' ), function ( el ) {
			self.filled( el );
		} );
	};

	Checkout.prototype.syncChecked = function () {
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-co__opt' ), function ( li ) {
			var input = li.querySelector( '.tk-co__opt-input' );
			if ( input ) {
				li.classList.toggle( 'is-checked', input.type === 'hidden' || input.checked );
			}
		} );
	};

	/** مقدار فیلد ووکامرس (input/select، با select2) */
	Checkout.prototype.setField = function ( name, value ) {
		var el = this.form ? this.form.querySelector( '[name="' + name + '"]' ) : null;
		if ( ! el || el.type === 'hidden' && name === 'billing_country' ) {
			return el;
		}
		value = value == null ? '' : String( value );
		if ( el.tagName === 'SELECT' && value !== '' && ! Array.prototype.some.call( el.options, function ( o ) {
			return o.value === value;
		} ) ) {
			// لیست شهرها هنوز بار نشده (ووکامرس فارسی)؛ گزینه موقت
			var opt = document.createElement( 'option' );
			opt.value = value;
			opt.textContent = value;
			el.appendChild( opt );
		}
		el.value = value;
		this.filled( el );
		var row = el.closest( '.form-row' );
		if ( row ) {
			row.classList.remove( 'woocommerce-invalid', 'woocommerce-invalid-required-field' );
			var msg = row.querySelector( '.checkout-inline-error-message' );
			if ( msg ) {
				msg.remove();
			}
		}
		return el;
	};

	Checkout.prototype.fire = function ( el ) {
		if ( ! el ) {
			return;
		}
		var $ = jq();
		if ( $ ) {
			$( el ).trigger( 'change' );
		} else {
			el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	};

	/* ================= دفترچهٔ آدرس ================= */

	var ADDRESS_KEYS = [ 'billing_state', 'billing_city', 'billing_address_1', 'billing_address_2', 'billing_postcode', 'billing_tekto_title' ];

	Checkout.prototype.pickAddress = function ( card ) {
		if ( ! card || card.classList.contains( 'is-active' ) ) {
			return;
		}
		var self = this;
		var id = card.getAttribute( 'data-id' ) || '';
		var fields = json( card.getAttribute( 'data-fields' ), null );
		Array.prototype.forEach.call( this.root.querySelectorAll( '.tk-co__addr' ), function ( c ) {
			var on = c === card;
			c.classList.toggle( 'is-active', on );
			var pick = c.querySelector( '.tk-co__addr-pick' );
			if ( pick ) {
				pick.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			}
		} );
		var hidden = this.form && this.form.querySelector( 'input[name="tekto_address"]' );
		if ( hidden ) {
			hidden.value = id;
		}
		if ( fields ) {
			// استان اول (شهرهای ووکامرس فارسی وابسته به استان‌اند)
			var city = fields.billing_city;
			var state = this.setField( 'billing_state', fields.billing_state );
			Object.keys( fields ).forEach( function ( k ) {
				if ( k !== 'billing_state' && k !== 'billing_city' && k !== 'billing_country' ) {
					self.setField( k, fields[ k ] );
				}
			} );
			this.fire( state );
			var cityEl = this.setField( 'billing_city', city );
			setTimeout( function () {
				// اگر اسکریپت شهرها لیست را از نو ساخت، مقدار را دوباره بگذار
				var now = self.form && self.form.querySelector( '[name="billing_city"]' );
				if ( now && now.value !== String( city || '' ) ) {
					self.setField( 'billing_city', city );
				}
			}, 350 );
			this.fire( cityEl );
		} else {
			// آدرس جدید: فقط بخش نشانی خالی؛ نام و تماس می‌ماند
			ADDRESS_KEYS.forEach( function ( k ) {
				self.setField( k, '' );
			} );
			this.fire( this.form && this.form.querySelector( '[name="billing_state"]' ) );
			var first = this.form && this.form.querySelector( '[name="billing_state"], [name="billing_address_1"]' );
			if ( first && first.focus ) {
				first.focus();
			}
		}
		trigger( 'update_checkout' );
	};

	Checkout.prototype.deleteAddress = function ( card ) {
		var self = this;
		if ( ! card || this.cfg.editor ) {
			return;
		}
		var id = card.getAttribute( 'data-id' );
		if ( ! id || ! window.confirm( this.cfg.confirm || '' ) ) {
			return;
		}
		card.classList.add( 'is-busy' );
		window.fetch( this.cfg.rest + encodeURIComponent( id ), {
			method: 'DELETE',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': this.cfg.restNonce || '' },
		} ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( String( r.status ) );
			}
			var was = card.classList.contains( 'is-active' );
			card.remove();
			if ( was ) {
				var hidden = self.form && self.form.querySelector( 'input[name="tekto_address"]' );
				if ( hidden ) {
					hidden.value = '';
				}
				var fresh = self.root.querySelector( '.tk-co__addr--new' );
				if ( fresh ) {
					fresh.classList.add( 'is-active' );
					var p = fresh.querySelector( '.tk-co__addr-pick' );
					if ( p ) {
						p.setAttribute( 'aria-checked', 'true' );
					}
				}
			}
			if ( ! self.root.querySelector( '.tk-co__addr[data-id]:not(.tk-co__addr--new)' ) ) {
				var book = self.root.querySelector( '.tk-co__book' );
				if ( book ) {
					book.hidden = true;
				}
			}
		} ).catch( function () {
			card.classList.remove( 'is-busy' );
			window.alert( navigator.onLine === false ? self.cfg.offline : self.cfg.error );
		} );
	};

	/* ================= کد تخفیف ================= */

	Checkout.prototype.couponMsg = function ( text, ok ) {
		var box = this.root.querySelector( '.tk-co__coupon' );
		var msg = this.root.querySelector( '.tk-co__coupon-msg' );
		if ( box ) {
			box.classList.toggle( 'is-error', !! text && ! ok );
		}
		if ( msg ) {
			msg.textContent = text || '';
			msg.hidden = ! text;
			msg.classList.toggle( 'is-ok', !! ok );
		}
	};

	Checkout.prototype.ajax = function ( endpoint, data ) {
		var p = window.wc_checkout_params;
		var $ = jq();
		if ( ! p || ! $ ) {
			return Promise.reject( new Error( 'no-wc' ) );
		}
		return new Promise( function ( resolve, reject ) {
			$.ajax( {
				type: 'POST',
				url: String( p.wc_ajax_url ).replace( '%%endpoint%%', endpoint ),
				data: data,
				dataType: 'html',
				success: resolve,
				error: function ( xhr ) {
					reject( xhr );
				},
			} );
		} );
	};

	Checkout.prototype.applyCoupon = function () {
		var self = this;
		var input = this.root.querySelector( '.tk-co__coupon-input' );
		var box = this.root.querySelector( '.tk-co__coupon' );
		if ( ! input || ! box || box.classList.contains( 'is-busy' ) || this.cfg.editor ) {
			return;
		}
		var code = String( input.value || '' ).trim();
		if ( ! code ) {
			this.couponMsg( this.cfg.couponEmpty || '' );
			input.focus();
			return;
		}
		var p = window.wc_checkout_params || {};
		var email = this.form && this.form.querySelector( '[name="billing_email"]' );
		box.classList.add( 'is-busy' );
		this.couponMsg( '' );
		this.ajax( 'apply_coupon', { security: p.apply_coupon_nonce, coupon_code: code, billing_email: email ? email.value : '' } ).then( function ( html ) {
			box.classList.remove( 'is-busy' );
			var bad = /woocommerce-error|is-error/.test( String( html ) );
			self.couponMsg( plain( html ), ! bad );
			if ( ! bad ) {
				input.value = '';
				var $ = jq();
				if ( $ ) {
					$( document.body ).trigger( 'applied_coupon_in_checkout', [ code ] );
				}
				trigger( 'update_checkout' );
			} else {
				input.focus();
			}
		}, function () {
			box.classList.remove( 'is-busy' );
			self.couponMsg( navigator.onLine === false ? self.cfg.offline : self.cfg.error );
		} );
	};

	Checkout.prototype.removeCoupon = function ( code, btn ) {
		var self = this;
		if ( ! code || this.cfg.editor ) {
			return;
		}
		var p = window.wc_checkout_params || {};
		var chip = btn && btn.closest( '.tk-co__chip' );
		if ( chip ) {
			chip.style.opacity = '.5';
		}
		this.ajax( 'remove_coupon', { security: p.remove_coupon_nonce, coupon: code } ).then( function ( html ) {
			var bad = /woocommerce-error|is-error/.test( String( html ) );
			self.couponMsg( plain( html ), ! bad );
			var $ = jq();
			if ( $ ) {
				$( document.body ).trigger( 'removed_coupon_in_checkout', [ code ] );
			}
			trigger( 'update_checkout' );
		}, function () {
			if ( chip ) {
				chip.style.opacity = '';
			}
			self.couponMsg( navigator.onLine === false ? self.cfg.offline : self.cfg.error );
		} );
	};

	/* ================= تعداد کالا ================= */

	Checkout.prototype.step = function ( btn ) {
		var li = btn.closest( '.tk-co__item' );
		if ( ! li || btn.disabled || this.cfg.editor ) {
			return;
		}
		var data = json( li.getAttribute( 'data-line' ), {} );
		var key = data.key;
		var min = Math.max( 1, parseInt( data.min, 10 ) || 1 );
		var max = parseInt( data.max, 10 ) || 0;
		var cur = key in this.pending ? this.pending[ key ] : parseInt( data.qty, 10 ) || 1;
		var plus = btn.classList.contains( 'tk-co__step--plus' );
		var want = plus ? cur + 1 : cur - 1;
		if ( max && want > max ) {
			return;
		}
		if ( want < min ) {
			this.removeLine( li, key );
			return;
		}
		this.pending[ key ] = want;
		this.paintQty( li, want, min, max );
		var self = this;
		clearTimeout( this.timers[ key ] );
		this.timers[ key ] = setTimeout( function () {
			self.flush( li, key );
		}, 450 );
	};

	Checkout.prototype.paintQty = function ( li, qty, min, max ) {
		var num = li.querySelector( '.tk-co__num' );
		if ( num ) {
			var fa = /[۰-۹]/.test( num.textContent );
			num.textContent = fa ? String( qty ).replace( /\d/g, function ( d ) {
				return FA[ d ];
			} ) : String( qty );
		}
		var minus = li.querySelector( '.tk-co__step--minus' );
		if ( minus ) {
			minus.classList.toggle( 'is-trash', qty <= min );
		}
		var plus = li.querySelector( '.tk-co__step--plus' );
		if ( plus ) {
			plus.disabled = !! ( max && qty >= max );
		}
	};

	Checkout.prototype.flush = function ( li, key ) {
		var self = this;
		var want = this.pending[ key ];
		if ( ! this.store || want == null ) {
			return;
		}
		li.classList.add( 'is-busy' );
		this.store.update( key, want ).then( function () {
			delete self.pending[ key ];
			trigger( 'update_checkout' );
		}, function ( err ) {
			delete self.pending[ key ];
			li.classList.remove( 'is-busy' );
			self.notice( err && err.message ? err.message : self.cfg.error );
			trigger( 'update_checkout' );
		} );
	};

	Checkout.prototype.removeLine = function ( li, key ) {
		var self = this;
		if ( ! this.store ) {
			return;
		}
		clearTimeout( this.timers[ key ] );
		delete this.pending[ key ];
		li.classList.add( 'is-busy', 'is-leaving' );
		this.store.remove( key ).then( function ( cart ) {
			var items = cart && cart.items ? cart.items : null;
			if ( items && ! items.length ) {
				// سبد خالی: صفحه پیام سبد خالی را نشان دهد
				window.location.reload();
				return;
			}
			trigger( 'update_checkout' );
		}, function ( err ) {
			li.classList.remove( 'is-busy', 'is-leaving' );
			self.notice( err && err.message ? err.message : self.cfg.error );
		} );
	};

	Checkout.prototype.notice = function ( text ) {
		if ( ! text || ! this.form ) {
			return;
		}
		var old = this.form.querySelector( '.tk-co__notice' );
		if ( old ) {
			old.remove();
		}
		var box = document.createElement( 'div' );
		box.className = 'woocommerce-NoticeGroup tk-co__notice';
		box.setAttribute( 'role', 'alert' );
		var ul = document.createElement( 'ul' );
		ul.className = 'woocommerce-error';
		var li = document.createElement( 'li' );
		li.textContent = plain( text );
		ul.appendChild( li );
		box.appendChild( ul );
		this.form.insertBefore( box, this.form.firstChild );
	};

	/* ================= خطاهای ثبت ================= */

	/**
	 * ووکامرس خطای هر فیلد را هم زیر همان فیلد می‌گذارد؛ آن موارد را از
	 * فهرست بالا پنهان کن (تکراری نباشد) و به اولین فیلد نامعتبر برو.
	 */
	Checkout.prototype.inlineErrors = function () {
		var group = this.form && this.form.querySelector( '.woocommerce-NoticeGroup-checkout' );
		var first = null;
		var self = this;
		if ( group ) {
			// چند خطا: li[data-id]؛ یک خطا: بنر div[data-id] (ووکامرس برای آن پیام زیر فیلد نمی‌گذارد)
			var items = group.querySelectorAll( 'li, [data-id], .wc-block-components-notice-banner, .woocommerce-error, .woocommerce-info' );
			var shown = 0;
			Array.prototype.forEach.call( items, function ( item ) {
				if ( item.tagName !== 'LI' && ( item.querySelector( 'li' ) || item.closest( 'li' ) ) ) {
					return; // بنر حاوی فهرست
				}
				var id = item.getAttribute( 'data-id' );
				var field = id ? document.getElementById( id ) : null;
				var row = field && self.root.contains( field ) ? field.closest( '.form-row' ) : null;
				if ( ! row ) {
					shown++;
					return;
				}
				if ( ! row.querySelector( '.checkout-inline-error-message' ) ) {
					var p = document.createElement( 'p' );
					p.className = 'checkout-inline-error-message';
					p.id = id + '_description';
					p.textContent = ( item.textContent || '' ).replace( /\s+/g, ' ' ).trim();
					row.appendChild( p );
					field.setAttribute( 'aria-describedby', p.id );
					field.setAttribute( 'aria-invalid', 'true' );
				}
				item.classList.add( 'is-inline' );
				row.classList.add( 'woocommerce-invalid' );
				if ( ! first ) {
					first = field;
				}
			} );
			if ( shown <= 0 ) {
				group.hidden = true;
			}
		}
		if ( ! first ) {
			first = this.root.querySelector( '.tk-co__field.woocommerce-invalid .tk-co__input' );
		}
		if ( first && ( ! group || group.hidden ) ) {
			var fold = first.closest( '.tk-co__fold' );
			if ( fold && ! fold.classList.contains( 'is-open' ) ) {
				fold.classList.add( 'is-open' );
			}
			setTimeout( function () {
				var rect = first.getBoundingClientRect();
				window.scrollTo( { top: window.pageYOffset + rect.top - 120, behavior: 'smooth' } );
				try {
					first.focus( { preventScroll: true } );
				} catch ( e ) {
					first.focus();
				}
			}, 1100 ); // پس از اسکرول خود ووکامرس
		}
	};

	/* ================= تاشو و کشو ================= */

	Checkout.prototype.fold = function ( btn ) {
		var box = btn.closest( '.tk-co__fold' );
		if ( ! box ) {
			return;
		}
		var open = ! box.classList.contains( 'is-open' );
		box.classList.toggle( 'is-open', open );
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	};

	Checkout.prototype.sheet = function ( open ) {
		var root = this.root;
		var sheet = root.querySelector( '.tk-co__sheet' );
		var back = root.querySelector( '.tk-co__backdrop' );
		var toggle = root.querySelector( '.tk-co__bar-toggle' );
		if ( ! sheet ) {
			return;
		}
		var was = root.classList.contains( 'is-sheet' );
		if ( was === !! open ) {
			return;
		}
		if ( open ) {
			sheet.hidden = false;
			if ( back ) {
				back.hidden = false;
			}
			// فریم بعد: انیمیشن ورود
			window.requestAnimationFrame( function () {
				root.classList.add( 'is-sheet' );
			} );
			if ( ! this.cfg.editor ) {
				document.documentElement.style.overflow = 'hidden';
			}
			var panel = sheet.querySelector( '.tk-co__sheet-close' ) || sheet.querySelector( '.tk-co__sheet-panel' );
			if ( panel ) {
				setTimeout( function () {
					panel.focus();
				}, 50 );
			}
		} else {
			root.classList.remove( 'is-sheet' );
			document.documentElement.style.overflow = '';
			setTimeout( function () {
				if ( ! root.classList.contains( 'is-sheet' ) ) {
					sheet.hidden = true;
					if ( back ) {
						back.hidden = true;
					}
				}
			}, 300 );
			if ( toggle ) {
				toggle.focus();
			}
		}
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
	};

	/* ================= راه‌اندازی ================= */

	function init( scope ) {
		scope = scope && scope.querySelectorAll ? scope : document;
		var nodes = scope.matches && scope.matches( '.tk-co[data-tk-co]' ) ? [ scope ] : scope.querySelectorAll( '.tk-co[data-tk-co]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoCheckout ) {
				el.tektoCheckout = new Checkout( el );
			}
		} );
	}

	window.tektoCheckout = { init: init, latin: latin };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-checkout.default', function ( $scope ) {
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

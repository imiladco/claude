/**
 * «هدر سایت»: مگامنو، جستجوی زنده (پیشنهاد، سابقه، پرطرفدار)، سبد کوچک زنده
 * (از مدل مشترک tektoCart)، منوی حساب، پنل تمام‌صفحهٔ موبایل و نوار پایین.
 *
 *   window.tektoHeader.init( root? )
 */
( function () {
	'use strict';

	var STORE_KEY = 'tekto-search-history';

	function json( s ) {
		try {
			return JSON.parse( s || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	/** همان خروجی Icons::wrap در PHP (رشتهٔ خالی = بدون آیکون) */
	function icn( inner, cls ) {
		return inner ? '<span class="tk-icon ' + cls + '" aria-hidden="true">' + inner + '</span>' : '';
	}

	function esc( s ) {
		return String( s === undefined || s === null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ c ];
		} );
	}

	function decode( html ) {
		var t = document.createElement( 'textarea' );
		t.innerHTML = String( html || '' );
		return t.value;
	}

	function digits( s, fa ) {
		return fa ? String( s ).replace( /[0-9]/g, function ( d ) {
			return '۰۱۲۳۴۵۶۷۸۹'.charAt( +d );
		} ) : String( s );
	}

	function cookie( name ) {
		var m = document.cookie.match( new RegExp( '(?:^|;\\s*)' + name + '=([^;]*)' ) );
		return m ? decodeURIComponent( m[ 1 ] ) : '';
	}

	function each( list, fn ) {
		Array.prototype.forEach.call( list || [], fn );
	}

	/* ---------- حرکت ---------- */

	var REDUCED = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : { matches: false };
	var raf = window.requestAnimationFrame ? window.requestAnimationFrame.bind( window ) : function ( fn ) {
		return setTimeout( function () {
			fn( Date.now() );
		}, 16 );
	};
	var caf = window.cancelAnimationFrame ? window.cancelAnimationFrame.bind( window ) : clearTimeout;

	/** مدت انیمیشن خروج از CSS (--tk-hd-out)؛ صفر = بی‌حرکت (کاهش حرکت، خاموش، تست) */
	function outMs( el ) {
		var v = el ? window.getComputedStyle( el ).getPropertyValue( '--tk-hd-out' ) : '';
		return parseFloat( v ) || 0;
	}

	/** باز است و در حال بسته شدن نیست */
	function isOpen( el ) {
		return !! el && ! el.hidden && ! el.classList.contains( 'is-out' );
	}

	/**
	 * باز/بسته کردن لایه با ورود و خروج نرم: is-in حالت باز، is-out در حال
	 * خروج؛ hidden فقط وقتی خروج تمام شد (تا display:none وسط انیمیشن نپرد).
	 */
	function reveal( el, on, after ) {
		if ( ! el ) {
			return;
		}
		clearTimeout( el.tkOut );
		if ( on ) {
			el.classList.remove( 'is-out' );
			if ( el.hidden ) {
				el.hidden = false;
				void el.offsetWidth; // eslint-disable-line no-void
				// فقط بازشدن تازه: نمایش پله‌ای محتوا (سبد) یک بار، نه با هر تغییر بعدی
				clearTimeout( el.tkEnter );
				el.classList.add( 'is-enter' );
				el.tkEnter = setTimeout( function () {
					el.classList.remove( 'is-enter' );
				}, 1400 );
			}
			el.classList.add( 'is-in' );
			return;
		}
		if ( el.hidden ) {
			return;
		}
		el.classList.remove( 'is-in' );
		clearTimeout( el.tkEnter );
		el.classList.remove( 'is-enter' );
		var done = function () {
			el.hidden = true;
			el.classList.remove( 'is-out' );
			if ( after ) {
				after();
			}
		};
		var ms = outMs( el );
		if ( ! ms ) {
			done();
			return;
		}
		el.classList.add( 'is-out' );
		el.tkOut = setTimeout( done, ms );
	}

	/** جمع شدن نرم یک سطر فهرست و بعد حذف */
	function collapse( el, done ) {
		var ms = outMs( el );
		if ( ! ms ) {
			done();
			return;
		}
		el.style.height = el.offsetHeight + 'px';
		void el.offsetWidth; // eslint-disable-line no-void
		el.classList.add( 'is-leaving' );
		el.style.height = '0px';
		setTimeout( done, ms + 80 );
	}

	/** بخش‌های مطابق عبارت جستجو داخل <mark> (ی/ي و ک/ك یکی) */
	function highlight( text, q ) {
		var words = String( q || '' ).split( /[\s\u200c]+/ ).filter( function ( w ) {
			return w.length > 1;
		} ).map( function ( w ) {
			return w.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ).replace( /[یيى]/g, '[یيى]' ).replace( /[کك]/g, '[کك]' );
		} );
		if ( ! words.length ) {
			return esc( text );
		}
		words.sort( function ( a, b ) {
			return b.length - a.length;
		} );
		return String( text ).split( new RegExp( '(' + words.join( '|' ) + ')', 'gi' ) ).map( function ( part, i ) {
			return i % 2 ? '<mark>' + esc( part ) + '</mark>' : esc( part );
		} ).join( '' );
	}

	function make( html ) {
		var t = document.createElement( 'ul' );
		t.innerHTML = html;
		return t.firstChild;
	}

	/* ---------- سابقهٔ جستجو (فقط روی همین دستگاه) ---------- */

	var History = {
		read: function () {
			try {
				var v = JSON.parse( window.localStorage.getItem( STORE_KEY ) || '[]' );
				return Array.isArray( v ) ? v.filter( function ( x ) {
					return typeof x === 'string' && x.trim();
				} ) : [];
			} catch ( e ) {
				return [];
			}
		},
		write: function ( list ) {
			try {
				window.localStorage.setItem( STORE_KEY, JSON.stringify( list ) );
			} catch ( e ) {}
		},
		add: function ( q, max ) {
			q = String( q || '' ).trim();
			if ( ! q ) {
				return;
			}
			var key = q.toLowerCase();
			var list = this.read().filter( function ( x ) {
				return x.toLowerCase() !== key;
			} );
			list.unshift( q );
			this.write( list.slice( 0, max || 15 ) );
		},
	};

	/* ================= هدر ================= */

	function Header( root ) {
		var self = this;
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-hd' ) );
		this.id = String( this.cfg.id || '' );
		this.fmtCfg = this.cfg.fmt || {};
		this.dlg = root.querySelector( '.tk-hd__dlg' );
		this.sheet = root.querySelector( '.tk-hd__sheet' );
		this.nav = root.querySelector( '.tk-hd__nav' );
		this.depth = 0;
		this.pending = {};
		this.timers = {};
		this.cache = {};
		this.shown = 0;
		this.preview = this.cfg.edit && !! this.cfg.state;

		this.portal();
		this.media();
		this.bindCats();
		this.bindDrops();
		this.bindDialog();
		this.bindSheet();
		this.bindCart();
		this.bindRotate();
		this.bindNav();
		this.bindStick();
		this.bindBack();
		this.bindYield();

		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				self.escape();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( self.preview ) {
				return;
			}
			if ( self.openDrop && ! self.openDrop.contains( e.target ) ) {
				self.closeDrop();
			}
			if ( self.megaOpen && ! e.target.closest( '.tk-hd__mega, [data-tk-hd-cats]' ) ) {
				self.closeMega();
			}
		} );
		window.addEventListener( 'popstate', function () {
			self.onPop();
		} );
		window.addEventListener( 'resize', function () {
			self.navSpace();
		} );

		if ( this.cfg.state ) {
			this.showState( this.cfg.state );
		}
	}

	/* ---------- لایه‌ها به body (بیرون از هدر چسبان/ترنسفرم‌شده) ---------- */

	Header.prototype.portal = function () {
		var self = this;
		if ( ! this.id ) {
			return;
		}
		each( document.querySelectorAll( '.tk-hdp-' + this.id ), function ( el ) {
			if ( ! self.root.contains( el ) ) {
				el.parentNode.removeChild( el ); // نسخهٔ قبلی (رندر دوبارهٔ ویرایشگر)
			}
		} );
		[ this.dlg, this.sheet, this.nav ].forEach( function ( el ) {
			if ( el ) {
				document.body.appendChild( el );
			}
		} );
	};

	/* ---------- نقطهٔ شکست ---------- */

	Header.prototype.media = function () {
		var self = this;
		var bp = parseInt( this.cfg.bp, 10 ) || 1024;
		var mq = window.matchMedia ? window.matchMedia( '(max-width: ' + bp + 'px)' ) : { matches: false };
		var apply = function () {
			var was = self.m;
			self.m = !! mq.matches;
			[ self.dlg, self.sheet ].forEach( function ( el ) {
				if ( el ) {
					el.classList.toggle( 'is-m', self.m );
				}
			} );
			if ( was !== undefined && was !== self.m ) {
				self.closeAll();
			}
			self.navSpace();
		};
		apply();
		if ( mq.addEventListener ) {
			mq.addEventListener( 'change', apply );
		} else if ( mq.addListener ) {
			mq.addListener( apply );
		}
	};

	/** فضای پایین صفحه به اندازهٔ نوار پایین (تا محتوا زیرش نماند) */
	Header.prototype.navSpace = function () {
		if ( ! this.nav ) {
			return;
		}
		var shown = this.m && window.getComputedStyle( this.nav ).display !== 'none';
		var space = 0;
		if ( shown ) {
			var off = parseFloat( window.getComputedStyle( this.nav ).bottom ) || 0;
			space = Math.ceil( this.nav.offsetHeight + off * 2 );
		}
		document.body.style.setProperty( '--tk-hd-nav-space', space + 'px' );
		if ( this.dlg ) {
			this.dlg.style.setProperty( '--tk-hd-nav-space', space + 'px' );
		}
		/*
		 * برای نوارهای ثابت پایین دیگر (نوار فیلتر موبایل): لبهٔ بالای نوار پایین
		 * از کف صفحه، تا محتوایشان بالای آن بنشیند و پشتش پنهان نشود.
		 */
		var html = document.documentElement;
		var top = shown ? Math.ceil( this.nav.offsetHeight + ( parseFloat( window.getComputedStyle( this.nav ).bottom ) || 0 ) ) : 0;
		var had = html.style.getPropertyValue( '--tk-hd-nav-top' );
		html.style.setProperty( '--tk-hd-nav-top', top + 'px' );
		html.classList.toggle( 'tk-hd-has-nav', shown );
		if ( had !== top + 'px' ) {
			try {
				document.dispatchEvent( new CustomEvent( 'tekto:bottom-ui', { detail: { nav: top } } ) );
			} catch ( e ) {}
		}
	};

	Header.prototype.lock = function ( on ) {
		document.documentElement.classList.toggle( 'tk-hd-lock', !! on );
	};

	Header.prototype.closeAll = function () {
		this.closeDrop();
		this.closeMega();
		this.closeDialog( true );
		this.closeSheet( true );
	};

	Header.prototype.escape = function () {
		if ( isOpen( this.sheet ) ) {
			this.closeSheet();
		} else if ( isOpen( this.dlg ) ) {
			this.closeDialog();
		} else if ( this.openDrop ) {
			var t = this.openDrop.querySelector( '[aria-expanded]' );
			this.closeDrop();
			if ( t ) {
				t.focus();
			}
		} else if ( this.megaOpen ) {
			this.closeMega();
			this.root.querySelector( '[data-tk-hd-cats]' ).focus();
		}
	};

	/**
	 * لبهٔ اشاره‌گر (برآمدگی) لایه دقیقاً زیر وسط دکمه.
	 * --tk-hd-caret-x: فاصلهٔ افقی وسط دکمه از لبهٔ چپ لایه؛ محدود به
	 * بخش صاف لبهٔ بالا تا روی گردی گوشه‌ها نیفتد.
	 */
	function caret( pop, target ) {
		// اندازه‌گیری بدون ترنسفرم ورود (لایه در لحظهٔ باز شدن کوچک‌شده است)؛
		// transition هم موقتاً خاموش تا خودِ none متحرک نشود و برگرداندنش
		// انیمیشن تازه‌ای راه نیندازد
		var tr = pop.style.transform;
		var tn = pop.style.transition;
		pop.style.transition = 'none';
		pop.style.transform = 'none';
		var p = pop.getBoundingClientRect();
		pop.style.transform = tr;
		void pop.offsetWidth;
		pop.style.transition = tn;
		var b = target.getBoundingClientRect();
		if ( ! p.width || ! b.width ) {
			return;
		}
		var center = b.left + b.width / 2;
		var el = pop.querySelector( '.tk-hd__caret' );
		var cs = window.getComputedStyle( pop );
		var half = ( el && el.offsetWidth ? el.offsetWidth : 28 ) / 2;
		var edge = half + ( parseFloat( cs.borderTopLeftRadius ) || 0 ) * 0.5;
		var x = center - p.left;
		x = Math.max( edge, Math.min( p.width - edge, x ) );
		pop.style.setProperty( '--tk-hd-caret-x', Math.round( x ) + 'px' );
		// بزرگ شدن لایه از زیر همان دکمه
		pop.style.setProperty( '--tk-hd-ox', Math.round( center - p.left ) + 'px' );
	}

	/* ================= مگامنو ================= */

	Header.prototype.bindCats = function () {
		var self = this;
		var btn = this.root.querySelector( '[data-tk-hd-cats]' );
		this.mega = this.root.querySelector( '.tk-hd__mega' );
		if ( ! btn || ! this.mega ) {
			return;
		}
		this.catsBtn = btn;
		var hover = ( this.cfg.cats || {} ).trigger !== 'click';
		var leave = function () {
			clearTimeout( self.megaT );
			self.megaT = setTimeout( function () {
				self.closeMega();
			}, 220 );
		};
		var enter = function ( e ) {
			if ( e.pointerType && e.pointerType !== 'mouse' ) {
				return;
			}
			clearTimeout( self.megaT );
			self.megaT = setTimeout( function () {
				self.openMega();
			}, self.megaOpen ? 0 : 90 );
		};
		if ( hover ) {
			[ btn, this.mega ].forEach( function ( el ) {
				el.addEventListener( 'pointerenter', enter );
				el.addEventListener( 'pointerleave', function ( e ) {
					if ( ! e.pointerType || e.pointerType === 'mouse' ) {
						leave();
					}
				} );
			} );
		}
		btn.addEventListener( 'click', function () {
			if ( self.megaOpen ) {
				self.closeMega();
			} else {
				self.openMega();
			}
		} );

		// مسیر نشانگر: اگر به سمت پنل زیرین می‌رود، از روی چیپ‌ها رد شود نه انتخاب
		this.mega.addEventListener( 'pointermove', function ( e ) {
			var p = self.ptr;
			self.ptr = { x: e.clientX, y: e.clientY, dx: p ? e.clientX - p.x : 0, dy: p ? e.clientY - p.y : 0 };
		} );
		each( this.mega.querySelectorAll( '.tk-hd__chip' ), function ( chip ) {
			var i = chip.getAttribute( 'data-cat' );
			chip.addEventListener( 'pointerenter', function ( e ) {
				if ( e.pointerType === 'mouse' ) {
					var p = self.ptr || {};
					var aiming = p.dy > 1 && p.dy >= Math.abs( p.dx ) * 0.7;
					clearTimeout( self.chipT );
					self.chipT = setTimeout( function () {
						self.activate( i );
					}, aiming ? 200 : 60 );
				}
			} );
			chip.addEventListener( 'pointerleave', function () {
				clearTimeout( self.chipT );
			} );
			chip.addEventListener( 'focus', function () {
				self.activate( i );
			} );
			chip.addEventListener( 'click', function ( e ) {
				// لمس: اول نمایش زیردسته‌ها، لمس دوم = رفتن به دسته
				if ( ! chip.classList.contains( 'is-active' ) || chip.getAttribute( 'href' ) === '#' ) {
					e.preventDefault();
					self.activate( i );
				}
			} );
		} );
	};

	Header.prototype.activate = function ( i ) {
		if ( ! this.mega ) {
			return;
		}
		var cur = this.mega.querySelector( '.tk-hd__chip.is-active' );
		if ( cur && cur.getAttribute( 'data-cat' ) === String( i ) ) {
			return; // انیمیشن ورود دوباره از اول شروع نشود
		}
		each( this.mega.querySelectorAll( '.tk-hd__chip' ), function ( c ) {
			c.classList.toggle( 'is-active', c.getAttribute( 'data-cat' ) === String( i ) );
		} );
		each( this.mega.querySelectorAll( '.tk-hd__sub' ), function ( s ) {
			s.hidden = s.getAttribute( 'data-cat' ) !== String( i );
		} );
	};

	Header.prototype.openMega = function () {
		if ( ! this.mega || this.megaOpen ) {
			return;
		}
		this.closeDrop();
		this.megaOpen = true;
		reveal( this.mega, true );
		this.catsBtn.setAttribute( 'aria-expanded', 'true' );
		caret( this.mega, this.catsBtn.querySelector( '.tk-hd__cats-label' ) || this.catsBtn );
	};

	Header.prototype.closeMega = function () {
		if ( ! this.mega || ! this.megaOpen ) {
			return;
		}
		this.megaOpen = false;
		reveal( this.mega, false );
		this.catsBtn.setAttribute( 'aria-expanded', 'false' );
	};

	/* ================= لایه‌های کشویی (سبد، حساب) ================= */

	Header.prototype.bindDrops = function () {
		var self = this;
		each( this.root.querySelectorAll( '.tk-hd__drop' ), function ( drop ) {
			var mode = drop.getAttribute( 'data-open' );
			var pop = drop.querySelector( '.tk-hd__pop' );
			var trigger = drop.querySelector( '[data-tk-hd-cart-btn], [data-tk-hd-acc-btn]' );
			if ( ! pop || ! trigger || mode === 'link' ) {
				return;
			}
			var touch = false;
			trigger.addEventListener( 'pointerdown', function ( e ) {
				touch = e.pointerType && e.pointerType !== 'mouse';
			} );
			trigger.addEventListener( 'click', function ( e ) {
				// نگه داشتن نشانگر: کلیک موس = رفتن به صفحه؛ لمس/کلیک = باز و بسته
				if ( mode === 'click' || touch ) {
					e.preventDefault();
					if ( self.openDrop === drop ) {
						self.closeDrop();
					} else {
						self.showDrop( drop );
					}
				}
				touch = false;
			} );
			if ( mode === 'hover' ) {
				drop.addEventListener( 'pointerenter', function ( e ) {
					if ( e.pointerType !== 'mouse' ) {
						return;
					}
					clearTimeout( drop.tkT );
					drop.tkT = setTimeout( function () {
						self.showDrop( drop );
					}, 80 );
				} );
				drop.addEventListener( 'pointerleave', function ( e ) {
					if ( e.pointerType !== 'mouse' || self.preview ) {
						return;
					}
					clearTimeout( drop.tkT );
					drop.tkT = setTimeout( function () {
						if ( self.openDrop === drop && ! drop.contains( document.activeElement ) ) {
							self.closeDrop();
						} else if ( self.openDrop === drop ) {
							self.closeDrop();
						}
					}, 220 );
				} );
			}
			// کیبورد: بیرون رفتن فوکوس = بستن
			drop.addEventListener( 'focusout', function ( e ) {
				if ( self.openDrop === drop && e.relatedTarget && ! drop.contains( e.relatedTarget ) ) {
					self.closeDrop();
				}
			} );
		} );
	};

	Header.prototype.showDrop = function ( drop ) {
		if ( this.openDrop === drop ) {
			return;
		}
		this.closeDrop();
		this.closeMega();
		var pop = drop.querySelector( '.tk-hd__pop' );
		reveal( pop, true );
		this.openDrop = drop;
		each( drop.querySelectorAll( '[aria-expanded]' ), function ( el ) {
			el.setAttribute( 'aria-expanded', 'true' );
		} );
		caret( pop, drop.querySelector( '.tk-hd__btn' ) || drop );
	};

	Header.prototype.closeDrop = function () {
		var drop = this.openDrop;
		if ( ! drop ) {
			return;
		}
		this.openDrop = null;
		reveal( drop.querySelector( '.tk-hd__pop' ), false );
		each( drop.querySelectorAll( '[aria-expanded]' ), function ( el ) {
			el.setAttribute( 'aria-expanded', 'false' );
		} );
	};

	/* ================= پنجرهٔ جستجو / پنل موبایل ================= */

	Header.prototype.bindDialog = function () {
		var self = this;
		var d = this.dlg;
		var openers = document.querySelectorAll( '[data-tk-hd-open="search"], [data-tk-hd-open="cats"]' );
		each( openers, function ( el ) {
			if ( ! self.root.contains( el ) && ! ( self.nav && self.nav.contains( el ) ) ) {
				return;
			}
			el.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var mode = el.getAttribute( 'data-tk-hd-open' );
				if ( isOpen( d ) && self.base === mode && mode === 'cats' ) {
					self.closeDialog(); // دکمهٔ دسته‌بندی نوار پایین دوباره = بستن
					return;
				}
				self.openDialog( mode, el );
			} );
		} );
		if ( ! d ) {
			return;
		}
		this.input = d.querySelector( '.tk-hd__input' );
		this.form = d.querySelector( '[data-tk-hd-form]' );
		this.resList = d.querySelector( '.tk-hd__results' );
		this.recentList = d.querySelector( '.tk-hd__recent-list' );
		this.s = this.cfg.search || {};

		each( d.querySelectorAll( '[data-tk-hd-close]' ), function ( el ) {
			el.addEventListener( 'click', function () {
				self.closeDialog();
			} );
		} );

		if ( this.input ) {
			this.input.addEventListener( 'input', function () {
				self.onInput();
			} );
			this.input.addEventListener( 'keydown', function ( e ) {
				self.onKey( e );
			} );
			this.form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				self.go( self.input.value );
			} );
		}

		// نتیجه‌ها
		if ( this.resList ) {
			this.resList.addEventListener( 'click', function ( e ) {
				var li = e.target.closest( '.tk-hd__res' );
				if ( ! li ) {
					return;
				}
				self.remember( self.input.value );
				if ( ! e.target.closest( 'a' ) ) {
					window.location.href = li.getAttribute( 'data-url' );
				}
			} );
		}

		// سابقه
		var recent = d.querySelector( '.tk-hd__recent' );
		if ( recent ) {
			recent.addEventListener( 'click', function ( e ) {
				var x = e.target.closest( '.tk-hd__recent-x' );
				var t = e.target.closest( '.tk-hd__recent-text' );
				if ( x ) {
					var li = x.closest( '.tk-hd__recent-item' );
					if ( li.tkGone ) {
						return;
					}
					li.tkGone = true;
					var at = +x.getAttribute( 'data-i' );
					var gone = History.read()[ at ];
					collapse( li, function () {
						var list = History.read();
						var k = list.indexOf( gone );
						if ( k > -1 ) {
							list.splice( k, 1 );
							History.write( list );
						}
						self.renderRecent( false );
						self.idleOrKeep();
					} );
				} else if ( t ) {
					self.input.value = t.getAttribute( 'data-q' );
					self.onInput( true );
					self.input.focus();
				} else if ( e.target.closest( '[data-tk-hd-clear]' ) ) {
					var items = self.recentList.querySelectorAll( '.tk-hd__recent-item' );
					var left = items.length;
					var finish = function () {
						History.write( [] );
						self.renderRecent( false );
						self.idleOrKeep();
					};
					if ( ! left ) {
						finish();
					}
					each( items, function ( item, n ) {
						item.style.transitionDelay = ( n * 40 ) + 'ms';
						collapse( item, function () {
							if ( --left === 0 ) {
								finish();
							}
						} );
					} );
				} else if ( e.target.closest( '[data-tk-hd-more]' ) ) {
					self.renderRecent( true );
				}
			} );
		}

		// پرطرفدار: در سابقه هم بماند
		each( d.querySelectorAll( '.tk-hd__tag' ), function ( tag ) {
			tag.addEventListener( 'click', function () {
				self.remember( tag.getAttribute( 'data-term' ) );
			} );
		} );

		// دسته‌ها (موبایل)
		each( d.querySelectorAll( '.tk-hd__rows button.tk-hd__row' ), function ( row ) {
			row.addEventListener( 'click', function () {
				self.showSub( row.getAttribute( 'data-cat' ) );
			} );
		} );

		// تله‌ی فوکوس
		d.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Tab' ) {
				return;
			}
			var f = Array.prototype.filter.call( d.querySelectorAll( 'a[href], button:not([disabled]), input' ), function ( el ) {
				return el.offsetParent !== null || el === document.activeElement;
			} );
			if ( ! f.length ) {
				return;
			}
			if ( e.shiftKey && document.activeElement === f[ 0 ] ) {
				e.preventDefault();
				f[ f.length - 1 ].focus();
			} else if ( ! e.shiftKey && document.activeElement === f[ f.length - 1 ] ) {
				e.preventDefault();
				f[ 0 ].focus();
			}
		} );
	};

	/** فقط بخش‌های نام‌برده دیده شوند */
	/**
	 * قالب المنتور داخل هدر باید همان زمینه‌ای را داشته باشد که در صفحه دارد:
	 * تایپوگرافی پایه از body (نه از هدر با فونت و اندازهٔ خودش).
	 */
	function bodyType( el ) {
		var cs = window.getComputedStyle( document.body );
		[ 'font-family', 'font-size', 'font-weight', 'letter-spacing', 'color', 'direction', 'text-align' ].forEach( function ( k ) {
			el.style.setProperty( k, cs.getPropertyValue( k ) );
		} );
		// ارتفاع خط به‌صورت نسبت (بدون واحد) تا مثل صفحه با اندازهٔ فونت هر المان مقیاس شود، نه یک px ثابت
		var lh = parseFloat( cs.lineHeight ), fs = parseFloat( cs.fontSize );
		el.style.setProperty( 'line-height', lh && fs ? String( Math.round( lh / fs * 1000 ) / 1000 ) : 'normal' );
	}

	Header.prototype.show = function ( views ) {
		this.view = views[ 0 ] || '';
		this.dlg.classList.remove( 'is-busy' );
		this.dlg.setAttribute( 'data-view', views.join( ' ' ) );
		each( this.dlg.querySelectorAll( '[data-v]' ), function ( el ) {
			el.hidden = views.indexOf( el.getAttribute( 'data-v' ) ) < 0;
		} );
		if ( this.input ) {
			this.input.setAttribute( 'aria-expanded', views.indexOf( 'results' ) > -1 ? 'true' : 'false' );
		}
		// بنر قالب المنتور: اسلایدر و… که پنهان ساخته شده‌اند، اولین نمایش اندازه را دوباره بگیرند
		var tpl = views.indexOf( 'banner' ) > -1 && ! this.tplKick && this.dlg.querySelector( '.tk-hd__banner--tpl' );
		if ( tpl ) {
			this.tplKick = true;
			bodyType( tpl );
			setTimeout( function () {
				window.dispatchEvent( new window.Event( 'resize' ) );
			}, 60 );
		}
	};

	Header.prototype.openDialog = function ( mode, opener ) {
		var d = this.dlg;
		if ( ! d ) {
			return;
		}
		this.closeDrop();
		this.closeMega();
		this.closeSheet( true );
		var wasOpen = isOpen( d );
		this.base = mode;
		d.setAttribute( 'data-mode', mode );
		d.removeAttribute( 'data-dir' );
		if ( ! wasOpen ) {
			this.lastFocus = opener || document.activeElement;
			reveal( d, true );
			this.lock( true );
			this.push();
		}
		if ( this.nav ) {
			this.nav.classList.toggle( 'is-over', mode === 'cats' );
			each( this.nav.querySelectorAll( '[data-tk-hd-open="cats"]' ), function ( b ) {
				b.setAttribute( 'aria-expanded', mode === 'cats' ? 'true' : 'false' );
			} );
		}
		if ( mode === 'cats' && d.querySelector( '[data-v="cats"]' ) ) {
			if ( this.input ) {
				this.input.value = '';
				d.classList.remove( 'is-typing' );
			}
			this.show( [ 'cats' ] );
			this.dlg.querySelector( '.tk-hd__dlg-box' ).scrollTop = 0;
		} else {
			this.onInput();
			if ( this.input && ( ! this.m || mode === 'search' ) ) {
				var input = this.input;
				setTimeout( function () {
					input.focus();
				}, 30 );
			}
		}
	};

	Header.prototype.closeDialog = function ( silent ) {
		var d = this.dlg;
		if ( ! isOpen( d ) ) {
			return;
		}
		if ( ! silent && this.unwind() ) {
			return; // بستن پس از برگشت تاریخچه (onPop)
		}
		reveal( d, false );
		this.lock( false );
		clearTimeout( this.searchT );
		if ( this.abort ) {
			this.abort.abort();
		}
		if ( this.nav ) {
			this.nav.classList.remove( 'is-over' );
			each( this.nav.querySelectorAll( '[aria-expanded]' ), function ( b ) {
				b.setAttribute( 'aria-expanded', 'false' );
			} );
		}
		if ( this.lastFocus && this.lastFocus.focus && ! silent ) {
			this.lastFocus.focus();
		}
	};

	Header.prototype.showSub = function ( i ) {
		var box = this.dlg.querySelector( '[data-v="sub"]' );
		if ( ! box ) {
			return;
		}
		each( box.querySelectorAll( '.tk-hd__sub' ), function ( s ) {
			s.hidden = s.getAttribute( 'data-cat' ) !== String( i );
		} );
		this.dlg.setAttribute( 'data-dir', 'fwd' );
		this.show( [ 'sub' ] );
		this.dlg.querySelector( '.tk-hd__dlg-box' ).scrollTop = 0;
		this.push();
		var first = box.querySelector( '.tk-hd__sub:not([hidden]) a' );
		if ( first && ! this.preview ) {
			first.focus( { preventScroll: true } );
		}
	};

	/* ---------- دکمهٔ برگشت گوشی (موبایل) ---------- */

	Header.prototype.push = function () {
		if ( ! this.m || this.cfg.edit || ! window.history || ! window.history.pushState ) {
			return;
		}
		window.history.pushState( { tkHd: this.id }, '' );
		this.depth++;
	};

	/** true یعنی بستن به onPop سپرده شد */
	Header.prototype.unwind = function () {
		if ( this.depth > 0 ) {
			this.closing = true;
			window.history.go( -this.depth );
			this.depth = 0;
			return true;
		}
		return false;
	};

	Header.prototype.onPop = function () {
		if ( this.closing ) {
			this.closing = false;
			this.closeDialog( true );
			this.closeSheet( true );
			return;
		}
		if ( this.depth <= 0 ) {
			return;
		}
		this.depth--;
		if ( isOpen( this.sheet ) ) {
			this.closeSheet( true );
		} else if ( isOpen( this.dlg ) ) {
			if ( this.view === 'sub' ) {
				this.dlg.setAttribute( 'data-dir', 'back' );
				this.show( [ 'cats' ] );
			} else {
				this.closeDialog( true );
			}
		}
	};

	/* ---------- تایپ و جستجو ---------- */

	Header.prototype.term = function () {
		return this.input ? this.input.value.replace( /\s+/g, ' ' ).trim() : '';
	};

	Header.prototype.onInput = function ( now ) {
		var self = this;
		var q = this.term();
		clearTimeout( this.searchT );
		this.dlg.classList.toggle( 'is-typing', q !== '' );
		if ( q.length < ( this.s.min || 2 ) ) {
			if ( this.abort ) {
				this.abort.abort();
			}
			if ( q === '' && this.base === 'cats' && this.dlg.querySelector( '[data-v="cats"]' ) ) {
				this.show( [ 'cats' ] );
			} else {
				this.idle();
			}
			return;
		}
		if ( this.cache[ q ] ) {
			this.results( this.cache[ q ], q );
			return;
		}
		if ( this.view === 'results' ) {
			// نتیجه‌های قبلی کم‌رنگ می‌مانند تا پنجره نپرد؛ نوار پیشرفت زیر فیلد
			this.dlg.classList.add( 'is-busy' );
		} else {
			this.show( [ 'loading' ] );
		}
		this.searchT = setTimeout( function () {
			self.fetch( q );
		}, now ? 0 : 250 );
	};

	Header.prototype.fetch = function ( q ) {
		var self = this;
		if ( this.cfg.edit ) {
			this.results( this.s.sample || [], q );
			return;
		}
		if ( this.abort ) {
			this.abort.abort();
		}
		var ctrl = window.AbortController ? new window.AbortController() : null;
		this.abort = ctrl;
		var url = this.s.api + ( this.s.api.indexOf( '?' ) > -1 ? '&' : '?' ) + 'q=' + encodeURIComponent( q ) + '&n=' + ( this.s.count || 6 ) + ( this.s.cat ? '&cat=' + this.s.cat.id : '' );
		window.fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: ctrl ? ctrl.signal : undefined } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( String( r.status ) );
				}
				return r.json();
			} )
			.then( function ( data ) {
				var items = Array.isArray( data.items ) ? data.items : [];
				self.cache[ q ] = items;
				if ( self.term() === q ) {
					self.results( items, q );
				}
			}, function ( e ) {
				if ( e && e.name === 'AbortError' ) {
					return;
				}
				if ( self.term() === q && self.resList ) {
					self.resList.tkIds = '';
					self.resList.innerHTML = '<li class="tk-hd__res-error" role="alert">' + esc( ( self.cfg.texts || {} ).error ) + '</li>';
					self.show( [ 'results' ] );
				}
			} );
	};

	Header.prototype.results = function ( items, q ) {
		var self = this;
		if ( ! items.length ) {
			this.show( [ 'empty' ] );
			return;
		}
		var icon = ( this.s.icons || {} ).search || '';
		var base = this.dlg.id || 'tk-hd';
		var html = items.map( function ( it, i ) {
			var cat = it.cat && it.cat.name ? '<span class="tk-hd__res-cat">' + esc( self.s.in ) + ( it.cat.url ? '<a href="' + esc( it.cat.url ) + '">' + esc( it.cat.name ) + '</a>' : ' <span>' + esc( it.cat.name ) + '</span>' ) + '</span>' : '';
			return '<li class="tk-hd__res' + ( i === 0 ? ' is-active' : '' ) + '" id="' + esc( base ) + '-o' + i + '" role="option" aria-selected="' + ( i === 0 ? 'true' : 'false' ) + '" data-url="' + esc( it.url ) + '" style="--i:' + i + '">'
				+ icn( icon, 'tk-hd__res-icon' )
				+ '<a class="tk-hd__res-name" href="' + esc( it.url ) + '">' + highlight( it.name, q ) + '</a>' + cat + '</li>';
		} ).join( '' );
		// همان فهرست؟ دوباره نساز تا ورود پله‌ای بی‌دلیل تکرار نشود
		var ids = items.map( function ( it ) {
			return it.url;
		} ).join( '|' );
		if ( this.resList.tkIds === ids && this.view === 'results' ) {
			each( this.resList.querySelectorAll( '.tk-hd__res-name' ), function ( a, i ) {
				a.innerHTML = highlight( items[ i ].name, q );
			} );
		} else {
			this.resList.innerHTML = html;
			this.resList.tkIds = ids;
		}
		each( this.resList.querySelectorAll( '.tk-hd__res' ), function ( r, i ) {
			r.classList.toggle( 'is-active', i === 0 );
			r.setAttribute( 'aria-selected', i === 0 ? 'true' : 'false' );
		} );
		this.active = 0;
		this.input.setAttribute( 'aria-activedescendant', base + '-o0' );
		var views = [ 'results' ];
		if ( this.renderRecent( false ) ) {
			views.push( 'recent' );
		}
		this.show( views );
	};

	Header.prototype.onKey = function ( e ) {
		var rows = this.resList && this.view === 'results' ? this.resList.querySelectorAll( '.tk-hd__res' ) : [];
		if ( ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) && rows.length ) {
			e.preventDefault();
			this.active = ( ( this.active || 0 ) + ( e.key === 'ArrowDown' ? 1 : -1 ) + rows.length ) % rows.length;
			var self = this;
			each( rows, function ( r, i ) {
				r.classList.toggle( 'is-active', i === self.active );
				r.setAttribute( 'aria-selected', i === self.active ? 'true' : 'false' );
			} );
			this.input.setAttribute( 'aria-activedescendant', rows[ this.active ].id );
			rows[ this.active ].scrollIntoView( { block: 'nearest' } );
		} else if ( e.key === 'Enter' && rows.length && this.moved ) {
			e.preventDefault();
			this.remember( this.input.value );
			window.location.href = rows[ this.active ].getAttribute( 'data-url' );
		}
		if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
			this.moved = true;
		} else if ( e.key !== 'Enter' ) {
			this.moved = false;
		}
	};

	/** نشانی صفحهٔ نتیجه؛ جستجوی محدود به دسته: product_cat همان دسته */
	Header.prototype.resultsUrl = function ( q ) {
		var url = String( this.s.url || '' ).replace( '{q}', encodeURIComponent( q ) );
		if ( this.s.cat && this.s.cat.slug && ! /[?&]product_cat=/.test( url ) ) {
			url += ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + 'product_cat=' + encodeURIComponent( this.s.cat.slug );
		}
		return url;
	};

	/** رفتن به صفحهٔ نتیجه */
	Header.prototype.go = function ( raw ) {
		var q = String( raw || '' ).replace( /\s+/g, ' ' ).trim();
		if ( ! q ) {
			this.input.focus();
			return;
		}
		this.remember( q );
		if ( ! this.cfg.edit ) {
			window.location.href = this.resultsUrl( q );
		}
	};

	Header.prototype.remember = function ( q ) {
		if ( this.s.history && ! this.cfg.edit ) {
			History.add( q, this.s.max );
		}
	};

	Header.prototype.historyList = function () {
		return this.sampleHistory || History.read();
	};

	/** فهرست سابقه؛ more = چند تای بیشتر. true یعنی سابقه‌ای هست */
	Header.prototype.renderRecent = function ( more ) {
		if ( ! this.recentList || ! this.s.history ) {
			return false;
		}
		var list = this.historyList();
		var page = this.s.page || 3;
		this.shown = more ? this.shown + page : Math.max( page, Math.min( this.shown || page, list.length ) );
		var icons = this.s.icons || {};
		var label = ( this.s.labels || {} ).remove || '';
		var html = list.slice( 0, this.shown ).map( function ( q, i ) {
			return '<li class="tk-hd__recent-item" style="--i:' + i + '"><button type="button" class="tk-hd__recent-text" data-q="' + esc( q ) + '">' + icn( icons.history, 'tk-hd__recent-icon' ) + '<span>' + esc( q ) + '</span></button>'
				+ '<button type="button" class="tk-hd__recent-x" data-i="' + i + '" aria-label="' + esc( label ) + '">' + icn( icons.x, 'tk-hd__x-icon' ) + '</button></li>';
		} ).join( '' );
		if ( this.recentList.tkHtml !== html ) {
			this.recentList.innerHTML = html;
			this.recentList.tkHtml = html;
		}
		var btn = this.dlg.querySelector( '[data-tk-hd-more]' );
		if ( btn ) {
			btn.hidden = list.length <= this.shown;
		}
		return list.length > 0;
	};

	/** حالت آرام: اخیر (اگر هست)، وگرنه پرطرفدار و بنر */
	Header.prototype.idle = function () {
		var has = this.renderRecent( false );
		var views = has ? [ 'recent' ] : [];
		if ( ! has || this.s.always ) {
			views.push( 'popular', 'banner' );
		}
		this.show( views );
	};

	Header.prototype.idleOrKeep = function () {
		if ( this.view === 'results' ) {
			var has = this.renderRecent( false );
			this.show( has ? [ 'results', 'recent' ] : [ 'results' ] );
		} else {
			this.idle();
		}
	};

	/* ================= پنل پایین حساب (موبایل) ================= */

	Header.prototype.bindSheet = function () {
		var self = this;
		if ( ! this.sheet ) {
			return;
		}
		each( document.querySelectorAll( '[data-tk-hd-open="sheet"]' ), function ( el ) {
			if ( ! self.root.contains( el ) && ! ( self.nav && self.nav.contains( el ) ) ) {
				return;
			}
			el.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				self.openSheet( el );
			} );
		} );
		each( this.sheet.querySelectorAll( '[data-tk-hd-close]' ), function ( el ) {
			el.addEventListener( 'click', function () {
				self.closeSheet();
			} );
		} );
		this.bindSwipe();
	};

	/** کشیدن پنل به پایین = بستن (با دنبال کردن انگشت و پرتاب) */
	Header.prototype.bindSwipe = function () {
		var self = this;
		var box = this.sheet.querySelector( '.tk-hd__sheet-box' );
		if ( ! box ) {
			return;
		}
		var y0 = null;
		var dy = 0;
		var t0 = 0;
		box.addEventListener( 'touchstart', function ( e ) {
			y0 = box.scrollTop > 0 || e.touches.length > 1 ? null : e.touches[ 0 ].clientY;
			dy = 0;
			t0 = Date.now();
		}, { passive: true } );
		box.addEventListener( 'touchmove', function ( e ) {
			if ( y0 === null ) {
				return;
			}
			var d = e.touches[ 0 ].clientY - y0;
			// بالا کشیدن: کمی مقاومت، پایین: یک‌به‌یک
			dy = d > 0 ? d : d / 6;
			box.classList.add( 'is-drag' );
			self.sheet.classList.add( 'is-dragging' );
			box.style.transform = 'translateY(' + dy + 'px)';
			self.sheet.style.setProperty( '--tk-hd-drag', String( Math.max( 0, Math.min( 1, dy / ( box.offsetHeight || 1 ) ) ) ) );
		}, { passive: true } );
		var end = function () {
			if ( y0 === null ) {
				return;
			}
			y0 = null;
			box.classList.remove( 'is-drag' );
			self.sheet.classList.remove( 'is-dragging' );
			var fling = dy > 30 && dy / Math.max( 1, Date.now() - t0 ) > 0.45;
			var far = dy > ( box.offsetHeight || 1 ) * 0.28;
			self.sheet.style.removeProperty( '--tk-hd-drag' );
			if ( fling || far ) {
				box.style.transform = 'translateY(100%)';
				self.closeSheet();
			} else {
				box.style.transform = '';
			}
			dy = 0;
		};
		box.addEventListener( 'touchend', end );
		box.addEventListener( 'touchcancel', end );
	};

	Header.prototype.openSheet = function ( opener ) {
		if ( ! this.sheet || isOpen( this.sheet ) ) {
			return;
		}
		this.closeDialog( true );
		this.sheetOpener = opener;
		reveal( this.sheet, true );
		this.lock( true );
		this.push();
		if ( opener ) {
			opener.setAttribute( 'aria-expanded', 'true' );
		}
		var first = this.sheet.querySelector( 'a' );
		if ( first && ! this.preview ) {
			first.focus( { preventScroll: true } );
		}
	};

	Header.prototype.closeSheet = function ( silent ) {
		if ( ! isOpen( this.sheet ) ) {
			return;
		}
		if ( ! silent && this.unwind() ) {
			return;
		}
		var box = this.sheet.querySelector( '.tk-hd__sheet-box' );
		reveal( this.sheet, false, function () {
			if ( box ) {
				box.style.transform = '';
			}
		} );
		this.lock( false );
		if ( this.sheetOpener ) {
			this.sheetOpener.setAttribute( 'aria-expanded', 'false' );
			if ( ! silent ) {
				this.sheetOpener.focus();
			}
		}
	};

	/* ================= سبد کوچک ================= */

	Header.prototype.fmt = function ( v ) {
		var f = this.fmtCfg;
		var num = Number( v ) || 0;
		var parts = Math.abs( num ).toFixed( f.decimals || 0 ).split( '.' );
		var whole = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, f.sep === undefined ? ',' : f.sep );
		return digits( ( num < 0 ? '-' : '' ) + whole + ( parts[ 1 ] ? ( f.dsep || '.' ) + parts[ 1 ] : '' ), f.persian );
	};

	Header.prototype.n = function ( v ) {
		return digits( v, this.fmtCfg.persian );
	};

	Header.prototype.money = function ( v ) {
		var cur = this.fmtCfg.currency || '';
		return '<span class="tk-hd__amount">' + esc( this.fmt( v ) ) + '</span>' + ( cur ? ' <span class="tk-hd__cur">' + esc( cur ) + '</span>' : '' );
	};

	/** یک سطر سبد — هم‌ارز Renderer::line در PHP */
	Header.prototype.lineHtml = function ( l ) {
		var k = this.cfg.cart;
		var ic = k.icons || {};
		var lb = k.labels || {};
		var qty = l.qty;
		var mul = k.unit ? 1 : qty;
		var regular = Math.max( l.price, l.regular );
		var sale = regular > l.price;
		var min = Math.max( 1, l.min || 1 );
		var trash = qty - 1 < min;
		var thumb = '<img src="' + esc( l.image ) + '" alt="" loading="lazy" decoding="async">';
		thumb = l.url ? '<a class="tk-hd__thumb" href="' + esc( l.url ) + '" tabindex="-1" aria-hidden="true">' + thumb + '</a>' : '<span class="tk-hd__thumb">' + thumb + '</span>';
		var name = l.url ? '<a class="tk-hd__line-name" href="' + esc( l.url ) + '">' + esc( l.name ) + '</a>' : '<span class="tk-hd__line-name">' + esc( l.name ) + '</span>';
		var was = '';
		if ( k.old && sale ) {
			var pct = regular > 0 ? Math.round( ( regular - l.price ) / regular * 100 ) : 0;
			was = '<div class="tk-hd__was"><del class="tk-hd__old">' + esc( this.fmt( regular * mul ) ) + '</del>'
				+ ( String( k.badge || '' ).trim() && pct > 0 ? '<span class="tk-hd__off">' + esc( String( k.badge ).replace( '{percent}', this.n( pct ) ) ) + '</span>' : '' )
				+ '</div>';
		}
		var max = l.max || 0;
		return '<li class="tk-hd__line" data-key="' + esc( l.key ) + '" data-qty="' + qty + '" data-min="' + min + '" data-max="' + max + '" data-price="' + l.price + '" data-regular="' + regular + '">'
			+ thumb + name
			+ '<div class="tk-hd__qty">'
			+ '<button type="button" class="tk-hd__step tk-hd__step--plus" aria-label="' + esc( lb.plus ) + '"' + ( max > 0 && qty + 1 > max ? ' disabled' : '' ) + '>' + icn( ic.plus, 'tk-hd__step-icon' ) + '</button>'
			+ '<span class="tk-hd__qty-n">' + esc( this.n( qty ) ) + '</span>'
			+ '<button type="button" class="tk-hd__step tk-hd__step--minus' + ( trash ? ' is-trash' : '' ) + '" aria-label="' + esc( trash ? lb.trash : lb.minus ) + '">' + icn( trash ? ic.trash : ic.minus, 'tk-hd__step-icon' ) + '</button>'
			+ '</div>'
			+ '<div class="tk-hd__line-price">' + was + '<div class="tk-hd__now">' + this.money( l.price * mul ) + '</div></div>'
			+ '</li>';
	};

	/** پاسخ Store API ← سطرها و جمع */
	Header.prototype.fromStore = function ( cart ) {
		var self = this;
		var minor = function ( v, m ) {
			return ( Number( v ) || 0 ) / Math.pow( 10, m || 0 );
		};
		var lines = ( cart.items || [] ).map( function ( it ) {
			var p = it.prices || {};
			var m = p.currency_minor_unit;
			var lim = it.quantity_limits || {};
			var price = minor( p.price, m );
			var img = ( it.images && it.images[ 0 ] && ( it.images[ 0 ].thumbnail || it.images[ 0 ].src ) ) || self.cfg.cart.ph || '';
			return {
				key: it.key,
				name: decode( it.name ),
				url: it.permalink || '',
				image: img,
				qty: it.quantity,
				min: lim.minimum || 1,
				max: lim.maximum && lim.maximum < 9999 ? lim.maximum : 0,
				price: price,
				regular: Math.max( price, minor( p.regular_price, m ) ),
			};
		} );
		var t = cart.totals || {};
		return {
			lines: lines,
			total: minor( t.total_price, t.currency_minor_unit ),
			count: this.cfg.cart.mode === 'lines' ? lines.length : ( typeof cart.items_count === 'number' ? cart.items_count : lines.reduce( function ( a, l ) {
				return a + l.qty;
			}, 0 ) ),
		};
	};

	Header.prototype.counters = function () {
		var list = Array.prototype.slice.call( this.root.querySelectorAll( '[data-tk-hd-count]' ) );
		if ( this.nav ) {
			list = list.concat( Array.prototype.slice.call( this.nav.querySelectorAll( '[data-tk-hd-count]' ) ) );
		}
		return list;
	};

	Header.prototype.cartButtons = function () {
		var list = Array.prototype.slice.call( this.root.querySelectorAll( '.tk-hd__cart-btn, .tk-hd__mcart' ) );
		if ( this.nav ) {
			list = list.concat( Array.prototype.slice.call( this.nav.querySelectorAll( '.tk-hd__nav-cart' ) ) );
		}
		return list;
	};

	Header.prototype.paintCount = function ( n ) {
		var self = this;
		var text = this.n( n );
		var prev = this.lastCount;
		this.lastCount = n;
		this.counters().forEach( function ( el ) {
			// نقطهٔ «کالا دارد» (نوار محصول): بی‌عدد؛ فقط با سبد خالی پنهان
			if ( el.hasAttribute( 'data-dot' ) ) {
				if ( el.hidden !== ! n ) {
					el.hidden = ! n;
				}
				el.setAttribute( 'data-n', String( n ) );
				return;
			}
			if ( el.textContent !== text ) {
				el.textContent = text;
				el.classList.remove( 'is-bump' );
				void el.offsetWidth; // eslint-disable-line no-void
				el.classList.add( 'is-bump' );
			}
			el.hidden = ! n && ! self.cfg.cart.zero;
		} );
		// کالای تازه (از هر جای سایت): آیکون سبد تکان می‌خورد
		if ( typeof prev === 'number' && n > prev ) {
			this.cartButtons().forEach( function ( b ) {
				b.classList.remove( 'is-added' );
				void b.offsetWidth; // eslint-disable-line no-void
				b.classList.add( 'is-added' );
			} );
		}
	};

	Header.prototype.paintPill = function ( n ) {
		var pill = this.root.querySelector( '.tk-hd__cart-pop [data-tk-hd-pill]' );
		if ( pill ) {
			pill.textContent = String( this.cfg.cart.pill || '' ).replace( '{n}', this.n( n ) );
		}
	};

	Header.prototype.paintEmpty = function ( empty ) {
		var pop = this.root.querySelector( '.tk-hd__cart-pop' );
		if ( ! pop ) {
			return;
		}
		pop.classList.toggle( 'is-empty', empty );
		pop.querySelector( '.tk-hd__cart-empty' ).hidden = ! empty;
		pop.querySelector( '.tk-hd__cart-foot' ).hidden = empty;
		var pill = pop.querySelector( '[data-tk-hd-pill]' );
		if ( pill ) {
			pill.hidden = empty;
		}
	};

	/** شمارش نرم مبلغ از عدد قبلی به عدد تازه */
	Header.prototype.tween = function ( el, to ) {
		var self = this;
		var from = parseFloat( el.getAttribute( 'data-val' ) );
		el.setAttribute( 'data-val', String( to ) );
		caf( el.tkRaf );
		if ( isNaN( from ) || from === to || ! outMs( el ) ) {
			el.innerHTML = this.money( to );
			return;
		}
		var t0 = null;
		var dur = 520;
		var tick = function ( t ) {
			if ( t0 === null ) {
				t0 = t;
			}
			var k = Math.min( 1, ( t - t0 ) / dur );
			var e = 1 - Math.pow( 1 - k, 4 );
			el.innerHTML = self.money( k < 1 ? from + ( to - from ) * e : to );
			if ( k < 1 ) {
				el.tkRaf = raf( tick );
			}
		};
		el.tkRaf = raf( tick );
	};

	/** تغییر خوش‌بینانهٔ جمع و شمارنده تا پاسخ سرور (که بعد اصلاحش می‌کند) */
	Header.prototype.nudge = function ( money, items ) {
		var pop = this.root.querySelector( '.tk-hd__cart-pop' );
		var tot = pop && pop.querySelector( '[data-tk-hd-total]' );
		var cur = tot ? parseFloat( tot.getAttribute( 'data-val' ) ) : NaN;
		if ( ! isNaN( cur ) ) {
			this.tween( tot, Math.max( 0, cur + money ) );
		}
		if ( typeof this.lastCount === 'number' && items ) {
			var n = Math.max( 0, this.lastCount + items );
			this.paintCount( n );
			this.paintPill( n );
		}
	};

	Header.prototype.syncing = function () {
		var pop = this.root.querySelector( '.tk-hd__cart-pop' );
		if ( pop ) {
			pop.classList.toggle( 'is-syncing', Object.keys( this.pending ).length > 0 || this.removing > 0 );
		}
	};

	/** به‌روزرسانی درجای سطر (فوکوس و عنصرها می‌مانند؛ عدد می‌غلتد) */
	Header.prototype.patchLine = function ( li, d, dir ) {
		var fresh = make( this.lineHtml( d ) );
		[ 'data-qty', 'data-min', 'data-max', 'data-price', 'data-regular' ].forEach( function ( a ) {
			li.setAttribute( a, fresh.getAttribute( a ) );
		} );
		[ '.tk-hd__step--plus', '.tk-hd__step--minus' ].forEach( function ( sel ) {
			var a = li.querySelector( sel );
			var b = fresh.querySelector( sel );
			a.className = b.className;
			a.disabled = b.disabled;
			a.setAttribute( 'aria-label', b.getAttribute( 'aria-label' ) );
			if ( a.innerHTML !== b.innerHTML ) {
				a.innerHTML = b.innerHTML;
			}
		} );
		var n = li.querySelector( '.tk-hd__qty-n' );
		var text = this.n( d.qty );
		if ( n.textContent !== text ) {
			n.innerHTML = dir ? '<span class="tk-hd__roll ' + ( dir > 0 ? 'is-up' : 'is-down' ) + '">' + esc( text ) + '</span>' : esc( text );
		}
		var price = li.querySelector( '.tk-hd__line-price' );
		var np = fresh.querySelector( '.tk-hd__line-price' );
		if ( price.innerHTML !== np.innerHTML ) {
			price.innerHTML = np.innerHTML;
			price.classList.remove( 'is-flash' );
			void price.offsetWidth; // eslint-disable-line no-void
			price.classList.add( 'is-flash' );
		}
		li.tkHtml = this.lineHtml( d );
	};

	/**
	 * کل سبد کوچک از دادهٔ سرور — با کلید سطرها: سطر بی‌تغییر دست نمی‌خورد،
	 * سطر تازه نرم وارد و سطر حذف‌شده نرم جمع می‌شود.
	 */
	Header.prototype.paintCart = function ( view ) {
		var self = this;
		this.paintCount( view.count );
		var pop = this.root.querySelector( '.tk-hd__cart-pop' );
		if ( ! pop ) {
			return;
		}
		var ul = pop.querySelector( '.tk-hd__lines' );
		var animate = isOpen( pop ) && outMs( pop ) > 0;
		var old = {};
		each( ul.querySelectorAll( '.tk-hd__line' ), function ( li ) {
			if ( ! li.classList.contains( 'is-leaving' ) ) {
				old[ li.getAttribute( 'data-key' ) ] = li;
			}
		} );
		var order = Object.keys( old );
		var keys = view.lines.map( function ( l ) {
			return String( l.key );
		} );
		var kept = keys.filter( function ( k ) {
			return old[ k ];
		} );
		var sameOrder = order.filter( function ( k ) {
			return keys.indexOf( k ) > -1;
		} ).join( '\n' ) === kept.join( '\n' );

		// حذف‌شده‌ها
		order.forEach( function ( k ) {
			if ( keys.indexOf( k ) < 0 ) {
				var li = old[ k ];
				delete old[ k ];
				if ( animate ) {
					collapse( li, function () {
						if ( li.parentNode ) {
							li.parentNode.removeChild( li );
						}
					} );
				} else {
					li.parentNode.removeChild( li );
				}
			}
		} );

		var prev = null;
		view.lines.forEach( function ( l ) {
			var p = self.pending[ l.key ];
			var data = p !== undefined ? Object.assign( {}, l, { qty: p } ) : l;
			var html = self.lineHtml( data );
			var li = old[ l.key ];
			if ( li ) {
				if ( li.tkHtml !== html ) {
					if ( li.contains( document.activeElement ) ) {
						var was = parseInt( li.getAttribute( 'data-qty' ), 10 ) || 0;
						self.patchLine( li, data, data.qty === was ? 0 : ( data.qty > was ? 1 : -1 ) );
					} else {
						var fresh = make( html );
						fresh.tkHtml = html;
						li.parentNode.replaceChild( fresh, li );
						li = fresh;
					}
				}
			} else {
				li = make( html );
				li.tkHtml = html;
				if ( animate ) {
					li.classList.add( 'is-new' );
				}
				if ( sameOrder ) {
					ul.insertBefore( li, prev ? prev.nextSibling : ul.firstChild );
				}
			}
			if ( ! sameOrder ) {
				ul.appendChild( li );
			}
			prev = li;
		} );

		this.paintEmpty( ! view.lines.length );
		this.paintPill( view.count );
		this.tween( pop.querySelector( '[data-tk-hd-total]' ), view.total );
	};

	Header.prototype.bindCart = function () {
		var self = this;
		var k = this.cfg.cart;
		if ( ! k ) {
			return;
		}
		var badge = this.root.querySelector( '[data-tk-hd-count]' );
		this.lastCount = badge ? parseInt( badge.getAttribute( 'data-n' ), 10 ) || 0 : undefined;
		var store = window.tektoCart;
		this.store = store;
		if ( store && k.store && k.store.api ) {
			store.setup( k.store );
			store.on( function () {
				if ( store.raw ) {
					self.paintCart( self.fromStore( store.raw ) );
				}
			} );
			// صفحهٔ کش‌شده: سبد واقعی با هش کوکی ووکامرس فرق دارد
			var pop = this.root.querySelector( '.tk-hd__cart-pop' );
			var hash = pop ? pop.getAttribute( 'data-hash' ) : k.hash;
			if ( String( hash || '' ) !== cookie( 'woocommerce_cart_hash' ) ) {
				store.refresh();
			}
		}
		var pop2 = this.root.querySelector( '.tk-hd__cart-pop' );
		if ( ! pop2 ) {
			return;
		}
		pop2.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.tk-hd__step' );
			if ( ! btn || btn.disabled ) {
				return;
			}
			var li = btn.closest( '.tk-hd__line' );
			self.step( li, btn.classList.contains( 'tk-hd__step--plus' ) ? 1 : -1 );
		} );
	};

	Header.prototype.lineData = function ( li ) {
		return {
			key: li.getAttribute( 'data-key' ),
			qty: parseInt( li.getAttribute( 'data-qty' ), 10 ) || 1,
			min: parseInt( li.getAttribute( 'data-min' ), 10 ) || 1,
			max: parseInt( li.getAttribute( 'data-max' ), 10 ) || 0,
			price: parseFloat( li.getAttribute( 'data-price' ) ) || 0,
			regular: parseFloat( li.getAttribute( 'data-regular' ) ) || 0,
			name: ( li.querySelector( '.tk-hd__line-name' ) || {} ).textContent || '',
			url: ( li.querySelector( 'a.tk-hd__line-name' ) || { getAttribute: function () {
				return '';
			} } ).getAttribute( 'href' ) || '',
			image: ( li.querySelector( '.tk-hd__thumb img' ) || { getAttribute: function () {
				return '';
			} } ).getAttribute( 'src' ) || '',
		};
	};

	Header.prototype.step = function ( li, dir ) {
		var self = this;
		var d = this.lineData( li );
		var next = d.qty + dir;
		if ( dir < 0 && next < d.min ) {
			this.removeLine( li, d );
			return;
		}
		if ( d.max && next > d.max ) {
			return;
		}
		this.pending[ d.key ] = next;
		// خوش‌بینانه: همان سطر درجا، جمع و شمارنده هم‌زمان
		this.patchLine( li, Object.assign( {}, d, { qty: next } ), dir );
		this.nudge( dir * d.price, this.cfg.cart.mode === 'lines' ? 0 : dir );
		if ( this.cfg.edit || ! this.store || ! this.store.api ) {
			delete this.pending[ d.key ];
			return;
		}
		this.syncing();
		clearTimeout( this.timers[ d.key ] );
		this.timers[ d.key ] = setTimeout( function () {
			var want = self.pending[ d.key ];
			self.store.update( d.key, want ).then( function () {
				if ( self.pending[ d.key ] === want ) {
					delete self.pending[ d.key ];
				}
				self.syncing();
			}, function () {
				delete self.pending[ d.key ];
				self.syncing();
				if ( self.store.raw ) {
					self.paintCart( self.fromStore( self.store.raw ) );
				}
			} );
		}, 400 );
	};

	Header.prototype.removeLine = function ( li, d ) {
		var self = this;
		if ( li.tkGone ) {
			return;
		}
		li.tkGone = true;
		delete this.pending[ d.key ];
		clearTimeout( this.timers[ d.key ] );
		this.nudge( -d.price * d.qty, this.cfg.cart.mode === 'lines' ? -1 : -d.qty );
		var ul = li.parentNode;
		collapse( li, function () {
			if ( li.parentNode ) {
				li.parentNode.removeChild( li );
			}
			if ( ul && ! ul.querySelector( '.tk-hd__line:not(.is-leaving)' ) ) {
				self.paintEmpty( true );
			}
		} );
		if ( this.cfg.edit || ! this.store || ! this.store.api ) {
			return;
		}
		this.removing = ( this.removing || 0 ) + 1;
		this.syncing();
		var settle = function () {
			self.removing--;
			self.syncing();
		};
		this.store.remove( d.key ).then( settle, function () {
			settle();
			if ( self.store.raw ) {
				self.paintCart( self.fromStore( self.store.raw ) );
			}
		} );
	};

	/* ================= متن چرخشی فیلد هدر ================= */

	/**
	 * متن فیلد هدر: چرخش بین متن راهنما و عبارت‌های پرطرفدار، و جایگزینی
	 * با «برای جستجو کلیک کنید» هنگام نگه داشتن نشانگر یا فوکوس (با همان
	 * انیمیشن غلتیدن؛ برگشت به سمت مخالف).
	 */
	Header.prototype.bindRotate = function () {
		var self = this;
		var s = this.cfg.search || {};
		var list = s.rotate || [];
		var hint = s.hint || '';
		var fields = this.root.querySelectorAll( '.tk-hd__field-text' );
		var rotate = list.length > 1 && ! REDUCED.matches && this.cfg.motion;
		if ( ! fields.length || this.cfg.edit || ( ! rotate && ! hint ) ) {
			return;
		}
		var i = 0;
		each( fields, function ( f ) {
			var btn = f.parentNode;
			var base = f.textContent;
			var on = false;
			// متن اختصاصی (نوار فروشگاه، مثل «جستجو در {cat}») نمی‌چرخد؛ فقط راهنمای هاور
			f.tkFixed = !! f.querySelector( '[data-fixed]' );
			var cur = function () {
				return rotate && ! f.tkFixed ? list[ i ] : base;
			};
			var enter = function () {
				if ( on || ! hint ) {
					on = true;
					return;
				}
				on = true;
				self.swapText( f, hint, self.cfg.motion && ! REDUCED.matches, false, true );
			};
			var leave = function () {
				if ( ! on || btn.matches( ':hover' ) || document.activeElement === btn ) {
					return;
				}
				on = false;
				if ( hint ) {
					self.swapText( f, cur(), self.cfg.motion && ! REDUCED.matches, true );
				}
			};
			f.tkHover = function () {
				return on;
			};
			if ( rotate && ! f.tkFixed ) {
				btn.setAttribute( 'aria-label', list[ 0 ] );
			}
			btn.addEventListener( 'pointerenter', enter );
			btn.addEventListener( 'focus', enter );
			btn.addEventListener( 'pointerleave', function () {
				// :hover در لحظهٔ pointerleave هنوز ممکن است برقرار باشد
				setTimeout( leave, 0 );
			} );
			btn.addEventListener( 'blur', function () {
				setTimeout( leave, 0 );
			} );
		} );
		if ( ! rotate ) {
			return;
		}
		this.rotateT = setInterval( function () {
			if ( document.hidden || isOpen( self.dlg ) ) {
				return;
			}
			var busy = false;
			each( fields, function ( f ) {
				busy = busy || f.tkHover();
			} );
			if ( busy ) {
				return;
			}
			i = ( i + 1 ) % list.length;
			each( fields, function ( f ) {
				if ( f.tkFixed ) {
					return;
				}
				f.parentNode.setAttribute( 'aria-label', list[ i ] );
				self.swapText( f, list[ i ], !! f.offsetParent );
			} );
		}, s.rotate_ms || 3200 );
	};

	/**
	 * @param {boolean} back  غلتیدن رو به پایین (برگشت)
	 * @param {boolean} isHint متن راهنمای هاور (رنگ جدا)
	 */
	Header.prototype.swapText = function ( f, text, animate, back, isHint ) {
		var cls = 'tk-hd__ph' + ( isHint ? ' is-hint' : '' );
		if ( ! animate ) {
			f.innerHTML = '<span class="' + cls + '">' + esc( text ) + '</span>';
			return;
		}
		each( f.querySelectorAll( '.tk-hd__ph.is-leave' ), function ( x ) {
			x.parentNode.removeChild( x );
		} );
		var old = f.querySelector( '.tk-hd__ph' );
		var n = document.createElement( 'span' );
		n.className = cls + ' is-enter' + ( back ? ' is-back' : '' );
		n.textContent = text;
		f.appendChild( n );
		if ( old ) {
			old.className = old.className.replace( / ?is-(enter|back)/g, '' ) + ' is-leave' + ( back ? ' is-back' : '' );
			setTimeout( function () {
				if ( old.parentNode ) {
					old.parentNode.removeChild( old );
				}
			}, 600 );
		}
	};

	/* ================= نوار پایین: پنهان با اسکرول به پایین ================= */

	Header.prototype.bindNav = function () {
		var self = this;
		if ( ! this.nav || ! ( this.cfg.nav || {} ).autohide || this.cfg.edit ) {
			return;
		}
		var last = window.pageYOffset || 0;
		var busy = false;
		window.addEventListener( 'scroll', function () {
			if ( busy ) {
				return;
			}
			busy = true;
			raf( function () {
				busy = false;
				var y = window.pageYOffset || 0;
				var dy = y - last;
				if ( Math.abs( dy ) < 8 ) {
					return;
				}
				last = y;
				var doc = document.documentElement;
				var end = window.innerHeight + y >= doc.scrollHeight - 24;
				var away = dy > 0 && y > 120 && ! end && ! doc.classList.contains( 'tk-hd-lock' );
				if ( self.nav.classList.contains( 'is-away' ) !== away ) {
					self.nav.classList.toggle( 'is-away', away );
					doc.classList.toggle( 'tk-hd-nav-away', away );
				}
			} );
		}, { passive: true } );
	};

	/* ================= نوار محصول: چسبیدن بالای صفحه با اسکرول ================= */

	/**
	 * از لحظه‌ای که هدر از بالای صفحه بالاتر رفت، نوار موبایل محصول fixed و
	 * تمام‌عرض می‌شود (اندازه‌های «حالت چسبیده»: ۴۸ پیکسل، خط ممتد زیر)؛ خود
	 * ویجت قدِ قبلی‌اش را نگه می‌دارد تا صفحه نپرد. هم‌زمان (نه در فریم بعد)
	 * روی html کلاس tk-hd-is-stuck و رویداد tekto:header-stick، تا «منوی
	 * بخش‌ها» در همان فریم درست زیرش بنشیند. sticky خودِ CSS کار نمی‌کرد:
	 * ظرف هدر هم‌قد خودش است.
	 */
	Header.prototype.bindStick = function () {
		var bar = this.root.querySelector( '.tk-hd__bar--product' );
		if ( ! bar || ! this.cfg.stick ) {
			return;
		}
		var root = this.root;
		var doc = document.documentElement;
		var on = false;
		var check = function () {
			var want = ( window.pageYOffset || 0 ) > 0 && root.getBoundingClientRect().top < 0 && window.getComputedStyle( bar ).display !== 'none';
			if ( want === on ) {
				return;
			}
			if ( want ) {
				root.style.minHeight = root.offsetHeight + 'px';
			}
			on = want;
			bar.classList.toggle( 'is-stuck', on );
			root.classList.toggle( 'is-stuck', on );
			if ( ! on ) {
				root.style.minHeight = '';
			}
			doc.classList.toggle( 'tk-hd-is-stuck', on );
			window.dispatchEvent( new CustomEvent( 'tekto:header-stick', { detail: { stuck: on } } ) );
		};
		window.addEventListener( 'scroll', check, { passive: true } );
		window.addEventListener( 'resize', check );
		check();
	};

	/* ================= ✕ نوار محصول/فروشگاه: صفحهٔ قبلی مرورگر ================= */

	/** صفحهٔ قبلی همین سایت است (نه ورود مستقیم، لینک بیرونی یا زبانهٔ تازه) */
	function canGoBack() {
		var ref = document.referrer;
		if ( ! ref || ! window.history || window.history.length < 2 ) {
			return false;
		}
		try {
			var u = new URL( ref );
			return u.origin === window.location.origin && u.href.split( '#' )[ 0 ] !== window.location.href.split( '#' )[ 0 ];
		} catch ( e ) {
			return false;
		}
	}

	Header.prototype.bindBack = function () {
		var self = this;
		each( this.root.querySelectorAll( '[data-tk-hd-back]' ), function ( a ) {
			a.addEventListener( 'click', function ( e ) {
				if ( self.cfg.edit ) {
					e.preventDefault();
					return;
				}
				if ( a.getAttribute( 'data-tk-hd-back' ) === 'link' || e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0 || ! canGoBack() ) {
					return; // href = دستهٔ محصول / دستهٔ والد / فروشگاه
				}
				e.preventDefault();
				a.classList.add( 'is-going' );
				var href = a.href;
				var left = false;
				var gone = function () {
					left = true;
				};
				window.addEventListener( 'pagehide', gone, { once: true } );
				window.addEventListener( 'popstate', gone, { once: true } );
				window.history.back();
				// مرورگری که برگشت را نادیده گرفت (تاریخچهٔ بریده): مقصد جایگزین
				setTimeout( function () {
					if ( ! left ) {
						window.location.href = href;
					}
				}, 700 );
			} );
		} );
		// برگشت از bfcache: حالت «در حال رفتن» نماند
		window.addEventListener( 'pageshow', function () {
			each( self.root.querySelectorAll( '[data-tk-hd-back].is-going' ), function ( a ) {
				a.classList.remove( 'is-going' );
			} );
		} );
	};

	/*
	 * هماهنگی با لایه‌های دیگر سایت (پنل فیلتر و ترتیب موبایل، پنجره‌های
	 * قالب…): هر لایه‌ای که اسکرول صفحه را قفل کند، نوار پایین کنار می‌رود و
	 * با بسته شدنش برمی‌گردد. لایه‌های خود هدر (tk-hd-lock) نوار را لازم دارند.
	 */
	Header.prototype.bindYield = function () {
		var nav = this.nav;
		if ( ! nav || this.cfg.edit || ! window.MutationObserver ) {
			return;
		}
		var html = document.documentElement;
		var check = function () {
			var locked = ( html.style.overflow === 'hidden' || ( document.body && document.body.style.overflow === 'hidden' ) ) && ! html.classList.contains( 'tk-hd-lock' );
			if ( nav.classList.contains( 'is-yield' ) !== locked ) {
				nav.classList.toggle( 'is-yield', locked );
				html.classList.toggle( 'tk-hd-nav-yield', locked );
			}
		};
		var mo = new MutationObserver( check );
		mo.observe( html, { attributes: true, attributeFilter: [ 'style', 'class' ] } );
		if ( document.body ) {
			mo.observe( document.body, { attributes: true, attributeFilter: [ 'style' ] } );
		}
		check();
	};

	/* ================= حالت‌های ویرایشگر ================= */

	Header.prototype.showState = function ( state ) {
		var self = this;
		var sample = [ 'آداپتور ۱۲ ولت', 'منبع تغذیه ۱۲ ولت', 'هویه لحیم‌کاری' ];
		var typed = function ( text ) {
			self.input.value = text;
			self.dlg.classList.add( 'is-typing' );
		};
		switch ( state ) {
			case 'mega':
				this.openMega();
				break;
			case 'cart':
			case 'cart_empty':
				var c = this.root.querySelector( '.tk-hd__cart' );
				if ( c && c.querySelector( '.tk-hd__pop' ) ) {
					this.showDrop( c );
				}
				break;
			case 'account':
				var a = this.root.querySelector( '.tk-hd__acc' );
				if ( a && a.querySelector( '.tk-hd__pop' ) ) {
					this.showDrop( a );
				}
				break;
			case 'm_cats':
				this.openDialog( 'cats' );
				break;
			case 'm_sub':
				this.openDialog( 'cats' );
				var first = this.dlg && this.dlg.querySelector( 'button.tk-hd__row' );
				if ( first ) {
					this.showSub( first.getAttribute( 'data-cat' ) );
				}
				break;
			default:
				if ( state.indexOf( 'search' ) !== 0 || ! this.input ) {
					return;
				}
				this.sampleHistory = state === 'search' ? [] : sample;
				this.openDialog( 'search' );
				if ( state === 'search_loading' ) {
					typed( 'آداپتور ۱۲ و ...' );
					this.show( [ 'loading' ] );
				} else if ( state === 'search_results' ) {
					typed( 'مولتی متر د ...' );
					this.results( this.s.sample || [], '' );
				} else if ( state === 'search_empty' ) {
					typed( 'مولتی‌متر دیجیتال مدل DT9205A' );
					this.show( [ 'empty' ] );
				}
		}
	};

	/* ================= راه‌اندازی ================= */

	function init( scope ) {
		each( ( scope || document ).querySelectorAll( '.tk-hd[data-tk-hd]' ), function ( root ) {
			if ( ! root.tkHd ) {
				root.tkHd = new Header( root );
			}
		} );
	}

	window.tektoHeader = { init: init, Header: Header, History: History };

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-site-header.default', function ( $el ) {
				init( $el[ 0 ] || $el );
			} );
		}
	} );
}() );

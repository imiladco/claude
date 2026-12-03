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
		if ( this.sheet && ! this.sheet.hidden ) {
			this.closeSheet();
		} else if ( this.dlg && ! this.dlg.hidden ) {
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

	/** فلش کوچک لایه زیر وسط دکمه */
	function caret( pop, target, fromStart ) {
		var p = pop.getBoundingClientRect();
		var b = target.getBoundingClientRect();
		if ( ! p.width || ! b.width ) {
			return;
		}
		var center = b.left + b.width / 2;
		var rtl = window.getComputedStyle( pop ).direction !== 'ltr';
		// inset-inline-end در راست‌به‌چپ = چپ
		var v = fromStart === rtl ? p.right - center - 8 : center - p.left - 8;
		pop.style.setProperty( '--tk-hd-caret', Math.max( 8, Math.round( v ) ) + 'px' );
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

		each( this.mega.querySelectorAll( '.tk-hd__chip' ), function ( chip ) {
			var i = chip.getAttribute( 'data-cat' );
			chip.addEventListener( 'pointerenter', function ( e ) {
				if ( e.pointerType === 'mouse' ) {
					clearTimeout( self.chipT );
					self.chipT = setTimeout( function () {
						self.activate( i );
					}, 60 );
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
		this.mega.hidden = false;
		this.catsBtn.setAttribute( 'aria-expanded', 'true' );
		caret( this.mega, this.catsBtn.querySelector( '.tk-hd__cats-label' ) || this.catsBtn, true );
	};

	Header.prototype.closeMega = function () {
		if ( ! this.mega || ! this.megaOpen ) {
			return;
		}
		this.megaOpen = false;
		this.mega.hidden = true;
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
		pop.hidden = false;
		this.openDrop = drop;
		each( drop.querySelectorAll( '[aria-expanded]' ), function ( el ) {
			el.setAttribute( 'aria-expanded', 'true' );
		} );
		caret( pop, drop.querySelector( '.tk-hd__btn' ) || drop, false );
	};

	Header.prototype.closeDrop = function () {
		var drop = this.openDrop;
		if ( ! drop ) {
			return;
		}
		this.openDrop = null;
		drop.querySelector( '.tk-hd__pop' ).hidden = true;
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
				if ( d && ! d.hidden && self.base === mode && mode === 'cats' ) {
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
					var list = History.read();
					list.splice( +x.getAttribute( 'data-i' ), 1 );
					History.write( list );
					self.renderRecent( false );
					self.idleOrKeep();
				} else if ( t ) {
					self.input.value = t.getAttribute( 'data-q' );
					self.onInput( true );
					self.input.focus();
				} else if ( e.target.closest( '[data-tk-hd-clear]' ) ) {
					History.write( [] );
					self.renderRecent( false );
					self.idleOrKeep();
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
	Header.prototype.show = function ( views ) {
		this.view = views[ 0 ] || '';
		each( this.dlg.querySelectorAll( '[data-v]' ), function ( el ) {
			el.hidden = views.indexOf( el.getAttribute( 'data-v' ) ) < 0;
		} );
		if ( this.input ) {
			this.input.setAttribute( 'aria-expanded', views.indexOf( 'results' ) > -1 ? 'true' : 'false' );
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
		var wasOpen = ! d.hidden;
		this.base = mode;
		d.setAttribute( 'data-mode', mode );
		if ( ! wasOpen ) {
			this.lastFocus = opener || document.activeElement;
			d.hidden = false;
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
		if ( ! d || d.hidden ) {
			return;
		}
		if ( ! silent && this.unwind() ) {
			return; // بستن پس از برگشت تاریخچه (onPop)
		}
		d.hidden = true;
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
		if ( this.sheet && ! this.sheet.hidden ) {
			this.closeSheet( true );
		} else if ( this.dlg && ! this.dlg.hidden ) {
			if ( this.view === 'sub' ) {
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
		this.show( [ 'loading' ] );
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
		var url = this.s.api + ( this.s.api.indexOf( '?' ) > -1 ? '&' : '?' ) + 'q=' + encodeURIComponent( q ) + '&n=' + ( this.s.count || 6 );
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
		this.resList.innerHTML = items.map( function ( it, i ) {
			var cat = it.cat && it.cat.name ? '<span class="tk-hd__res-cat">' + esc( self.s.in ) + ( it.cat.url ? '<a href="' + esc( it.cat.url ) + '">' + esc( it.cat.name ) + '</a>' : ' <span>' + esc( it.cat.name ) + '</span>' ) + '</span>' : '';
			return '<li class="tk-hd__res' + ( i === 0 ? ' is-active' : '' ) + '" id="' + esc( base ) + '-o' + i + '" role="option" aria-selected="' + ( i === 0 ? 'true' : 'false' ) + '" data-url="' + esc( it.url ) + '">'
				+ '<span class="tk-icon tk-hd__res-icon" aria-hidden="true">' + icon + '</span>'
				+ '<a class="tk-hd__res-name" href="' + esc( it.url ) + '">' + esc( it.name ) + '</a>' + cat + '</li>';
		} ).join( '' );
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

	/** رفتن به صفحهٔ نتیجه */
	Header.prototype.go = function ( raw ) {
		var q = String( raw || '' ).replace( /\s+/g, ' ' ).trim();
		if ( ! q ) {
			this.input.focus();
			return;
		}
		this.remember( q );
		if ( ! this.cfg.edit ) {
			window.location.href = String( this.s.url || '' ).replace( '{q}', encodeURIComponent( q ) );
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
		this.recentList.innerHTML = list.slice( 0, this.shown ).map( function ( q, i ) {
			return '<li class="tk-hd__recent-item"><button type="button" class="tk-hd__recent-text" data-q="' + esc( q ) + '"><span class="tk-icon tk-hd__recent-icon" aria-hidden="true">' + ( icons.history || '' ) + '</span><span>' + esc( q ) + '</span></button>'
				+ '<button type="button" class="tk-hd__recent-x" data-i="' + i + '" aria-label="' + esc( label ) + '">' + ( icons.x || '' ) + '</button></li>';
		} ).join( '' );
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
	};

	Header.prototype.openSheet = function ( opener ) {
		if ( ! this.sheet || ! this.sheet.hidden ) {
			return;
		}
		this.closeDialog( true );
		this.sheetOpener = opener;
		this.sheet.hidden = false;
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
		if ( ! this.sheet || this.sheet.hidden ) {
			return;
		}
		if ( ! silent && this.unwind() ) {
			return;
		}
		this.sheet.hidden = true;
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
			+ '<button type="button" class="tk-hd__step tk-hd__step--plus" aria-label="' + esc( lb.plus ) + '"' + ( max > 0 && qty + 1 > max ? ' disabled' : '' ) + '>' + ( ic.plus || '' ) + '</button>'
			+ '<span class="tk-hd__qty-n">' + esc( this.n( qty ) ) + '</span>'
			+ '<button type="button" class="tk-hd__step tk-hd__step--minus' + ( trash ? ' is-trash' : '' ) + '" aria-label="' + esc( trash ? lb.trash : lb.minus ) + '">' + ( trash ? ic.trash : ic.minus ) + '</button>'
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

	Header.prototype.paintCount = function ( n ) {
		var self = this;
		var text = this.n( n );
		this.counters().forEach( function ( el ) {
			if ( el.textContent !== text ) {
				el.textContent = text;
				el.classList.remove( 'is-bump' );
				void el.offsetWidth; // eslint-disable-line no-void
				el.classList.add( 'is-bump' );
			}
			el.hidden = ! n && ! self.cfg.cart.zero;
		} );
	};

	/** کل سبد کوچک از دادهٔ سرور */
	Header.prototype.paintCart = function ( view ) {
		var self = this;
		this.paintCount( view.count );
		var pop = this.root.querySelector( '.tk-hd__cart-pop' );
		if ( ! pop ) {
			return;
		}
		var keep = {};
		each( pop.querySelectorAll( '.tk-hd__line' ), function ( li ) {
			keep[ li.getAttribute( 'data-key' ) ] = li;
		} );
		pop.querySelector( '.tk-hd__lines' ).innerHTML = view.lines.map( function ( l ) {
			var p = self.pending[ l.key ];
			return self.lineHtml( p !== undefined ? Object.assign( {}, l, { qty: p } ) : l );
		} ).join( '' );
		var empty = ! view.lines.length;
		pop.classList.toggle( 'is-empty', empty );
		pop.querySelector( '.tk-hd__cart-empty' ).hidden = ! empty;
		pop.querySelector( '.tk-hd__cart-foot' ).hidden = empty;
		var pill = pop.querySelector( '[data-tk-hd-pill]' );
		if ( pill ) {
			pill.hidden = empty;
			pill.textContent = String( this.cfg.cart.pill || '' ).replace( '{n}', this.n( view.count ) );
		}
		pop.querySelector( '[data-tk-hd-total]' ).innerHTML = this.money( view.total );
	};

	Header.prototype.bindCart = function () {
		var self = this;
		var k = this.cfg.cart;
		if ( ! k ) {
			return;
		}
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
		// خوش‌بینانه: همان سطر با تعداد تازه
		var tmp = document.createElement( 'ul' );
		tmp.innerHTML = this.lineHtml( Object.assign( d, { qty: next } ) );
		var fresh = tmp.firstChild;
		li.parentNode.replaceChild( fresh, li );
		fresh.querySelector( dir > 0 ? '.tk-hd__step--plus' : '.tk-hd__step--minus' ).focus( { preventScroll: true } );
		if ( this.cfg.edit || ! this.store || ! this.store.api ) {
			delete this.pending[ d.key ];
			return;
		}
		clearTimeout( this.timers[ d.key ] );
		this.timers[ d.key ] = setTimeout( function () {
			var want = self.pending[ d.key ];
			self.store.update( d.key, want ).then( function () {
				if ( self.pending[ d.key ] === want ) {
					delete self.pending[ d.key ];
				}
			}, function () {
				delete self.pending[ d.key ];
				if ( self.store.raw ) {
					self.paintCart( self.fromStore( self.store.raw ) );
				}
			} );
		}, 400 );
	};

	Header.prototype.removeLine = function ( li, d ) {
		var self = this;
		li.classList.add( 'is-busy' );
		if ( this.cfg.edit || ! this.store || ! this.store.api ) {
			li.parentNode.removeChild( li );
			return;
		}
		delete this.pending[ d.key ];
		this.store.remove( d.key ).then( null, function () {
			li.classList.remove( 'is-busy' );
			if ( self.store.raw ) {
				self.paintCart( self.fromStore( self.store.raw ) );
			}
		} );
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

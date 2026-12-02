/**
 * مرتب‌سازی فهرست — پنل انتخاب با انیمیشن، همگام با فهرست (بی‌رفرش).
 *
 *  - دکمه: کلیک / Enter / Space / ↓ باز می‌کند؛ فوکوس روی فهرست گزینه‌ها
 *    (listbox با aria-activedescendant).
 *  - کیبورد: ↑↓، Home/End، تایپ حرف اول، Enter انتخاب، Esc بستن، Tab بیرون.
 *  - هایلایت لغزان پشت گزینهٔ زیر نشانگر یا کیبورد.
 *  - موبایل (اختیاری): پنل از پایین صفحه، با کشیدن به پایین بسته می‌شود.
 *  - انتخاب: مقدار دکمه با انیمیشن عوض می‌شود، پنل بسته و فهرست با همان
 *    نشانیِ گزینه (فیلترها می‌مانند، صفحه ۱) بی‌رفرش بار می‌شود.
 *  - بدون جاوااسکریپت: هر گزینه یک لینک معمولی است.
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

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	function normalize( t ) {
		return String( t ).replace( /‌/g, '' ).replace( /[يى]/g, 'ی' ).replace( /ك/g, 'ک' ).trim().toLowerCase();
	}

	var raf = window.requestAnimationFrame ? window.requestAnimationFrame.bind( window ) : function ( f ) {
		return setTimeout( f, 16 );
	};

	function Sort( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-so' ), {} );
		this.trigger = root.querySelector( '.tk-so__trigger' );
		this.panel = root.querySelector( '.tk-so__panel' );
		this.list = root.querySelector( '.tk-so__list' );
		this.options = Array.prototype.slice.call( root.querySelectorAll( '.tk-so__option' ) );
		this.index = -1;
		this.typed = '';
		this.typedAt = 0;
		this.timer = 0;
		root.classList.add( 'is-js' );
		this.bind();
	}

	Sort.prototype.isOpen = function () {
		return this.root.classList.contains( 'is-open' );
	};

	Sort.prototype.active = function () {
		for ( var i = 0; i < this.options.length; i++ ) {
			if ( this.options[ i ].classList.contains( 'is-active' ) ) {
				return i;
			}
		}
		return 0;
	};

	Sort.prototype.bind = function () {
		var self = this;
		var root = this.root;

		if ( this.trigger ) {
			this.trigger.addEventListener( 'click', function () {
				if ( self.isOpen() ) {
					self.close( true );
				} else {
					self.open();
				}
			} );
			this.trigger.addEventListener( 'keydown', function ( e ) {
				if ( [ 'ArrowDown', 'ArrowUp' ].indexOf( e.key ) > -1 ) {
					e.preventDefault();
					self.open();
				}
			} );
		}

		this.list.addEventListener( 'keydown', function ( e ) {
			self.key( e );
		} );

		this.options.forEach( function ( o, i ) {
			o.addEventListener( 'pointermove', function () {
				if ( self.index !== i ) {
					self.highlight( i );
				}
			} );
			o.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				self.select( i );
			} );
		} );
		this.list.addEventListener( 'pointerleave', function () {
			if ( self.isOpen() || ! self.trigger ) {
				self.highlight( self.trigger ? self.active() : -1 );
			}
		} );

		var close = root.querySelector( '.tk-so__close' );
		if ( close ) {
			close.addEventListener( 'click', function () {
				self.close( true );
			} );
		}
		var backdrop = root.querySelector( '.tk-so__backdrop' );
		if ( backdrop ) {
			backdrop.addEventListener( 'click', function () {
				self.close( true );
			} );
		}
		this.outside = function ( e ) {
			if ( self.isOpen() && ! root.contains( e.target ) ) {
				self.close( false );
			}
		};
		document.addEventListener( 'pointerdown', this.outside );
		this.drag();
	};

	/** باز کردن: کشویی (بالا/پایین بسته به جا) یا پنل پایین صفحه */
	Sort.prototype.open = function () {
		if ( ! this.trigger || this.isOpen() ) {
			return;
		}
		var root = this.root;
		clearTimeout( this.timer );
		var sheet = this.cfg.mobile === 'always' || ( this.cfg.mobile === 'sheet' && window.matchMedia && window.matchMedia( '(max-width: 767px)' ).matches );
		root.classList.toggle( 'is-sheet', sheet );
		root.classList.remove( 'is-up' );
		if ( ! sheet && this.panel ) {
			var r = this.trigger.getBoundingClientRect();
			var h = this.panel.offsetHeight || 260;
			var below = window.innerHeight - r.bottom;
			root.classList.toggle( 'is-up', below < h + 16 && r.top > below );
		}
		void this.panel.offsetWidth; // حالت شروع انیمیشن ثبت شود
		root.classList.add( 'is-open' );
		this.trigger.setAttribute( 'aria-expanded', 'true' );
		if ( sheet ) {
			document.documentElement.classList.add( 'tk-so-locked' );
			this.lock = document.documentElement.style.overflow;
			document.documentElement.style.overflow = 'hidden';
		}
		this.list.classList.add( 'no-glide-anim' );
		this.highlight( this.active() );
		var list = this.list;
		raf( function () {
			raf( function () {
				list.classList.remove( 'no-glide-anim' );
			} );
		} );
		try {
			this.list.focus( { preventScroll: true } );
		} catch ( e ) {}
	};

	Sort.prototype.close = function ( focusTrigger ) {
		if ( ! this.isOpen() ) {
			return;
		}
		var root = this.root;
		root.classList.remove( 'is-open' );
		root.style.removeProperty( '--tk-so-drag' );
		this.trigger.setAttribute( 'aria-expanded', 'false' );
		this.list.removeAttribute( 'aria-activedescendant' );
		if ( root.classList.contains( 'is-sheet' ) ) {
			document.documentElement.classList.remove( 'tk-so-locked' );
			document.documentElement.style.overflow = this.lock || '';
		}
		var dur = parseFloat( window.getComputedStyle( root ).getPropertyValue( '--tk-so-dur' ) ) || 320;
		this.timer = setTimeout( function () {
			root.classList.remove( 'is-sheet', 'is-up' );
		}, dur * 1.3 );
		if ( focusTrigger ) {
			try {
				this.trigger.focus( { preventScroll: true } );
			} catch ( e ) {}
		}
	};

	/** هایلایت لغزان و گزینهٔ فعالِ کیبورد */
	Sort.prototype.highlight = function ( i ) {
		this.index = i;
		var li = this.options[ i ];
		this.options.forEach( function ( o, j ) {
			o.classList.toggle( 'is-hover', j === i );
		} );
		if ( ! li ) {
			this.list.classList.remove( 'has-glide' );
			return;
		}
		this.list.style.setProperty( '--tk-so-glide-y', li.offsetTop + 'px' );
		this.list.style.setProperty( '--tk-so-glide-h', li.offsetHeight + 'px' );
		this.list.classList.add( 'has-glide' );
		this.list.setAttribute( 'aria-activedescendant', li.id );
		if ( this.root.classList.contains( 'is-sheet' ) && li.scrollIntoView ) {
			li.scrollIntoView( { block: 'nearest' } );
		}
	};

	Sort.prototype.key = function ( e ) {
		var n = this.options.length;
		var i = this.index < 0 ? this.active() : this.index;
		switch ( e.key ) {
			case 'ArrowDown':
				i = ( i + 1 ) % n;
				break;
			case 'ArrowUp':
				i = ( i - 1 + n ) % n;
				break;
			case 'Home':
				i = 0;
				break;
			case 'End':
				i = n - 1;
				break;
			case 'Enter':
			case ' ':
				e.preventDefault();
				this.select( i );
				return;
			case 'Escape':
				e.preventDefault();
				this.close( true );
				return;
			case 'Tab':
				this.close( false );
				return;
			default:
				// تایپ: اولین گزینه‌ای که با این حروف شروع می‌شود
				if ( e.key.length === 1 && ! e.ctrlKey && ! e.metaKey && ! e.altKey ) {
					var now = Date.now();
					this.typed = ( now - this.typedAt < 700 ? this.typed : '' ) + normalize( e.key );
					this.typedAt = now;
					for ( var k = 0; k < n; k++ ) {
						if ( normalize( this.options[ k ].textContent ).indexOf( this.typed ) === 0 ) {
							this.highlight( k );
							break;
						}
					}
				}
				return;
		}
		e.preventDefault();
		this.highlight( i );
	};

	Sort.prototype.select = function ( i ) {
		var o = this.options[ i ];
		if ( ! o ) {
			return;
		}
		var self = this;
		var changed = ! o.classList.contains( 'is-active' );
		if ( changed ) {
			this.options.forEach( function ( x, j ) {
				x.classList.toggle( 'is-active', j === i );
				x.setAttribute( 'aria-selected', j === i ? 'true' : 'false' );
			} );
			this.value( o.querySelector( '.tk-so__link' ).textContent );
			this.root.classList.remove( 'is-sorting' );
			void this.root.offsetWidth;
			this.root.classList.add( 'is-sorting' );
			setTimeout( function () {
				self.root.classList.remove( 'is-sorting' );
			}, 650 );
		}
		if ( this.trigger ) {
			// لحظه‌ای مکث تا تیک کشیده شدن دیده شود
			setTimeout( function () {
				self.close( true );
			}, changed ? 180 : 0 );
		} else {
			this.highlight( -1 );
		}
		if ( changed && ! editing() ) {
			// پنل پایین صفحه: اول بسته شود (پاسخِ کش‌شده آنی است و انیمیشن را قطع می‌کرد)
			var href = o.querySelector( '.tk-so__link' ).href;
			var wait = this.root.classList.contains( 'is-sheet' ) ? 420 : 0;
			setTimeout( function () {
				self.go( href );
			}, wait );
		}
	};

	/** مقدار دکمه: قبلی بالا می‌رود، تازه از پایین می‌آید */
	Sort.prototype.value = function ( text ) {
		var box = this.root.querySelector( '.tk-so__value' );
		if ( ! box ) {
			return;
		}
		var old = box.querySelector( '.tk-so__value-text:not(.is-leaving)' );
		var next = document.createElement( 'span' );
		next.className = 'tk-so__value-text is-entering';
		next.textContent = text;
		box.appendChild( next );
		if ( old ) {
			old.classList.add( 'is-leaving' );
			setTimeout( function () {
				if ( old.parentNode ) {
					old.parentNode.removeChild( old );
				}
			}, 450 );
		}
		raf( function () {
			raf( function () {
				next.classList.remove( 'is-entering' );
			} );
		} );
	};

	Sort.prototype.go = function ( url ) {
		if ( ! ( window.tektoLoop && window.fetch && window.URL ) ) {
			window.location.href = url;
			return;
		}
		window.tektoLoop.load( this.root, {
			query: this.cfg.query || 'archive',
			target: this.cfg.target,
			direction: 'after',
			url: url,
			history: 'push',
		} );
	};

	/** پنل پایین صفحه: کشیدن سربرگ به پایین = بستن */
	Sort.prototype.drag = function () {
		var self = this;
		var head = this.root.querySelector( '.tk-so__head' );
		if ( ! head ) {
			return;
		}
		var y0 = 0;
		var t0 = 0;
		var dy = 0;
		head.addEventListener( 'pointerdown', function ( e ) {
			if ( ! self.root.classList.contains( 'is-sheet' ) || e.target.closest( '.tk-so__close' ) ) {
				return;
			}
			y0 = e.clientY;
			t0 = Date.now();
			dy = 0;
			self.root.classList.add( 'is-dragging' );
			try {
				head.setPointerCapture( e.pointerId );
			} catch ( err ) {}
		} );
		head.addEventListener( 'pointermove', function ( e ) {
			if ( ! self.root.classList.contains( 'is-dragging' ) ) {
				return;
			}
			dy = Math.max( 0, e.clientY - y0 );
			self.root.style.setProperty( '--tk-so-drag', dy + 'px' );
		} );
		var end = function () {
			if ( ! self.root.classList.contains( 'is-dragging' ) ) {
				return;
			}
			self.root.classList.remove( 'is-dragging' );
			var fast = dy > 30 && dy / Math.max( 1, Date.now() - t0 ) > 0.5;
			if ( dy > 90 || fast ) {
				self.close( true );
			} else {
				self.root.style.removeProperty( '--tk-so-drag' );
			}
		};
		head.addEventListener( 'pointerup', end );
		head.addEventListener( 'pointercancel', end );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-so[data-tk-so]' ) ? [ scope ] : scope.querySelectorAll( '.tk-so[data-tk-so]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoSort ) {
				el.tektoSort = new Sort( el );
			}
		} );
	}

	// فوکوس کیبورد بعد از تعویض با پاسخ سرور روی دکمهٔ تازه بماند
	document.addEventListener( 'focusin', function ( e ) {
		var root = e.target.closest && e.target.closest( '.tk-so' );
		if ( root ) {
			root.tektoFocus = true;
		}
	} );
	document.addEventListener( 'focusout', function ( e ) {
		var root = e.target.closest && e.target.closest( '.tk-so' );
		if ( root && e.relatedTarget && ! root.contains( e.relatedTarget ) ) {
			root.tektoFocus = false;
		}
	} );

	document.addEventListener( 'tekto:swap', function ( e ) {
		var from = e.detail && e.detail.from;
		var to = e.detail && e.detail.to;
		var old = from && ( from.matches && from.matches( '.tk-so' ) ? from : from.querySelector && from.querySelector( '.tk-so' ) );
		if ( ! old ) {
			return;
		}
		if ( old.tektoSort ) {
			document.removeEventListener( 'pointerdown', old.tektoSort.outside );
			if ( old.classList.contains( 'is-sheet' ) && old.classList.contains( 'is-open' ) ) {
				document.documentElement.style.overflow = old.tektoSort.lock || '';
			}
		}
		init( to );
		var fresh = to.matches && to.matches( '.tk-so' ) ? to : to.querySelector( '.tk-so' );
		var lost = ! document.activeElement || document.activeElement === document.body;
		if ( fresh && old.tektoFocus && lost ) {
			var target = fresh.querySelector( '.tk-so__trigger' ) || fresh.querySelector( '.tk-so__option.is-active .tk-so__link' );
			if ( target ) {
				try {
					target.focus( { preventScroll: true } );
				} catch ( err ) {}
			}
		}
	} );

	window.tektoListSort = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-list-sort.default', function ( $scope ) {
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

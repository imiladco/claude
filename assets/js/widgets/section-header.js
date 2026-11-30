/**
 * سربرگ‌های اسلایدر (فیلتر دسته و ترتیب) — یک اسکریپت برای هر دو.
 *
 * هر گزینه فیلترهای خودش را در data-filters دارد؛ کلیک همان را با
 * tekto:sync می‌فرستد و اسلایدرهای هم‌شناسه (product-slider.js) فیلترها
 * را با هم ادغام می‌کنند، پس سربرگ دسته و سربرگ ترتیب یک اسلایدر را با هم
 * کنترل می‌کنند.
 *
 * انیمیشن: یک نشانگر (خط زیر تب یا قرصِ دور گزینه) نرم به گزینهٔ تازه
 * می‌لغزد و رنگ متن از همان سمتی که نشانگر می‌آید در متن «جوهر» می‌شود.
 * تا اسلایدر پاسخ ندهد، روی نشانگر درخششی رد می‌شود.
 */
( function () {
	'use strict';

	var headers = [];
	var frame = window.requestAnimationFrame ? window.requestAnimationFrame.bind( window ) : function ( fn ) {
		return setTimeout( fn, 16 );
	};

	function json( text, fallback ) {
		try {
			return JSON.parse( text );
		} catch ( e ) {
			return fallback;
		}
	}

	function Header( el ) {
		this.el = el;
		this.cfg = json( el.getAttribute( 'data-tk-sh' ), {} );
		this.box = el.querySelector( '.tk-sh__options' );
		this.link = el.querySelector( 'a.tk-sh__link' );

		if ( ! this.box ) {
			return;
		}

		this.options = Array.prototype.slice.call( this.box.querySelectorAll( '.tk-sh__option' ) );
		this.indicator = this.box.querySelector( '.tk-sh__indicator' );
		this.interactive = !! this.cfg.sync && this.box.getAttribute( 'role' ) === 'tablist';

		this.setupIndicator();

		if ( ! this.interactive ) {
			return;
		}

		var self = this;

		// گزینهٔ پیش‌فرضِ سربرگ با تنظیمات خودِ اسلایدر فرق دارد: یک بار اعمالش کن
		if ( this.cfg.applyOnLoad && this.active() ) {
			setTimeout( function () {
				self.busy( true );
				document.dispatchEvent( new CustomEvent( 'tekto:sync', {
					detail: { sync: self.cfg.sync, filters: self.filters( self.active() ), source: self.el },
				} ) );
			}, 0 );
		}

		this.box.addEventListener( 'click', function ( e ) {
			var option = e.target.closest( '.tk-sh__option' );
			if ( option ) {
				self.select( option, true );
			}
		} );
		this.box.addEventListener( 'keydown', function ( e ) {
			self.key( e );
		} );
	}

	Header.prototype.active = function () {
		return this.box.querySelector( '.tk-sh__option.is-active' );
	};

	Header.prototype.filters = function ( option ) {
		return json( option.getAttribute( 'data-filters' ), {} );
	};

	/* ---------- نشانگر لغزان ---------- */

	Header.prototype.setupIndicator = function () {
		if ( ! this.indicator ) {
			return;
		}
		var self = this;

		// جای اول بدون انیمیشن، بعد انیمیشن روشن
		this.box.classList.add( 'has-indicator', 'is-instant' );
		frame( function () {
			frame( function () {
				self.box.classList.remove( 'is-instant' );
			} );
		} );

		var heading = this.el.querySelector( '.tk-sh__heading' );
		var again = function () {
			self.place();
			// گزینه‌هایی که زیر عنوان شکسته‌اند خط جداکننده لازم ندارند
			if ( heading && self.box.parentNode === heading ) {
				var title = heading.querySelector( '.tk-sh__title' );
				heading.classList.toggle( 'is-wrapped', !! title && self.box.offsetTop > title.offsetTop + title.offsetHeight / 2 );
			}
		};
		again();
		if ( window.ResizeObserver ) {
			new ResizeObserver( again ).observe( this.box );
		}
		window.addEventListener( 'resize', again );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( again );
		}
	};

	/** نشانگر را روی گزینهٔ فعال بگذار (موقعیت نسبت به محتوای قابل اسکرول) */
	Header.prototype.place = function () {
		var option = this.active();
		if ( ! this.indicator || ! option ) {
			return;
		}
		var s = this.indicator.style;
		var pills = this.box.classList.contains( 'tk-sh__options--pills' );

		s.width = option.offsetWidth + 'px';
		s.height = pills ? option.offsetHeight + 'px' : '';

		// قرص: روی خودِ گزینه. خط در حالت یک‌ردیفه با CSS دقیقاً پایین نوار (روی
		// خط زیر تب‌ها) می‌نشیند؛ محاسبه با offset گرد می‌شود و نیم پیکسل جابه‌جا
		// می‌افتاد. فقط در حالت چندردیفه زیر ردیف خودِ تب محاسبه می‌شود.
		var y = 0;
		if ( pills ) {
			y = option.offsetTop;
		} else if ( getComputedStyle( this.box ).flexWrap === 'wrap' ) {
			s.top = '0';
			s.bottom = 'auto';
			y = option.offsetTop + option.offsetHeight - this.indicator.offsetHeight;
		} else {
			s.top = 'auto';
			s.bottom = '0';
		}
		s.transform = 'translate(' + option.offsetLeft + 'px, ' + y + 'px)';
	};

	/* ---------- انتخاب ---------- */

	/** فقط ظاهر؛ برای هم‌گام شدن با سربرگ دیگری با همان شناسه هم استفاده می‌شود */
	Header.prototype.mark = function ( option ) {
		var previous = this.active();
		if ( previous === option ) {
			return;
		}

		this.options.forEach( function ( o ) {
			var on = o === option;
			o.classList.toggle( 'is-active', on );
			o.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			o.tabIndex = on ? 0 : -1;
		} );

		this.ink( option, previous );
		this.place();

		if ( this.link && this.cfg.followLink && option.hasAttribute( 'data-href' ) ) {
			this.link.setAttribute( 'href', option.getAttribute( 'data-href' ) || this.link.getAttribute( 'data-default-href' ) );
		}

		this.reveal( option );
	};

	/**
	 * گزینه را در نوار اسکرول‌دار نشان بده — فقط افقی و فقط خودِ نوار.
	 *
	 * scrollIntoView اینجا ممنوع است: نوار با overflow-x اسکرول‌پذیر عمودی هم
	 * می‌شود و با فونت‌های فارسیِ خط‌ارتفاع‌بلند یکی دو پیکسل سرریز دارد؛
	 * scrollIntoView نوار را بالا می‌برد، خط فعال (که با محتوا جابه‌جا می‌شود)
	 * از خط زیر تب‌ها جدا می‌افتد، و صفحه هم بی‌دلیل اسکرول می‌خورد.
	 */
	Header.prototype.reveal = function ( option ) {
		var box = this.box.getBoundingClientRect();
		var r = option.getBoundingClientRect();
		var pad = 16;
		var dx = r.left < box.left ? r.left - box.left - pad : ( r.right > box.right ? r.right - box.right + pad : 0 );

		if ( dx && this.box.scrollBy ) {
			try {
				this.box.scrollBy( { left: dx, behavior: 'smooth' } );
			} catch ( e ) {
				this.box.scrollLeft += dx;
			}
		}
	};

	/** رنگ متن از سمتی که نشانگر می‌آید در متن پر می‌شود */
	Header.prototype.ink = function ( option, previous ) {
		if ( ! previous ) {
			return;
		}
		var from = option.getBoundingClientRect().left < previous.getBoundingClientRect().left ? 'right' : 'left';
		var classes = [ 'ink-from-left', 'ink-from-right' ];

		this.options.forEach( function ( o ) {
			o.classList.remove.apply( o.classList, classes );
		} );
		void option.offsetWidth; // اجرای دوبارهٔ انیمیشن روی همان گزینه
		option.classList.add( 'ink-from-' + from );

		var done = function () {
			option.classList.remove.apply( option.classList, classes );
		};
		option.addEventListener( 'animationend', done, { once: true } );
		setTimeout( done, 900 );
	};

	Header.prototype.select = function ( option, focus ) {
		if ( focus ) {
			option.focus();
		}
		if ( option.classList.contains( 'is-active' ) ) {
			return;
		}

		this.mark( option );
		this.busy( true );

		document.dispatchEvent( new CustomEvent( 'tekto:sync', {
			detail: { sync: this.cfg.sync, filters: this.filters( option ), source: this.el },
		} ) );
	};

	Header.prototype.busy = function ( on ) {
		var self = this;
		clearTimeout( this.timer );
		this.box.classList.toggle( 'is-busy', on );
		if ( on ) {
			this.box.setAttribute( 'aria-busy', 'true' );
			// اگر هیچ اسلایدری پاسخ ندهد (شناسهٔ اشتباه)، حالت انتظار نماند
			this.timer = setTimeout( function () {
				self.busy( false );
			}, 10000 );
		} else {
			this.box.removeAttribute( 'aria-busy' );
		}
	};

	/** کیبورد طبق الگوی tablist: فلش‌ها (با توجه به راست‌به‌چپ)، Home و End */
	Header.prototype.key = function ( e ) {
		var i = this.options.indexOf( document.activeElement );
		if ( i === -1 ) {
			return;
		}

		var holder = this.el.closest( '[dir]' );
		var rtl = holder ? holder.getAttribute( 'dir' ).toLowerCase() === 'rtl' : getComputedStyle( this.el ).direction === 'rtl';
		var step = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1 }[ e.key ];
		var target = null;

		if ( step ) {
			target = this.options[ ( i + step + this.options.length ) % this.options.length ];
		} else if ( e.key === 'Home' ) {
			target = this.options[ 0 ];
		} else if ( e.key === 'End' ) {
			target = this.options[ this.options.length - 1 ];
		}

		if ( target ) {
			e.preventDefault();
			this.select( target, true );
		}
	};

	/** گزینه‌ای که همهٔ فیلترهایش با رویداد یکی است (کلیدهای دیگر مهم نیستند) */
	Header.prototype.matching = function ( filters ) {
		var self = this;
		return this.options.filter( function ( o ) {
			var own = self.filters( o );
			var keys = Object.keys( own );
			return keys.length && keys.every( function ( k ) {
				return k in filters && JSON.stringify( own[ k ] ) === JSON.stringify( filters[ k ] );
			} );
		} )[ 0 ];
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-sh[data-tk-sh]' ), function ( el ) {
			if ( ! el.tektoHeader ) {
				try {
					el.tektoHeader = new Header( el );
					headers.push( el.tektoHeader );
				} catch ( e ) {}
			}
		} );
	}

	document.addEventListener( 'tekto:sync-loaded', function ( e ) {
		headers.forEach( function ( h ) {
			if ( h.interactive && e.detail && h.cfg.sync === e.detail.sync ) {
				h.busy( false );
			}
		} );
	} );

	// چند سربرگ با یک شناسه و همان نوع فیلتر: گزینهٔ فعالشان یکی بماند
	document.addEventListener( 'tekto:sync', function ( e ) {
		var d = e.detail || {};
		headers.forEach( function ( h ) {
			if ( h.el === d.source || ! h.interactive || h.cfg.sync !== d.sync ) {
				return;
			}
			var option = h.matching( d.filters || {} );
			if ( option ) {
				h.mark( option );
			}
		} );
	} );

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			[ 'tekto-section-header', 'tekto-sort-header', 'tekto-blog-header' ].forEach( function ( name ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + name + '.default', function ( $scope ) {
					init( $scope[ 0 ] );
				} );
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

	window.tektoSectionHeader = { init: init };
}() );

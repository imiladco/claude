/**
 * سربرگ فیلتر اسلایدر محصولات.
 *
 * هر تب و هر گزینهٔ کلید وضعیت فیلترهای خودش را در data-filters دارد؛ کلیک
 * همان را با cnckaran:sync می‌فرستد و اسلایدرهای هم‌شناسه (product-slider.js)
 * فیلترها را با هم ادغام می‌کنند.
 *
 * انیمیشن: خط زیر تب نرم به گزینهٔ تازه می‌لغزد و رنگ متن از همان سمتی که
 * خط می‌آید در متن «جوهر» می‌شود. تا اسلایدر پاسخ ندهد، روی خط درخششی رد
 * می‌شود.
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
		this.cfg = json( el.getAttribute( 'data-ck-sh' ), {} );
		this.box = el.querySelector( '.ck-sh__options' );
		this.link = el.querySelector( 'a.ck-sh__link' );

		this.cond = el.querySelector( '.ck-sh__cond' );
		this.setupReady();
		this.setupCond();
		this.applyOnLoad();

		if ( ! this.box ) {
			return;
		}

		this.options = Array.prototype.slice.call( this.box.querySelectorAll( '.ck-sh__option' ) );
		this.indicator = this.box.querySelector( '.ck-sh__indicator' );
		this.interactive = !! this.cfg.sync && this.box.getAttribute( 'role' ) === 'tablist';

		this.setupIndicator();

		if ( ! this.interactive ) {
			return;
		}

		var self = this;


		this.box.addEventListener( 'click', function ( e ) {
			var option = e.target.closest( '.ck-sh__option' );
			if ( option ) {
				self.select( option, true );
			}
		} );
		this.box.addEventListener( 'keydown', function ( e ) {
			self.key( e );
		} );
	}

	/** اسکلتون تا رسیدن فونت می‌ماند تا متن با فونت پشتیبان دیده نشود؛ نه بیشتر از یک ثانیه */
	Header.prototype.setupReady = function () {
		var el = this.el;
		var ready = function () {
			el.classList.add( 'is-ready' );
		};
		setTimeout( ready, 1000 );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( ready );
		} else {
			ready();
		}
	};

	/* ---------- کلید وضعیت (همه / نو / استوک) ---------- */

	Header.prototype.setupCond = function () {
		var self = this;
		if ( ! this.cond || ! this.cfg.sync ) {
			return;
		}
		this.cond.addEventListener( 'click', function ( e ) {
			var item = e.target.closest( '.ck-sh__cond-item' );
			if ( ! item || item.getAttribute( 'aria-pressed' ) === 'true' ) {
				return;
			}
			self.markCond( item );
			self.send( self.filters( item ) );
		} );
	};

	Header.prototype.condItems = function () {
		return this.cond ? Array.prototype.slice.call( this.cond.querySelectorAll( '.ck-sh__cond-item' ) ) : [];
	};

	Header.prototype.markCond = function ( item ) {
		this.condItems().forEach( function ( o ) {
			o.setAttribute( 'aria-pressed', o === item ? 'true' : 'false' );
		} );
	};

	/* ---------- ارسال به اسلایدر ---------- */

	Header.prototype.send = function ( filters ) {
		this.busy( true );
		document.dispatchEvent( new CustomEvent( 'cnckaran:sync', {
			detail: { sync: this.cfg.sync, filters: filters, source: this.el },
		} ) );
	};

	/** گزینهٔ فعالِ اول «همه» نیست: اسلایدر یک بار با آن هماهنگ شود */
	Header.prototype.applyOnLoad = function () {
		var self = this;
		if ( ! this.cfg.applyOnLoad ) {
			return;
		}
		setTimeout( function () {
			var filters = {};
			[ self.box && self.active(), self.condItems()[ 0 ] ].forEach( function ( option ) {
				var own = option ? self.filters( option ) : {};
				for ( var key in own ) {
					filters[ key ] = own[ key ];
				}
			} );
			self.send( filters );
		}, 0 );
	};

	/** شمارندهٔ تب فعال؛ عدد واقعی نتیجه از اسلایدر */
	Header.prototype.setTotal = function ( total ) {
		if ( ! this.box || typeof total !== 'number' ) {
			return;
		}
		var text = total.toLocaleString( 'fa-IR', { useGrouping: false } );
		this.options.forEach( function ( o ) {
			var count = o.querySelector( '.ck-sh__count' );
			if ( count ) {
				count.textContent = o.classList.contains( 'is-active' ) ? text : '';
			}
		} );
		this.place();
	};

	Header.prototype.active = function () {
		return this.box.querySelector( '.ck-sh__option.is-active' );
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

		var again = function () {
			self.place();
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

		s.width = option.offsetWidth + 'px';

		// خط در حالت یک‌ردیفه با CSS دقیقاً پایین نوار (روی
		// خط زیر تب‌ها) می‌نشیند؛ محاسبه با offset گرد می‌شود و نیم پیکسل جابه‌جا
		// می‌افتاد. فقط در حالت چندردیفه زیر ردیف خودِ تب محاسبه می‌شود.
		var y = 0;
		if ( getComputedStyle( this.box ).flexWrap === 'wrap' ) {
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
		this.send( this.filters( option ) );
	};

	Header.prototype.busy = function ( on ) {
		var self = this;
		clearTimeout( this.timer );
		this.el.classList.toggle( 'is-busy', on );
		if ( on ) {
			// اگر هیچ اسلایدری پاسخ ندهد (شناسهٔ اشتباه)، حالت انتظار نماند
			this.timer = setTimeout( function () {
				self.busy( false );
			}, 10000 );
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
	Header.prototype.matching = function ( options, filters ) {
		var self = this;
		return options.filter( function ( o ) {
			var own = self.filters( o );
			var keys = Object.keys( own );
			return keys.length && keys.every( function ( k ) {
				return k in filters && JSON.stringify( own[ k ] ) === JSON.stringify( filters[ k ] );
			} );
		} )[ 0 ];
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.ck-sh[data-ck-sh]' ), function ( el ) {
			if ( ! el.cnckaranHeader ) {
				try {
					el.cnckaranHeader = new Header( el );
					headers.push( el.cnckaranHeader );
					// پس از ثبت، تا پاسخ همان لحظه به خودش هم برسد
					if ( el.cnckaranHeader.cfg.sync ) {
						document.dispatchEvent( new CustomEvent( 'cnckaran:sync-request', { detail: { sync: el.cnckaranHeader.cfg.sync } } ) );
					}
				} catch ( e ) {}
			}
		} );
	}

	document.addEventListener( 'cnckaran:sync-loaded', function ( e ) {
		headers.forEach( function ( h ) {
			if ( ! e.detail || ! h.cfg.sync || h.cfg.sync !== e.detail.sync ) {
				return;
			}
			if ( ! e.detail.initial ) {
				h.busy( false );
			}
			if ( ! e.detail.failed && h.interactive ) {
				h.setTotal( e.detail.total );
			}
		} );
	} );

	// چند سربرگ با یک شناسه و همان نوع فیلتر: گزینهٔ فعالشان یکی بماند
	document.addEventListener( 'cnckaran:sync', function ( e ) {
		var d = e.detail || {};
		headers.forEach( function ( h ) {
			if ( h.el === d.source || ! h.cfg.sync || h.cfg.sync !== d.sync ) {
				return;
			}
			var filters = d.filters || {};
			var option = h.interactive && h.matching( h.options, filters );
			var cond = h.matching( h.condItems(), filters );
			if ( option ) {
				h.mark( option );
			}
			if ( cond ) {
				h.markCond( cond );
			}
		} );
	} );

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			[ 'cnckaran-section-header' ].forEach( function ( name ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + name + '.default', function ( $scope ) {
					init( $scope[ 0 ] );
				} );
			} );
		}
	} );

	if ( document.readyState !== 'complete' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	window.cnckaranSectionHeader = { init: init };
}() );

/**
 * جستجوی محصول — همگام با فهرست بدون بارگذاری صفحه.
 *
 *  - تایپ: بعد از مکث (delay) و حداقل حروف؛ هر درخواست تازه قبلی را لغو
 *    می‌کند (loop.js). Enter و دکمهٔ جستجو فوری. Esc پاک می‌کند.
 *  - نشانی از نشانیِ زندهٔ صفحه ساخته می‌شود (نه فیلدهای لحظهٔ بارگذاری)،
 *    پس فیلترها و مرتب‌سازی‌ای که بعداً بی‌رفرش عوض شده‌اند هم می‌مانند؛
 *    صفحه به ۱ برمی‌گردد. تاریخچه replace (هر حرف یک «بازگشت» نشود).
 *  - کیبوردهای ترکیبی (IME) تا پایان ترکیب صبر می‌کنند.
 *  - بیرون از فهرست (جستجوی سربرگ) یا بدون fetch: ارسال عادی فرم.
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

	function Search( form ) {
		this.form = form;
		this.cfg = json( form.getAttribute( 'data-tk-ps' ), {} );
		this.input = form.querySelector( '.tk-ps__input' );
		this.clearBtn = form.querySelector( '.tk-ps__clear' );
		this.timer = 0;
		this.composing = false;
		this.bind();
	}

	Search.prototype.canSync = function () {
		return !! ( this.cfg.sync && window.tektoLoop && window.fetch && window.URL && ! editing() );
	};

	/** مقدار فعلی نشانی برای همین پارامتر */
	Search.prototype.current = function () {
		try {
			return new URL( window.location.href ).searchParams.get( this.cfg.param || 'keyword' ) || '';
		} catch ( e ) {
			return '';
		}
	};

	Search.prototype.bind = function () {
		var self = this;
		if ( ! this.input ) {
			return;
		}

		this.input.addEventListener( 'compositionstart', function () {
			self.composing = true;
		} );
		this.input.addEventListener( 'compositionend', function () {
			self.composing = false;
			self.typed();
		} );
		this.input.addEventListener( 'input', function () {
			self.toggleClear();
			if ( ! self.composing ) {
				self.typed();
			}
		} );
		this.input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && self.input.value ) {
				e.preventDefault();
				self.clear();
			}
		} );

		this.form.addEventListener( 'submit', function ( e ) {
			if ( editing() ) {
				e.preventDefault();
				return;
			}
			if ( ! self.canSync() ) {
				return; // ارسال عادی (مثلاً به فروشگاه)
			}
			e.preventDefault();
			// موبایل: کیبورد بسته شود و فهرست دیده شود
			if ( window.matchMedia && window.matchMedia( '(max-width: 767px)' ).matches ) {
				self.input.blur();
				self.reveal = true;
			}
			self.run( true );
		} );

		if ( this.clearBtn ) {
			this.clearBtn.addEventListener( 'click', function () {
				self.clear();
			} );
		}
	};

	Search.prototype.toggleClear = function () {
		var has = !! this.input.value;
		this.form.classList.toggle( 'has-value', has );
		if ( this.clearBtn ) {
			this.clearBtn.hidden = ! has;
		}
	};

	Search.prototype.typed = function () {
		var self = this;
		if ( ! this.cfg.live || ! this.canSync() ) {
			return;
		}
		clearTimeout( this.timer );
		this.timer = setTimeout( function () {
			self.run( false );
		}, this.cfg.delay || 400 );
	};

	Search.prototype.clear = function () {
		this.input.value = '';
		this.toggleClear();
		this.input.focus();
		if ( this.canSync() ) {
			this.run( true );
		}
	};

	/** @param {boolean} force Enter/دکمه/پاک کردن: بدون شرط حداقل حروف */
	Search.prototype.run = function ( force ) {
		clearTimeout( this.timer );
		var value = this.input.value.replace( /\s+/g, ' ' ).trim();
		if ( ! force && value && value.length < ( this.cfg.min || 2 ) ) {
			return;
		}
		if ( value === this.current() ) {
			return;
		}
		var params = {};
		params[ this.cfg.param || 'keyword' ] = value || null;

		var self = this;
		this.form.classList.add( 'is-busy' );
		this.form.setAttribute( 'aria-busy', 'true' );
		var done = function ( e ) {
			if ( e.detail && e.detail.sync === 'loop-' + self.cfg.query ) {
				self.form.classList.remove( 'is-busy' );
				self.form.removeAttribute( 'aria-busy' );
				document.removeEventListener( 'tekto:sync-loaded', done );
				if ( self.reveal ) {
					self.reveal = false;
					var grid = window.tektoLoop.gridFor( self.form, self.cfg.target, 'after' );
					if ( grid && grid.getBoundingClientRect().top > window.innerHeight * 0.6 ) {
						grid.scrollIntoView( { behavior: 'smooth', block: 'start' } );
					}
				}
			}
		};
		document.addEventListener( 'tekto:sync-loaded', done );

		window.tektoLoop.load( this.form, {
			query: this.cfg.query,
			target: this.cfg.target,
			direction: 'after',
			url: window.tektoLoop.url( params ),
			history: 'replace',
		} );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( 'form.tk-ps[data-tk-ps]' ), function ( form ) {
			if ( ! form.tektoSearch ) {
				form.tektoSearch = new Search( form );
			}
		} );
	}

	window.tektoProductSearch = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-search.default', function ( $scope ) {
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

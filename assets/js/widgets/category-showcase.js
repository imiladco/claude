/**
 * ویجت نمایش دسته‌بندی‌ها — پیمایش ردیف و ورود.
 *
 * ردیف یک اسکرول بومی است (لمس، چرخ و کیبورد خودِ مرورگر)؛ این اسکریپت
 * فقط روی آن سوار می‌شود: کلاس‌های is-scrollable / is-at-start / is-at-end
 * (فلش‌ها و محو لبه‌ها)، کشیدن با ماوس، آوردن آیتم فعال به دید بدون تکان
 * صفحه، و انیمیشن ورود. بدون این فایل هم ردیف کامل و قابل اسکرول است.
 */
( function () {
	'use strict';

	var reduced = function () {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	};

	var editing = function () {
		var EF = window.elementorFrontend;
		return !! ( EF && EF.isEditMode && EF.isEditMode() );
	};

	function Cats( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-cats' ) || '{}' );
		this.list = el.querySelector( '.tk-cats__list' );
		this.prev = el.querySelector( '.tk-cats__arrow--prev' );
		this.next = el.querySelector( '.tk-cats__arrow--next' );
		this.off = [];
		this.frame = 0;

		if ( ! this.list ) {
			return;
		}

		this.bind();
		this.update();
		if ( this.cfg.toActive ) {
			this.toActive();
		}
		this.entrance();
	}

	Cats.prototype.on = function ( target, type, fn, opts ) {
		target.addEventListener( type, fn, opts || false );
		this.off.push( function () {
			target.removeEventListener( type, fn, opts || false );
		} );
	};

	Cats.prototype.rtl = function () {
		var dir = window.getComputedStyle( this.list ).direction;
		if ( dir ) {
			return dir === 'rtl';
		}
		var host = this.el.closest( '[dir]' );
		return !! host && host.getAttribute( 'dir' ) === 'rtl';
	};

	/** فاصله از لبهٔ شروع (همیشه مثبت؛ در راست‌به‌چپ scrollLeft منفی است) */
	Cats.prototype.metrics = function () {
		var max = Math.max( 0, this.list.scrollWidth - this.list.clientWidth );
		var from = Math.abs( this.list.scrollLeft );
		return { max: max, from: Math.min( from, max ) };
	};

	Cats.prototype.update = function () {
		var m = this.metrics();
		var scrollable = m.max > 1;
		var atStart = m.from <= 1;
		var atEnd = m.from >= m.max - 1;
		var c = this.el.classList;

		c.toggle( 'is-scrollable', scrollable );
		c.toggle( 'is-at-start', ! scrollable || atStart );
		c.toggle( 'is-at-end', ! scrollable || atEnd );
		c.toggle( 'is-draggable', !! this.cfg.drag );

		if ( this.prev && this.next ) {
			this.prev.hidden = this.next.hidden = ! scrollable;
			this.prev.disabled = atStart;
			this.next.disabled = atEnd;
		}
	};

	Cats.prototype.schedule = function () {
		var self = this;
		if ( this.frame ) {
			return;
		}
		this.frame = ( window.requestAnimationFrame || window.setTimeout )( function () {
			self.frame = 0;
			self.update();
		} );
	};

	/** یک صفحه به جلو (1) یا عقب (-1)؛ «جلو» یعنی دورتر از لبهٔ شروع */
	Cats.prototype.go = function ( dir ) {
		var step = Math.max( this.list.clientWidth * 0.8, 1 ) * dir * ( this.rtl() ? -1 : 1 );
		if ( typeof this.list.scrollBy === 'function' ) {
			try {
				this.list.scrollBy( { left: step, behavior: reduced() ? 'auto' : 'smooth' } );
				return;
			} catch ( e ) {}
		}
		this.list.scrollLeft += step;
		this.update();
	};

	/** آیتم فعالِ بیرون از دید به وسط ردیف بیاید؛ فقط خودِ ردیف اسکرول می‌شود */
	Cats.prototype.toActive = function () {
		var item = this.list.querySelector( '.tk-cats__item.is-active' );
		if ( ! item || ! this.el.classList.contains( 'is-scrollable' ) ) {
			return;
		}
		var l = this.list.getBoundingClientRect();
		var a = item.getBoundingClientRect();
		if ( a.left >= l.left && a.right <= l.right ) {
			return;
		}
		this.list.scrollLeft += ( a.left + a.width / 2 ) - ( l.left + l.width / 2 );
		this.update();
	};

	Cats.prototype.bind = function () {
		var self = this;

		this.on( this.list, 'scroll', function () {
			self.schedule();
		}, { passive: true } );

		if ( this.prev && this.next ) {
			this.on( this.prev, 'click', function () {
				self.go( -1 );
			} );
			this.on( this.next, 'click', function () {
				self.go( 1 );
			} );
		}

		if ( typeof window.ResizeObserver === 'function' ) {
			this.ro = new window.ResizeObserver( function () {
				self.schedule();
			} );
			this.ro.observe( this.list );
		} else {
			this.on( window, 'resize', function () {
				self.schedule();
			} );
		}

		// تصویرهای lazy عرض را عوض نمی‌کنند، ولی قالب Listing ممکن است
		Array.prototype.forEach.call( this.list.querySelectorAll( 'img' ), function ( img ) {
			if ( ! img.complete ) {
				self.on( img, 'load', function () {
					self.schedule();
				} );
			}
		} );

		if ( this.cfg.drag ) {
			this.bindDrag();
		}
	};

	/** کشیدن با ماوس؛ لمس و قلم همان اسکرول بومی‌اند */
	Cats.prototype.bindDrag = function () {
		var self = this;
		var list = this.list;
		var down = null;
		var moved = false;

		this.on( list, 'pointerdown', function ( e ) {
			if ( e.pointerType !== 'mouse' || e.button !== 0 || ! self.el.classList.contains( 'is-scrollable' ) ) {
				return;
			}
			down = { x: e.clientX, left: list.scrollLeft, id: e.pointerId };
			moved = false;
		} );

		this.on( list, 'pointermove', function ( e ) {
			if ( ! down || e.pointerId !== down.id ) {
				return;
			}
			var dx = e.clientX - down.x;
			if ( ! moved && Math.abs( dx ) > 5 ) {
				moved = true;
				self.el.classList.add( 'is-dragging' );
				try {
					list.setPointerCapture( down.id );
				} catch ( err ) {}
			}
			if ( moved ) {
				list.scrollLeft = down.left - dx;
				e.preventDefault();
			}
		} );

		var end = function ( e ) {
			if ( ! down || ( e && e.pointerId !== undefined && e.pointerId !== down.id ) ) {
				return;
			}
			try {
				list.releasePointerCapture( down.id );
			} catch ( err ) {}
			down = null;
			self.el.classList.remove( 'is-dragging' );
		};
		this.on( list, 'pointerup', end );
		this.on( list, 'pointercancel', end );
		this.on( list, 'lostpointercapture', end );

		// کلیکِ پایان کشیدن، لینک را باز نکند
		this.on( list, 'click', function ( e ) {
			if ( moved ) {
				moved = false;
				e.preventDefault();
				e.stopPropagation();
			}
		}, true );

		this.on( list, 'dragstart', function ( e ) {
			e.preventDefault();
		} );
	};

	Cats.prototype.entrance = function () {
		var self = this;
		if ( ! this.cfg.entrance || reduced() || editing() || typeof window.IntersectionObserver !== 'function' ) {
			this.el.classList.remove( 'is-armed' ); // سرور آماده‌اش کرده؛ بدون انیمیشن، محتوا همان اول دیده شود
			return;
		}
		this.el.classList.add( 'is-armed', 'is-watching' );
		this.io = new window.IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					self.el.classList.add( 'is-in' );
					self.io.disconnect();
					self.io = null;
				}
			} );
		}, { rootMargin: '0px 0px -8% 0px' } );
		this.io.observe( this.el );
	};

	Cats.prototype.destroy = function () {
		this.off.forEach( function ( fn ) {
			fn();
		} );
		this.off = [];
		if ( this.ro ) {
			this.ro.disconnect();
		}
		if ( this.io ) {
			this.io.disconnect();
		}
		[ 'is-scrollable', 'is-at-start', 'is-at-end', 'is-draggable', 'is-dragging', 'is-armed', 'is-watching', 'is-in' ].forEach( function ( c ) {
			this.el.classList.remove( c );
		}, this );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-cats[data-tk-cats]' ), function ( el ) {
			if ( ! el.tektoCats ) {
				try {
					el.tektoCats = new Cats( el );
				} catch ( e ) {}
			}
		} );
	}

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-category-showcase.default', function ( $scope ) {
				var el = $scope[ 0 ].querySelector( '.tk-cats' );
				if ( el && el.tektoCats && editing() ) {
					el.tektoCats.destroy();
					el.tektoCats = null;
				}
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

	window.tektoCats = { init: init, Cats: Cats };
}() );

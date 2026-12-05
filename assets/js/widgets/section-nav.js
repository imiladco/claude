/**
 * «منوی بخش‌ها» (.tk-sn): پرش نرم به بخش‌ها، فعال شدن تب بخشِ در حال خواندن
 * (scrollspy)، و سه حالت برای هر دستگاه (از --tk-sn-mode که CSS واکنش‌گرا می‌دهد):
 *   static  سر جای خودش
 *   sticky  وقتی به بالای صفحه رسید زیر هدر می‌چسبد (جایش خالی نمی‌شود)
 *   appear  در صفحه دیده نمی‌شود؛ از نقطهٔ ظاهر شدن به بعد بالای صفحه می‌آید
 */
( function () {
	'use strict';

	function json( s, d ) {
		try {
			return JSON.parse( s ) || d;
		} catch ( e ) {
			return d;
		}
	}

	/** اولین عنصر صفحه (به ترتیب صفحه) که با یکی از انتخابگرها جور است */
	function find( list ) {
		if ( ! list ) {
			return null;
		}
		try {
			return document.querySelector( list );
		} catch ( e ) {
			return null;
		}
	}

	function Nav( root ) {
		this.root = root;
		this.cfg = json( root.getAttribute( 'data-tk-sn' ), {} );
		this.bar = root.querySelector( '.tk-sn__bar' );
		this.track = root.querySelector( '.tk-sn__track' );
		this.spacer = root.querySelector( '.tk-sn__spacer' );
		this.active = null;
		this.lock = 0;
		this.collect();
		if ( this.cfg.editor ) {
			return;
		}
		this.bind();
		this.update();
	}

	Nav.prototype.collect = function () {
		var self = this;
		this.items = Array.prototype.map.call( this.root.querySelectorAll( '.tk-sn__item' ), function ( a ) {
			var el = find( a.getAttribute( 'data-target' ) );
			if ( el && self.root.contains( el ) ) {
				el = null;
			}
			if ( self.cfg.hide && ! self.cfg.editor ) {
				a.hidden = ! el;
			}
			return { a: a, el: el };
		} );
		this.live = this.items.filter( function ( it ) {
			return it.el && ! it.a.hidden;
		} );
		// هیچ بخشی در صفحه نیست: کل منو بی‌معناست
		this.root.hidden = ! this.cfg.editor && this.cfg.hide && ! this.live.length;
	};

	Nav.prototype.mode = function () {
		var m = window.getComputedStyle( this.root ).getPropertyValue( '--tk-sn-mode' ).trim();
		return m === 'sticky' || m === 'appear' ? m : 'static';
	};

	/** پایین هدر چسبان/ثابت (اگر هست) + فاصلهٔ دستی */
	Nav.prototype.top = function () {
		var extra = parseFloat( window.getComputedStyle( this.root ).getPropertyValue( '--tk-sn-offset' ) ) || 0;
		if ( ! this.cfg.auto || ! document.elementsFromPoint ) {
			return extra;
		}
		var bottom = 0;
		var bar = this.bar;
		var xs = [ window.innerWidth / 2, 20, window.innerWidth - 20 ];
		xs.forEach( function ( x ) {
			( document.elementsFromPoint( x, 2 ) || [] ).forEach( function ( el ) {
				for ( var n = el; n && n !== document.body && n !== document.documentElement; n = n.parentElement ) {
					if ( n === bar || bar.contains( n ) ) {
						return;
					}
					var pos = window.getComputedStyle( n ).position;
					if ( pos === 'fixed' || pos === 'sticky' ) {
						var r = n.getBoundingClientRect();
						if ( r.top <= 2 && r.bottom > bottom && r.height < window.innerHeight / 2 ) {
							bottom = r.bottom;
						}
						return;
					}
				}
			} );
		} );
		return bottom + extra;
	};

	Nav.prototype.bind = function () {
		var self = this;
		var ticking = false;
		var onScroll = function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( function () {
					ticking = false;
					self.update();
				} );
			}
		};
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		// هدر سایت چسبید/رها شد: جای نوار همان لحظه زیرش
		window.addEventListener( 'tekto:header-stick', onScroll );
		window.addEventListener( 'resize', function () {
			self.collect();
			onScroll();
		} );
		// بخش‌هایی که دیرتر می‌آیند (ایجکس، لیستینگ…)
		window.addEventListener( 'load', function () {
			self.collect();
			onScroll();
		} );

		this.root.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( '.tk-sn__item' );
			if ( ! a ) {
				return;
			}
			var it = self.items.filter( function ( x ) {
				return x.a === a;
			} )[ 0 ];
			if ( ! it || ! it.el ) {
				return; // بخش نیست: رفتار عادی لینک
			}
			e.preventDefault();
			self.go( it );
		} );
	};

	/** ارتفاع نوار وقتی بالای صفحه است (برای جای خالی بالای بخش) */
	Nav.prototype.barSpace = function () {
		return this.mode() === 'static' ? 0 : this.bar.offsetHeight;
	};

	Nav.prototype.go = function ( it ) {
		var y = it.el.getBoundingClientRect().top + window.pageYOffset - this.top() - this.barSpace() - 12;
		this.setActive( it );
		this.lock = Date.now() + 900; // تا پایان اسکرول نرم، تب کلیک‌شده بماند
		window.scrollTo( { top: Math.max( 0, y ), behavior: 'smooth' } );
		if ( this.cfg.hash && it.el.id && window.history && window.history.replaceState ) {
			window.history.replaceState( window.history.state, '', '#' + it.el.id );
		}
	};

	Nav.prototype.setActive = function ( it ) {
		if ( this.active === it ) {
			return;
		}
		this.active = it;
		this.items.forEach( function ( x ) {
			x.a.classList.toggle( 'is-active', x === it );
			if ( x === it ) {
				x.a.setAttribute( 'aria-current', 'true' );
			} else {
				x.a.removeAttribute( 'aria-current' );
			}
		} );
		// تب فعال در نوار اسکرول افقی دیده شود (فقط خود نوار، نه صفحه)
		var t = this.track;
		if ( it && t && t.scrollWidth > t.clientWidth + 1 ) {
			var tr = t.getBoundingClientRect();
			var ar = it.a.getBoundingClientRect();
			var delta = ( ar.left + ar.width / 2 ) - ( tr.left + tr.width / 2 );
			if ( Math.abs( delta ) > 4 && t.scrollBy ) {
				t.scrollBy( { left: delta, behavior: 'smooth' } );
			}
		}
	};

	Nav.prototype.update = function () {
		var mode = this.mode();
		var top = this.top();
		var root = this.root;
		var live = this.live;
		var last = live.length ? live[ live.length - 1 ].el.getBoundingClientRect() : null;
		var barH = this.bar.offsetHeight;
		var ended = this.cfg.hideAfter && last && last.bottom <= top + barH;

		root.style.setProperty( '--tk-sn-top', top + 'px' );

		if ( mode === 'sticky' ) {
			var r = root.getBoundingClientRect();
			var stuck = r.top <= top && ! ended;
			root.classList.toggle( 'is-stuck', stuck );
			root.classList.remove( 'is-shown' );
			this.spacer.style.height = stuck ? barH + 'px' : '';
			if ( stuck ) {
				this.bar.style.top = top + 'px';
				this.bar.style.left = r.left + 'px';
				this.bar.style.width = r.width + 'px';
			} else {
				this.bar.style.top = this.bar.style.left = this.bar.style.width = '';
			}
		} else {
			root.classList.remove( 'is-stuck' );
			this.spacer.style.height = '';
			this.bar.style.top = this.bar.style.left = this.bar.style.width = '';
			if ( mode === 'appear' ) {
				var start = this.cfg.appearAt === 'first' && live.length ? live[ 0 ].el.getBoundingClientRect().top : root.getBoundingClientRect().top;
				root.classList.toggle( 'is-shown', start <= top + 1 && ! ended );
			} else {
				root.classList.remove( 'is-shown' );
			}
		}

		// scrollspy: آخرین بخشی که بالایش از زیر نوار گذشته
		if ( Date.now() < this.lock || ! live.length ) {
			return;
		}
		var line = top + ( mode === 'static' ? 0 : barH ) + 16;
		var cur = live[ 0 ];
		live.forEach( function ( it ) {
			if ( it.el.getBoundingClientRect().top <= line ) {
				cur = it;
			}
		} );
		var doc = document.documentElement;
		if ( window.innerHeight + window.pageYOffset >= doc.scrollHeight - 2 && last && last.top < window.innerHeight ) {
			cur = live[ live.length - 1 ];
		}
		this.setActive( cur );
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( '.tk-sn[data-tk-sn]' ) ? [ scope ] : scope.querySelectorAll( '.tk-sn[data-tk-sn]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			if ( ! el.tektoNav ) {
				el.tektoNav = new Nav( el );
			}
		} );
	}

	window.tektoSectionNav = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-section-nav.default', function ( $scope ) {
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

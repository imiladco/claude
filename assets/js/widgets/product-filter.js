/**
 * فیلتر محصولات — همگام با فهرست بدون بارگذاری صفحه.
 *
 *  - هر بخش یک پارامتر pf_{کلید}: «,» = یکی از، «.» = همه. بقیهٔ فیلترهای
 *    نشانی (جستجو، مرتب‌سازی…) می‌مانند و صفحه به ۱ برمی‌گردد (loop.js).
 *  - «فوری»: چند کلیک پشت‌سرهم یک درخواست می‌شود (مکث کوتاه)؛ «با دکمه»:
 *    فقط با «اعمال فیلتر».
 *  - ویجت بعد از هر بار از سرور تازه می‌شود (گزینه‌های فرعی/شاخه و
 *    تعدادها به انتخاب بستگی دارند)؛ باز/بسته بودن، اسکرول، جستجوی داخل
 *    بخش، «نمایش بیشتر» و فوکوس کیبورد به نسخهٔ تازه منتقل می‌شود.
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

	function normalize( text ) {
		return String( text ).replace( /‌/g, '' ).replace( /[يى]/g, 'ی' ).replace( /ك/g, 'ک' ).toLowerCase().trim();
	}

	function store( key, value ) {
		try {
			if ( value === undefined ) {
				return window.sessionStorage.getItem( key );
			}
			window.sessionStorage.setItem( key, value );
		} catch ( e ) {}
		return null;
	}

	function Filter( form ) {
		this.form = form;
		this.cfg = json( form.getAttribute( 'data-tk-pf' ), {} );
		this.timer = 0;
		this.focusKey = '';
		this.scroll = {};
		form.classList.add( 'is-js' );
		this.setup();
		this.bind();
	}

	Filter.prototype.groups = function () {
		return Array.prototype.slice.call( this.form.querySelectorAll( '.tk-pf__group' ) );
	};

	Filter.prototype.setup = function () {
		var self = this;
		var mobile = window.matchMedia && window.matchMedia( '(max-width: 767px)' ).matches;
		this.groups().forEach( function ( g ) {
			var saved = self.cfg.remember ? store( 'tk-pf:' + self.cfg.uid + ':' + g.getAttribute( 'data-key' ) ) : null;
			var hasSelection = !! g.querySelector( '.tk-pf__input:not(.tk-pf__all):checked' );
			if ( saved && ! hasSelection ) {
				self.toggle( g, saved === 'open', true );
			} else if ( mobile && g.classList.contains( 'is-closed-mobile' ) && ! hasSelection ) {
				self.toggle( g, false, true );
			}
			var list = g.querySelector( '.tk-pf__list' );
			if ( list ) {
				self.edge( list );
			}
		} );
	};

	Filter.prototype.bind = function () {
		var self = this;
		var form = this.form;

		form.addEventListener( 'click', function ( e ) {
			var head = e.target.closest( 'button.tk-pf__head' );
			var more = e.target.closest( '.tk-pf__more' );
			var chip = e.target.closest( '.tk-pf__chip' );
			if ( head ) {
				var g = head.closest( '.tk-pf__group' );
				self.toggle( g, ! g.classList.contains( 'is-open' ) );
			} else if ( more ) {
				var grp = more.closest( '.tk-pf__group' );
				var on = ! grp.classList.contains( 'is-more' );
				grp.classList.toggle( 'is-more', on );
				more.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
				more.firstChild.nodeValue = ( on ? more.getAttribute( 'data-less' ) : more.getAttribute( 'data-more' ) ) + ' ';
				self.edge( grp.querySelector( '.tk-pf__list' ) );
			} else if ( chip ) {
				self.removeChip( chip.getAttribute( 'data-param' ), chip.getAttribute( 'data-value' ) );
			} else if ( e.target.closest( '.tk-pf__clear' ) ) {
				Array.prototype.forEach.call( form.querySelectorAll( '.tk-pf__input' ), function ( i ) {
					i.checked = i.classList.contains( 'tk-pf__all' );
				} );
				self.sync();
				self.apply( true, self.chipParams( true ) );
			}
		} );

		form.addEventListener( 'change', function ( e ) {
			var input = e.target.closest( '.tk-pf__input' );
			if ( ! input ) {
				return;
			}
			var g = input.closest( '.tk-pf__group' );
			if ( input.classList.contains( 'tk-pf__all' ) ) {
				Array.prototype.forEach.call( g.querySelectorAll( '.tk-pf__input:not(.tk-pf__all)' ), function ( i ) {
					i.checked = false;
				} );
				input.checked = true;
			}
			self.sync();
			if ( self.cfg.apply !== 'button' ) {
				self.apply( false );
			}
		} );

		form.addEventListener( 'input', function ( e ) {
			if ( e.target.classList.contains( 'tk-pf__search' ) ) {
				self.search( e.target.closest( '.tk-pf__group' ), e.target.value );
			}
		} );

		form.addEventListener( 'scroll', function ( e ) {
			if ( e.target.classList && e.target.classList.contains( 'tk-pf__list' ) ) {
				self.scroll[ e.target.closest( '.tk-pf__group' ).getAttribute( 'data-key' ) ] = e.target.scrollTop;
				self.edge( e.target );
			}
		}, true );

		form.addEventListener( 'focusin', function ( e ) {
			self.focusKey = self.keyOf( e.target );
		} );

		form.addEventListener( 'submit', function ( e ) {
			if ( editing() ) {
				e.preventDefault();
				return;
			}
			if ( self.canSync() ) {
				e.preventDefault();
				self.apply( true );
			}
		} );
	};

	Filter.prototype.canSync = function () {
		return !! ( window.tektoLoop && window.fetch && window.URL && ! editing() );
	};

	/** باز/بسته با انیمیشن (CSS) و به خاطر سپردن */
	Filter.prototype.toggle = function ( g, open, silent ) {
		if ( ! g || g.classList.contains( 'is-static' ) ) {
			return;
		}
		if ( silent && g.classList.contains( 'is-open' ) !== open ) {
			// بازگرداندن حالت ذخیره‌شده: بی‌انیمیشن (کاربر نبیند که باز و بسته می‌شود)
			g.classList.add( 'is-instant' );
			var raf = window.requestAnimationFrame || function ( f ) {
				return setTimeout( f, 16 );
			};
			raf( function () {
				raf( function () {
					g.classList.remove( 'is-instant' );
				} );
			} );
		}
		g.classList.toggle( 'is-open', open );
		var head = g.querySelector( '.tk-pf__head' );
		if ( head && head.hasAttribute( 'aria-expanded' ) ) {
			head.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( ! silent && this.cfg.remember ) {
			store( 'tk-pf:' + this.cfg.uid + ':' + g.getAttribute( 'data-key' ), open ? 'open' : 'closed' );
		}
	};

	/** «همه» و کلاس‌های انتخاب با وضعیت چک‌باکس‌ها */
	Filter.prototype.sync = function () {
		this.groups().forEach( function ( g ) {
			var any = false;
			Array.prototype.forEach.call( g.querySelectorAll( '.tk-pf__input:not(.tk-pf__all)' ), function ( i ) {
				any = any || i.checked;
				i.closest( '.tk-pf__item' ).classList.toggle( 'is-selected', i.checked );
			} );
			var all = g.querySelector( '.tk-pf__all' );
			if ( all ) {
				all.checked = ! any;
				all.closest( '.tk-pf__item' ).classList.toggle( 'is-selected', ! any );
			}
		} );
	};

	/** پارامترهای همهٔ بخش‌های همین ویجت از وضعیت فعلی */
	Filter.prototype.params = function () {
		var out = {};
		this.groups().forEach( function ( g ) {
			var vals = Array.prototype.map.call( g.querySelectorAll( '.tk-pf__input:not(.tk-pf__all):checked' ), function ( i ) {
				return i.value;
			} );
			out[ g.getAttribute( 'data-param' ) ] = vals.length ? vals.join( g.getAttribute( 'data-logic' ) === 'and' ? '.' : ',' ) : null;
		} );
		return out;
	};

	/** فیلترهای فعالِ بخش‌هایی که الان دیده نمی‌شوند (برای «حذف همه») */
	Filter.prototype.chipParams = function ( clear ) {
		var out = {};
		Array.prototype.forEach.call( this.form.querySelectorAll( '.tk-pf__chip' ), function ( c ) {
			if ( clear ) {
				out[ c.getAttribute( 'data-param' ) ] = null;
			}
		} );
		return out;
	};

	Filter.prototype.removeChip = function ( param, value ) {
		var input = this.form.querySelector( '.tk-pf__group[data-param="' + param + '"] .tk-pf__input[value="' + value + '"]' );
		if ( input ) {
			input.checked = false;
			this.sync();
			this.apply( true );
			return;
		}
		// بخشش دیده نمی‌شود: از نشانی
		var extra = {};
		try {
			var cur = new URL( window.location.href ).searchParams.get( param ) || '';
			var rest = cur.split( /[,.]/ ).filter( function ( v ) {
				return v && v !== value;
			} );
			extra[ param ] = rest.length ? rest.join( cur.indexOf( '.' ) !== -1 ? '.' : ',' ) : null;
		} catch ( e ) {}
		this.apply( true, extra );
	};

	/** @param {boolean} now بدون مکث (دکمه، برچسب، حذف همه) */
	Filter.prototype.apply = function ( now, extra ) {
		var self = this;
		clearTimeout( this.timer );
		if ( ! now ) {
			this.timer = setTimeout( function () {
				self.apply( true, extra );
			}, 300 );
			return;
		}
		var params = this.params();
		Object.keys( extra || {} ).forEach( function ( k ) {
			if ( ! ( k in params ) || params[ k ] === null ) {
				params[ k ] = extra[ k ];
			}
		} );

		if ( ! this.canSync() ) {
			window.location.href = this.urlFallback( params );
			return;
		}
		this.form.classList.add( 'is-busy' );
		window.tektoLoop.load( this.form, {
			query: this.cfg.query,
			target: this.cfg.target,
			direction: 'after',
			url: window.tektoLoop.url( params ),
			history: 'push',
		} );
	};

	Filter.prototype.urlFallback = function ( params ) {
		var u = new URL( window.location.href );
		u.pathname = u.pathname.replace( /\/page\/\d+\/?$/, '/' );
		u.searchParams.delete( 'paged' );
		Object.keys( params ).forEach( function ( k ) {
			if ( params[ k ] ) {
				u.searchParams.set( k, params[ k ] );
			} else {
				u.searchParams.delete( k );
			}
		} );
		return u.toString();
	};

	/** جستجوی داخل بخش (فقط نمایش؛ درخواست نمی‌فرستد) */
	Filter.prototype.search = function ( g, text ) {
		var q = normalize( text );
		var shown = 0;
		g.classList.toggle( 'is-more', !! q || g.classList.contains( 'is-more' ) );
		Array.prototype.forEach.call( g.querySelectorAll( '.tk-pf__item:not(.tk-pf__item--all)' ), function ( li ) {
			var hit = ! q || ( li.getAttribute( 'data-name' ) || '' ).indexOf( q ) !== -1;
			li.classList.toggle( 'is-filtered', ! hit );
			shown += hit ? 1 : 0;
		} );
		var none = g.querySelector( '.tk-pf__none' );
		if ( none ) {
			none.hidden = shown > 0;
		}
		this.edge( g.querySelector( '.tk-pf__list' ) );
	};

	/** محو لبهٔ پایین وقتی گزینهٔ بیشتری زیر اسکرول هست */
	Filter.prototype.edge = function ( list ) {
		if ( list ) {
			list.classList.toggle( 'can-scroll-down', list.scrollHeight - list.scrollTop - list.clientHeight > 4 );
		}
	};

	Filter.prototype.keyOf = function ( el ) {
		var g = el.closest && el.closest( '.tk-pf__group' );
		var key = g ? g.getAttribute( 'data-key' ) : '';
		if ( el.classList.contains( 'tk-pf__all' ) ) {
			return 'all|' + key;
		}
		if ( el.classList.contains( 'tk-pf__input' ) ) {
			return 'opt|' + el.value;
		}
		if ( el.classList.contains( 'tk-pf__head' ) ) {
			return 'head|' + key;
		}
		if ( el.classList.contains( 'tk-pf__search' ) ) {
			return 'search|' + key;
		}
		return '';
	};

	Filter.prototype.find = function ( fk ) {
		var parts = fk.split( '|' );
		var sel = {
			all: '.tk-pf__group[data-key="' + parts[ 1 ] + '"] .tk-pf__all',
			opt: '.tk-pf__input[value="' + parts[ 1 ] + '"]',
			head: '.tk-pf__group[data-key="' + parts[ 1 ] + '"] .tk-pf__head',
			search: '.tk-pf__group[data-key="' + parts[ 1 ] + '"] .tk-pf__search',
		}[ parts[ 0 ] ];
		return sel ? this.form.querySelector( sel ) : null;
	};

	/** حالت نسخهٔ قبلی همین ویجت (پیش از تعویض با پاسخ سرور) */
	Filter.prototype.restore = function ( old ) {
		var self = this;
		old.groups().forEach( function ( og ) {
			var key = og.getAttribute( 'data-key' );
			var g = self.form.querySelector( '.tk-pf__group[data-key="' + key + '"]' );
			if ( ! g ) {
				return;
			}
			self.toggle( g, og.classList.contains( 'is-open' ), true );
			g.classList.toggle( 'is-more', og.classList.contains( 'is-more' ) );
			var os = og.querySelector( '.tk-pf__search' );
			var ns = g.querySelector( '.tk-pf__search' );
			if ( os && ns && os.value ) {
				ns.value = os.value;
				self.search( g, os.value );
			}
			var list = g.querySelector( '.tk-pf__list' );
			if ( list && old.scroll[ key ] ) {
				list.scrollTop = old.scroll[ key ];
				self.scroll[ key ] = old.scroll[ key ];
			}
			self.edge( list );
		} );
		var lost = ! document.activeElement || document.activeElement === document.body;
		if ( old.focusKey && old.hadFocus && lost ) {
			var el = this.find( old.focusKey );
			if ( el ) {
				try {
					el.focus( { preventScroll: true } );
				} catch ( e ) {}
				this.focusKey = old.focusKey;
			}
		}
	};

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.matches && scope.matches( 'form.tk-pf[data-tk-pf]' ) ? [ scope ] : scope.querySelectorAll( 'form.tk-pf[data-tk-pf]' );
		Array.prototype.forEach.call( nodes, function ( form ) {
			if ( ! form.tektoFilter ) {
				form.tektoFilter = new Filter( form );
			}
		} );
	}

	// پیش از تعویض: فوکوس داخل ویجت بود؟ (بعد از تعویض دیگر قابل خواندن نیست)
	document.addEventListener( 'focusout', function ( e ) {
		var form = e.target.closest && e.target.closest( 'form.tk-pf' );
		// فقط وقتی کاربر واقعاً جای دیگری رفته؛ حذف شدن گره (تعویض) relatedTarget ندارد
		if ( form && form.tektoFilter && e.relatedTarget && ! form.contains( e.relatedTarget ) ) {
			form.tektoFilter.hadFocus = false;
		}
	} );
	document.addEventListener( 'focusin', function ( e ) {
		var form = e.target.closest && e.target.closest( 'form.tk-pf' );
		if ( form && form.tektoFilter ) {
			form.tektoFilter.hadFocus = true;
		}
	} );

	document.addEventListener( 'tekto:swap', function ( e ) {
		var from = e.detail && e.detail.from;
		var to = e.detail && e.detail.to;
		var oldForm = from && ( from.matches && from.matches( 'form.tk-pf' ) ? from : from.querySelector && from.querySelector( 'form.tk-pf' ) );
		if ( ! oldForm || ! oldForm.tektoFilter ) {
			return;
		}
		init( to );
		var newForm = to.matches && to.matches( 'form.tk-pf' ) ? to : to.querySelector( 'form.tk-pf' );
		if ( newForm && newForm.tektoFilter ) {
			newForm.tektoFilter.restore( oldForm.tektoFilter );
		}
	} );

	window.tektoProductFilter = { init: init };

	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-product-filter.default', function ( $scope ) {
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

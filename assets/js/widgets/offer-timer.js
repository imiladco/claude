/**
 * ویجت تایمر آفر — شمارش زنده.
 *
 * قواعد همان Countdown.php و Schedule.php است. هر ثانیه از روی Date.now
 * دوباره حساب می‌شود (نه کم کردن یک ثانیه)، پس تب پس‌زمینه یا خواب
 * دستگاه باعث عقب‌افتادن نمی‌شود. یک تایمر سراسری همهٔ ویجت‌ها را می‌گرداند.
 */
( function () {
	'use strict';

	var UNITS = { days: 86400000, hours: 3600000, minutes: 60000, seconds: 1000 };
	var ORDER = [ 'days', 'hours', 'minutes', 'seconds' ];
	var FA = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];
	var STORAGE = 'tektoOfferTimer:';
	var timers = [];
	var clock = null;
	var starting = false;

	function digits( text, persian ) {
		return persian ? String( text ).replace( /[0-9]/g, function ( d ) {
			return FA[ d ];
		} ) : String( text );
	}

	/** همان Countdown::split */
	function split( ms, shown ) {
		var remaining = Math.max( 0, Math.floor( ms / 1000 ) * 1000 );
		var out = {};
		var parent = 0;

		ORDER.forEach( function ( unit ) {
			if ( shown.indexOf( unit ) === -1 ) {
				return;
			}
			out[ unit ] = Math.floor( ( parent ? remaining % parent : remaining ) / UNITS[ unit ] );
			parent = UNITS[ unit ];
		} );

		return out;
	}

	/** همان Countdown::cycle_end */
	function cycleEnd( anchor, cycle, now ) {
		if ( cycle <= 0 || now < anchor ) {
			return anchor;
		}
		return anchor + ( Math.floor( ( now - anchor ) / cycle ) + 1 ) * cycle;
	}

	function storage() {
		try {
			return window.localStorage;
		} catch ( e ) {
			return null;
		}
	}

	/** شروع «از اولین بازدید» این کاربر؛ بدون localStorage همین بازدید */
	function visitorStart( key, now ) {
		var store = storage();
		var saved = null;

		if ( store ) {
			try {
				saved = parseInt( store.getItem( STORAGE + key ), 10 );
				if ( ! saved || saved > now ) {
					saved = now;
					store.setItem( STORAGE + key, String( now ) );
				}
			} catch ( e ) {
				saved = now;
			}
		}

		return saved || now;
	}

	function Timer( el ) {
		this.el = el;
		this.cfg = JSON.parse( el.getAttribute( 'data-tk-offer' ) );
		this.nums = {};
		this.groups = {};

		var self = this;
		Array.prototype.forEach.call( el.querySelectorAll( '.tk-offer__group' ), function ( group ) {
			var unit = group.getAttribute( 'data-unit' );
			self.groups[ unit ] = group;
			self.nums[ unit ] = group.querySelector( '.tk-offer__num' );
		} );

		this.timerEl = el.querySelector( '.tk-offer__timer' );
		this.unitsEl = el.querySelector( '.tk-offer__units' );
		this.endEl = el.querySelector( '.tk-offer__end' );
		this.editor = document.body.classList.contains( 'elementor-editor-active' );

		if ( this.cfg.visitor ) {
			var start = visitorStart( this.cfg.id, Date.now() );
			this.cfg.end = start + this.cfg.visitor;
		}
	}

	/** مقصد دورهٔ جاری؛ null یعنی تمام شده و تکرار ندارد */
	Timer.prototype.target = function ( now ) {
		var c = this.cfg;

		if ( c.end === null ) {
			return null;
		}
		if ( now < c.end ) {
			return c.end;
		}
		return c.cycle > 0 ? cycleEnd( c.end, c.cycle, now ) : null;
	};

	Timer.prototype.tick = function ( now ) {
		var c = this.cfg;
		var end = this.target( now );

		if ( end === null ) {
			this.finish();
			return;
		}

		var remaining = end - now;
		var parts = split( remaining, c.units );
		var aria = [];

		for ( var unit in parts ) {
			var text = String( parts[ unit ] );
			if ( c.pad && parts[ unit ] < 10 ) {
				text = '0' + text;
			}
			text = digits( text, c.persian );
			if ( this.nums[ unit ] && this.nums[ unit ].textContent !== text ) {
				this.nums[ unit ].textContent = text;
			}
			if ( unit === 'days' && this.groups.days ) {
				this.groups.days.hidden = c.hideDays && parts.days === 0;
			}
			aria.push( digits( parts[ unit ], c.persian ) + ' ' + c.labels[ unit ] );
		}

		this.timerEl.setAttribute( 'aria-label', aria.join( '، ' ) );
		this.el.classList.toggle( 'tk-offer--urgent', c.urgent > 0 && remaining <= c.urgent );
		this.el.classList.remove( 'tk-offer--expired' );
	};

	Timer.prototype.finish = function () {
		var c = this.cfg;

		this.el.classList.add( 'tk-offer--expired' );
		this.el.classList.remove( 'tk-offer--urgent' );

		for ( var unit in this.nums ) {
			this.nums[ unit ].textContent = digits( c.pad ? '00' : '0', c.persian );
		}

		// در ویرایشگر چیزی پنهان نمی‌شود تا بشود استایلش را داد
		if ( this.editor ) {
			return;
		}

		if ( c.endAction === 'hide' ) {
			var widget = this.el.closest( '.elementor-widget' ) || this.el;
			widget.hidden = true;
			widget.style.display = 'none';
		} else if ( c.endAction === 'hide_timer' ) {
			this.timerEl.hidden = true;
		} else if ( c.endAction === 'message' && c.endText ) {
			this.unitsEl.hidden = true;
			this.endEl.hidden = false;
		}

		this.done = true;
	};

	function run() {
		var now = Date.now();
		timers = timers.filter( function ( t ) {
			return ! t.done && document.contains( t.el );
		} );
		timers.forEach( function ( t ) {
			t.tick( now );
		} );
		if ( ! timers.length && clock ) {
			clearInterval( clock );
			clock = null;
		}
	}

	function init( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( '.tk-offer[data-tk-offer]' ), function ( el ) {
			if ( el.tektoTimer ) {
				return;
			}
			try {
				el.tektoTimer = new Timer( el );
				timers.push( el.tektoTimer );
				el.tektoTimer.tick( Date.now() );
			} catch ( e ) {
				// دادهٔ خراب نباید بقیهٔ تایمرهای صفحه را از کار بیندازد
			}
		} );

		if ( timers.length && ! clock && ! starting ) {
			starting = true;
			// هم‌گام با مرز ثانیه، تا عددها با ساعت سیستم هم‌زمان عوض شوند
			setTimeout( function () {
				starting = false;
				run();
				if ( timers.length && ! clock ) {
					clock = setInterval( run, 1000 );
				}
			}, 1000 - ( Date.now() % 1000 ) );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	// ویرایشگر المنتور و لیستینگ‌های ایجکسی (بارگذاری بیشتر جت‌انجین)
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/tekto-offer-timer.default', function ( $scope ) {
				init( $scope[ 0 ] );
			} );
		}
	} );

	// محتوای ایجکسی (بارگذاری بیشتر لیستینگ جت‌انجین، فیلترها، پاپ‌آپ‌ها):
	// به رویداد افزونهٔ خاصی وابسته نیست، هر تایمر تازه‌ای در DOM را می‌گیرد
	if ( window.MutationObserver ) {
		var pending = null;
		new MutationObserver( function ( records ) {
			// عوض شدن متن اعداد خودِ تایمر (گره متنی) نادیده گرفته می‌شود
			var added = records.some( function ( r ) {
				return Array.prototype.some.call( r.addedNodes, function ( n ) {
					return n.nodeType === 1;
				} );
			} );
			if ( ! added || pending ) {
				return;
			}
			pending = setTimeout( function () {
				pending = null;
				init();
			}, 150 );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}

	window.tektoOfferTimer = { init: init, split: split, cycleEnd: cycleEnd, tick: run };
}() );

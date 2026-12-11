/* دروازه — اپ تنظیمات پیشخوان (بدون وابستگی) */
( function () {
	'use strict';

	var D = window.DVZ;
	var root = document.getElementById( 'dvz-app' );
	if ( ! D || ! root ) {
		return;
	}

	/* ================= وضعیت ================= */

	var saved = clone( D.state );
	var state = clone( D.state );
	var secrets = D.secrets || {};
	var log = D.log || [];
	var stats = D.stats || {};
	var GW = {};
	D.gateways.forEach( function ( g ) {
		GW[ g.id ] = g;
	} );
	var EV = {};
	D.events.forEach( function ( e ) {
		EV[ e.id ] = e;
	} );
	var SAMPLE = {};
	D.variables.forEach( function ( v ) {
		SAMPLE[ v.key ] = v.sample;
	} );

	var ui = {
		section: 'overview',
		msgGateway: '', // سامانه‌ای که پیامک‌هایش ویرایش می‌شود
		msgEvent: 'login_otp',
		editSecret: {}, // gw.key => true وقتی کاربر «تغییر» زده
		picker: null, // 'gateway' | 'backup'
		pickerQuery: '',
		logFilter: 'all',
		saving: false,
	};

	var SECTIONS = [
		{ id: 'overview', label: 'نمای کلی', icon: 'grid' },
		{ id: 'gateways', label: 'سامانهٔ پیامک', icon: 'antenna' },
		{ id: 'messages', label: 'متن پیامک‌ها', icon: 'message' },
		{ id: 'login', label: 'ورود و ثبت‌نام', icon: 'user' },
		{ id: 'security', label: 'امنیت و محدودیت', icon: 'shield' },
		{ id: 'logs', label: 'گزارش ارسال', icon: 'pulse' },
		{ id: 'advanced', label: 'پیشرفته', icon: 'sliders' },
	];

	var SUGGEST = {
		login_otp: 'کد ورود شما به {site_name}: {code}',
		register_otp: 'کد تأیید ثبت‌نام در {site_name}: {code}',
		reset_otp: 'کد بازیابی رمز عبور {site_name}: {code}',
		welcome_register: '{first_name} عزیز، به {site_name} خوش آمدید.',
		welcome_login: 'ورود به حساب شما در {site_name} — ساعت {time}',
		admin_new_user: 'کاربر جدید در {site_name}: {phone}',
	};

	var PRESETS = {
		easy: { label: 'آسان‌گیر', desc: 'تجربهٔ روان، محدودیت کمتر', v: { code_length: 4, code_ttl: 300, resend_after: 45, max_tries: 5, phone_hourly: 10, ip_hourly: 40, lock_fails: 20 } },
		balanced: { label: 'متعادل', desc: 'پیشنهاد برای بیشتر فروشگاه‌ها', v: { code_length: 5, code_ttl: 120, resend_after: 60, max_tries: 5, phone_hourly: 5, ip_hourly: 20, lock_fails: 10 } },
		strict: { label: 'سخت‌گیر', desc: 'حداکثر امنیت و صرفه‌جویی در اعتبار', v: { code_length: 6, code_ttl: 90, resend_after: 90, max_tries: 3, phone_hourly: 3, ip_hourly: 10, lock_fails: 5 } },
	};

	/* ================= ابزار ================= */

	function clone( o ) {
		return JSON.parse( JSON.stringify( o ) );
	}
	function h( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	function fa( n ) {
		return Number( n || 0 ).toLocaleString( 'fa-IR' );
	}
	function faText( s ) {
		return String( s ).replace( /\d/g, function ( d ) {
			return '۰۱۲۳۴۵۶۷۸۹'[ d ];
		} );
	}
	function get( path ) {
		return path.split( '.' ).reduce( function ( o, k ) {
			return o == null ? undefined : o[ k ];
		}, state );
	}
	function set( path, value ) {
		var keys = path.split( '.' );
		var o = state;
		keys.slice( 0, -1 ).forEach( function ( k ) {
			if ( o[ k ] == null || typeof o[ k ] !== 'object' ) {
				o[ k ] = {};
			}
			o = o[ k ];
		} );
		o[ keys[ keys.length - 1 ] ] = value;
	}
	function dirty() {
		return JSON.stringify( state ) !== JSON.stringify( saved );
	}
	function duration( sec ) {
		sec = Number( sec );
		if ( sec < 60 ) {
			return fa( sec ) + ' ثانیه';
		}
		if ( sec % 60 === 0 ) {
			return fa( sec / 60 ) + ' دقیقه';
		}
		return fa( Math.floor( sec / 60 ) ) + ' دقیقه و ' + fa( sec % 60 ) + ' ثانیه';
	}
	function ago( t ) {
		var s = Math.max( 0, Math.floor( Date.now() / 1000 ) - t );
		if ( s < 60 ) {
			return 'همین الان';
		}
		if ( s < 3600 ) {
			return fa( Math.floor( s / 60 ) ) + ' دقیقه پیش';
		}
		if ( s < 86400 ) {
			return fa( Math.floor( s / 3600 ) ) + ' ساعت پیش';
		}
		return fa( Math.floor( s / 86400 ) ) + ' روز پیش';
	}
	function fullDate( t ) {
		try {
			return new Date( t * 1000 ).toLocaleString( 'fa-IR', { dateStyle: 'medium', timeStyle: 'short' } );
		} catch ( e ) {
			return '';
		}
	}
	function hue( id ) {
		var n = 0;
		for ( var i = 0; i < id.length; i++ ) {
			n = ( n * 31 + id.charCodeAt( i ) ) % 360;
		}
		return n;
	}
	function monogram( g, size ) {
		var letter = g.label.replace( /[^؀-ۿa-zA-Z]/g, '' ).charAt( 0 ).toUpperCase();
		return '<span class="dvz-mono' + ( size ? ' is-' + size : '' ) + '" style="--h:' + hue( g.id ) + '">' + h( letter ) + '</span>';
	}
	function store( key, value ) {
		try {
			if ( value === undefined ) {
				return window.localStorage.getItem( 'dvz.' + key );
			}
			window.localStorage.setItem( 'dvz.' + key, value );
		} catch ( e ) {}
		return null;
	}

	/* ================= آیکون‌ها ================= */

	var ICONS = {
		grid: '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
		antenna: '<path d="M12 12v9M8.5 8.5a5 5 0 0 1 7 0M5.6 5.6a9 9 0 0 1 12.8 0"/><circle cx="12" cy="12" r="1.5"/>',
		message: '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>',
		user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		shield: '<path d="M12 3 5 6v5c0 4.5 3 8.5 7 10 4-1.5 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/>',
		pulse: '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
		sliders: '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
		check: '<path d="m5 12 5 5 9-10"/>',
		x: '<path d="M6 6l12 12M18 6 6 18"/>',
		alert: '<path d="M12 4 2.5 20h19z"/><path d="M12 10v4M12 17v.5"/>',
		search: '<circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/>',
		lock: '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		external: '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
		send: '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		trash: '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
		wand: '<path d="m4 20 11-11M14 4l1 2 2 1-2 1-1 2-1-2-2-1 2-1zM19 11l.7 1.3L21 13l-1.3.7L19 15l-.7-1.3L17 13l1.3-.7z"/>',
		swap: '<path d="M7 4 3 8l4 4M3 8h14M17 12l4 4-4 4M21 16H7"/>',
		bolt: '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
		import: '<path d="M12 3v12M7 10l5 5 5-5M4 19h16"/>',
		phone: '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
		key: '<circle cx="8" cy="14" r="4"/><path d="m11 11 9-9M17 5l2 2M15 7l2 2"/>',
		info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
	};
	function icon( name, cls ) {
		return '<svg class="dvz-i' + ( cls ? ' ' + cls : '' ) + '" viewBox="0 0 24 24" aria-hidden="true">' + ( ICONS[ name ] || '' ) + '</svg>';
	}

	/* ================= منطق آمادگی ================= */

	function gwReady( id ) {
		var g = GW[ id ];
		if ( ! g ) {
			return false;
		}
		var c = state.sms.gateways[ id ] || {};
		return g.fields.every( function ( f ) {
			if ( f.optional || f.type === 'checkbox' ) {
				return true;
			}
			if ( f.type === 'secret' ) {
				return !! c[ f.key ] || !! ( secrets[ id ] && secrets[ id ][ f.key ] );
			}
			return String( c[ f.key ] || '' ).trim() !== '';
		} );
	}
	function eventReady( id, ev ) {
		var g = GW[ id ];
		if ( ! g ) {
			return false;
		}
		var c = state.sms.gateways[ id ] || {};
		var row = ( c.events || {} )[ ev ] || {};
		if ( g.mode === 'text' ) {
			if ( EV[ ev ].otp && c.otp_service ) {
				return true;
			}
			return String( row.text || '' ).trim() !== '';
		}
		return String( row.pattern || '' ).trim() !== '';
	}
	function eventOn( ev ) {
		var e = EV[ ev ];
		if ( e.otp ) {
			return ev !== 'reset_otp' || state.auth.login_method !== 'code';
		}
		return !! state.auth[ e.flag ];
	}
	function neededEvents() {
		return D.events.filter( function ( e ) {
			return eventOn( e.id );
		} ).map( function ( e ) {
			return e.id;
		} );
	}
	function steps() {
		var gw = state.sms.gateway;
		var evs = neededEvents();
		var missing = gw ? evs.filter( function ( e ) {
			return ! eventReady( gw, e );
		} ) : evs;
		var adminPhone = ! state.auth.admin_notify || String( state.auth.admin_phone || '' ).trim() !== '';
		return [
			{ id: 'pick', label: 'انتخاب سامانهٔ پیامک', desc: gw ? 'سامانهٔ اصلی: ' + GW[ gw ].label : 'سامانه‌ای که حساب کاربری‌اش را دارید', done: !! gw, go: 'gateways' },
			{ id: 'connect', label: 'اطلاعات اتصال', desc: gw && gwReady( gw ) ? 'کامل است' : 'نام کاربری، رمز یا کلید API پنل', done: !! gw && gwReady( gw ), go: 'gateways' },
			{ id: 'messages', label: 'متن پیامک‌ها', desc: missing.length ? fa( missing.length ) + ' پیامک تنظیم نشده: ' + missing.map( function ( e ) {
				return EV[ e ].label;
			} ).join( '، ' ) : 'همهٔ پیامک‌های فعال آماده‌اند', done: !! gw && ! missing.length && adminPhone, go: 'messages' },
			{ id: 'test', label: 'یک ارسال آزمایشی موفق', desc: 'مطمئن شوید پیامک واقعاً می‌رسد', done: log.some( function ( r ) {
				return r.ok;
			} ), go: 'messages' },
		];
	}
	function readiness() {
		var s = steps();
		return { done: s.filter( function ( x ) {
			return x.done;
		} ).length, total: s.length, critical: s.slice( 0, 3 ).every( function ( x ) {
			return x.done;
		} ) };
	}

	/* ================= REST ================= */

	function api( route, body ) {
		return fetch( D.rest + route, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': D.nonce },
			body: JSON.stringify( body || {} ),
		} ).then( function ( r ) {
			return r.json().then( function ( data ) {
				if ( ! r.ok ) {
					throw new Error( ( data && data.message ) || 'درخواست انجام نشد.' );
				}
				return data;
			} );
		} );
	}
	function draft() {
		return { sms: state.sms, auth: state.auth };
	}

	/* ================= اعلان‌ها ================= */

	function toast( msg, type ) {
		var box = root.querySelector( '.dvz-toasts' );
		var el = document.createElement( 'div' );
		el.className = 'dvz-toast is-' + ( type || 'ok' );
		el.innerHTML = icon( type === 'bad' ? 'alert' : 'check' ) + '<span>' + h( msg ) + '</span>';
		box.appendChild( el );
		setTimeout( function () {
			el.classList.add( 'is-out' );
			setTimeout( function () {
				el.remove();
			}, 300 );
		}, 3200 );
	}

	/* ================= پوسته ================= */

	function shell() {
		root.innerHTML =
			'<header class="dvz-top">' +
			'<div class="dvz-brand"><span class="dvz-logo">' + icon( 'shield' ) + '</span><div><strong>دروازه</strong><small>ورود و ثبت‌نام با پیامک</small></div></div>' +
			'<button type="button" class="dvz-health" data-go="overview"></button>' +
			'</header>' +
			'<div class="dvz-body"><nav class="dvz-nav"></nav><main class="dvz-main" tabindex="-1"></main></div>' +
			'<div class="dvz-savebar" role="region" aria-label="ذخیره"><span>' + icon( 'info' ) + 'تغییرات ذخیره نشده دارید</span><div><button type="button" class="dvz-btn is-ghost" data-action="discard">انصراف</button><button type="button" class="dvz-btn is-primary" data-action="save"><span>ذخیره</span><kbd>Ctrl S</kbd></button></div></div>' +
			'<div class="dvz-toasts" aria-live="polite"></div>' +
			'<div class="dvz-modal" hidden></div>';
		chrome();
	}

	function chrome() {
		var r = readiness();
		var health = root.querySelector( '.dvz-health' );
		health.className = 'dvz-health ' + ( r.critical ? 'is-ok' : 'is-warn' );
		health.innerHTML = r.critical ? '<i></i>فعال و آماده' : '<i></i>' + fa( r.total - r.done ) + ' قدم تا راه‌اندازی';

		var s = steps();
		var flags = {
			gateways: ! s[ 0 ].done || ! s[ 1 ].done,
			messages: s[ 0 ].done && ! s[ 2 ].done,
		};
		root.querySelector( '.dvz-nav' ).innerHTML = SECTIONS.map( function ( sec ) {
			return '<a href="#' + sec.id + '" class="' + ( ui.section === sec.id ? 'is-active' : '' ) + '"' + ( ui.section === sec.id ? ' aria-current="page"' : '' ) + '>' + icon( sec.icon ) + '<span>' + sec.label + '</span>' + ( flags[ sec.id ] ? '<b class="dvz-dot" title="نیاز به تنظیم"></b>' : '' ) + '</a>';
		} ).join( '' ) + '<div class="dvz-nav-foot">نسخهٔ ' + h( faText( D.version ) ) + '</div>';

		root.querySelector( '.dvz-savebar' ).classList.toggle( 'is-on', dirty() );
	}

	function go( section, keepScroll ) {
		if ( ! SECTIONS.some( function ( s ) {
			return s.id === section;
		} ) ) {
			section = 'overview';
		}
		ui.section = section;
		if ( location.hash.slice( 1 ) !== section ) {
			history.replaceState( null, '', '#' + section );
		}
		render();
		if ( ! keepScroll ) {
			window.scrollTo( 0, 0 );
		}
	}

	function render() {
		var main = root.querySelector( '.dvz-main' );
		var fn = VIEWS[ ui.section ];
		main.innerHTML = '<div class="dvz-view is-' + ui.section + '">' + fn() + '</div>';
		chrome();
		live();
	}

	/* ================= اجزای فرم ================= */

	function field( label, control, desc, cls ) {
		return '<label class="dvz-field' + ( cls ? ' ' + cls : '' ) + '"><span class="dvz-label">' + label + '</span>' + control + ( desc ? '<small class="dvz-help">' + desc + '</small>' : '' ) + '</label>';
	}
	function input( path, attrs ) {
		return '<input class="dvz-input" data-bind="' + path + '" value="' + h( get( path ) ) + '" ' + ( attrs || '' ) + '>';
	}
	function select( path, options, attrs ) {
		var v = String( get( path ) );
		return '<div class="dvz-select"><select data-bind="' + path + '" ' + ( attrs || '' ) + '>' + options.map( function ( o ) {
			return '<option value="' + h( o[ 0 ] ) + '"' + ( String( o[ 0 ] ) === v ? ' selected' : '' ) + '>' + h( o[ 1 ] ) + '</option>';
		} ).join( '' ) + '</select></div>';
	}
	function toggle( path, label, desc, attrs ) {
		var on = !! get( path );
		return '<label class="dvz-toggle"><input type="checkbox" data-bind="' + path + '"' + ( on ? ' checked' : '' ) + ' ' + ( attrs || '' ) + '><span class="dvz-switch"></span><span class="dvz-toggle-text"><strong>' + label + '</strong>' + ( desc ? '<small>' + desc + '</small>' : '' ) + '</span></label>';
	}
	function segmented( path, options, small ) {
		var v = String( get( path ) );
		return '<div class="dvz-seg' + ( small ? ' is-sm' : '' ) + '" role="radiogroup">' + options.map( function ( o ) {
			return '<label><input type="radio" name="' + path + '" value="' + h( o[ 0 ] ) + '" data-bind="' + path + '"' + ( String( o[ 0 ] ) === v ? ' checked' : '' ) + '><span>' + h( o[ 1 ] ) + '</span></label>';
		} ).join( '' ) + '</div>';
	}
	function card( title, body, opts ) {
		opts = opts || {};
		return '<section class="dvz-card' + ( opts.cls ? ' ' + opts.cls : '' ) + '">' + ( title ? '<header class="dvz-card-head"><div><h2>' + title + '</h2>' + ( opts.desc ? '<p>' + opts.desc + '</p>' : '' ) + '</div>' + ( opts.aside || '' ) + '</header>' : '' ) + body + '</section>';
	}
	function pageHead( title, desc, aside ) {
		return '<div class="dvz-page-head"><div><h1>' + title + '</h1>' + ( desc ? '<p>' + desc + '</p>' : '' ) + '</div>' + ( aside || '' ) + '</div>';
	}

	/* ================= نمای کلی ================= */

	function days( n ) {
		var out = [];
		var d = new Date();
		for ( var i = n - 1; i >= 0; i-- ) {
			var x = new Date( d.getFullYear(), d.getMonth(), d.getDate() - i );
			var key = x.getFullYear() + '-' + String( x.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( x.getDate() ).padStart( 2, '0' );
			var row = stats[ key ] || [ 0, 0 ];
			out.push( { key: key, date: x, ok: row[ 0 ], fail: row[ 1 ] } );
		}
		return out;
	}

	function chart() {
		var list = days( 14 );
		var max = Math.max.apply( null, list.map( function ( d ) {
			return d.ok + d.fail;
		} ).concat( [ 4 ] ) );
		var w = 100 / list.length;
		var bars = list.map( function ( d, i ) {
			var total = d.ok + d.fail;
			var hOk = ( d.ok / max ) * 100;
			var hFail = ( d.fail / max ) * 100;
			var label = d.date.toLocaleDateString( 'fa-IR', { month: 'short', day: 'numeric' } );
			return '<div class="dvz-bar" style="width:' + w + '%" title="' + h( label + ' — ' + fa( d.ok ) + ' موفق، ' + fa( d.fail ) + ' ناموفق' ) + '">' +
				'<div class="dvz-bar-stack">' + ( total ? '<i class="is-fail" style="height:' + hFail + '%"></i><i class="is-ok" style="height:' + hOk + '%"></i>' : '<i class="is-zero"></i>' ) + '</div>' +
				'<span>' + ( i % 2 === 1 ? '' : h( label ) ) + '</span></div>';
		} ).join( '' );
		return '<div class="dvz-chart" role="img" aria-label="ارسال‌های ۱۴ روز اخیر">' + bars + '</div>';
	}

	function viewOverview() {
		var s = steps();
		var r = readiness();
		var list = days( 30 );
		var sent = 0;
		var fail = 0;
		list.forEach( function ( d ) {
			sent += d.ok;
			fail += d.fail;
		} );
		var today = list[ list.length - 1 ];
		var rate = sent + fail ? Math.round( ( sent / ( sent + fail ) ) * 100 ) : null;
		var gw = state.sms.gateway ? GW[ state.sms.gateway ] : null;
		var backup = state.sms.backup ? GW[ state.sms.backup ] : null;

		var pct = Math.round( ( r.done / r.total ) * 100 );
		var ring = '<div class="dvz-ring" style="--p:' + pct + '"><svg viewBox="0 0 36 36"><circle cx="18" cy="18" r="15.9"/><circle class="is-val" cx="18" cy="18" r="15.9" pathLength="100"/></svg><b>' + fa( r.done ) + '<small>از ' + fa( r.total ) + '</small></b></div>';

		var setup = '<div class="dvz-setup">' + ring + '<div class="dvz-setup-text"><h2>' + ( r.done === r.total ? 'همه‌چیز آماده است' : ( r.critical ? 'تقریباً تمام است' : 'راه‌اندازی دروازه' ) ) + '</h2><p>' + ( r.done === r.total ? 'کاربران با کد پیامکی وارد می‌شوند و ثبت‌نام می‌کنند. وضعیت ارسال‌ها را اینجا ببینید.' : 'چند قدم کوتاه تا اینکه کاربران با شمارهٔ موبایل وارد سایت شوند.' ) + '</p></div></div>' +
			'<ol class="dvz-steps">' + s.map( function ( st, i ) {
				return '<li class="' + ( st.done ? 'is-done' : '' ) + '"><span class="dvz-step-mark">' + ( st.done ? icon( 'check' ) : fa( i + 1 ) ) + '</span><div><strong>' + st.label + '</strong><small>' + h( st.desc ) + '</small></div>' + ( st.done ? '' : '<button type="button" class="dvz-btn is-soft is-sm" data-go="' + st.go + '">انجام بده</button>' ) + '</li>';
			} ).join( '' ) + '</ol>';

		var ehraz = D.ehraz && ! state.sms.gateway ? '<div class="dvz-banner">' + icon( 'import' ) + '<div><strong>تنظیمات افزونهٔ «احراز» پیدا شد</strong><span>سامانه، کلیدها، الگوها و تنظیمات ورود را با یک کلیک منتقل کنید؛ پیش از ذخیره می‌توانید بازبینی کنید.</span></div><button type="button" class="dvz-btn is-primary is-sm" data-action="import">انتقال</button></div>' : '';

		var tiles =
			tile( 'ارسال در ۳۰ روز', fa( sent + fail ), fail ? fa( fail ) + ' ناموفق' : 'بدون خطا', 'send' ) +
			tile( 'نرخ موفقیت', rate === null ? '—' : fa( rate ) + '٪', rate === null ? 'هنوز ارسالی نبوده' : ( rate >= 95 ? 'عالی' : 'بررسی گزارش‌ها' ), 'pulse', rate !== null && rate < 95 ? 'is-warn' : '' ) +
			tile( 'امروز', fa( today.ok + today.fail ), fa( today.ok ) + ' موفق', 'bolt' ) +
			tile( 'سامانهٔ فعال', gw ? h( gw.label ) : '—', backup ? 'پشتیبان: ' + h( backup.label ) : 'بدون پشتیبان', 'antenna' );

		var recent = log.slice( 0, 5 );
		var recentHtml = recent.length ? '<ul class="dvz-mini-log">' + recent.map( logRowMini ).join( '' ) + '</ul>' : '<div class="dvz-empty-sm">هنوز پیامکی فرستاده نشده است.</div>';

		return pageHead( 'نمای کلی', 'وضعیت راه‌اندازی و ارسال پیامک‌ها' ) + ehraz +
			card( '', setup, { cls: 'is-setup' } ) +
			'<div class="dvz-tiles">' + tiles + '</div>' +
			'<div class="dvz-cols">' +
			card( 'ارسال‌های ۱۴ روز اخیر', chart() + '<div class="dvz-legend"><span><i class="is-ok"></i>موفق</span><span><i class="is-fail"></i>ناموفق</span></div>', { cls: 'is-chart' } ) +
			card( 'آخرین ارسال‌ها', recentHtml, { aside: log.length ? '<button type="button" class="dvz-link" data-go="logs">همه</button>' : '' } ) +
			'</div>';
	}

	function tile( label, value, sub, ic, cls ) {
		return '<div class="dvz-tile ' + ( cls || '' ) + '"><span class="dvz-tile-icon">' + icon( ic ) + '</span><small>' + label + '</small><strong>' + value + '</strong><em>' + sub + '</em></div>';
	}

	function logRowMini( r ) {
		var e = EV[ r.e ];
		return '<li><span class="dvz-status-dot ' + ( r.ok ? 'is-ok' : 'is-bad' ) + '"></span><div><strong>' + h( e ? e.label : r.e ) + '</strong><small dir="ltr">' + h( r.p ) + '</small></div><time title="' + h( fullDate( r.t ) ) + '">' + ago( r.t ) + '</time></li>';
	}

	/* ================= سامانه ================= */

	function slot( key, title, desc ) {
		var id = state.sms[ key ];
		var g = id ? GW[ id ] : null;
		var body;
		if ( g ) {
			var ready = gwReady( id );
			body = '<div class="dvz-slot-main">' + monogram( g, 'lg' ) + '<div><strong>' + h( g.label ) + '</strong><span class="dvz-chip ' + ( ready ? 'is-ok' : 'is-warn' ) + '">' + ( ready ? 'اتصال کامل' : 'اطلاعات اتصال ناقص' ) + '</span></div></div>' +
				'<div class="dvz-slot-actions"><button type="button" class="dvz-btn is-soft is-sm" data-action="pick" data-slot="' + key + '">' + icon( 'swap' ) + 'تغییر</button>' + ( key === 'backup' ? '<button type="button" class="dvz-icon-btn" data-action="unset-backup" title="حذف پشتیبان" aria-label="حذف پشتیبان">' + icon( 'x' ) + '</button>' : '' ) + '</div>';
		} else {
			body = '<button type="button" class="dvz-slot-empty" data-action="pick" data-slot="' + key + '">' + icon( 'plus' ) + '<span>' + ( key === 'gateway' ? 'انتخاب سامانهٔ اصلی' : 'افزودن سامانهٔ پشتیبان' ) + '</span></button>';
		}
		return '<div class="dvz-slot' + ( g ? '' : ' is-empty' ) + '"><div class="dvz-slot-head"><span>' + title + '</span><small>' + desc + '</small></div>' + body + '</div>';
	}

	function connection( id, role ) {
		var g = GW[ id ];
		var c = state.sms.gateways[ id ];
		var base = 'sms.gateways.' + id + '.';
		var fields = g.fields.map( function ( f ) {
			if ( f.type === 'checkbox' ) {
				return '<div class="dvz-span">' + toggle( base + f.key, f.label, f.desc ) + '</div>';
			}
			if ( f.type === 'secret' ) {
				var has = secrets[ id ] && secrets[ id ][ f.key ];
				var editing = ui.editSecret[ id + '.' + f.key ] || ! has || c[ f.key ];
				var ctl = editing ? '<div class="dvz-input-wrap">' + icon( 'key' ) + '<input class="dvz-input" type="password" dir="ltr" autocomplete="new-password" data-bind="' + base + f.key + '" value="' + h( c[ f.key ] ) + '" placeholder="' + ( has ? 'مقدار تازه را وارد کنید' : '' ) + '"></div>' :
					'<div class="dvz-secret">' + icon( 'lock' ) + '<span>ذخیره شده</span><button type="button" class="dvz-link" data-action="edit-secret" data-key="' + id + '.' + f.key + '">تغییر</button></div>';
				return field( f.label, ctl, h( f.desc ) );
			}
			return field( f.label, input( base + f.key, 'dir="ltr" type="' + ( f.type === 'number' ? 'number' : 'text' ) + '"' ), h( f.desc ) );
		} ).join( '' );

		var actions = '<div class="dvz-conn-actions">' +
			( g.check ? '<button type="button" class="dvz-btn is-soft" data-action="check" data-gw="' + id + '">' + icon( 'bolt' ) + 'بررسی اتصال و اعتبار</button>' : '<span class="dvz-muted">' + icon( 'info' ) + 'این سامانه بررسی اعتبار ندارد؛ از ارسال آزمایشی در «متن پیامک‌ها» استفاده کنید.</span>' ) +
			( g.site ? '<a class="dvz-link" href="' + h( g.site ) + '" target="_blank" rel="noopener">ورود به پنل ' + h( g.label ) + icon( 'external' ) + '</a>' : '' ) +
			'</div><div class="dvz-result" data-result="check-' + id + '" hidden></div>';

		return card( monogram( g ) + h( g.label ) + '<span class="dvz-role">' + role + '</span>', '<div class="dvz-grid">' + fields + '</div>' + actions, { cls: 'is-conn', desc: g.mode === 'text' ? 'پیامک متنی — متن هر پیامک را در «متن پیامک‌ها» می‌نویسید.' : 'ارسال با الگو (پترن) از خط خدماتی — مناسب کد تأیید و بدون مشکل لیست سیاه.' } );
	}

	function viewGateways() {
		var html = pageHead( 'سامانهٔ پیامک', 'پنل پیامکی که با آن کد تأیید و پیامک‌ها فرستاده می‌شود.' ) +
			'<div class="dvz-slots">' + slot( 'gateway', 'سامانهٔ اصلی', 'همهٔ پیامک‌ها از این سامانه می‌رود' ) + slot( 'backup', 'سامانهٔ پشتیبان', 'اختیاری — برای وقتی که اصلی کار نکند' ) + '</div>';

		if ( state.sms.backup ) {
			html += card( '', toggle( 'sms.failover', 'جایگزینی خودکار', 'اگر سامانهٔ اصلی خطا داد، همان لحظه با پشتیبان فرستاده شود. دکمهٔ «ارسال دوباره» در هر حال از پشتیبان می‌فرستد.' ), { cls: 'is-flat' } );
		}
		if ( state.sms.gateway ) {
			html += connection( state.sms.gateway, 'اصلی' );
		}
		if ( state.sms.backup ) {
			html += connection( state.sms.backup, 'پشتیبان' );
		}
		if ( ! state.sms.gateway ) {
			html += '<div class="dvz-empty">' + icon( 'antenna' ) + '<strong>هنوز سامانه‌ای انتخاب نشده</strong><span>' + fa( D.gateways.length ) + ' سامانهٔ ایرانی پشتیبانی می‌شود.</span><button type="button" class="dvz-btn is-primary" data-action="pick" data-slot="gateway">انتخاب سامانه</button>' + ( D.ehraz ? '<button type="button" class="dvz-link" data-action="import">یا انتقال از افزونهٔ «احراز»</button>' : '' ) + '</div>';
		}
		return html;
	}

	function pickerModal() {
		var slotKey = ui.picker;
		var q = ui.pickerQuery.trim().toLowerCase();
		var other = slotKey === 'gateway' ? state.sms.backup : state.sms.gateway;
		var list = D.gateways.filter( function ( g ) {
			return ! q || ( g.label + ' ' + g.id + ' ' + g.family ).toLowerCase().indexOf( q ) !== -1;
		} );
		var items = list.map( function ( g ) {
			var current = state.sms[ slotKey ] === g.id;
			var taken = other === g.id;
			var meta = [ g.mode === 'text' ? 'پیامک متنی' : 'ارسال با الگو' ];
			if ( g.family ) {
				meta.push( 'بر پایهٔ ' + g.family );
			}
			if ( g.check ) {
				meta.push( 'نمایش اعتبار' );
			}
			return '<button type="button" class="dvz-gw-tile' + ( current ? ' is-current' : '' ) + '" data-action="choose" data-gw="' + g.id + '"' + ( taken ? ' disabled title="سامانهٔ ' + ( slotKey === 'gateway' ? 'پشتیبان' : 'اصلی' ) + ' است"' : '' ) + '>' + monogram( g ) + '<span><strong>' + h( g.label ) + '</strong><small>' + meta.map( h ).join( ' · ' ) + '</small></span>' + ( current ? icon( 'check', 'dvz-tile-check' ) : '' ) + ( taken ? '<em>' + ( slotKey === 'gateway' ? 'پشتیبان' : 'اصلی' ) + '</em>' : '' ) + '</button>';
		} ).join( '' );
		return '<div class="dvz-modal-box" role="dialog" aria-modal="true" aria-label="انتخاب سامانه"><header><h2>' + ( slotKey === 'gateway' ? 'انتخاب سامانهٔ اصلی' : 'انتخاب سامانهٔ پشتیبان' ) + '</h2><button type="button" class="dvz-icon-btn" data-action="close-modal" aria-label="بستن">' + icon( 'x' ) + '</button></header>' +
			'<div class="dvz-search">' + icon( 'search' ) + '<input type="search" placeholder="جستجوی سامانه…" value="' + h( ui.pickerQuery ) + '" data-picker-q autofocus></div>' +
			'<div class="dvz-gw-grid">' + ( items || '<div class="dvz-empty-sm">سامانه‌ای پیدا نشد.</div>' ) + '</div>' +
			'<footer>سامانهٔ شما در فهرست نیست؟ اگر پنلتان بر پایهٔ IPPanel است، «IPPanel» را انتخاب کنید.</footer></div>';
	}

	function openModal() {
		var m = root.querySelector( '.dvz-modal' );
		m.innerHTML = pickerModal();
		m.hidden = false;
		document.body.classList.add( 'dvz-lock' );
		var q = m.querySelector( '[data-picker-q]' );
		if ( q ) {
			q.focus();
			q.setSelectionRange( q.value.length, q.value.length );
		}
	}
	function closeModal() {
		var m = root.querySelector( '.dvz-modal' );
		m.hidden = true;
		m.innerHTML = '';
		ui.picker = null;
		ui.pickerQuery = '';
		document.body.classList.remove( 'dvz-lock' );
	}

	/* ================= متن پیامک‌ها ================= */

	function parseParams( str ) {
		return String( str || '' ).split( /\r\n|\r|\n|,/ ).map( function ( l ) {
			return l.trim();
		} ).filter( Boolean ).map( function ( l ) {
			var i = l.indexOf( '=' );
			return i === -1 ? { remote: l, local: l } : { remote: l.slice( 0, i ).trim(), local: l.slice( i + 1 ).trim().replace( /^[\[{%]+|[\]}%]+$/g, '' ) };
		} );
	}
	function serializeParams( rows, style ) {
		return rows.filter( function ( r ) {
			return r.local;
		} ).map( function ( r ) {
			if ( style === 'ordered' ) {
				return r.local;
			}
			var remote = ( r.remote || '' ).trim() || r.local;
			return remote === r.local ? r.local : remote + '=' + r.local;
		} ).join( '\n' );
	}

	/** متن پیشنهادی رویداد به نحو الگوی سامانه + ردیف‌های متغیر */
	function suggestion( g, ev ) {
		var text = SUGGEST[ ev ] || '';
		var vars = [];
		text.replace( /\{([a-z_]+)\}/g, function ( m, k ) {
			if ( vars.indexOf( k ) === -1 ) {
				vars.push( k );
			}
		} );
		// کد همیشه متغیر اول (توکن اصلی در سامانه‌های جایگاهی)
		vars.sort( function ( a, b ) {
			return ( b === 'code' ) - ( a === 'code' );
		} );
		var rows = vars.map( function ( k, i ) {
			var remote = k;
			if ( g.style === 'slots' ) {
				remote = g.slots[ i ] || k;
			} else if ( g.id === 'sms_ir' ) {
				remote = k.toUpperCase();
			}
			return { remote: remote, local: k };
		} );
		var pattern = '';
		if ( g.syntax[ 0 ] ) {
			pattern = text.replace( /\{([a-z_]+)\}/g, function ( m, k ) {
				var i = vars.indexOf( k );
				var name = rows[ i ].remote;
				return g.style === 'ordered' ? '{' + i + '}' : g.syntax[ 0 ].replace( 'NAME', name );
			} );
		}
		return { text: text, rows: rows, pattern: pattern };
	}

	function renderSample( text ) {
		return String( text || '' ).replace( /\[([a-z_]+)\]|\{([a-z_]+)\}/g, function ( m, a, b ) {
			var k = a || b;
			return Object.prototype.hasOwnProperty.call( SAMPLE, k ) ? SAMPLE[ k ] : m;
		} );
	}
	function smsParts( text ) {
		var len = Array.from( text ).length;
		var unicode = /[^\x00-\x7F]/.test( text );
		var single = unicode ? 70 : 160;
		var multi = unicode ? 67 : 153;
		return { len: len, parts: len <= single ? ( len ? 1 : 0 ) : Math.ceil( len / multi ) };
	}

	function previewText( g, ev ) {
		var c = state.sms.gateways[ g.id ];
		var row = c.events[ ev ];
		if ( g.mode === 'text' ) {
			if ( EV[ ev ].otp && c.otp_service ) {
				return { text: 'کد تأیید: ' + SAMPLE.code + '\n' + ( SAMPLE.site_name || '' ), approx: true };
			}
			return { text: renderSample( row.text ), approx: false };
		}
		// الگو: متن پیشنهادی با مقدار متغیرهای فعلی
		var rows = parseParams( row.params || ( EV[ ev ].otp ? g.hint : '' ) );
		var s = SUGGEST[ ev ] || '';
		var used = {};
		rows.forEach( function ( r ) {
			used[ r.local ] = true;
		} );
		var text = s.replace( /\{([a-z_]+)\}/g, function ( m, k ) {
			return used[ k ] ? SAMPLE[ k ] : '…';
		} );
		return { text: text, approx: true };
	}

	function viewMessages() {
		var ids = [ state.sms.gateway, state.sms.backup ].filter( Boolean );
		if ( ! ids.length ) {
			return pageHead( 'متن پیامک‌ها', '' ) + '<div class="dvz-empty">' + icon( 'message' ) + '<strong>اول سامانهٔ پیامک را انتخاب کنید</strong><span>الگو و متن هر پیامک به سامانه بستگی دارد.</span><button type="button" class="dvz-btn is-primary" data-go="gateways">انتخاب سامانه</button></div>';
		}
		if ( ids.indexOf( ui.msgGateway ) === -1 ) {
			ui.msgGateway = ids[ 0 ];
		}
		var g = GW[ ui.msgGateway ];

		var switcher = ids.length > 1 ? '<div class="dvz-seg is-tabs">' + ids.map( function ( id, i ) {
			return '<label><input type="radio" name="msg-gw" data-action="msg-gw" value="' + id + '"' + ( id === ui.msgGateway ? ' checked' : '' ) + '><span>' + h( GW[ id ].label ) + ' <small>' + ( i ? 'پشتیبان' : 'اصلی' ) + '</small></span></label>';
		} ).join( '' ) + '</div>' : '';

		var groups = [ [ 'کدهای تأیید', D.events.filter( function ( e ) {
			return e.otp;
		} ) ], [ 'اطلاع‌رسانی', D.events.filter( function ( e ) {
			return ! e.otp;
		} ) ] ];
		var list = groups.map( function ( grp ) {
			return '<div class="dvz-ev-group">' + grp[ 0 ] + '</div>' + grp[ 1 ].map( function ( e ) {
				var on = eventOn( e.id );
				var ready = eventReady( g.id, e.id );
				var st = ! on ? 'is-off' : ( ready ? 'is-ok' : 'is-warn' );
				var stText = ! on ? 'غیرفعال' : ( ready ? 'آماده' : 'تنظیم نشده' );
				return '<button type="button" class="dvz-ev' + ( ui.msgEvent === e.id ? ' is-active' : '' ) + '" data-action="msg-ev" data-ev="' + e.id + '"><span class="dvz-status-dot ' + st + '"></span><span>' + h( e.label ) + '</span><em class="' + st + '">' + stText + '</em></button>';
			} ).join( '' );
		} ).join( '' );

		return pageHead( 'متن پیامک‌ها', g.mode === 'text' ? 'متن هر پیامک را بنویسید؛ متغیرها خودکار جایگزین می‌شوند.' : 'برای هر پیامک یک الگو در پنل ' + h( g.label ) + ' بسازید و پس از تأیید، کد الگو و متغیرهایش را اینجا وارد کنید.', switcher ) +
			'<div class="dvz-msg">' +
			'<aside class="dvz-ev-list">' + list + '</aside>' +
			'<div class="dvz-msg-editor">' + editor( g, ui.msgEvent ) + '</div>' +
			'</div>';
	}

	function editor( g, ev ) {
		var e = EV[ ev ];
		var c = state.sms.gateways[ g.id ];
		var base = 'sms.gateways.' + g.id + '.events.' + ev + '.';
		var html = '<div class="dvz-editor-head"><div><h2>' + h( e.label ) + '</h2><p>' + ( e.otp ? 'گیرنده: کاربری که کد خواسته است' : ( ev === 'admin_new_user' ? 'گیرنده: مدیر سایت' : 'گیرنده: کاربر' ) ) + '</p></div>';
		if ( ! e.otp ) {
			html += toggle( 'auth.' + e.flag, 'فعال', '', 'data-rerender' );
		} else if ( ev === 'reset_otp' && state.auth.login_method === 'code' ) {
			html += '<span class="dvz-chip">فقط وقتی ورود با رمز فعال است</span>';
		}
		html += '</div>';

		if ( ! eventOn( ev ) && ! e.otp ) {
			return html + '<div class="dvz-empty-sm">این پیامک خاموش است. با روشن کردن آن، ' + ( ev === 'admin_new_user' ? 'هر ثبت‌نام تازه به مدیر خبر داده می‌شود.' : 'پیامک برای کاربر فرستاده می‌شود.' ) + '</div>';
		}

		var body = '';
		if ( ev === 'admin_new_user' ) {
			body += field( 'شمارهٔ موبایل مدیر', input( 'auth.admin_phone', 'dir="ltr" type="tel" placeholder="09xxxxxxxxx"' ), '' );
		}

		if ( g.mode === 'text' ) {
			if ( e.otp && c.otp_service ) {
				body += '<div class="dvz-note">' + icon( 'info' ) + '<span>کدهای تأیید با سرویس OTP پارس‌گرین و قالب آمادهٔ خودش فرستاده می‌شوند؛ متن لازم نیست. این را در «سامانهٔ پیامک» می‌توانید خاموش کنید.</span></div>';
			} else {
				body += '<div class="dvz-field"><span class="dvz-label">متن پیامک</span><textarea class="dvz-input dvz-textarea" rows="4" data-bind="' + base + 'text" data-text-editor placeholder="' + h( SUGGEST[ ev ].replace( /\{/g, '[' ).replace( /\}/g, ']' ) ) + '">' + h( c.events[ ev ].text ) + '</textarea><div class="dvz-text-foot"><div class="dvz-var-chips">' + varChips( e ) + '</div><span class="dvz-counter" data-counter></span></div></div>';
				if ( ! String( c.events[ ev ].text || '' ).trim() ) {
					body += '<button type="button" class="dvz-btn is-soft is-sm" data-action="use-suggest">' + icon( 'wand' ) + 'استفاده از متن پیشنهادی</button>';
				}
			}
		} else {
			var sug = suggestion( g, ev );
			var rows = parseParams( c.events[ ev ].params );
			body += field( 'کد الگو (پترن)', input( base + 'pattern', 'dir="ltr" placeholder="' + ( g.id === 'sms_ir' || g.style === 'ordered' ? 'مثلاً 123456' : 'مثلاً abc123xyz' ) + '"' ), 'شناسه‌ای که پنل پس از تأیید الگو به شما می‌دهد.', 'is-narrow' );
			body += '<div class="dvz-field"><span class="dvz-label">متغیرهای الگو</span><small class="dvz-help">' + h( g.help ) + '</small>' + mapper( g, ev, rows ) + '</div>';
			if ( sug.pattern ) {
				body += '<div class="dvz-suggest"><div class="dvz-suggest-head"><span>' + icon( 'wand' ) + 'متن پیشنهادی برای ساخت الگو در پنل ' + h( g.label ) + '</span><div><button type="button" class="dvz-btn is-ghost is-sm" data-action="copy" data-copy="' + h( sug.pattern ) + '">' + icon( 'copy' ) + 'کپی</button>' + ( JSON.stringify( rows ) !== JSON.stringify( sug.rows ) ? '<button type="button" class="dvz-btn is-soft is-sm" data-action="fill-rows">متغیرها را مطابق همین پر کن</button>' : '' ) + '</div></div><pre dir="rtl">' + h( sug.pattern ) + '</pre></div>';
			}
		}

		var phone = store( 'testPhone' ) || ( D.me.phone || '' );
		var test = '<div class="dvz-test"><div class="dvz-input-wrap">' + icon( 'phone' ) + '<input class="dvz-input" type="tel" dir="ltr" placeholder="09xxxxxxxxx" value="' + h( phone ) + '" data-test-phone></div><button type="button" class="dvz-btn is-primary" data-action="test" data-gw="' + g.id + '" data-ev="' + ev + '">' + icon( 'send' ) + 'ارسال آزمایشی</button></div><div class="dvz-result" data-result="test" hidden></div>';

		var preview = previewText( g, ev );
		var phoneMock = '<div class="dvz-phone"><div class="dvz-phone-top"><span>' + h( g.label ) + '</span></div><div class="dvz-bubble" data-preview>' + h( preview.text || '…' ) + '</div><div class="dvz-phone-note" data-preview-note>' + ( preview.approx ? 'پیش‌نمایش تقریبی؛ متن نهایی همان الگوی پنل است' : 'پیش‌نمایش با دادهٔ نمونه' ) + '</div></div>';

		return html + '<div class="dvz-editor-body"><div class="dvz-editor-main">' + body + '<div class="dvz-sep"></div><span class="dvz-label">ارسال آزمایشی</span><small class="dvz-help">با تنظیمات همین صفحه، حتی پیش از ذخیره.</small>' + test + '</div>' + phoneMock + '</div>';
	}

	function varChips( e ) {
		return D.variables.filter( function ( v ) {
			return v.key !== 'code' || e.otp;
		} ).map( function ( v ) {
			return '<button type="button" class="dvz-var" data-action="insert-var" data-var="' + v.key + '" title="' + h( v.label ) + '">' + h( v.label.replace( / \(.+\)$/, '' ) ) + '</button>';
		} ).join( '' );
	}

	function mapper( g, ev, rows ) {
		if ( ! rows.length ) {
			rows = parseParams( EV[ ev ].otp ? g.hint : '' );
			if ( ! rows.length ) {
				rows = [ { remote: '', local: '' } ];
			}
		}
		var opts = function ( sel ) {
			return '<option value="">— متغیر —</option>' + D.variables.map( function ( v ) {
				return '<option value="' + v.key + '"' + ( v.key === sel ? ' selected' : '' ) + '>' + h( v.label.replace( / \(.+\)$/, '' ) ) + '</option>';
			} ).join( '' );
		};
		var head = g.style === 'ordered' ? '<div class="dvz-map-head"><span>جایگاه</span><span>مقدار</span></div>' : '<div class="dvz-map-head"><span>نام در الگوی پنل</span><span>مقدار</span></div>';
		return '<div class="dvz-map" data-map="' + g.id + '|' + ev + '" data-style="' + g.style + '">' + head + rows.map( function ( r, i ) {
			var left;
			if ( g.style === 'ordered' ) {
				left = '<span class="dvz-map-index" dir="ltr">{' + i + '}</span>';
			} else if ( g.style === 'slots' ) {
				left = '<div class="dvz-select"><select data-map-remote dir="ltr">' + g.slots.map( function ( s ) {
					return '<option' + ( s === r.remote ? ' selected' : '' ) + '>' + s + '</option>';
				} ).join( '' ) + '</select></div>';
			} else {
				left = '<input class="dvz-input" dir="ltr" data-map-remote value="' + h( r.remote ) + '" placeholder="نام متغیر">';
			}
			var known = ! r.local || D.variables.some( function ( v ) {
				return v.key === r.local;
			} );
			var right = known ? '<div class="dvz-select"><select data-map-local>' + opts( r.local ) + '</select></div>' : '<input class="dvz-input" data-map-local value="' + h( r.local ) + '" title="مقدار ثابت">';
			return '<div class="dvz-map-row">' + left + '<span class="dvz-map-arrow">←</span>' + right + '<button type="button" class="dvz-icon-btn" data-action="map-del" data-i="' + i + '" aria-label="حذف">' + icon( 'trash' ) + '</button></div>';
		} ).join( '' ) + '<button type="button" class="dvz-link" data-action="map-add">' + icon( 'plus' ) + 'افزودن متغیر</button></div>';
	}

	function mapRows( map ) {
		return Array.prototype.map.call( map.querySelectorAll( '.dvz-map-row' ), function ( row ) {
			var r = row.querySelector( '[data-map-remote]' );
			var l = row.querySelector( '[data-map-local]' );
			return { remote: r ? r.value.trim() : '', local: l.value.trim() };
		} );
	}
	function mapCommit( map, rows ) {
		var parts = map.getAttribute( 'data-map' ).split( '|' );
		set( 'sms.gateways.' + parts[ 0 ] + '.events.' + parts[ 1 ] + '.params', serializeParams( rows, map.getAttribute( 'data-style' ) ) );
	}

	/* ================= ورود ================= */

	function optionCards( path, opts ) {
		var v = get( path );
		return '<div class="dvz-options">' + opts.map( function ( o ) {
			return '<label class="dvz-option' + ( o[ 0 ] === v ? ' is-on' : '' ) + '"><input type="radio" name="' + path + '" value="' + o[ 0 ] + '" data-bind="' + path + '" data-rerender' + ( o[ 0 ] === v ? ' checked' : '' ) + '><span class="dvz-option-icon">' + icon( o[ 3 ] ) + '</span><strong>' + o[ 1 ] + '</strong><small>' + o[ 2 ] + '</small></label>';
		} ).join( '' ) + '</div>';
	}

	function regSummary() {
		var labels = { first_name: 'نام', last_name: 'نام خانوادگی', email: 'ایمیل', password: 'رمز عبور' };
		var on = Object.keys( labels ).filter( function ( k ) {
			return state.auth[ 'reg_' + k ] !== 'off';
		} );
		if ( ! on.length ) {
			return 'کاربر جدید بلافاصله پس از تأیید کد ساخته و وارد می‌شود؛ بدون هیچ فرمی.';
		}
		return 'پس از تأیید کد، یک فرم کوتاه با ' + on.map( function ( k ) {
			return labels[ k ] + ( state.auth[ 'reg_' + k ] === 'required' ? ' (الزامی)' : ' (اختیاری)' );
		} ).join( '، ' ) + ' نمایش داده می‌شود.';
	}

	function redirectControl( key, label ) {
		var path = 'auth.' + key;
		var v = state.auth[ key ] || '';
		var known = D.pages.some( function ( p ) {
			return p.url === v;
		} );
		var mode = v === '' ? '' : ( known ? v : '__custom' );
		var opts = '<option value=""' + ( mode === '' ? ' selected' : '' ) + '>بدون انتقال — همان صفحه بماند</option>' + D.pages.map( function ( p ) {
			return '<option value="' + h( p.url ) + '"' + ( p.url === mode ? ' selected' : '' ) + '>' + h( p.title || p.url ) + '</option>';
		} ).join( '' ) + '<option value="__custom"' + ( mode === '__custom' ? ' selected' : '' ) + '>نشانی دلخواه…</option>';
		return field( label, '<div class="dvz-select"><select data-redirect="' + key + '">' + opts + '</select></div>' + ( mode === '__custom' ? input( path, 'dir="ltr" type="url" placeholder="https://" style="margin-top:8px"' ) : '' ), '' );
	}

	function viewLogin() {
		var method = state.auth.login_method;
		var html = pageHead( 'ورود و ثبت‌نام', 'تجربهٔ کاربر از وارد کردن شماره تا ورود به حساب.' );

		html += card( 'روش ورود', optionCards( 'auth.login_method', [
			[ 'code', 'فقط کد پیامکی', 'ساده‌ترین تجربه؛ کاربر هیچ رمزی لازم ندارد.', 'message' ],
			[ 'password', 'رمز عبور', 'کاربر ثبت‌شده با رمز وارد می‌شود؛ ثبت‌نام و بازیابی رمز با کد.', 'key' ],
			[ 'both', 'هر دو', 'کاربر هر وقت بخواهد بین کد و رمز جابه‌جا می‌شود.', 'swap' ],
		] ) + ( method === 'both' ? '<div class="dvz-row"><div><strong>برای کاربر ثبت‌شده اول کدام نمایش داده شود؟</strong><small>کاربر جدید همیشه با کد ثبت‌نام می‌کند.</small></div>' + segmented( 'auth.priority', [ [ 'code', 'کد پیامکی' ], [ 'password', 'رمز عبور' ] ] ) + '</div>' : '' ) +
			'<div class="dvz-row"><div><strong>مرا به خاطر بسپار</strong><small>' + ( { always: 'کاربر ۱۴ روز وارد می‌ماند.', checkbox: 'گزینهٔ «مرا به خاطر بسپار» در فرم نمایش داده می‌شود.', never: 'با بستن مرورگر، کاربر خارج می‌شود.' }[ state.auth.remember ] ) + '</small></div>' + segmented( 'auth.remember', [ [ 'always', 'همیشه' ], [ 'checkbox', 'انتخاب کاربر' ], [ 'never', 'هرگز' ] ] ) + '</div>' );

		var regRows = [ [ 'first_name', 'نام' ], [ 'last_name', 'نام خانوادگی' ], [ 'email', 'ایمیل' ], [ 'password', 'رمز عبور' ] ].map( function ( f ) {
			return '<div class="dvz-row"><strong>' + f[ 1 ] + '</strong>' + segmented( 'auth.reg_' + f[ 0 ], [ [ 'off', 'نپرس' ], [ 'optional', 'اختیاری' ], [ 'required', 'الزامی' ] ], true ) + '</div>';
		} ).join( '' );
		html += card( 'اطلاعات هنگام ثبت‌نام', '<div class="dvz-note is-soft" data-reg-summary>' + icon( 'info' ) + '<span>' + regSummary() + '</span></div>' + regRows, { desc: 'کمتر پرسیدن یعنی ثبت‌نام بیشتر. هر چیزی را که نپرسید، کاربر بعداً در حسابش کامل می‌کند.' } );

		var roles = [ [ '', D.woo ? 'خودکار — مشتری ووکامرس' : 'خودکار — نقش پیش‌فرض سایت' ] ].concat( D.roles.map( function ( r ) {
			return [ r.id, r.label ];
		} ) );
		html += card( 'حساب کاربری تازه', '<div class="dvz-grid">' +
			field( 'نام کاربری', select( 'auth.username', [ [ 'phone', 'شمارهٔ موبایل (۰۹…)' ], [ 'random', 'تصادفی (user_…)' ] ] ), 'نام کاربری فقط در پیشخوان دیده می‌شود.' ) +
			field( 'نقش', select( 'auth.role', roles ), 'برای امنیت، نقش مدیر قابل انتخاب نیست.' ) +
			'</div>' );

		html += card( 'پس از ورود', '<div class="dvz-grid">' + redirectControl( 'redirect_login', 'انتقال پس از ورود' ) + redirectControl( 'redirect_register', 'انتقال پس از ثبت‌نام' ) + '</div>' );
		return html;
	}

	/* ================= امنیت ================= */

	var LIMITS = [
		[ 'code_length', 'طول کد', 'رقم', 'کد کوتاه‌تر راحت‌تر وارد می‌شود؛ بلندتر سخت‌تر حدس زده می‌شود.' ],
		[ 'code_ttl', 'اعتبار کد', 'sec', 'پس از این مدت کد باطل می‌شود.' ],
		[ 'resend_after', 'فاصلهٔ ارسال دوباره', 'sec', 'کاربر تا این زمان نمی‌تواند کد تازه بخواهد.' ],
		[ 'max_tries', 'حدس مجاز برای هر کد', 'بار', 'پس از این تعداد ورود اشتباه، کد باطل می‌شود.' ],
		[ 'phone_hourly', 'سقف پیامک به هر شماره', 'در ساعت', 'جلوی مزاحمت و پیامک‌بمباران یک شماره را می‌گیرد.' ],
		[ 'ip_hourly', 'سقف پیامک از هر IP', 'در ساعت', 'جلوی خالی شدن اعتبار پنل با ربات را می‌گیرد.' ],
		[ 'lock_fails', 'قفل پس از تلاش ناموفق', 'بار در ۱۵ دقیقه', 'کد یا رمز اشتباه پیاپی، آن IP را موقتاً قفل می‌کند.' ],
	];

	function preset() {
		var match = 'custom';
		Object.keys( PRESETS ).forEach( function ( k ) {
			var ok = Object.keys( PRESETS[ k ].v ).every( function ( key ) {
				return Number( state.auth[ key ] ) === PRESETS[ k ].v[ key ];
			} );
			if ( ok ) {
				match = k;
			}
		} );
		return match;
	}

	function securitySummary() {
		var a = state.auth;
		return 'کد ' + fa( a.code_length ) + ' رقمی است و ' + duration( a.code_ttl ) + ' اعتبار دارد. کاربر هر ' + duration( a.resend_after ) + ' می‌تواند کد تازه بخواهد و برای هر کد ' + fa( a.max_tries ) + ' بار فرصت دارد. به هر شماره حداکثر ' + fa( a.phone_hourly ) + ' و از هر IP حداکثر ' + fa( a.ip_hourly ) + ' پیامک در ساعت فرستاده می‌شود؛ ' + fa( a.lock_fails ) + ' تلاش ناموفق در ۱۵ دقیقه یعنی قفل موقت.';
	}

	function viewSecurity() {
		var current = preset();
		var presets = '<div class="dvz-presets">' + Object.keys( PRESETS ).map( function ( k ) {
			return '<button type="button" class="dvz-preset' + ( current === k ? ' is-on' : '' ) + '" data-action="preset" data-preset="' + k + '"><strong>' + PRESETS[ k ].label + '</strong><small>' + PRESETS[ k ].desc + '</small>' + ( k === 'balanced' ? '<em>پیش‌فرض</em>' : '' ) + '</button>';
		} ).join( '' ) + '<div class="dvz-preset is-custom' + ( current === 'custom' ? ' is-on' : '' ) + '"><strong>سفارشی</strong><small>' + ( current === 'custom' ? 'عددها را دستی تغییر داده‌اید' : 'هر عدد را جداگانه تنظیم کنید' ) + '</small></div></div>';

		var rows = LIMITS.map( function ( l ) {
			var key = l[ 0 ];
			var range = D.numbers[ key ];
			var v = Number( state.auth[ key ] );
			return '<div class="dvz-limit"><div class="dvz-limit-text"><strong>' + l[ 1 ] + '</strong><small>' + l[ 3 ] + '</small></div>' +
				'<div class="dvz-limit-ctl"><input type="range" min="' + range[ 1 ] + '" max="' + range[ 2 ] + '" step="' + ( l[ 2 ] === 'sec' ? 15 : 1 ) + '" value="' + v + '" data-bind="auth.' + key + '" data-num style="--v:' + ( ( v - range[ 1 ] ) / ( range[ 2 ] - range[ 1 ] ) * 100 ) + '%">' +
				'<div class="dvz-stepper"><button type="button" data-action="step" data-key="' + key + '" data-d="-1" aria-label="کمتر">−</button><output data-out="' + key + '">' + ( l[ 2 ] === 'sec' ? duration( v ) : fa( v ) + ' <small>' + l[ 2 ] + '</small>' ) + '</output><button type="button" data-action="step" data-key="' + key + '" data-d="1" aria-label="بیشتر">+</button></div></div></div>';
		} ).join( '' );

		return pageHead( 'امنیت و محدودیت', 'محافظت از حساب‌ها و اعتبار پنل پیامک.' ) +
			card( 'حالت آماده', presets, { desc: 'یکی را انتخاب کنید یا عددها را خودتان تنظیم کنید.' } ) +
			card( 'جزئیات', rows + '<div class="dvz-note is-soft" data-sec-summary>' + icon( 'shield' ) + '<span>' + securitySummary() + '</span></div>' );
	}

	/* ================= گزارش ================= */

	function viewLogs() {
		var f = ui.logFilter;
		var rows = log.filter( function ( r ) {
			return f === 'all' || ( f === 'ok' ? r.ok : ! r.ok );
		} );
		var counts = { all: log.length, ok: log.filter( function ( r ) {
			return r.ok;
		} ).length };
		counts.bad = counts.all - counts.ok;

		var filters = '<div class="dvz-seg is-sm">' + [ [ 'all', 'همه' ], [ 'ok', 'موفق' ], [ 'bad', 'ناموفق' ] ].map( function ( o ) {
			return '<label><input type="radio" name="logf" value="' + o[ 0 ] + '" data-action="log-filter"' + ( f === o[ 0 ] ? ' checked' : '' ) + '><span>' + o[ 1 ] + ' <small>' + fa( counts[ o[ 0 ] ] ) + '</small></span></label>';
		} ).join( '' ) + '</div>';

		var table = rows.length ? '<div class="dvz-table">' + rows.map( function ( r ) {
			var e = EV[ r.e ];
			var g = GW[ r.g ];
			return '<details class="dvz-log-row' + ( r.ok ? '' : ' is-bad' ) + '"' + ( r.ok ? ' data-plain' : '' ) + '><summary><span class="dvz-status-dot ' + ( r.ok ? 'is-ok' : 'is-bad' ) + '"></span><span class="dvz-log-ev">' + h( e ? e.label : r.e ) + '</span><span class="dvz-log-phone" dir="ltr">' + h( r.p ) + '</span><span class="dvz-log-gw">' + ( g ? h( g.label ) : ( r.g ? h( r.g ) : '—' ) ) + ( r.b ? '<em class="dvz-chip">پشتیبان</em>' : '' ) + '</span><time title="' + h( fullDate( r.t ) ) + '">' + ago( r.t ) + '</time></summary>' +
				( r.ok ? '' : '<div class="dvz-log-detail"><strong>' + h( r.m ) + '</strong>' + ( r.r ? '<code dir="ltr">' + h( r.r ) + '</code>' : '' ) + '</div>' ) + '</details>';
		} ).join( '' ) + '</div>' : '<div class="dvz-empty-sm">' + ( log.length ? 'موردی با این فیلتر نیست.' : 'هنوز پیامکی فرستاده نشده است.' ) + '</div>';

		return pageHead( 'گزارش ارسال', fa( D.logLimit ) + ' ارسال آخر نگه داشته می‌شود. کد تأیید هرگز ذخیره نمی‌شود و شماره‌ها نیمه‌پنهان‌اند.', log.length ? '<button type="button" class="dvz-btn is-ghost is-danger" data-action="clear-log">' + icon( 'trash' ) + 'پاک کردن</button>' : '' ) +
			card( '', '<div class="dvz-log-tools">' + filters + '</div>' + table, { cls: 'is-flush' } );
	}

	/* ================= پیشرفته ================= */

	function viewAdvanced() {
		var keys = String( state.auth.extra_keys || '' ).split( /\s+/ ).filter( Boolean );
		var chips = '<div class="dvz-chips-input" data-chips>' + keys.map( function ( k, i ) {
			return '<span class="dvz-chip">' + h( k ) + '<button type="button" data-action="chip-del" data-i="' + i + '" aria-label="حذف">×</button></span>';
		} ).join( '' ) + '<input type="text" dir="ltr" placeholder="' + ( keys.length ? '' : 'مثلاً my_mobile — Enter' ) + '" data-chip-input></div>';

		var html = pageHead( 'پیشرفته', 'سازگاری با کاربران و افزونه‌های قبلی، و نگهداری داده‌ها.' );
		html += card( 'کاربران قبلی سایت', toggle( 'auth.legacy_keys', 'شناختن شماره‌های ذخیره‌شدهٔ قبلی', 'مشتری قدیمی با همان شماره‌ای که در ووکامرس یا افزونهٔ قبلی (دیجیتس، احراز…) داشته، وارد حساب خودش می‌شود — نه حساب تازه. پس از اولین ورود، شمارهٔ تأییدشده ثبت می‌شود.', 'data-rerender' ) +
			( state.auth.legacy_keys ? field( 'کلیدهای دیگر متای شماره', chips, 'اگر شماره را با کلید دیگری در متای کاربر ذخیره کرده‌اید.' ) : '' ) +
			( D.woo ? toggle( 'auth.woo_sync', 'هم‌گام‌سازی با ووکامرس', 'شماره و نام کاربر در اطلاعات صورت‌حساب هم ثبت شود تا در تسویه‌حساب از نو پرسیده نشود.' ) : '' ) );

		html += card( 'انتقال از افزونهٔ «احراز»', '<div class="dvz-row"><div><strong>' + ( D.ehraz ? 'تنظیمات «احراز» روی این سایت پیدا شد' : 'تنظیماتی از «احراز» پیدا نشد' ) + '</strong><small>سامانه‌ها، کلیدها، الگوها، متغیرها و تنظیمات ورود منتقل می‌شوند. پیش از ذخیره می‌توانید همه را بازبینی کنید.</small></div><button type="button" class="dvz-btn is-soft" data-action="import"' + ( D.ehraz ? '' : ' disabled' ) + '>' + icon( 'import' ) + 'انتقال</button></div>' );

		html += card( 'حذف افزونه', toggle( 'auth.delete_data', 'پاک کردن همهٔ داده‌ها هنگام حذف', 'تنظیمات، گزارش‌ها و داده‌های موقت پاک می‌شوند. شمارهٔ تأییدشدهٔ کاربران عمداً نگه داشته می‌شود.' ), { cls: 'is-danger-zone' } );

		html += '<details class="dvz-card dvz-dev"><summary>' + icon( 'sliders' ) + 'برای توسعه‌دهندگان</summary><p>فرم ورود از این مسیرهای REST استفاده می‌کند (همه POST، فضای نام <code>darvazeh/v1</code>): <code>start</code>، <code>code</code>، <code>verify</code>، <code>password</code>، <code>register</code>، <code>forgot</code>، <code>reset</code>.</p><p>هوک‌ها: <code>darvazeh_sms_gateways</code>، <code>darvazeh_sms_pre_send</code>، <code>darvazeh_sms_sent</code>، <code>darvazeh_redirect</code>، <code>darvazeh_user_registered</code>، <code>darvazeh_phone_meta_keys</code>، <code>darvazeh_client_ip</code>.</p></details>';
		return html;
	}

	var VIEWS = { overview: viewOverview, gateways: viewGateways, messages: viewMessages, login: viewLogin, security: viewSecurity, logs: viewLogs, advanced: viewAdvanced };

	/* ================= به‌روزرسانی زنده ================= */

	function live() {
		chrome();
		var main = root.querySelector( '.dvz-main' );
		var counter = main.querySelector( '[data-counter]' );
		var ta = main.querySelector( '[data-text-editor]' );
		if ( counter && ta ) {
			var p = smsParts( renderSample( ta.value ) );
			counter.textContent = fa( p.len ) + ' نویسه · ' + fa( p.parts ) + ' پیامک';
			counter.classList.toggle( 'is-warn', p.parts > 1 );
		}
		var bubble = main.querySelector( '[data-preview]' );
		if ( bubble && GW[ ui.msgGateway ] ) {
			bubble.textContent = previewText( GW[ ui.msgGateway ], ui.msgEvent ).text || '…';
		}
		var sec = main.querySelector( '[data-sec-summary] span' );
		if ( sec ) {
			sec.textContent = securitySummary();
		}
		var reg = main.querySelector( '[data-reg-summary] span' );
		if ( reg ) {
			reg.textContent = regSummary();
		}
	}

	function showResult( sel, ok, msg, raw ) {
		var el = root.querySelector( '[data-result="' + sel + '"]' );
		if ( ! el ) {
			return;
		}
		el.hidden = false;
		el.className = 'dvz-result is-' + ( ok === null ? 'wait' : ( ok ? 'ok' : 'bad' ) );
		el.innerHTML = ( ok === null ? '<span class="dvz-spin"></span>' : icon( ok ? 'check' : 'alert' ) ) + '<div><strong>' + h( msg ) + '</strong>' + ( raw ? '<code dir="ltr">' + h( raw ) + '</code>' : '' ) + '</div>';
	}

	/* ================= رویدادها ================= */

	function onBind( el ) {
		var path = el.getAttribute( 'data-bind' );
		var v;
		if ( el.type === 'checkbox' ) {
			v = el.checked ? '1' : '';
		} else if ( el.type === 'radio' ) {
			if ( ! el.checked ) {
				return;
			}
			v = el.value;
		} else if ( el.hasAttribute( 'data-num' ) || el.type === 'number' ) {
			v = Number( el.value );
		} else {
			v = el.value;
		}
		set( path, v );

		if ( el.hasAttribute( 'data-num' ) ) {
			var key = path.split( '.' )[ 1 ];
			var range = D.numbers[ key ];
			el.style.setProperty( '--v', ( ( v - range[ 1 ] ) / ( range[ 2 ] - range[ 1 ] ) ) * 100 + '%' );
			var out = root.querySelector( '[data-out="' + key + '"]' );
			var def = LIMITS.filter( function ( l ) {
				return l[ 0 ] === key;
			} )[ 0 ];
			out.innerHTML = def[ 2 ] === 'sec' ? duration( v ) : fa( v ) + ' <small>' + def[ 2 ] + '</small>';
			root.querySelectorAll( '.dvz-preset' ).forEach( function ( p ) {
				p.classList.toggle( 'is-on', ( p.getAttribute( 'data-preset' ) || 'custom' ) === preset() );
			} );
		}
		if ( el.hasAttribute( 'data-rerender' ) || el.type === 'radio' && el.closest( '.dvz-options' ) ) {
			render();
			return;
		}
		if ( el.type === 'radio' || el.type === 'checkbox' ) {
			// برچسب‌های وابسته (مرا به خاطر بسپار…)
			if ( /^auth\.(remember|login_method|priority)$|^auth\.reg_/.test( path ) ) {
				var y = window.scrollY;
				render();
				window.scrollTo( 0, y );
				return;
			}
		}
		live();
	}

	root.addEventListener( 'input', function ( e ) {
		var el = e.target;
		if ( el.hasAttribute( 'data-bind' ) && el.type !== 'radio' && el.type !== 'checkbox' ) {
			onBind( el );
		} else if ( el.hasAttribute( 'data-picker-q' ) ) {
			ui.pickerQuery = el.value;
			var grid = root.querySelector( '.dvz-modal' );
			grid.innerHTML = pickerModal();
			var q = grid.querySelector( '[data-picker-q]' );
			q.focus();
			q.setSelectionRange( q.value.length, q.value.length );
		} else if ( el.closest( '[data-map]' ) && el.hasAttribute( 'data-map-remote' ) ) {
			var map = el.closest( '[data-map]' );
			mapCommit( map, mapRows( map ) );
			live();
		} else if ( el.hasAttribute( 'data-test-phone' ) ) {
			store( 'testPhone', el.value );
		}
	} );

	root.addEventListener( 'change', function ( e ) {
		var el = e.target;
		if ( el.hasAttribute( 'data-bind' ) && ( el.type === 'radio' || el.type === 'checkbox' || el.tagName === 'SELECT' ) ) {
			onBind( el );
		} else if ( el.closest( '[data-map]' ) ) {
			var map = el.closest( '[data-map]' );
			var rows = mapRows( map );
			// انتخاب «مقدار» برای ردیف نام‌دار خالی: نام را هم همان بگذار
			if ( el.hasAttribute( 'data-map-local' ) && map.getAttribute( 'data-style' ) === 'named' ) {
				var row = el.closest( '.dvz-map-row' );
				var remote = row.querySelector( '[data-map-remote]' );
				if ( remote && ! remote.value.trim() ) {
					remote.value = el.value;
					rows = mapRows( map );
				}
			}
			mapCommit( map, rows );
			live();
		} else if ( el.hasAttribute( 'data-redirect' ) ) {
			var key = el.getAttribute( 'data-redirect' );
			state.auth[ key ] = el.value === '__custom' ? ( state.auth[ key ] && ! D.pages.some( function ( p ) {
				return p.url === state.auth[ key ];
			} ) ? state.auth[ key ] : 'https://' ) : el.value;
			render();
		} else if ( el.getAttribute( 'data-action' ) === 'msg-gw' ) {
			ui.msgGateway = el.value;
			render();
		} else if ( el.getAttribute( 'data-action' ) === 'log-filter' ) {
			ui.logFilter = el.value;
			render();
		}
	} );

	root.addEventListener( 'keydown', function ( e ) {
		var el = e.target;
		if ( el.hasAttribute( 'data-chip-input' ) && ( e.key === 'Enter' || e.key === ',' || e.key === ' ' ) ) {
			e.preventDefault();
			var v = el.value.trim().toLowerCase().replace( /[^a-z0-9_\-]/g, '' );
			if ( v ) {
				var keys = String( state.auth.extra_keys || '' ).split( /\s+/ ).filter( Boolean );
				if ( keys.indexOf( v ) === -1 ) {
					keys.push( v );
				}
				state.auth.extra_keys = keys.join( '\n' );
				render();
				var inp = root.querySelector( '[data-chip-input]' );
				if ( inp ) {
					inp.focus();
				}
			}
		}
		if ( e.key === 'Escape' && ui.picker ) {
			closeModal();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ( e.ctrlKey || e.metaKey ) && ( e.key === 's' || e.key === 'S' || e.key === 'س' ) ) {
			e.preventDefault();
			if ( dirty() ) {
				save();
			}
		}
	} );

	root.addEventListener( 'click', function ( e ) {
		var goEl = e.target.closest( '[data-go]' );
		if ( goEl ) {
			e.preventDefault();
			go( goEl.getAttribute( 'data-go' ) );
			return;
		}
		var nav = e.target.closest( '.dvz-nav a' );
		if ( nav ) {
			e.preventDefault();
			go( nav.getAttribute( 'href' ).slice( 1 ) );
			return;
		}
		if ( e.target.classList.contains( 'dvz-modal' ) ) {
			closeModal();
			return;
		}
		var btn = e.target.closest( '[data-action]' );
		if ( ! btn || btn.tagName === 'INPUT' ) {
			return;
		}
		var a = btn.getAttribute( 'data-action' );
		var fn = ACTIONS[ a ];
		if ( fn ) {
			e.preventDefault();
			fn( btn );
		}
	} );

	var ACTIONS = {
		save: save,
		discard: function () {
			state = clone( saved );
			ui.editSecret = {};
			render();
			toast( 'تغییرات برگردانده شد.' );
		},
		pick: function ( btn ) {
			ui.picker = btn.getAttribute( 'data-slot' );
			openModal();
		},
		'close-modal': closeModal,
		choose: function ( btn ) {
			var id = btn.getAttribute( 'data-gw' );
			state.sms[ ui.picker ] = id;
			if ( ui.picker === 'gateway' && state.sms.backup === id ) {
				state.sms.backup = '';
			}
			closeModal();
			render();
		},
		'unset-backup': function () {
			state.sms.backup = '';
			render();
		},
		'edit-secret': function ( btn ) {
			ui.editSecret[ btn.getAttribute( 'data-key' ) ] = true;
			render();
			var k = btn.getAttribute( 'data-key' ).split( '.' );
			var inp = root.querySelector( '[data-bind="sms.gateways.' + k[ 0 ] + '.' + k[ 1 ] + '"]' );
			if ( inp ) {
				inp.focus();
			}
		},
		check: function ( btn ) {
			var id = btn.getAttribute( 'data-gw' );
			btn.disabled = true;
			showResult( 'check-' + id, null, 'در حال بررسی…' );
			api( 'check', { sms: state.sms, gateway: id } ).then( function ( r ) {
				showResult( 'check-' + id, r.ok, r.message, r.ok ? '' : r.raw );
			} ).catch( function ( err ) {
				showResult( 'check-' + id, false, err.message );
			} ).then( function () {
				btn.disabled = false;
			} );
		},
		'msg-ev': function ( btn ) {
			ui.msgEvent = btn.getAttribute( 'data-ev' );
			render();
		},
		'use-suggest': function () {
			set( 'sms.gateways.' + ui.msgGateway + '.events.' + ui.msgEvent + '.text', SUGGEST[ ui.msgEvent ].replace( /\{/g, '[' ).replace( /\}/g, ']' ) );
			render();
		},
		'fill-rows': function () {
			var g = GW[ ui.msgGateway ];
			set( 'sms.gateways.' + g.id + '.events.' + ui.msgEvent + '.params', serializeParams( suggestion( g, ui.msgEvent ).rows, g.style ) );
			render();
			toast( 'متغیرها مطابق متن پیشنهادی تنظیم شد.' );
		},
		copy: function ( btn ) {
			var text = btn.getAttribute( 'data-copy' );
			var done = function () {
				toast( 'کپی شد؛ در پنل سامانه الگوی تازه بسازید.' );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( text ).then( done, function () {} );
			} else {
				var t = document.createElement( 'textarea' );
				t.value = text;
				document.body.appendChild( t );
				t.select();
				document.execCommand( 'copy' );
				t.remove();
				done();
			}
		},
		'insert-var': function ( btn ) {
			var ta = root.querySelector( '[data-text-editor]' );
			var token = '[' + btn.getAttribute( 'data-var' ) + ']';
			var s = ta.selectionStart || ta.value.length;
			var en = ta.selectionEnd || s;
			ta.value = ta.value.slice( 0, s ) + token + ta.value.slice( en );
			ta.focus();
			ta.setSelectionRange( s + token.length, s + token.length );
			onBind( ta );
		},
		'map-add': function ( btn ) {
			var map = btn.closest( '[data-map]' );
			var rows = mapRows( map );
			var g = GW[ ui.msgGateway ];
			rows.push( { remote: g.style === 'slots' ? ( g.slots.filter( function ( s ) {
				return ! rows.some( function ( r ) {
					return r.remote === s;
				} );
			} )[ 0 ] || '' ) : '', local: '' } );
			// ردیف خالی ذخیره نمی‌شود؛ فقط نمایش
			mapCommit( map, rows );
			var ev = map.getAttribute( 'data-map' ).split( '|' )[ 1 ];
			map.outerHTML = mapper( g, ev, rows );
		},
		'map-del': function ( btn ) {
			var map = btn.closest( '[data-map]' );
			var rows = mapRows( map );
			rows.splice( Number( btn.getAttribute( 'data-i' ) ), 1 );
			mapCommit( map, rows );
			var parts = map.getAttribute( 'data-map' ).split( '|' );
			map.outerHTML = mapper( GW[ parts[ 0 ] ], parts[ 1 ], rows.length ? rows : [ { remote: '', local: '' } ] );
			live();
		},
		test: function ( btn ) {
			var phone = root.querySelector( '[data-test-phone]' ).value.trim();
			if ( ! phone ) {
				showResult( 'test', false, 'شمارهٔ موبایل گیرنده را وارد کنید.' );
				return;
			}
			btn.disabled = true;
			showResult( 'test', null, 'در حال ارسال…' );
			api( 'test', { sms: state.sms, auth: state.auth, gateway: btn.getAttribute( 'data-gw' ), event: btn.getAttribute( 'data-ev' ), phone: phone } ).then( function ( r ) {
				log = r.log || log;
				stats = r.stats || stats;
				showResult( 'test', r.ok, r.ok ? 'ارسال شد' + ( r.sample_code && EV[ btn.getAttribute( 'data-ev' ) ].otp ? ' — کد آزمایشی: ' + r.sample_code : '' ) + '. اگر پیامک نرسید، شماره در لیست سیاه نباشد.' : r.message, r.ok ? '' : r.raw );
				chrome();
			} ).catch( function ( err ) {
				showResult( 'test', false, err.message );
			} ).then( function () {
				btn.disabled = false;
			} );
		},
		preset: function ( btn ) {
			var p = PRESETS[ btn.getAttribute( 'data-preset' ) ];
			Object.keys( p.v ).forEach( function ( k ) {
				state.auth[ k ] = p.v[ k ];
			} );
			render();
		},
		step: function ( btn ) {
			var key = btn.getAttribute( 'data-key' );
			var range = D.numbers[ key ];
			var def = LIMITS.filter( function ( l ) {
				return l[ 0 ] === key;
			} )[ 0 ];
			var stepSize = def[ 2 ] === 'sec' ? 15 : 1;
			var v = Math.max( range[ 1 ], Math.min( range[ 2 ], Number( state.auth[ key ] ) + stepSize * Number( btn.getAttribute( 'data-d' ) ) ) );
			var el = root.querySelector( '[data-bind="auth.' + key + '"]' );
			el.value = v;
			onBind( el );
		},
		'clear-log': function () {
			if ( ! window.confirm( 'همهٔ گزارش‌ها و آمار ارسال پاک شود؟' ) ) {
				return;
			}
			api( 'log/clear' ).then( function ( r ) {
				log = r.log;
				stats = r.stats;
				render();
				toast( 'گزارش پاک شد.' );
			} ).catch( function ( err ) {
				toast( err.message, 'bad' );
			} );
		},
		'chip-del': function ( btn ) {
			var keys = String( state.auth.extra_keys || '' ).split( /\s+/ ).filter( Boolean );
			keys.splice( Number( btn.getAttribute( 'data-i' ) ), 1 );
			state.auth.extra_keys = keys.join( '\n' );
			render();
		},
		import: function ( btn ) {
			btn.disabled = true;
			api( 'import', draft() ).then( function ( r ) {
				state.sms = r.sms;
				state.auth = r.auth;
				go( 'gateways' );
				toast( 'منتقل شد' + ( r.summary.length ? ': ' + r.summary.join( '، ' ) : '' ) + '. بازبینی کنید و ذخیره را بزنید.' );
			} ).catch( function ( err ) {
				toast( err.message, 'bad' );
				btn.disabled = false;
			} );
		},
	};

	function save() {
		if ( ui.saving ) {
			return;
		}
		ui.saving = true;
		var bar = root.querySelector( '.dvz-savebar' );
		bar.classList.add( 'is-busy' );
		api( 'settings', draft() ).then( function ( r ) {
			saved = clone( r.state );
			state = clone( r.state );
			secrets = r.secrets;
			log = r.log;
			stats = r.stats;
			ui.editSecret = {};
			var y = window.scrollY;
			render();
			window.scrollTo( 0, y );
			toast( 'تنظیمات ذخیره شد.' );
		} ).catch( function ( err ) {
			toast( err.message, 'bad' );
		} ).then( function () {
			ui.saving = false;
			bar.classList.remove( 'is-busy' );
		} );
	}

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty() ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );
	window.addEventListener( 'hashchange', function () {
		var s = location.hash.slice( 1 );
		if ( s && s !== ui.section ) {
			go( s );
		}
	} );

	shell();
	go( location.hash.slice( 1 ) || ( readiness().critical ? 'overview' : ( state.sms.gateway ? 'overview' : 'overview' ) ), true );
} )();

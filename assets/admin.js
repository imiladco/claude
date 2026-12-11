/* دروازه — پیشخوان: نمایش شرطی، تشخیص تغییر ذخیره‌نشده، ارسال آزمایشی */
( function () {
	'use strict';

	var cfg = window.darvazehAdmin || {};
	var form = document.querySelector( '[data-dvz-form]' );
	if ( ! form ) {
		return;
	}

	var dirty = false;
	form.addEventListener( 'input', function ( e ) {
		if ( ! e.target.closest( '[data-dvz-test]' ) ) {
			dirty = true;
		}
	} );
	form.addEventListener( 'change', function ( e ) {
		if ( ! e.target.closest( '[data-dvz-test]' ) ) {
			dirty = true;
		}
		sync();
	} );
	form.addEventListener( 'submit', function () {
		dirty = false;
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	function val( sel ) {
		var el = form.querySelector( sel );
		if ( ! el ) {
			return null;
		}
		if ( el.matches( '.dvz-radios' ) ) {
			var on = el.querySelector( 'input:checked' );
			return on ? on.value : '';
		}
		return el.type === 'checkbox' ? el.checked : el.value;
	}

	function sync() {
		// زبانهٔ پیامک: فقط کارت سامانهٔ اصلی و پشتیبان
		var primary = val( '[data-dvz-primary]' );
		if ( null !== primary ) {
			var backup = val( '[data-dvz-backup]' );
			var shown = 0;
			form.querySelectorAll( '[data-dvz-gw]' ).forEach( function ( card ) {
				var id = card.getAttribute( 'data-dvz-gw' );
				var role = id === primary ? 'اصلی' : ( id === backup ? 'پشتیبان' : '' );
				card.hidden = ! role;
				card.querySelector( '[data-dvz-role]' ).textContent = role;
				shown += role ? 1 : 0;
			} );
			// کارت سامانهٔ اصلی همیشه اول
			var first = form.querySelector( '[data-dvz-gw="' + primary + '"]' );
			var head = form.querySelector( '[data-dvz-gw]' );
			if ( first && head && first !== head ) {
				head.parentNode.insertBefore( first, head );
			}
			var empty = form.querySelector( '[data-dvz-empty]' );
			if ( empty ) {
				empty.hidden = shown > 0;
			}
			var backupSel = form.querySelector( '[data-dvz-backup]' );
			Array.prototype.forEach.call( backupSel.options, function ( o ) {
				o.disabled = o.value !== '' && o.value === primary;
			} );
			if ( backupSel.value === primary ) {
				backupSel.value = '';
			}
		}

		// زبانهٔ ورود
		var method = val( '[data-dvz-method]' );
		form.querySelectorAll( '[data-dvz-show="method:both"]' ).forEach( function ( el ) {
			el.hidden = method !== 'both';
		} );
		var notify = val( '[data-dvz-admin-notify]' );
		form.querySelectorAll( '[data-dvz-show="admin-notify"]' ).forEach( function ( el ) {
			el.hidden = ! notify;
		} );
	}
	sync();

	// ارسال آزمایشی
	form.querySelectorAll( '[data-dvz-test]' ).forEach( function ( box ) {
		var btn = box.querySelector( '[data-dvz-test-send]' );
		var out = box.querySelector( '[data-dvz-test-out]' );

		function show( ok, msg, raw ) {
			out.hidden = false;
			out.className = 'dvz-test-out ' + ( ok ? 'is-ok' : 'is-bad' );
			out.textContent = msg;
			if ( raw ) {
				var code = document.createElement( 'code' );
				code.dir = 'ltr';
				code.textContent = raw;
				out.appendChild( code );
			}
		}

		btn.addEventListener( 'click', function () {
			var phone = box.querySelector( '[data-dvz-test-phone]' ).value.trim();
			if ( ! phone ) {
				show( false, cfg.i18n.phone );
				return;
			}
			if ( dirty ) {
				show( false, cfg.i18n.dirty );
				return;
			}
			var body = new FormData();
			body.append( 'action', 'darvazeh_sms_test' );
			body.append( 'nonce', cfg.nonce );
			body.append( 'gateway', box.getAttribute( 'data-dvz-test' ) );
			body.append( 'event', box.querySelector( '[data-dvz-test-event]' ).value );
			body.append( 'phone', phone );

			btn.disabled = true;
			show( true, cfg.i18n.sending );
			fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					var d = r.data || {};
					show( !! r.success, d.message || cfg.i18n.failed, r.success ? '' : d.raw );
				} )
				.catch( function () {
					show( false, cfg.i18n.failed );
				} )
				.then( function () {
					btn.disabled = false;
				} );
		} );
	} );
} )();

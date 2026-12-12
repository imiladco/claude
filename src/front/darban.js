/**
 * فرم ورود دربان. بدون وابستگی؛ هر .dbn-auth یک نمونهٔ مستقل است.
 *
 * مرحله‌ها از <template>های همان فرم ساخته می‌شوند و فقط پاسخ REST
 * (step) تعیین می‌کند کدام نشان داده شود. رویدادها برای یکپارچه‌سازی:
 *   darban:step  { step, data }
 *   darban:done  { … }   با preventDefault() انتقال خودکار انجام نمی‌شود
 */
( () => {
	const G = window.darban || ( window.darban = {} );
	const M = G.msg || {};
	const FA = '۰۱۲۳۴۵۶۷۸۹';
	const AR = '٠١٢٣٤٥٦٧٨٩';

	const latin = ( s ) => String( s ).replace( /[۰-۹٠-٩]/g, ( c ) => Math.max( FA.indexOf( c ), AR.indexOf( c ) ) );
	const fa = ( s ) => String( s ).replace( /\d/g, ( d ) => FA[ d ] );
	const clean = ( s ) => latin( s ).replace( /[\s\-().]/g, '' );
	const phoneOk = ( s ) => /^(?:\+98|0098|98|0)?9\d{9}$/.test( clean( s ) );
	const local = ( s ) => '0' + clean( s ).replace( /^(?:\+98|0098|98|0)/, '' );
	const pad = ( n ) => String( n ).padStart( 2, '0' );
	const clock = ( s ) => fa( pad( ( s / 60 ) | 0 ) + ':' + pad( s % 60 ) );
	const $ = ( el, q ) => el.querySelector( q );

	async function api( route, body ) {
		const headers = { 'Content-Type': 'application/json', 'X-Darban': '1' };
		if ( G.nonce ) {
			headers[ 'X-WP-Nonce' ] = G.nonce;
		}
		let res;
		try {
			res = await fetch( G.api + route, { method: 'POST', credentials: 'same-origin', headers, body: JSON.stringify( body ) } );
		} catch ( e ) {
			throw { message: M.net };
		}
		const data = await res.json().catch( () => ( {} ) );
		if ( ! res.ok ) {
			throw data.message ? data : { message: M.net };
		}
		return data;
	}

	function init( root ) {
		if ( ! root || root.dbn ) {
			return;
		}
		root.dbn = 1;
		const cfg = JSON.parse( root.dataset.dbn || '{}' );
		const stage = $( root, '.dbn-stage' );
		const first = stage.firstElementChild;
		if ( ! first || first.dataset.step === 'logged' ) {
			return;
		}
		const home = first.cloneNode( true );
		const change = cfg.ctx === 'change';
		const S = { phone: '', purpose: 'auth', ticket: '' };
		let tick;
		let otp;

		const emit = ( name, detail ) => root.dispatchEvent( new CustomEvent( 'darban:' + name, { bubbles: true, cancelable: true, detail } ) );
		const route = ( r ) => ( change ? 'phone/' + r : r );

		// پیش‌نمایش پیشخوان و ویرایشگرها: بدون شبکه، فقط مرحله‌ها
		const fake = {
			start: () => ( { step: 'code', resend_in: 92, purpose: 'auth' } ),
			code: () => ( { resend_in: 60 } ),
			verify: () => ( { step: 'done' } ),
		};
		const send = ( r, body ) => ( cfg.preview ? Promise.resolve( ( fake[ r ] || fake.verify )() ) : api( route( r ), { ...body, redirect_to: cfg.redirect } ) );

		function err( form, text, field, info ) {
			const box = $( form, '.dbn-err' );
			form.querySelectorAll( '[aria-invalid]' ).forEach( ( el ) => el.removeAttribute( 'aria-invalid' ) );
			if ( box ) {
				box.textContent = text || '';
				box.hidden = ! text;
				box.classList.toggle( 'is-info', !! info );
			}
			const input = text && ! info && ( form.elements[ field ] || form.querySelector( 'input:not([type=hidden])' ) );
			if ( input && input.setAttribute ) {
				input.setAttribute( 'aria-invalid', 'true' );
				input.focus();
			}
		}

		function show( name, data = {} ) {
			clearInterval( tick );
			if ( otp ) {
				otp.abort();
				otp = null;
			}
			const tpl = $( root, 'template[data-tpl="' + name + '"]' );
			const node = name === 'phone' ? home.cloneNode( true ) : tpl && tpl.content.firstElementChild.cloneNode( true );
			if ( ! node ) {
				return;
			}
			stage.replaceChildren( node );
			setup( node, name, data );
			const focus = [ ...node.querySelectorAll( 'input' ) ].find( ( i ) => ! i.closest( '[hidden]' ) );
			if ( focus && ! cfg.preview ) {
				focus.focus( { preventScroll: true } );
			}
			emit( 'step', { step: name, data } );
		}

		function next( d ) {
			if ( d.ticket ) {
				S.ticket = d.ticket;
			}
			switch ( d.step ) {
				case 'code':
					S.purpose = d.purpose || 'auth';
					return show( 'code', d );
				case 'redirect':
					show( 'done', d );
					return setTimeout( () => location.assign( d.redirect ), 900 );
				case 'done':
					show( 'done', d );
					if ( emit( 'done', d ) && ! cfg.preview ) {
						const to = d.redirect || cfg.redirect;
						setTimeout( () => ( to ? location.assign( to ) : location.reload() ), change ? 1400 : 500 );
					}
					return;
				default:
					show( d.step, d );
			}
		}

		async function call( form, r, body ) {
			const btn = $( form, '.dbn-btn' );
			err( form, '' );
			btn && btn.setAttribute( 'aria-busy', 'true' );
			try {
				next( await send( r, body ) );
			} catch ( e ) {
				const code = e.code || '';
				if ( code === 'logged_in' ) {
					return location.reload();
				}
				if ( code === 'ticket_invalid' || ( code === 'code_missing' && r !== 'code' ) ) {
					show( 'phone' );
					return err( $( stage, 'form' ), e.message );
				}
				err( form, e.message, ( e.data && e.data.field ) || ( r === 'verify' ? 'code' : '' ) );
				const box = $( form, '.dbn-otp' );
				if ( box && r === 'verify' ) {
					box.classList.remove( 'is-bad' );
					void box.offsetWidth;
					box.classList.add( 'is-bad' );
					form.elements.code.select();
				}
			} finally {
				btn && btn.removeAttribute( 'aria-busy' );
			}
		}

		function countdown( form, seconds ) {
			const time = $( form, '.dbn-timer' );
			const again = $( form, '.dbn-resend' );
			let left = Math.max( 0, seconds | 0 );
			const paint = () => {
				time.textContent = clock( left );
				time.hidden = ! left;
				again.hidden = !! left;
				if ( ! left ) {
					clearInterval( tick );
				}
				left--;
			};
			clearInterval( tick );
			paint();
			tick = setInterval( paint, 1000 );
		}

		function setup( form, name, d ) {
			form.querySelectorAll( '[data-fill="phone"]' ).forEach( ( el ) => ( el.textContent = fa( local( S.phone ) ) ) );
			if ( d.message ) {
				form.querySelectorAll( '[data-fill="message"]' ).forEach( ( el ) => ( el.textContent = d.message ) );
			}
			const phone = form.elements && form.elements.phone;
			if ( phone ) {
				if ( S.phone ) {
					phone.value = fa( local( S.phone ) );
				}
				phone.addEventListener( 'input', () => {
					const at = phone.selectionStart;
					phone.value = fa( phone.value );
					phone.setSelectionRange( at, at );
				} );
			}

			if ( name === 'code' ) {
				const text = $( form, '[data-fill="code_text"]' );
				text.textContent = text.textContent.replace( '{phone}', fa( local( S.phone ) ) );
				countdown( form, d.resend_in );
				const input = form.elements.code;
				const boxes = [ ...form.querySelectorAll( '.dbn-otp__boxes span' ) ];
				const len = boxes.length;
				const paint = () => {
					const v = input.value;
					const on = document.activeElement === input;
					boxes.forEach( ( b, i ) => {
						b.textContent = fa( v[ i ] || '' );
						b.classList.toggle( 'is-on', on && i === Math.min( v.length, len - 1 ) );
					} );
				};
				input.addEventListener( 'input', () => {
					input.value = latin( input.value ).replace( /\D/g, '' ).slice( 0, len );
					$( form, '.dbn-otp' ).classList.remove( 'is-bad' );
					paint();
					if ( input.value.length === len ) {
						form.requestSubmit ? form.requestSubmit() : submit( form, 'code' );
					}
				} );
				[ 'focus', 'blur', 'click', 'keyup' ].forEach( ( ev ) =>
					input.addEventListener( ev, () => {
						input.setSelectionRange( input.value.length, input.value.length );
						paint();
					} )
				);
				paint();
				// اندروید: خواندن کد از پیامک با اجازهٔ کاربر (Web OTP)
				if ( 'OTPCredential' in window && ! cfg.preview ) {
					otp = new AbortController();
					navigator.credentials
						.get( { otp: { transport: [ 'sms' ] }, signal: otp.signal } )
						.then( ( o ) => {
							input.value = o.code;
							input.dispatchEvent( new Event( 'input' ) );
						} )
						.catch( () => {} );
				}
			}

			if ( name === 'password' ) {
				$( form, '[data-act="code"]' ).hidden = ! d.can_code;
			}

			if ( name === 'register' ) {
				Object.entries( d.fields || {} ).forEach( ( [ field, mode ] ) => {
					const box = $( form, '[data-field="' + field + '"]' );
					if ( box ) {
						box.hidden = false;
						$( box, 'input' ).required = mode === 'required';
						const opt = $( box, '[data-optional]' );
						opt && ( opt.hidden = mode === 'required' );
					}
				} );
			}

			form.addEventListener && form.addEventListener( 'submit', ( e ) => {
				e.preventDefault();
				submit( form, name );
			} );
		}

		function submit( form, name ) {
			const f = form.elements;
			const val = ( k ) => ( f[ k ] ? f[ k ].value.trim() : '' );
			const missing = [ ...form.querySelectorAll( 'input[required]' ) ].find( ( i ) => ! i.closest( '[hidden]' ) && ! i.value.trim() );

			if ( name === 'phone' ) {
				if ( ! phoneOk( val( 'phone' ) ) ) {
					return err( form, M.phone, 'phone' );
				}
				S.phone = clean( val( 'phone' ) );
				return call( form, 'start', { phone: S.phone } );
			}
			if ( name === 'code' ) {
				const code = val( 'code' );
				if ( code.length < cfg.len ) {
					return err( form, M.code, 'code' );
				}
				return call( form, 'verify', { phone: S.phone, code, purpose: S.purpose } );
			}
			if ( missing ) {
				return err( form, M.empty, missing.name );
			}
			const routes = {
				password: [ 'password', { phone: S.phone, password: f.password && f.password.value } ],
				staff_password: [ 'staff', { ticket: S.ticket, password: f.staff && f.staff.value } ],
				reset: [ 'reset', { ticket: S.ticket, password: f.reset && f.reset.value } ],
				register: [ 'register', { ticket: S.ticket, first_name: val( 'first_name' ), last_name: val( 'last_name' ), email: val( 'email' ), password: f.new_password ? f.new_password.value : '' } ],
			};
			if ( routes[ name ] ) {
				call( form, ...routes[ name ] );
			}
		}

		root.addEventListener( 'click', async ( e ) => {
			const el = e.target.closest( '[data-act]' );
			if ( ! el || ! root.contains( el ) ) {
				return;
			}
			const form = el.closest( 'form' );
			const act = el.dataset.act;
			if ( act === 'eye' ) {
				const input = el.previousElementSibling;
				const on = input.type === 'password';
				input.type = on ? 'text' : 'password';
				el.setAttribute( 'aria-pressed', on );
				el.setAttribute( 'aria-label', on ? M.hide : M.show );
				return;
			}
			if ( act === 'edit' ) {
				return show( 'phone' );
			}
			if ( act === 'code' ) {
				return call( form, 'start', { phone: S.phone, method: 'code' } );
			}
			if ( act === 'forgot' ) {
				return call( form, 'forgot', { phone: S.phone } );
			}
			if ( act === 'resend' ) {
				el.disabled = true;
				try {
					const d = await send( 'code', { phone: S.phone, purpose: S.purpose } );
					countdown( form, d.resend_in );
					err( form, M.sent, '', 1 );
				} catch ( x ) {
					err( form, x.message );
					if ( x.data && x.data.wait ) {
						countdown( form, x.data.wait );
					}
				}
				el.disabled = false;
			}
		} );

		setup( first, 'phone', {} );
		if ( cfg.step ) {
			S.phone = '09121234567';
			next( { step: cfg.step, resend_in: 92, can_code: true, fields: { first_name: 'required', last_name: 'optional' } } );
		}
	}

	G.init = ( scope = document ) => ( scope.matches && scope.matches( '.dbn-auth' ) ? [ scope ] : scope.querySelectorAll( '.dbn-auth' ) ).forEach( init );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', () => G.init() );
	} else {
		G.init();
	}
	// تسویه‌حساب محو: دکمهٔ روی پوشش، فرم را در دیالوگ باز می‌کند (بدون JS همان پیوند صفحهٔ ورود است)
	document.addEventListener( 'click', ( e ) => {
		const open = e.target.closest( '[data-dbn-gate]' );
		if ( open ) {
			const dlg = document.getElementById( open.getAttribute( 'data-dbn-gate' ) );
			if ( dlg && dlg.showModal ) {
				e.preventDefault();
				dlg.showModal();
				const input = dlg.querySelector( 'input:not([type=hidden])' );
				if ( input ) {
					input.focus();
				}
			}
			return;
		}
		const dlg = e.target.closest( '.dbn-gate__dialog' );
		// کلیک روی پس‌زمینهٔ دیالوگ (خود عنصر dialog) یا دکمهٔ بستن
		if ( dlg && ( e.target === dlg || e.target.closest( '[data-dbn-close]' ) ) ) {
			dlg.close();
		}
	} );

	// المنتور: ویجت تازه در ویرایشگر
	window.addEventListener( 'elementor/frontend/init', () => {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/darban-login.default', ( $el ) => G.init( $el[ 0 ] ) );
	} );
} )();

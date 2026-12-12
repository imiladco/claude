/* ورود، نمایش فرم، ظاهر، امنیت، ووکامرس، پیشرفته */
import { useState, useEffect, useRef, useLayoutEffect } from 'react';
import { useApp, Icon, PageHead, Card, Note, Row, Field, Text, Area, Select, Toggle, Seg, Options, Limit, Color, Media, Snippet, Shadow, fa, duration, cx } from './ui';

/* ---------------- ورود و ثبت‌نام ---------------- */

const REG = [
	[ 'first_name', 'نام' ],
	[ 'last_name', 'نام خانوادگی' ],
	[ 'email', 'ایمیل' ],
	[ 'password', 'رمز عبور' ],
];

function regSummary( auth ) {
	const on = REG.filter( ( [ k ] ) => auth[ 'reg_' + k ] !== 'off' );
	if ( ! on.length ) {
		return 'کاربر جدید بلافاصله پس از تأیید کد ساخته و وارد می‌شود؛ بدون هیچ فرمی.';
	}
	return 'پس از تأیید کد، یک فرم کوتاه با ' + on.map( ( [ k, l ] ) => l + ( auth[ 'reg_' + k ] === 'required' ? ' (الزامی)' : ' (اختیاری)' ) ).join( '، ' ) + ' نمایش داده می‌شود.';
}

/** مقصد انتقال: یکی از برگه‌ها، نشانی دلخواه یا «همان صفحه» */
function Redirect( { name, label, none = 'بدون انتقال — همان صفحه بماند' } ) {
	const { state, set, D } = useApp();
	const path = 'auth.' + name;
	const v = state.auth[ name ] || '';
	const known = D.pages.some( ( p ) => p.url === v );
	const [ custom, setCustom ] = useState( v !== '' && ! known );
	const mode = custom ? '__custom' : v;
	return (
		<Field label={ label } as="div">
			<div className="dbn-select">
				<select
					value={ mode }
					onChange={ ( e ) => {
						const val = e.target.value;
						setCustom( val === '__custom' );
						set( path, val === '__custom' ? ( known ? '' : v ) || 'https://' : val );
					} }
				>
					<option value="">{ none }</option>
					{ D.pages.map( ( p ) => (
						<option key={ p.id } value={ p.url }>
							{ p.title || p.url }
						</option>
					) ) }
					<option value="__custom">نشانی دلخواه…</option>
				</select>
			</div>
			{ custom && <Text path={ path } ltr type="url" placeholder="https://" style={ { marginTop: 8 } } /> }
		</Field>
	);
}

export function Login() {
	const { state, D } = useApp();
	const a = state.auth;
	const roles = [ [ '', D.woo ? 'خودکار — مشتری ووکامرس' : 'خودکار — نقش پیش‌فرض سایت' ] ].concat( D.roles.map( ( r ) => [ r.id, r.label ] ) );
	return (
		<>
			<PageHead title="ورود و ثبت‌نام" desc="تجربهٔ کاربر از وارد کردن شماره تا ورود به حساب." />
			<Card title="روش ورود">
				<Options
					path="auth.login_method"
					options={ [
						[ 'code', 'فقط کد پیامکی', 'ساده‌ترین تجربه؛ کاربر هیچ رمزی لازم ندارد.', 'message' ],
						[ 'password', 'رمز عبور', 'کاربر ثبت‌شده با رمز وارد می‌شود؛ ثبت‌نام و بازیابی رمز با کد.', 'key' ],
						[ 'both', 'هر دو', 'کاربر هر وقت بخواهد بین کد و رمز جابه‌جا می‌شود.', 'swap' ],
					] }
				/>
				{ a.login_method === 'both' && (
					<Row title="برای کاربر ثبت‌شده اول کدام نمایش داده شود؟" desc="کاربر جدید همیشه با کد ثبت‌نام می‌کند.">
						<Seg path="auth.priority" options={ [ [ 'code', 'کد پیامکی' ], [ 'password', 'رمز عبور' ] ] } />
					</Row>
				) }
			</Card>
			<Card title="اطلاعات هنگام ثبت‌نام" desc="کمتر پرسیدن یعنی ثبت‌نام بیشتر. هر چیزی را که نپرسید، کاربر بعداً در حسابش کامل می‌کند.">
				<Note kind="soft">{ regSummary( a ) }</Note>
				{ REG.map( ( [ k, l ] ) => (
					<Row key={ k } title={ l }>
						<Seg small path={ 'auth.reg_' + k } options={ [ [ 'off', 'نپرس' ], [ 'optional', 'اختیاری' ], [ 'required', 'الزامی' ] ] } />
					</Row>
				) ) }
			</Card>
			<Card title="حساب کاربری">
				<div className="dbn-grid">
					<Field label="نقش کاربر تازه" help="نقش‌هایی که کار مدیریتی می‌کنند قابل انتخاب نیستند." as="div">
						<Select path="auth.role" options={ roles } />
					</Field>
				</div>
				<Limit name="remember_days" title="مدت ماندن در حساب" desc="کاربر تا این مدت بدون ورود دوباره در سایت می‌ماند." format={ ( n ) => fa( n ) + ' روز' } />
				<Note kind="soft">نام کاربری تصادفی ساخته می‌شود و شماره هرگز نام نمایشی نیست؛ نام کاربری در نشانی صفحهٔ نویسنده دیده می‌شود.</Note>
			</Card>
			<Card title="قوانین سایت">
				<Row title="اطلاع از قوانین" desc="متن «ورود یعنی پذیرش قوانین» زیر فرم نمایش داده و نسخهٔ قوانین با زمان ثبت‌نام در حساب کاربر ذخیره می‌شود.">
					<Seg path="auth.terms_mode" options={ [ [ 'none', 'نمایش نده' ], [ 'notice', 'نمایش و ثبت' ] ] } />
				</Row>
				{ a.terms_mode === 'notice' && (
					<div className="dbn-grid">
						<Field label="نشانی صفحهٔ قوانین">
							<Text path="auth.terms_url" ltr type="url" placeholder="https://" />
						</Field>
						<Field label="نشانی حریم خصوصی" help={ D.privacyUrl ? 'خالی: برگهٔ حریم خصوصی وردپرس' : '' }>
							<Text path="auth.privacy_url" ltr type="url" placeholder={ D.privacyUrl || 'https://' } />
						</Field>
						<Field label="نسخهٔ قوانین" help="با تغییر قوانین، نسخه را عوض کنید.">
							<Text path="auth.terms_version" ltr />
						</Field>
					</div>
				) }
			</Card>
			<Card title="انتقال کاربر">
				<div className="dbn-grid">
					<Redirect name="redirect_login" label="پس از ورود" />
					<Redirect name="redirect_register" label="پس از ثبت‌نام" />
					<Redirect name="redirect_logout" label="پس از خروج" none="صفحهٔ ورود" />
				</div>
				<Note kind="soft">اگر کاربر از صفحه‌ای به ورود فرستاده شده باشد (مثلاً حساب کاربری یا پیشخوان)، پس از ورود به همان‌جا برمی‌گردد.</Note>
			</Card>
		</>
	);
}

/* ---------------- نمایش فرم ---------------- */

export function Display() {
	const { state, set, D } = useApp();
	const a = state.auth;
	const page = D.pages.find( ( p ) => String( p.id ) === String( a.login_page ) );
	return (
		<>
			<PageHead title="جای فرم ورود" desc="فرم را روی یک صفحهٔ ورود اختصاصی، داخل هر برگه یا با المنتور نمایش دهید." />
			<Card title="صفحهٔ ورود" desc="همهٔ پیوندهای «ورود» سایت (از جمله wp-login.php برای کاربران عادی و صفحهٔ حساب کاربری) به این برگه می‌آیند.">
				<div className="dbn-grid">
					<Field label="برگهٔ ورود" as="div" help={ page ? <a href={ page.url } target="_blank" rel="noopener noreferrer">دیدن برگه ↗</a> : 'بدون برگه، فقط جاهایی که فرم را گذاشته‌اید ورود پیامکی دارند.' }>
						<Select path="auth.login_page" onChange={ ( v ) => set( 'auth.login_page', Number( v ) ) } options={ [ [ '0', '— بدون صفحهٔ ورود —' ] ].concat( D.pages.map( ( p ) => [ String( p.id ), p.title || '(بی‌عنوان)' ] ) ) } />
					</Field>
				</div>
				{ Number( a.login_page ) > 0 && (
					<>
						<Row title="قالب برگه" desc={ a.page_template === 'clean' ? 'فقط کارت ورود، تمام‌صفحه و بدون سربرگ و پابرگ قالب — مثل طرح.' : 'سربرگ و پابرگ قالب سایت می‌ماند و فرم جای محتوای برگه می‌نشیند.' }>
							<Seg path="auth.page_template" options={ [ [ 'clean', 'تمیز' ], [ 'theme', 'قالب سایت' ] ] } />
						</Row>
						<Toggle path="auth.login_links" label="هدایت پیوندهای ورود سایت به این برگه" desc="wp-login.php برای مدیران باز می‌ماند؛ فقط پیوندهای عمومی ورود و ثبت‌نام عوض می‌شوند." />
					</>
				) }
			</Card>
			<Card title="داخل برگه‌ها و ابزارک‌ها">
				<div className="dbn-ways">
					<div>
						<span className="dbn-way-icon">
							<Icon name="layout" />
						</span>
						<strong>بلوک گوتنبرگ</strong>
						<small>در ویرایشگر برگه بلوک «فرم ورود دربان» را اضافه کنید. متن‌ها و تصویر در تنظیمات بلوک قابل تغییرند.</small>
					</div>
					<div>
						<span className="dbn-way-icon">
							<Icon name="brush" />
						</span>
						<strong>ویجت المنتور</strong>
						<small>{ D.elementor ? 'در دستهٔ «دربان» ویجت «فرم ورود» را بکشید؛ رنگ، فونت و فاصله‌ها در تب «استایل».' : 'با نصب المنتور، ویجت «فرم ورود» در دستهٔ «دربان» اضافه می‌شود.' }</small>
					</div>
					<div>
						<span className="dbn-way-icon">
							<Icon name="code" />
						</span>
						<strong>شورت‌کد</strong>
						<small>در هر جای محتوا یا قالب:</small>
						<Snippet code="[darban]" />
						<small>با متن دلخواه:</small>
						<Snippet code={ '[darban redirect="/my-account/" image="0"]' } />
						<small>ویژگی‌ها: title، subtitle، button، placeholder، image، mobile_image، logo، redirect</small>
					</div>
				</div>
			</Card>
		</>
	);
}

/* ---------------- ظاهر فرم + پیش‌نمایش زنده ---------------- */

const STEPS = [
	[ 'phone', 'شماره' ],
	[ 'code', 'کد تأیید' ],
	[ 'register', 'ثبت‌نام' ],
	[ 'password', 'رمز' ],
	[ 'done', 'پایان' ],
];
const otpSize = ( n ) => ( Number( n ) ? fa( n ) + ' px' : 'خودکار' );

const APPEARANCE = [ 'form_logo', 'logo_width', 'form_title', 'form_subtitle', 'phone_placeholder', 'button_text', 'code_title', 'code_text', 'terms_text', 'terms_label', 'privacy_label', 'form_image', 'image_side', 'image_mobile', 'watermark', 'color_primary', 'color_link', 'color_panel', 'color_text', 'field_bg', 'field_line', 'focus_color', 'focus_bg', 'focus_shadow', 'field_shadow', 'focus_shadow_css', 'card_width', 'pane_ratio', 'card_height', 'otp_box', 'otp_box_mobile', 'otp_gap', 'radius', 'font', 'terms_mode', 'terms_url', 'privacy_url', 'login_method', 'priority', 'reg_first_name', 'reg_last_name', 'reg_email', 'reg_password', 'otp_length' ];

/**
 * پیش‌نمایش: HTML واقعی فرم با پیش‌نویس تنظیمات از سرور (Form::render)
 * داخل iframe با همان CSS و JS سایت؛ پس چیزی که مدیر می‌بیند همان است
 * که کاربر می‌بیند. رنگ‌ها بی‌درنگ با متغیر CSS عوض می‌شوند و بقیه با
 * درخواست کوتاه (تأخیر ۳۵۰ میلی‌ثانیه).
 */
function Preview() {
	const { state, api, D } = useApp();
	const [ device, setDevice ] = useState( 'desktop' );
	const [ step, setStep ] = useState( 'phone' );
	const [ busy, setBusy ] = useState( false );
	const [ ready, setReady ] = useState( false );
	const [ scale, setScale ] = useState( 1 );
	const [ typing, setTyping ] = useState( false );
	const typingRef = useRef( typing );
	typingRef.current = typing;
	const frame = useRef();
	const box = useRef();
	const W = device === 'desktop' ? Math.max( 800, Number( state.auth.card_width ) + 64 ) : 390;
	const H = device === 'desktop' ? Math.max( 560, Number( state.auth.card_height ) + 124 ) : 780;

	const key = JSON.stringify( APPEARANCE.map( ( k ) => state.auth[ k ] ) ) + step;
	const post = ( msg ) => frame.current && frame.current.contentWindow && frame.current.contentWindow.postMessage( { dbn: 1, ...msg }, '*' );

	useEffect( () => {
		if ( ! ready ) {
			return;
		}
		post( {
			vars: {
				'--dbn-primary': state.auth.color_primary,
				'--dbn-link': state.auth.color_link,
				'--dbn-panel': state.auth.color_panel,
				'--dbn-text': state.auth.color_text,
				'--dbn-radius': state.auth.radius + 'px',
				'--dbn-logo-w': state.auth.logo_width + 'px',
				'--dbn-card-w': state.auth.card_width + 'px',
				'--dbn-card-h': state.auth.card_height + 'px',
				'--dbn-pane-w': state.auth.pane_ratio + '%',
			},
		} );
		setBusy( true );
		const t = setTimeout( () => {
			api( 'preview', { auth: state.auth, step } )
				.then( ( r ) => post( { html: r.html, typing: typingRef.current } ) )
				.catch( () => {} )
				.then( () => setBusy( false ) );
		}, 350 );
		return () => clearTimeout( t );
	}, [ key, ready ] );

	useEffect( () => {
		if ( ready ) {
			post( { typing } );
		}
	}, [ typing ] );

	useLayoutEffect( () => {
		const el = box.current;
		if ( ! el ) {
			return;
		}
		const fit = () => setScale( Math.min( 1, ( el.clientWidth - 32 ) / W ) );
		fit();
		const ro = new window.ResizeObserver( fit );
		ro.observe( el );
		return () => ro.disconnect();
	}, [ W ] );

	const doc =
		'<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
		'<link rel="stylesheet" href="' + D.front.css + '"><style>' + D.front.font + 'html,body{margin:0;min-height:100%;font-family:Vazirmatn,Tahoma,sans-serif;background:' + ( device === 'desktop' ? '#f4f5f9' : '#fff' ) + '}body{display:grid;place-items:' + ( device === 'desktop' ? 'center' : 'start center' ) + ';min-height:100vh;padding:' + ( device === 'desktop' ? '32px' : '0' ) + ';box-sizing:border-box}#s{width:100%}</style>' +
		'<script>window.darban=' + JSON.stringify( D.front.config ).replace( /</g, '\\u003c' ) + '<\/script><script src="' + D.front.js + '"><\/script></head><body><div id="s"></div>' +
		'<script>addEventListener("message",function(e){var d=e.data;if(!d||!d.dbn)return;var s=document.getElementById("s");if(d.html!=null){s.innerHTML=d.html;window.darban.init(s)}if(d.vars){var a=s.querySelector(".dbn-auth");if(a)for(var k in d.vars)a.style.setProperty(k,d.vars[k])}if(d.typing!=null){var i=s.querySelector(".dbn-input");if(i)i.classList.toggle("is-focus",!!d.typing);var o=s.querySelector(".dbn-otp__boxes span");if(o)o.classList.toggle("is-on",!!d.typing)}});document.addEventListener("submit",function(e){e.preventDefault()},true);parent.postMessage({dbnReady:1},"*")<\/script></body></html>';

	useEffect( () => {
		setReady( false );
		const on = ( e ) => e.data && e.data.dbnReady && e.source === frame.current?.contentWindow && setReady( true );
		window.addEventListener( 'message', on );
		return () => window.removeEventListener( 'message', on );
	}, [ device ] );

	return (
		<div className="dbn-preview">
			<div className="dbn-preview-bar">
				<Seg small value={ device } onChange={ setDevice } options={ [ [ 'desktop', 'دسکتاپ' ], [ 'mobile', 'موبایل' ] ] } />
				<div className="dbn-select is-sm">
					<select value={ step } onChange={ ( e ) => setStep( e.target.value ) } aria-label="مرحلهٔ فرم">
						{ STEPS.map( ( s ) => (
							<option key={ s[ 0 ] } value={ s[ 0 ] }>
								مرحله: { s[ 1 ] }
							</option>
						) ) }
					</select>
				</div>
				<label className="dbn-check">
					<input type="checkbox" checked={ typing } onChange={ ( e ) => setTyping( e.target.checked ) } />
					حالت تایپ
				</label>
				{ busy && <span className="dbn-spin"></span> }
			</div>
			<div className={ 'dbn-preview-stage is-' + device } ref={ box } style={ { height: H * scale + 32 } }>
				<div className="dbn-preview-device" style={ { width: W, height: H, transform: 'scale(' + scale + ')' } }>
					<iframe key={ device } ref={ frame } title="پیش‌نمایش فرم ورود" srcDoc={ doc } sandbox="allow-scripts allow-same-origin" />
				</div>
			</div>
			<small className="dbn-help">
				پیش‌نمایش با دادهٔ نمونه است؛ پیامکی فرستاده نمی‌شود. مرحله‌ها را عوض کنید یا داخل فرم کلیک کنید.
				{ state.auth.font === 'theme' && ' فونت قالب سایت در پیشخوان بارگذاری نمی‌شود، پس اینجا با وزیرمتن نمایش داده شده است.' }
			</small>
		</div>
	);
}

export function Appearance() {
	const { state } = useApp();
	const a = state.auth;
	const [ tab, setTab ] = useState( 'texts' );
	return (
		<>
			<PageHead title="ظاهر فرم" desc="متن‌ها، تصویر و رنگ‌های فرم ورود؛ روی صفحهٔ ورود، شورت‌کد و بلوک. ویجت المنتور می‌تواند همه را جداگانه عوض کند." />
			<div className="dbn-design">
				<div className="dbn-design-controls">
					<Seg tabs value={ tab } onChange={ setTab } options={ [ [ 'texts', 'متن‌ها' ], [ 'brand', 'لوگو و تصویر' ], [ 'colors', 'رنگ و شکل' ], [ 'layout', 'اندازه‌ها' ] ] } />
					{ tab === 'texts' && (
						<Card>
							<Field label="عنوان">
								<Text path="auth.form_title" />
							</Field>
							<Field label="زیرعنوان" help="اختیاری؛ زیر عنوان با رنگ ملایم.">
								<Text path="auth.form_subtitle" />
							</Field>
							<div className="dbn-grid">
								<Field label="راهنمای کادر شماره">
									<Text path="auth.phone_placeholder" />
								</Field>
								<Field label="متن دکمه">
									<Text path="auth.button_text" />
								</Field>
								<Field label="عنوان مرحلهٔ کد">
									<Text path="auth.code_title" />
								</Field>
								<Field label="متن مرحلهٔ کد" help="{phone} جای شماره می‌نشیند.">
									<Text path="auth.code_text" />
								</Field>
							</div>
							{ a.terms_mode === 'notice' && (
								<>
									<div className="dbn-sep"></div>
									<Field label="متن قوانین" help="{terms}، {privacy} و {site} جای پیوندها و نام سایت می‌نشینند.">
										<Area path="auth.terms_text" rows={ 2 } />
									</Field>
									<div className="dbn-grid">
										<Field label="عنوان پیوند قوانین">
											<Text path="auth.terms_label" />
										</Field>
										<Field label="عنوان پیوند حریم خصوصی">
											<Text path="auth.privacy_label" />
										</Field>
									</div>
								</>
							) }
						</Card>
					) }
					{ tab === 'brand' && (
						<Card>
							<div className="dbn-grid">
								<Media name="form_logo" label="لوگو" help="خالی: لوگوی قالب، و اگر نبود نام سایت." />
								<Media name="form_image" label="تصویر کنار فرم" help="عمودی، حدود ۸۰۰×۱۰۰۰ پیکسل." />
							</div>
							<Limit name="logo_width" title="پهنای لوگو" format={ ( n ) => fa( n ) + ' px' } step={ 4 } />
							<Row title="جای تصویر در دسکتاپ">
								<Seg path="auth.image_side" options={ [ [ 'end', 'چپ' ], [ 'start', 'راست' ], [ 'none', 'بدون تصویر' ] ] } />
							</Row>
							{ a.image_side !== 'none' && (
								<>
									<Row title="تصویر در موبایل" desc="در موبایل فضا کم است؛ پیش‌فرض فقط فرم.">
										<Seg path="auth.image_mobile" options={ [ [ 'hide', 'پنهان' ], [ 'top', 'نوار بالای فرم' ] ] } />
									</Row>
									<Field label="واترمارک تصویر" help="متن درشت و کم‌رنگ روی پنل تصویر؛ مثل نام برند. خالی یعنی بدون واترمارک.">
										<Text path="auth.watermark" />
									</Field>
								</>
							) }
						</Card>
					) }
					{ tab === 'layout' && (
						<Card desc="اندازه‌های دسکتاپ. در موبایل و ستون‌های باریک (زیر ۶۴۰ پیکسل) فرم خودش تمام‌عرض و تک‌ستونه می‌شود.">
							<Limit name="card_width" title="عرض کل کارت" desc="بیشینه؛ در فضای کمتر، کارت به همان اندازه جمع می‌شود." format={ ( n ) => fa( n ) + ' px' } step={ 8 } />
							{ a.image_side !== 'none' ? (
								<>
									<Limit name="pane_ratio" title="سهم ستون فرم" desc="بقیهٔ عرض مال ستون تصویر است." format={ ( n ) => fa( n ) + '٪' } />
									<div className="dbn-cols" aria-hidden="true" style={ { flexDirection: a.image_side === 'start' ? 'row-reverse' : 'row' } }>
										<span style={ { flexBasis: a.pane_ratio + '%' } }>
											فرم
											<b>{ fa( Math.round( ( a.card_width * a.pane_ratio ) / 100 ) ) } px</b>
										</span>
										<span>
											تصویر
											<b>{ fa( a.card_width - Math.round( ( a.card_width * a.pane_ratio ) / 100 ) ) } px</b>
										</span>
									</div>
								</>
							) : (
								<Note kind="soft">تصویر خاموش است؛ فرم کل عرض کارت را می‌گیرد.</Note>
							) }
							<Limit name="card_height" title="کمینهٔ ارتفاع" desc="صفر یعنی به اندازهٔ محتوا." format={ ( n ) => fa( n ) + ' px' } step={ 4 } />
							<div className="dbn-sep"></div>
							<Limit name="otp_box" title="خانه‌های کد تأیید — دسکتاپ" desc="ضلع هر مربع؛ مثلاً ۵۸. صفر یعنی خودکار (هم‌قد فیلدها). اگر جا کم باشد مربع‌ها با هم کوچک می‌شوند." format={ otpSize } step={ 2 } />
							<Limit name="otp_box_mobile" title="خانه‌های کد تأیید — موبایل" desc="صفر یعنی همان اندازهٔ دسکتاپ (یا پر کردن عرض اگر آن هم خودکار است)." format={ otpSize } step={ 2 } />
							<Limit name="otp_gap" title="فاصلهٔ خانه‌های کد" desc="در موبایل اگر دست نخورد ۸ پیکسل است." format={ ( n ) => fa( n ) + ' px' } />
						</Card>
					) }
					{ tab === 'colors' && (
						<Card>
							<div className="dbn-colors">
								<Color path="auth.color_primary" label="رنگ اصلی (دکمه)" />
								<Color path="auth.color_link" label="پیوندها" />
								<Color path="auth.color_panel" label="پس‌زمینهٔ پنل تصویر" />
								<Color path="auth.color_text" label="متن" />
							</div>
							<Limit name="radius" title="گردی گوشه‌ها" format={ ( n ) => fa( n ) + ' px' } />
							<div className="dbn-sep"></div>
							<span className="dbn-label">فیلدها</span>
							<div className="dbn-colors">
								<Color path="auth.field_bg" label="پس‌زمینهٔ فیلد" fallback="#f9f9f9" />
								<Color path="auth.field_line" label="کادر فیلد" fallback="#e8e8e8" />
							</div>
							<Shadow path="auth.field_shadow" label="سایهٔ فیلد" help="در حالت عادی؛ روی فیلدها و خانه‌های کد." starter="0 2px 8px 0 #0000000f" />
							<span className="dbn-label">هنگام تایپ</span>
							<small className="dbn-help">وقتی کاربر داخل فیلد شماره (و بقیهٔ فیلدها و خانه‌های کد) تایپ می‌کند. در پیش‌نمایش، «حالت تایپ» را روشن کنید.</small>
							<div className="dbn-colors">
								<Color path="auth.focus_color" label="کادر و سایه" fallback={ a.color_primary } />
								<Color path="auth.focus_bg" label="پس‌زمینه" fallback="#ffffff" />
							</div>
							<Row title="سایه هنگام تایپ">
								<Seg small path="auth.focus_shadow" options={ [ [ 'glow', 'هاله' ], [ 'ring', 'حلقه' ], [ 'line', 'کادر پررنگ' ], [ 'none', 'بدون' ], [ 'custom', 'دلخواه' ] ] } />
							</Row>
							{ a.focus_shadow === 'custom' && <Shadow auto path="auth.focus_shadow_css" label="سایهٔ دلخواه هنگام تایپ" help="مثلاً 0 0 20px 0 با رنگ اصلی و شفافیت ۲۰٪." starter={ '0 0 20px 0 ' + ( a.focus_color || a.color_primary ) + '33' } /> }
							<Row title="فونت" desc="«قالب» یعنی فرم همان فونت سایت را می‌گیرد.">
								<Seg path="auth.font" options={ [ [ 'theme', 'فونت قالب' ], [ 'vazirmatn', 'وزیرمتن' ] ] } />
							</Row>
						</Card>
					) }
				</div>
				<Preview />
			</div>
		</>
	);
}

/* ---------------- امنیت ---------------- */

export function Security() {
	const { state, D } = useApp();
	const a = state.auth;
	const b = D.budget;
	const w = Number( a.resend_wait );
	return (
		<>
			<PageHead title="امنیت و محدودیت" desc="محافظت از حساب‌ها و اعتبار پنل پیامک. همهٔ عددها در بازه‌ای امن محدودند." />
			<Card title="سقف روزانهٔ پیامک" desc="دفاع اصلی در برابر پیامک‌پمپاژ: ربات‌ها با شماره‌های تصادفی ثبت‌نام می‌کنند و اعتبار پنل را خالی می‌کنند.">
				<Limit free name="daily_budget" title="کد ثبت‌نام در روز" desc="بیشتر از این، ثبت‌نام تا فردا مکث می‌کند و مشتری‌های فعلی همچنان وارد می‌شوند. سه برابر این عدد، همهٔ ارسال‌ها متوقف و به مدیر ایمیل زده می‌شود." step={ 10 } />
				<div className="dbn-stat-sm">
					<strong>
						{ fa( b.register ) } <small>از { fa( a.daily_budget ) }</small>
					</strong>
					<span>کد ثبت‌نام امروز</span>
					<strong>
						{ fa( b.any ) } <small>از { fa( a.daily_budget * 3 ) }</small>
					</strong>
					<span>همهٔ ارسال‌های امروز</span>
				</div>
			</Card>
			<Card title="کد تأیید">
				<Limit name="otp_length" title="طول کد" desc={ 'خانه‌های فرم هم به همین تعداد می‌شوند.' + ( Number( a.otp_length ) < 5 ? ' کد ۴ رقمی راحت‌تر تایپ می‌شود ولی حدس زدنش ساده‌تر است؛ برای همین حدس مجاز هر کد خودکار حداکثر ۳ بار است و سقف حدس اشتباه هر شماره و IP همچنان برقرار است.' : '' ) } format={ ( n ) => fa( n ) + ' رقم' } />
				<Limit name="otp_ttl" title="اعتبار کد" format={ duration } step={ 30 } />
				 <Limit name="otp_tries" title="حدس مجاز برای هر کد" desc={ 'با ارسال دوباره صفر نمی‌شود.' + ( Number( a.otp_length ) < 5 && Number( a.otp_tries ) > 3 ? ' با کد ۴ رقمی فقط ۳ بار اعمال می‌شود.' : '' ) } format={ ( n ) => fa( n ) + ' بار' } />
				<Limit name="resend_wait" title="فاصلهٔ ارسال دوباره" desc={ 'فاصله‌ها پله‌ای بلند می‌شوند: ' + [ w, w * 2, w * 5 ].map( duration ).join( ' ← ' ) + '. دو کد آخر هر دو معتبرند.' } format={ duration } step={ 15 } />
			</Card>
			<Card title="سقف درخواست" desc="تا وقتی شمارهٔ عادی‌ای به این سقف‌ها نخورد، کاربر هیچ‌وقت آن‌ها را نمی‌بیند.">
				<Limit name="phone_hourly" title="کد برای هر شماره در ساعت" format={ fa } />
				<Limit name="phone_fails" title="حدس اشتباه هر شماره" desc="بیشتر از این، ورود با کد برای آن شماره ۲۴ ساعت بسته می‌شود." format={ fa } />
				<Limit name="ip_hourly" title="کد برای هر IP در ساعت" desc="اپراتورهای موبایل IP مشترک دارند؛ سخاوتمندانه نگه دارید." format={ fa } />
				<Limit name="ip_fails" title="حدس اشتباه هر IP در ساعت" format={ fa } />
			</Card>
			<Card title="حساب‌های مدیریتی">
				<Row title="ورود مدیر، ویرایشگر و مدیر فروشگاه" desc={ a.staff_login === 'off' ? 'این حساب‌ها فقط از صفحهٔ ورود وردپرس وارد می‌شوند.' : 'بعد از کد پیامکی، رمز حساب هم پرسیده می‌شود. با تعویض سیم‌کارت نمی‌شود وارد پیشخوان شد.' }>
					<Seg path="auth.staff_login" options={ [ [ 'password', 'کد + رمز' ], [ 'off', 'فقط wp-login' ] ] } />
				</Row>
			</Card>
			<Card title="CDN و پراکسی">
				{ D.cdn && a.proxy === 'none' && (
					<Note kind="warn" icon="alert">
						درخواست‌ها از { D.cdn === 'arvan' ? 'آروان‌کلاد' : 'کلودفلر' } می‌رسند ولی این گزینه خاموش است؛ همهٔ کاربران یک IP به نظر می‌آیند و سقف IP کل سایت را می‌بندد.
					</Note>
				) }
				<Row title="سایت پشت CDN است؟" desc="IP واقعی کاربر فقط از رنج‌های رسمی همان CDN پذیرفته می‌شود؛ سرآیند جعلی بی‌اثر است.">
					<Seg path="auth.proxy" options={ [ [ 'none', 'نه' ], [ 'arvan', 'آروان' ], [ 'cloudflare', 'کلودفلر' ], [ 'custom', 'دیگر' ] ] } />
				</Row>
				{ a.proxy === 'custom' && (
					<div className="dbn-grid">
						<Field label="سرآیند IP">
							<Text path="auth.proxy_header" ltr placeholder="X-Real-IP" />
						</Field>
						<Field label="رنج‌های مورد اعتماد" help="هر خط یک رنج CIDR">
							<Area path="auth.proxy_ranges" dir="ltr" placeholder="10.0.0.0/8" />
						</Field>
					</div>
				) }
			</Card>
		</>
	);
}

/* ---------------- ووکامرس ---------------- */

export function Woo() {
	const { state } = useApp();
	const a = state.auth;
	return (
		<>
			<PageHead title="ووکامرس" desc="ورود پیامکی در حساب کاربری و تسویه‌حساب، و شمارهٔ مشتری در سفارش‌ها." />
			<Card title="حساب کاربری">
				<Toggle path="auth.woo_account" label="فرم دربان جای فرم ورود «حساب کاربری من»" desc="فرم نام کاربری و رمز ووکامرس با ورود پیامکی عوض می‌شود." />
				<Toggle path="auth.woo_account_redirect" label="مهمان به صفحهٔ ورود برود" desc="«حساب کاربری من» و زیرصفحه‌هایش (سفارش‌ها، آدرس‌ها، جزئیات حساب…) برای کاربر واردنشده به صفحهٔ ورود دربان هدایت می‌شوند و بعد از ورود به همان صفحه برمی‌گردند. پیوند بازیابی رمز ایمیلی و خروج دست نمی‌خورند." />
				{ !! a.woo_account_redirect && ! Number( a.login_page ) && (
					<Note kind="warn" icon="alert">
						صفحهٔ ورود تعیین نشده؛ تا در «جای فرم ورود» یک برگه انتخاب نکنید، همان فرم داخل «حساب کاربری من» نمایش داده می‌شود.
					</Note>
				) }
				<Toggle path="auth.woo_phone_change" label="تغییر شماره در «جزئیات حساب»" desc="مشتری شمارهٔ تازه را با کد تأیید عوض می‌کند؛ شماره‌ای که مال حساب دیگری است پذیرفته نمی‌شود." />
			</Card>
			<Card title="تسویه‌حساب">
				<Options
					path="auth.woo_checkout"
					options={ [
						[ 'suggest', 'پیشنهاد ورود', 'نوار کوچکی بالای تسویه‌حساب؛ مهمان هم می‌تواند خرید کند.', 'user' ],
						[ 'redirect', 'اول ورود، بعد پرداخت', 'مهمان پیش از صفحهٔ پرداخت به صفحهٔ ورود می‌رود و بعد از ورود خودکار برمی‌گردد.', 'swap' ],
						[ 'blur', 'پرداخت محو تا ورود', 'صفحهٔ پرداخت دیده می‌شود ولی محو و غیرفعال است؛ دکمهٔ ورود روی آن فرم را در پنجره باز می‌کند.', 'lock' ],
						[ 'required', 'فرم ورود جای پرداخت', 'همان آدرس تسویه‌حساب، ولی تا ورود فقط فرم ورود نمایش داده می‌شود.', 'key' ],
						[ 'off', 'دست نزن', 'تسویه‌حساب همان رفتار پیش‌فرض ووکامرس را دارد.', 'x' ],
					] }
				/>
				{ a.woo_checkout === 'redirect' && ! Number( a.login_page ) && (
					<Note kind="warn" icon="alert">
						صفحهٔ ورود تعیین نشده؛ تا وقتی در «جای فرم ورود» یک برگه انتخاب نکنید، فرم ورود همان‌جا جای پرداخت نمایش داده می‌شود.
					</Note>
				) }
				{ [ 'redirect', 'blur', 'required' ].includes( a.woo_checkout ) && (
					<Note kind="soft" icon="shield">
						قفل روی سرور است، نه فقط در ظاهر: ثبت سفارش مهمان، چه از فرم کلاسیک و چه از تسویه‌حساب بلوکی (Store API)، رد می‌شود. اگر کسی بلور را با ابزار مرورگر بردارد، فقط فرمی می‌بیند که ثبت نمی‌شود.
					</Note>
				) }
			</Card>
			<Card title="شمارهٔ صورت‌حساب">
				<Toggle path="auth.woo_sync" label="هم‌گام‌سازی با صورت‌حساب" desc="شماره و نام کاربر در اطلاعات صورت‌حساب هم ثبت شود تا در تسویه‌حساب از نو پرسیده نشود." />
				{ !! a.woo_sync && <Toggle path="auth.woo_lock_phone" label="قفل شمارهٔ صورت‌حساب" desc="در تسویه‌حساب فقط‌خواندنی است و همیشه همان شمارهٔ تأییدشده ثبت می‌شود؛ روی سرور هم بررسی می‌شود." /> }
				<Toggle
					path="auth.link_billing"
					label="اتصال مشتری‌های قبلی"
					desc="مشتری‌ای که پیش از دربان با همین شماره خرید کرده، بعد از تأیید کد وارد همان حساب قبلی می‌شود؛ فقط اگر یک حساب غیرمدیریتی این شماره را دارد و در ۲۴ ماه اخیر سفارش تکمیل‌شده با همین شماره داشته است."
				/>
			</Card>
		</>
	);
}

/* ---------------- پیشرفته ---------------- */

/** خروجی/ورودی JSON همهٔ تنظیمات و بازیابی تنظیمات نسخهٔ قبلی */
function Backup() {
	const { D, api, apply, toast, dirty } = useApp();
	const [ withKeys, setWithKeys ] = useState( false );
	const [ busy, setBusy ] = useState( '' );
	const [ notes, setNotes ] = useState( [] );
	const file = useRef( null );

	const download = () => {
		setBusy( 'export' );
		api( 'export', { secrets: withKeys } )
			.then( ( data ) => {
				const host = ( window.location.hostname || 'site' ).replace( /[^a-z0-9.-]/gi, '' );
				const day = new Date().toISOString().slice( 0, 10 );
				const blob = new window.Blob( [ JSON.stringify( data, null, '\t' ) ], { type: 'application/json' } );
				const a = document.createElement( 'a' );
				a.href = URL.createObjectURL( blob );
				a.download = `darban-${ host }-${ day }.json`;
				document.body.appendChild( a );
				a.click();
				a.remove();
				setTimeout( () => URL.revokeObjectURL( a.href ), 1000 );
				toast( 'فایل تنظیمات ساخته شد.' );
			} )
			.catch( ( e ) => toast( e.message, 'bad' ) )
			.then( () => setBusy( '' ) );
	};

	const load = ( e ) => {
		const f = e.target.files && e.target.files[ 0 ];
		e.target.value = '';
		if ( ! f ) {
			return;
		}
		if ( f.size > 512 * 1024 ) {
			toast( 'فایل بزرگ‌تر از حد معمول خروجی تنظیمات است.', 'bad' );
			return;
		}
		f.text()
			.then( ( text ) => {
				let data;
				try {
					data = JSON.parse( text );
				} catch ( err ) {
					throw new Error( 'فایل JSON معتبر نیست.' );
				}
				if ( ! data || data.plugin !== 'darban' ) {
					throw new Error( 'این فایل خروجی تنظیمات دربان نیست.' );
				}
				const when = data.exported ? new Date( data.exported ).toLocaleString( 'fa-IR' ) : '';
				const msg = 'تنظیمات فعلی با فایل' + ( data.site ? ' «' + data.site + '»' : '' ) + ( when ? ' (' + when + ')' : '' ) + ' جایگزین شود؟' + ( dirty ? '\nتغییرات ذخیره‌نشدهٔ فعلی از بین می‌روند.' : '' );
				if ( ! window.confirm( msg ) ) {
					return;
				}
				setBusy( 'import' );
				return api( 'import', { data } ).then( ( r ) => {
					apply( r );
					setNotes( r.notes || [] );
					toast( 'تنظیمات از فایل وارد شد.' );
				} );
			} )
			.catch( ( err ) => toast( err.message, 'bad' ) )
			.then( () => setBusy( '' ) );
	};

	const restore = () => {
		if ( ! window.confirm( 'تنظیمات نسخهٔ قبلی (دروازه) جای تنظیمات فعلی بنشیند؟' ) ) {
			return;
		}
		setBusy( 'legacy' );
		api( 'legacy' )
			.then( ( r ) => {
				apply( r );
				toast( 'تنظیمات نسخهٔ قبلی برگردانده شد.' );
			} )
			.catch( ( e ) => toast( e.message, 'bad' ) )
			.then( () => setBusy( '' ) );
	};

	return (
		<Card title="پشتیبان تنظیمات" desc="همهٔ تنظیمات افزونه در یک فایل JSON؛ برای انتقال به سایت دیگر یا برگشت به یک حالت مطمئن.">
			<div className="dbn-backup">
				<div>
					<button type="button" className="dbn-btn is-primary" onClick={ download } disabled={ !! busy }>
						<Icon name="download" />
						<span>{ busy === 'export' ? 'در حال ساخت…' : 'دریافت فایل تنظیمات' }</span>
					</button>
					<label className="dbn-check">
						<input type="checkbox" checked={ withKeys } onChange={ ( e ) => setWithKeys( e.target.checked ) } />
						همراه کلیدهای سامانهٔ پیامک
					</label>
				</div>
				<div>
					<button type="button" className="dbn-btn is-ghost" onClick={ () => file.current && file.current.click() } disabled={ !! busy }>
						<Icon name="upload" />
						<span>{ busy === 'import' ? 'در حال ورود…' : 'ورود از فایل' }</span>
					</button>
					<input ref={ file } type="file" accept="application/json,.json" hidden onChange={ load } />
				</div>
			</div>
			{ withKeys && (
				<Note kind="warn" icon="alert">
					فایل شامل کلید API پنل پیامک می‌شود؛ مثل رمز عبور نگهش دارید و جایی منتشرش نکنید. کلیدهایی که در wp-config تعریف شده‌اند هرگز در فایل نمی‌آیند.
				</Note>
			) }
			{ notes.map( ( n ) => (
				<Note key={ n } kind="soft">
					{ n }
				</Note>
			) ) }
			{ D.legacy && (
				<Row title="تنظیمات نسخهٔ قبلی (دروازه)" desc="هنگام به‌روزرسانی به‌طور خودکار منتقل شدند. اگر بعد از به‌روزرسانی تنظیمات را از نو ذخیره کرده‌اید و می‌خواهید همان قبلی‌ها برگردند، از این دکمه استفاده کنید.">
					<button type="button" className="dbn-btn is-ghost" onClick={ restore } disabled={ !! busy }>
						{ busy === 'legacy' ? 'در حال بازیابی…' : 'بازیابی' }
					</button>
				</Row>
			) }
		</Card>
	);
}

export function Advanced() {
	const { state } = useApp();
	return (
		<>
			<PageHead title="پیشرفته" desc="پشتیبان تنظیمات، نگهداری داده‌ها و راهنمای توسعه‌دهنده." />
			<Backup />
			<Card title="پیشخوان وردپرس">
				<Toggle path="auth.admin_font" label="فونت وزیرمتن برای کل پیشخوان" desc="همهٔ صفحه‌های پیشخوان، ویرایشگر بلوک، کتابخانهٔ رسانه و نوار مدیریت با وزیرمتن نمایش داده می‌شوند. فونت از داخل خود افزونه بارگذاری می‌شود و آیکون‌ها و ویرایشگرهای کد دست نمی‌خورند. پس از ذخیره، صفحه را تازه کنید." />
			</Card>
			<Card cls="is-danger-zone" title="حذف افزونه">
				<Toggle path="auth.delete_data" label="پاک کردن همهٔ داده‌ها هنگام حذف" desc="جدول‌ها، تنظیمات، کلیدها و گزارش‌ها در همهٔ سایت‌های شبکه پاک می‌شوند." />
				{ !! state.auth.delete_data && <Toggle path="auth.keep_phones" label="شمارهٔ تأییدشدهٔ کاربران بماند" desc="شماره روی حساب کاربر (متای darban_phone) می‌ماند تا نصب دوباره حساب تکراری نسازد." /> }
			</Card>
			<Note kind="soft">خروجی و پاک‌سازی دادهٔ شخصی (شماره و گزارش پیامک‌ها) در «ابزارها ← خروجی/پاک کردن دادهٔ شخصی» وردپرس پشتیبانی می‌شود و وضعیت افزونه در «سلامت سایت» آمده است.</Note>
			<details className="dbn-card dbn-dev">
				<summary>
					<Icon name="sliders" />
					برای توسعه‌دهندگان
				</summary>
				<p>
					مسیرهای REST فرم (همه POST، فضای نام <code>darban/v1</code> با سرآیند <code>X-Darban: 1</code>): <code>start</code>، <code>code</code>، <code>verify</code>، <code>password</code>، <code>staff</code>، <code>register</code>، <code>forgot</code>، <code>reset</code>، <code>phone/start</code>، <code>phone/verify</code>.
				</p>
				<p>
					هوک‌ها: <code>darban_sms_gateways</code>، <code>darban_sms_pre_send</code>، <code>darban_sms_sent</code>، <code>darban_pre_login</code>، <code>darban_redirect</code>، <code>darban_user_registered</code>، <code>darban_phone_changed</code>، <code>darban_policy</code>، <code>darban_form_args</code>، <code>darban_privileged_caps</code>، <code>darban_client_ip</code>.
				</p>
				<p>
					رویدادهای فرم در مرورگر: <code>darban:step</code> و <code>darban:done</code> (قابل لغو).
				</p>
				<p>
					کلید سامانه در wp-config: <code dir="ltr">define( 'DARBAN_SECRET_KAVENEGAR_API_KEY', '…' );</code>
				</p>
			</details>
		</>
	);
}

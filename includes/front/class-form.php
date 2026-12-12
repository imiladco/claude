<?php
namespace Darvazeh\Front;

use Darvazeh\Auth\Policy;
use Darvazeh\Auth\Settings;
use Darvazeh\Data\Phones;
use Darvazeh\Auth\Phone;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنها سازندهٔ HTML فرم ورود. شورت‌کد، بلوک، ویجت المنتور، صفحهٔ ورود،
 * حساب کاربری و تسویه‌حساب ووکامرس همه همین را صدا می‌زنند؛ فقط
 * آرگومان‌هایشان فرق دارد. همهٔ مرحله‌ها از اول در <template> چاپ می‌شوند
 * تا متن‌ها و ترجمه در PHP بماند و اسکریپت کوچک بماند.
 *
 *   Form::render( [ 'title' => '…', 'image_side' => 'none', 'context' => 'embed' ] )
 */
final class Form {

	/** آرگومان‌های قابل‌تغییر هر نمونه؛ پیش‌فرض از تنظیمات */
	public static function args( array $args = [] ): array {
		$s    = Settings::all();
		$base = [
			'context'       => 'embed', // page | embed | account | checkout | change
			'title'         => $s['form_title'],
			'subtitle'      => $s['form_subtitle'],
			'placeholder'   => $s['phone_placeholder'],
			'button'        => $s['button_text'],
			'code_title'    => $s['code_title'],
			'code_text'     => $s['code_text'],
			'terms'         => 'notice' === $s['terms_mode'],
			'logo'          => '',
			'logo_id'       => (int) $s['form_logo'],
			'logo_width'    => (int) $s['logo_width'],
			'show_logo'     => true,
			'image'         => '',
			'image_id'      => (int) $s['form_image'],
			'image_side'    => $s['image_side'],
			'image_mobile'  => $s['image_mobile'],
			'watermark'     => $s['watermark'],
			'redirect'      => '',
			'preview'       => false,
			'step'          => '', // فقط در پیش‌نمایش: نمایش مستقیم یک مرحله برای طراحی
			'class'         => '',
			'vars'          => true, // رنگ‌ها از تنظیمات؛ المنتور خودش می‌دهد
		];
		$args = array_merge( $base, array_intersect_key( $args, $base ) );

		// خالی یعنی «از تنظیمات»، تا ویجت/بلوک فقط چیزی را که عوض شده بفرستد
		foreach ( [ 'title', 'placeholder', 'button', 'code_title', 'code_text' ] as $key ) {
			if ( '' === trim( (string) $args[ $key ] ) ) {
				$args[ $key ] = $base[ $key ];
			}
		}
		if ( ! in_array( $args['image_side'], [ 'end', 'start', 'none' ], true ) ) {
			$args['image_side'] = $base['image_side'];
		}
		return (array) apply_filters( 'darvazeh_form_args', $args );
	}

	public static function render( array $args = [] ): string {
		$a = self::args( $args );
		Assets::enqueue( 'vazirmatn' === Settings::get( 'font' ) );

		$id      = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'dvz' ) : uniqid( 'dvz' );
		$compact = in_array( $a['context'], [ 'checkout', 'change' ], true );
		$image   = $compact ? '' : self::image_html( $a );
		$side    = '' === $image ? 'none' : $a['image_side'];

		$classes = [ 'dvz-auth', 'dvz-auth--' . sanitize_html_class( $a['context'] ), 'dvz-auth--img-' . $side, 'dvz-auth--m-' . sanitize_html_class( $a['image_mobile'] ) ];
		if ( $a['class'] ) {
			$classes[] = $a['class'];
		}

		$config = [
			'ctx'      => $a['context'],
			'redirect' => self::redirect( (string) $a['redirect'] ),
			'len'      => Policy::get( 'length' ),
		];
		if ( $a['preview'] ) {
			$config['preview'] = 1;
			if ( in_array( $a['step'], [ 'code', 'password', 'register', 'staff_password', 'reset', 'done' ], true ) ) {
				$config['step'] = $a['step'];
			}
		}

		$logged = is_user_logged_in() && ! $a['preview'] && 'change' !== $a['context'];

		ob_start();
		?>
<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" id="<?php echo esc_attr( $id ); ?>" data-dvz="<?php echo esc_attr( (string) wp_json_encode( $config ) ); ?>"<?php echo $a['vars'] ? ' style="' . esc_attr( self::vars() ) . '"' : ''; ?>>
	<div class="dvz-card">
		<div class="dvz-pane">
			<?php if ( $a['show_logo'] && ! $compact ) : ?>
				<div class="dvz-logo"><?php echo self::logo_html( $a ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></div>
			<?php endif; ?>
			<div class="dvz-stage" aria-live="polite">
				<?php
				if ( $logged ) {
					self::logged_in( $config['redirect'] );
				} elseif ( 'change' === $a['context'] ) {
					self::step_change( $id, $a );
				} else {
					self::step_phone( $id, $a );
				}
				?>
			</div>
		</div>
		<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts ?>
	</div>
	<?php
	if ( ! $logged ) {
		self::templates( $id, $a );
	}
	?>
	<noscript><p class="dvz-noscript"><?php esc_html_e( 'برای ورود، جاوااسکریپت مرورگر را روشن کنید.', 'darvazeh' ); ?></p></noscript>
</div>
		<?php
		return (string) ob_get_clean();
	}

	/** رنگ‌ها و گردی از تنظیمات، به شکل متغیر CSS روی همان نمونه */
	public static function vars(): string {
		$s    = Settings::all();
		$vars = [
			'--dvz-primary' => $s['color_primary'],
			'--dvz-link'    => $s['color_link'],
			'--dvz-panel'   => $s['color_panel'],
			'--dvz-text'    => $s['color_text'],
			'--dvz-radius'  => (int) $s['radius'] . 'px',
			'--dvz-logo-w'  => (int) $s['logo_width'] . 'px',
		];
		if ( 'vazirmatn' === $s['font'] ) {
			$vars['--dvz-font'] = 'Vazirmatn, Tahoma, sans-serif';
		}
		$out = '';
		foreach ( $vars as $name => $value ) {
			$out .= $name . ':' . $value . ';';
		}
		return $out;
	}

	/** مقصد بعد از ورود: آرگومان نمونه ← redirect_to نشانی ← تنظیمات (در JS بر حسب ورود/ثبت‌نام) */
	private static function redirect( string $redirect ): string {
		if ( '' === $redirect && isset( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$redirect = (string) wp_unslash( $_GET['redirect_to'] ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		}
		return '' === $redirect ? '' : (string) wp_validate_redirect( esc_url_raw( $redirect ), '' );
	}

	/* ---------------- تکه‌ها ---------------- */

	private static function logo_html( array $a ): string {
		$url = (string) $a['logo'];
		if ( '' === $url && $a['logo_id'] ) {
			$url = (string) wp_get_attachment_image_url( $a['logo_id'], 'medium' );
		}
		if ( '' === $url && ( $custom = (int) get_theme_mod( 'custom_logo' ) ) ) {
			$url = (string) wp_get_attachment_image_url( $custom, 'medium' );
		}
		$name  = get_bloginfo( 'name' );
		$inner = '' !== $url
			? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $name ) . '" decoding="async">'
			: '<span class="dvz-logo__text">' . esc_html( $name ) . '</span>';
		return '<a href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $inner . '</a>';
	}

	private static function image_html( array $a ): string {
		if ( 'none' === $a['image_side'] ) {
			return '';
		}
		$url = (string) $a['image'];
		if ( '' === $url && $a['image_id'] ) {
			$url = (string) wp_get_attachment_image_url( $a['image_id'], 'large' );
		}
		$mark = (string) $a['watermark'];
		if ( '' === $url && '' === $mark ) {
			return '';
		}
		$html = '<div class="dvz-media" aria-hidden="true">';
		if ( '' !== $mark ) {
			$html .= '<span class="dvz-media__mark">' . esc_html( $mark ) . '</span>';
		}
		if ( '' !== $url ) {
			$html .= '<img class="dvz-media__img" src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async">';
		}
		return $html . '</div>';
	}

	private static function terms_html( array $a ): string {
		if ( ! $a['terms'] ) {
			return '';
		}
		$s       = Settings::all();
		$terms   = $s['terms_url'];
		$privacy = $s['privacy_url'] ?: (string) get_privacy_policy_url();
		$link    = static function ( string $url, string $label ): string {
			return '' === $url ? esc_html( $label ) : '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
		};
		$text = esc_html( (string) $s['terms_text'] );
		return strtr(
			$text,
			[
				'{terms}'   => $link( $terms, $s['terms_label'] ),
				'{privacy}' => $link( $privacy, $s['privacy_label'] ),
				'{site}'    => esc_html( get_bloginfo( 'name' ) ),
			]
		);
	}

	private static function button( string $label ): void {
		echo '<button class="dvz-btn" type="submit"><span>' . esc_html( $label ) . '</span></button>';
	}

	private static function error(): void {
		echo '<p class="dvz-err" role="alert" hidden></p>';
	}

	private static function password( string $id, string $name, string $label, string $autocomplete ): void {
		?>
		<div class="dvz-field dvz-pass">
			<label class="dvz-label" for="<?php echo esc_attr( $id . '-' . $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<input class="dvz-input" id="<?php echo esc_attr( $id . '-' . $name ); ?>" name="<?php echo esc_attr( $name ); ?>" type="password" autocomplete="<?php echo esc_attr( $autocomplete ); ?>" dir="ltr" required>
			<button class="dvz-eye" type="button" data-act="eye" aria-label="<?php esc_attr_e( 'نمایش رمز', 'darvazeh' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5C6.5 5 2.7 9.4 1.6 12c1.1 2.6 4.9 7 10.4 7s9.3-4.4 10.4-7C21.3 9.4 17.5 5 12 5Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"/></svg></button>
		</div>
		<?php
	}

	private static function step_phone( string $id, array $a ): void {
		?>
		<form class="dvz-step" data-step="phone" novalidate>
			<div class="dvz-body">
				<h2 class="dvz-title"><?php echo esc_html( $a['title'] ); ?></h2>
				<?php if ( '' !== $a['subtitle'] ) : ?>
					<p class="dvz-sub"><?php echo esc_html( $a['subtitle'] ); ?></p>
				<?php endif; ?>
				<div class="dvz-field">
					<label class="dvz-sr" for="<?php echo esc_attr( $id ); ?>-phone"><?php esc_html_e( 'شمارهٔ موبایل', 'darvazeh' ); ?></label>
					<input class="dvz-input" id="<?php echo esc_attr( $id ); ?>-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="16" placeholder="<?php echo esc_attr( $a['placeholder'] ); ?>" required>
				</div>
				<?php self::error(); ?>
				<?php self::button( $a['button'] ); ?>
			</div>
			<?php if ( '' !== ( $terms = self::terms_html( $a ) ) ) : ?>
				<p class="dvz-foot"><?php echo $terms; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in terms_html ?></p>
			<?php endif; ?>
		</form>
		<?php
	}

	/** تغییر شماره در حساب کاربری: همان مرحله با متن دیگر */
	private static function step_change( string $id, array $a ): void {
		$current = Phones::phone( get_current_user_id() );
		?>
		<form class="dvz-step" data-step="phone" novalidate>
			<div class="dvz-body">
				<h2 class="dvz-title"><?php esc_html_e( 'تغییر شمارهٔ موبایل', 'darvazeh' ); ?></h2>
				<p class="dvz-sub">
					<?php
					echo esc_html(
						$current
							/* translators: %s: current phone */
							? sprintf( __( 'شمارهٔ فعلی: %s', 'darvazeh' ), self::fa( Phone::local( $current ) ) )
							: __( 'برای ورود با پیامک، شمارهٔ موبایل خود را تأیید کنید.', 'darvazeh' )
					);
					?>
				</p>
				<div class="dvz-field">
					<label class="dvz-sr" for="<?php echo esc_attr( $id ); ?>-phone"><?php esc_html_e( 'شمارهٔ موبایل تازه', 'darvazeh' ); ?></label>
					<input class="dvz-input" id="<?php echo esc_attr( $id ); ?>-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="16" placeholder="<?php esc_attr_e( 'شمارهٔ موبایل تازه', 'darvazeh' ); ?>" required>
				</div>
				<?php self::error(); ?>
				<?php self::button( __( 'ارسال کد', 'darvazeh' ) ); ?>
			</div>
		</form>
		<?php
	}

	private static function logged_in( string $redirect ): void {
		$user = wp_get_current_user();
		$next = $redirect ?: ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ) );
		?>
		<div class="dvz-step dvz-step--done" data-step="logged">
			<div class="dvz-body">
				<span class="dvz-done-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9.5 16.2 5.3 12l-1.4 1.4 5.6 5.6 11-11-1.4-1.4z"/></svg></span>
				<h2 class="dvz-title">
					<?php
					/* translators: %s: display name */
					echo esc_html( sprintf( __( '%s، شما وارد شده‌اید', 'darvazeh' ), $user->display_name ) );
					?>
				</h2>
				<div class="dvz-actions">
					<a class="dvz-btn" href="<?php echo esc_url( $next ); ?>"><span><?php esc_html_e( 'ادامه', 'darvazeh' ); ?></span></a>
					<a class="dvz-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'خروج از حساب', 'darvazeh' ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/** مرحله‌های بعدی؛ اسکریپت از این‌ها نمونه می‌سازد */
	private static function templates( string $id, array $a ): void {
		$len = Policy::get( 'length' );
		?>
		<template data-tpl="code">
			<form class="dvz-step" data-step="code" novalidate>
				<div class="dvz-body">
					<div class="dvz-head">
						<h2 class="dvz-title"><?php echo esc_html( $a['code_title'] ); ?></h2>
						<span class="dvz-timer" aria-hidden="true"></span>
						<button class="dvz-link dvz-resend" type="button" data-act="resend" hidden><?php esc_html_e( 'ارسال دوباره', 'darvazeh' ); ?></button>
					</div>
					<p class="dvz-sub" data-fill="code_text"><?php echo esc_html( $a['code_text'] ); ?></p>
					<div class="dvz-otp" style="--dvz-len:<?php echo (int) $len; ?>">
						<input class="dvz-otp__in" id="<?php echo esc_attr( $id ); ?>-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="<?php echo (int) $len; ?>" aria-label="<?php esc_attr_e( 'کد تأیید', 'darvazeh' ); ?>" required>
						<div class="dvz-otp__boxes" aria-hidden="true"><?php echo str_repeat( '<span></span>', $len ); // phpcs:ignore ?></div>
					</div>
					<?php self::error(); ?>
					<?php self::button( 'change' === $a['context'] ? __( 'تأیید', 'darvazeh' ) : $a['button'] ); ?>
				</div>
				<p class="dvz-foot"><?php esc_html_e( 'شماره اشتباه است؟', 'darvazeh' ); ?> <button class="dvz-link" type="button" data-act="edit"><?php esc_html_e( 'ویرایش شماره', 'darvazeh' ); ?></button></p>
			</form>
		</template>
		<?php if ( 'change' !== $a['context'] ) : ?>
		<template data-tpl="password">
			<form class="dvz-step" data-step="password" novalidate>
				<div class="dvz-body">
					<h2 class="dvz-title"><?php esc_html_e( 'ورود با رمز عبور', 'darvazeh' ); ?></h2>
					<p class="dvz-sub" data-fill="phone"></p>
					<?php self::password( $id, 'password', __( 'رمز عبور', 'darvazeh' ), 'current-password' ); ?>
					<?php self::error(); ?>
					<?php self::button( $a['button'] ); ?>
					<div class="dvz-links">
						<button class="dvz-link" type="button" data-act="code" hidden><?php esc_html_e( 'ورود با کد یک‌بارمصرف', 'darvazeh' ); ?></button>
						<button class="dvz-link" type="button" data-act="forgot"><?php esc_html_e( 'رمز را فراموش کرده‌ام', 'darvazeh' ); ?></button>
					</div>
				</div>
				<p class="dvz-foot"><?php esc_html_e( 'شماره اشتباه است؟', 'darvazeh' ); ?> <button class="dvz-link" type="button" data-act="edit"><?php esc_html_e( 'ویرایش شماره', 'darvazeh' ); ?></button></p>
			</form>
		</template>
		<template data-tpl="staff_password">
			<form class="dvz-step" data-step="staff_password" novalidate>
				<div class="dvz-body">
					<h2 class="dvz-title"><?php esc_html_e( 'تأیید رمز حساب', 'darvazeh' ); ?></h2>
					<p class="dvz-sub"><?php esc_html_e( 'این حساب دسترسی مدیریتی دارد؛ برای امنیت، رمز عبور آن را هم وارد کنید.', 'darvazeh' ); ?></p>
					<?php self::password( $id, 'staff', __( 'رمز عبور', 'darvazeh' ), 'current-password' ); ?>
					<?php self::error(); ?>
					<?php self::button( $a['button'] ); ?>
				</div>
			</form>
		</template>
		<template data-tpl="register">
			<form class="dvz-step" data-step="register" novalidate>
				<div class="dvz-body">
					<h2 class="dvz-title"><?php esc_html_e( 'تکمیل ثبت‌نام', 'darvazeh' ); ?></h2>
					<p class="dvz-sub"><?php esc_html_e( 'شماره تأیید شد؛ فقط چند مورد مانده است.', 'darvazeh' ); ?></p>
					<div class="dvz-grid">
						<?php
						$fields = [
							'first_name' => [ __( 'نام', 'darvazeh' ), 'text', 'given-name' ],
							'last_name'  => [ __( 'نام خانوادگی', 'darvazeh' ), 'text', 'family-name' ],
							'email'      => [ __( 'ایمیل', 'darvazeh' ), 'email', 'email' ],
						];
						foreach ( $fields as $name => [ $label, $type, $auto ] ) :
							?>
							<div class="dvz-field" data-field="<?php echo esc_attr( $name ); ?>" hidden>
								<label class="dvz-label" for="<?php echo esc_attr( $id . '-' . $name ); ?>"><?php echo esc_html( $label ); ?> <small data-optional hidden><?php esc_html_e( '(اختیاری)', 'darvazeh' ); ?></small></label>
								<input class="dvz-input" id="<?php echo esc_attr( $id . '-' . $name ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $type ); ?>" autocomplete="<?php echo esc_attr( $auto ); ?>"<?php echo 'email' === $type ? ' dir="ltr"' : ''; ?>>
							</div>
						<?php endforeach; ?>
						<div data-field="password" hidden><?php self::password( $id, 'new_password', __( 'رمز عبور', 'darvazeh' ), 'new-password' ); ?></div>
					</div>
					<?php self::error(); ?>
					<?php self::button( __( 'ثبت‌نام', 'darvazeh' ) ); ?>
				</div>
			</form>
		</template>
		<template data-tpl="reset">
			<form class="dvz-step" data-step="reset" novalidate>
				<div class="dvz-body">
					<h2 class="dvz-title"><?php esc_html_e( 'رمز تازه', 'darvazeh' ); ?></h2>
					<p class="dvz-sub"><?php esc_html_e( 'دست‌کم ۸ نویسه؛ ترکیب حروف و عدد امن‌تر است.', 'darvazeh' ); ?></p>
					<?php self::password( $id, 'reset', __( 'رمز تازه', 'darvazeh' ), 'new-password' ); ?>
					<?php self::error(); ?>
					<?php self::button( __( 'ذخیره و ورود', 'darvazeh' ) ); ?>
				</div>
			</form>
		</template>
		<?php endif; ?>
		<template data-tpl="done">
			<div class="dvz-step dvz-step--done" data-step="done">
				<div class="dvz-body">
					<span class="dvz-done-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9.5 16.2 5.3 12l-1.4 1.4 5.6 5.6 11-11-1.4-1.4z"/></svg></span>
					<h2 class="dvz-title" data-fill="message"><?php echo esc_html( 'change' === $a['context'] ? __( 'شماره تغییر کرد', 'darvazeh' ) : __( 'خوش آمدید', 'darvazeh' ) ); ?></h2>
					<p class="dvz-sub"><?php echo esc_html( 'change' === $a['context'] ? __( 'از این پس با شمارهٔ تازه وارد شوید.', 'darvazeh' ) : __( 'در حال انتقال…', 'darvazeh' ) ); ?></p>
				</div>
			</div>
		</template>
		<?php
	}

	/** رقم فارسی برای نمایش */
	public static function fa( string $text ): string {
		return strtr( $text, [ '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ] );
	}
}

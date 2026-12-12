<?php
namespace Darvazeh\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * انبار اتمی کد، بلیت و شمارنده (جدول darvazeh_tokens).
 *
 * هر تغییر وضعیت یک دستور SQL است که شرطش روی مقدار قبلی ردیف بررسی
 * می‌شود؛ برندهٔ درخواست‌های هم‌زمان را خود دیتابیس با قفل ردیف انتخاب
 * می‌کند و نتیجه از rows_affected خوانده می‌شود. هیچ حالت امنیتی در کش
 * شیء یا transient نگه داشته نمی‌شود (Redis با تخلیهٔ کلید، شمارنده را صفر
 * می‌کند).
 *
 * شناسه‌ها (شماره، IP، بلیت) خام ذخیره نمی‌شوند: subject شانزده بایت اول
 * HMAC با نمک سایت است. ستون‌های باینری با UNHEX ساخته و با HEX خوانده
 * می‌شوند، چون wpdb پرس‌وجوی دارای بایت غیر UTF-8 را رد می‌کند.
 */
final class Tokens {

	/** چالش کد یکبارمصرف، بر اساس هدف */
	public const AUTH  = 1;
	public const RESET = 2;
	public const CHANGE = 3;

	/** شمارندهٔ پنجرهٔ ثابت */
	public const COUNTER = 9;

	/** بلیت‌ها: ۲۰ + هدف */
	public const TICKET = 20;

	/* ---------------- شناسه ---------------- */

	/** HMAC کوتاه، به‌صورت hex (۳۲ نویسه) */
	public static function subject( string $scope ): string {
		return substr( hash_hmac( 'sha256', $scope, wp_salt( 'auth' ) ), 0, 32 );
	}

	/** HMAC کامل برای کد (۶۴ نویسهٔ hex)، گره‌خورده به هدف و شماره */
	public static function code_hash( string $code, int $kind, string $phone ): string {
		return hash_hmac( 'sha256', $kind . '|' . $phone . '|' . $code, wp_salt( 'auth' ) );
	}

	/* ---------------- شمارنده ---------------- */

	/**
	 * یک بار شمردن و برگرداندن مقدار تازه، در یک دستور.
	 * پنجرهٔ منقضی از ۱ شروع می‌شود. ترتیب انتساب‌ها مهم است: hits پیش از
	 * expires_at مقدار می‌گیرد تا هنوز انقضای قبلی را ببیند.
	 */
	public static function hit( string $bucket, string $id, int $window ): int {
		global $wpdb;
		$now   = time();
		$table = Schema::tokens();

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (kind, subject, hits, expires_at) VALUES (%d, UNHEX(%s), LAST_INSERT_ID(1), %d)
				ON DUPLICATE KEY UPDATE
					hits = LAST_INSERT_ID(IF(expires_at <= %d, 1, hits + 1)),
					expires_at = IF(expires_at <= %d, %d, expires_at)",
				self::COUNTER,
				self::subject( $bucket . '|' . $id ),
				$now + $window,
				$now,
				$now,
				$now + $window
			)
		);

		return (int) $wpdb->insert_id;
	}

	/** مقدار فعلی بدون شمردن (۰ برای پنجرهٔ منقضی) */
	public static function count( string $bucket, string $id ): int {
		$row = self::counter( $bucket, $id );
		return $row ? (int) $row['hits'] : 0;
	}

	/** ثانیه تا پایان پنجره */
	public static function wait( string $bucket, string $id ): int {
		$row = self::counter( $bucket, $id );
		return $row ? max( 0, (int) $row['expires_at'] - time() ) : 0;
	}

	public static function clear( string $bucket, string $id ): void {
		self::delete( self::COUNTER, self::subject( $bucket . '|' . $id ) );
	}

	private static function counter( string $bucket, string $id ): ?array {
		global $wpdb;
		$table = Schema::tokens();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT hits, expires_at FROM {$table} WHERE kind = %d AND subject = UNHEX(%s) AND expires_at > %d",
				self::COUNTER,
				self::subject( $bucket . '|' . $id ),
				time()
			),
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/* ---------------- چالش کد ---------------- */

	/**
	 * صدور کد. سه دستور انحصاری، هر کدام اتمی:
	 *   ۱) ردیفی نیست: درج
	 *   ۲) ردیف منقضی است: شروع تازه (تلاش‌ها صفر)
	 *   ۳) ردیف زنده است، قفل نیست و فاصلهٔ ارسال گذشته: کد تازه می‌شود
	 *      code1 و کد قبلی تا انقضای خودش در code2 می‌ماند. شمارندهٔ تلاش
	 *      عمداً صفر نمی‌شود؛ ارسال دوباره راه دور زدن سقف حدس نیست.
	 *
	 * @param int[] $cooldowns فاصلهٔ ارسال بعد از ارسال اول، دوم، سوم به بعد
	 * @return array{ok:bool,reason?:string,wait?:int}
	 */
	public static function issue( int $kind, string $phone, string $hash, int $ttl, array $cooldowns, int $max_tries ): array {
		global $wpdb;
		$now     = time();
		$table   = Schema::tokens();
		$subject = self::subject( 'c|' . $phone );
		[ $c1, $c2, $c3 ] = array_map( 'intval', array_pad( array_values( $cooldowns ), 3, end( $cooldowns ) ) );

		self::maybe_prune();

		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$table} (kind, subject, hits, sends, code1, code2, data, sent_at, expires_at)
				VALUES (%d, UNHEX(%s), 0, 1, UNHEX(%s), NULL, '', %d, %d)",
				$kind,
				$subject,
				$hash,
				$now,
				$now + $ttl
			)
		);
		if ( 1 === (int) $inserted ) {
			return [ 'ok' => true ];
		}

		$restarted = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET hits = 0, sends = 1, code1 = UNHEX(%s), code2 = NULL, data = '', sent_at = %d, expires_at = %d
				WHERE kind = %d AND subject = UNHEX(%s) AND expires_at <= %d",
				$hash,
				$now,
				$now + $ttl,
				$kind,
				$subject,
				$now
			)
		);
		if ( 1 === (int) $restarted ) {
			return [ 'ok' => true ];
		}

		$rotated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET code2 = code1, data = CAST(expires_at AS CHAR), code1 = UNHEX(%s), sends = LEAST(sends + 1, 250), sent_at = %d, expires_at = %d
				WHERE kind = %d AND subject = UNHEX(%s) AND expires_at > %d AND hits < %d
					AND sent_at + ELT(LEAST(GREATEST(sends, 1), 3), %d, %d, %d) <= %d",
				$hash,
				$now,
				$now + $ttl,
				$kind,
				$subject,
				$now,
				$max_tries,
				$c1,
				$c2,
				$c3,
				$now
			)
		);
		if ( 1 === (int) $rotated ) {
			return [ 'ok' => true ];
		}

		$state = self::challenge( $kind, $phone, $cooldowns, $max_tries );
		if ( $state && $state['locked'] ) {
			return [ 'ok' => false, 'reason' => 'locked', 'wait' => $state['expires_in'] ];
		}
		return [ 'ok' => false, 'reason' => 'cooldown', 'wait' => max( 1, $state ? $state['resend_in'] : 1 ) ];
	}

	/**
	 * وضعیت چالش زنده برای نمایش (مرحلهٔ کد بعد از رفرش، زمان ارسال دوباره).
	 *
	 * @return array{expires_in:int,resend_in:int,locked:bool,sends:int}|null
	 */
	public static function challenge( int $kind, string $phone, array $cooldowns, int $max_tries ): ?array {
		global $wpdb;
		$now   = time();
		$table = Schema::tokens();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT hits, sends, sent_at, expires_at FROM {$table} WHERE kind = %d AND subject = UNHEX(%s) AND expires_at > %d",
				$kind,
				self::subject( 'c|' . $phone ),
				$now
			),
			ARRAY_A
		);
		if ( ! is_array( $row ) ) {
			return null;
		}
		$cooldowns = array_values( $cooldowns );
		$cooldown  = (int) $cooldowns[ min( max( 1, (int) $row['sends'] ), count( $cooldowns ) ) - 1 ];

		return [
			'expires_in' => max( 0, (int) $row['expires_at'] - $now ),
			'resend_in'  => max( 0, (int) $row['sent_at'] + $cooldown - $now ),
			'locked'     => (int) $row['hits'] >= $max_tries,
			'sends'      => (int) $row['sends'],
		];
	}

	/**
	 * بررسی حدس. اول شمارندهٔ تلاش به‌طور اتمی بالا می‌رود (اگر قفل یا منقضی
	 * نباشد) و فقط بعد هش مقایسه می‌شود؛ پس ۴۰ درخواست هم‌زمان دقیقاً
	 * max_tries حدس می‌خرند. مصرف کد هم یک DELETE شرطی است: یک برنده.
	 *
	 * @return string ok | invalid | locked | expired | missing
	 */
	public static function verify( int $kind, string $phone, string $hash, int $max_tries ): string {
		global $wpdb;
		$now     = time();
		$table   = Schema::tokens();
		$subject = self::subject( 'c|' . $phone );

		$counted = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET hits = hits + 1 WHERE kind = %d AND subject = UNHEX(%s) AND expires_at > %d AND hits < %d AND code1 IS NOT NULL",
				$kind,
				$subject,
				$now,
				$max_tries
			)
		);

		if ( 1 !== (int) $counted ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT hits, expires_at FROM {$table} WHERE kind = %d AND subject = UNHEX(%s)", $kind, $subject ), ARRAY_A );
			if ( ! is_array( $row ) ) {
				return 'missing';
			}
			return (int) $row['expires_at'] <= $now ? 'expired' : 'locked';
		}

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT LOWER(HEX(code1)) AS c1, LOWER(HEX(code2)) AS c2, data, hits FROM {$table} WHERE kind = %d AND subject = UNHEX(%s)", $kind, $subject ),
			ARRAY_A
		);
		if ( ! is_array( $row ) ) {
			return 'missing';
		}

		$match = hash_equals( (string) $row['c1'], $hash )
			|| ( '' !== (string) $row['c2'] && (int) $row['data'] > $now && hash_equals( (string) $row['c2'], $hash ) );

		if ( $match ) {
			$won = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE kind = %d AND subject = UNHEX(%s) AND (code1 = UNHEX(%s) OR code2 = UNHEX(%s))",
					$kind,
					$subject,
					$hash,
					$hash
				)
			);
			return 1 === (int) $won ? 'ok' : 'missing';
		}

		// حدس اشتباه واقعی؛ اگر آخرین حدس بود، فراخوان از challenge() قفل را می‌بیند
		return 'invalid';
	}

	/** باطل کردن چالش (مثلاً پیامک ارسال نشد) */
	public static function revoke( int $kind, string $phone ): void {
		self::delete( $kind, self::subject( 'c|' . $phone ) );
	}

	/* ---------------- بلیت ---------------- */

	/** بلیت تصادفی ۱۲۸ بیتی؛ فقط هشش ذخیره می‌شود */
	public static function ticket( int $purpose, string $data, int $ttl ): string {
		global $wpdb;
		$ticket = bin2hex( random_bytes( 16 ) );
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO ' . Schema::tokens() . ' (kind, subject, data, expires_at) VALUES (%d, UNHEX(%s), %s, %d)',
				self::TICKET + $purpose,
				self::ticket_subject( $ticket ),
				$data,
				time() + $ttl
			)
		);
		return $ticket;
	}

	/** داده‌ی بلیت بدون مصرف (برای اعتبارسنجی فرم پیش از ساخت حساب) */
	public static function peek( int $purpose, string $ticket ): ?string {
		global $wpdb;
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $ticket ) ) {
			return null;
		}
		$data = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT data FROM ' . Schema::tokens() . ' WHERE kind = %d AND subject = UNHEX(%s) AND expires_at > %d',
				self::TICKET + $purpose,
				self::ticket_subject( $ticket ),
				time()
			)
		);
		return null === $data ? null : (string) $data;
	}

	/** مصرف اتمی: فقط یک درخواست برنده می‌شود */
	public static function claim( int $purpose, string $ticket ): ?string {
		global $wpdb;
		$data = self::peek( $purpose, $ticket );
		if ( null === $data ) {
			return null;
		}
		$won = $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' . Schema::tokens() . ' WHERE kind = %d AND subject = UNHEX(%s) AND expires_at > %d',
				self::TICKET + $purpose,
				self::ticket_subject( $ticket ),
				time()
			)
		);
		return 1 === (int) $won ? $data : null;
	}

	private static function ticket_subject( string $ticket ): string {
		return substr( hash( 'sha256', $ticket ), 0, 32 );
	}

	/* ---------------- نگهداری ---------------- */

	private static function delete( int $kind, string $subject ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::tokens() . ' WHERE kind = %d AND subject = UNHEX(%s)', $kind, $subject ) );
	}

	/**
	 * پاک‌سازی تنبل روی نوشتن‌های خود افزونه؛ کرون روی سایت کش‌شده دیر اجرا
	 * می‌شود. ردیف‌های منقضی چیزی را باز نمی‌کنند، پس دیر پاک شدن فقط فضاست.
	 */
	public static function maybe_prune(): void {
		if ( 1 === random_int( 1, 50 ) ) {
			self::prune();
		}
	}

	public static function prune(): int {
		global $wpdb;
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::tokens() . ' WHERE expires_at < %d LIMIT 1000', time() - 60 ) );
	}
}

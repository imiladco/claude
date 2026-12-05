<?php
namespace Tekto_Core\Widgets\Tab_Slider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات خام المنتور → پیکربندی معتبر ویجت «اسلایدر تب‌دار».
 *
 * ظاهر (اندازه‌ها، رنگ‌ها، جای فلش‌ها، نمایش هر بخش در هر دستگاه) فقط
 * متغیر CSS است؛ اینجا فقط چیزی که روی مارکاپ یا رفتار اسکریپت اثر دارد.
 */
final class Config {

	public const EFFECTS  = [ 'slide', 'fade', 'curtain', 'zoom' ];
	public const CONTENT  = [ 'rise', 'blur', 'zoom', 'none' ];
	public const PROGRESS = [ 'ring', 'dots', 'both', 'none' ];
	/** تب‌های متنی: به‌جای حلقه، خط زیر تب فعال پر می‌شود */
	public const PROGRESS_TEXT = [ 'ink', 'dots', 'none' ];
	public const EASING   = [
		'smooth' => 'cubic-bezier(0.22, 0.8, 0.24, 1)',
		'snappy' => 'cubic-bezier(0.65, 0, 0.35, 1)',
		'spring' => 'cubic-bezier(0.34, 1.4, 0.64, 1)',
		'linear' => 'linear',
	];

	/** @var array<int,array{id:string,title:string,image:int,image_url:string}> */
	public $slides = [];

	/** @var bool تب‌های متنی با خط زیرین متحرک (ویجت «تب‌های متنی») */
	public $text = false;

	/** @var string */
	public $label = '';

	/** @var string */
	public $image_size = 'medium';

	/** @var bool */
	public $placeholder = true;

	/** @var bool */
	public $tabs = true;

	/** @var bool */
	public $arrows = true;

	/** @var bool */
	public $dots = true;

	/** @var bool نقطه‌های دور از اسلاید فعال کوچک‌تر */
	public $dots_dynamic = true;

	/** @var bool انیمیشن ورود هنگام بارگذاری (فقط CSS) */
	public $intro = true;

	/** @var string */
	public $effect = 'slide';

	/** @var int میلی‌ثانیه */
	public $speed = 700;

	/** @var string */
	public $easing = 'smooth';

	/** @var string */
	public $content = 'rise';

	/** @var int میلی‌ثانیه بین هر بخش محتوا */
	public $stagger = 90;

	/** @var bool */
	public $autoplay = true;

	/** @var int میلی‌ثانیه */
	public $delay = 6000;

	/** @var bool */
	public $pause_hover = true;

	/** @var string */
	public $progress = 'ring';

	/** @var bool */
	public $loop = true;

	/** @var bool */
	public $swipe = true;

	/** @var bool */
	public $mouse = false;

	/** @var int شمارهٔ اسلاید شروع از صفر */
	public $start = 0;

	/** @var string */
	public $prev_icon_type = 'design';

	/** @var array */
	public $prev_icon = [];

	/** @var string */
	public $next_icon_type = 'design';

	/** @var array */
	public $next_icon = [];

	/** در ویرایشگر: پخش خودکار خاموش تا اسلاید زیر دست کاربر عوض نشود */
	public $editing = false;

	public static function from_settings( array $s, bool $text = false ): self {
		$c       = new self();
		$c->text = $text;

		foreach ( (array) ( $s['slides'] ?? [] ) as $i => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$image = (array) ( $row['tab_image'] ?? [] );
			$id    = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $row['_id'] ?? '' ) );
			$c->slides[] = [
				'id'        => '' !== $id ? $id : 's' . $i,
				'title'     => trim( (string) ( $row['tab_title'] ?? '' ) ),
				'image'     => max( 0, (int) ( $image['id'] ?? 0 ) ),
				'image_url' => (string) ( $image['url'] ?? '' ),
			];
		}

		$c->label       = trim( (string) ( $s['aria_label'] ?? '' ) );
		$c->image_size  = '' !== (string) ( $s['tab_image_size'] ?? '' ) ? sanitize_key( (string) $s['tab_image_size'] ) : 'medium';
		$c->placeholder = self::on( $s, 'tab_placeholder', true );
		$c->tabs        = self::on( $s, 'show_tabs', true );
		// پیش‌فرض‌ها: اسلایدر = فلش، نقطه و پخش خودکار؛ تب متنی = هیچ‌کدام
		$c->arrows      = self::on( $s, 'arrows', ! $text );
		$c->dots        = self::on( $s, 'dots', ! $text );
		$c->dots_dynamic = self::on( $s, 'dots_dynamic', true );

		$c->intro    = self::on( $s, 'intro', true );
		$c->effect   = self::pick( $s['effect'] ?? '', self::EFFECTS, $text ? 'fade' : 'slide' );
		$c->speed    = self::range( $s['speed'] ?? 700, 700, 150, 3000 );
		$c->easing   = self::pick( $s['easing'] ?? '', array_keys( self::EASING ), 'smooth' );
		$c->content  = self::pick( $s['content_motion'] ?? '', self::CONTENT, 'rise' );
		$c->stagger  = self::range( $s['content_stagger'] ?? 90, 90, 0, 400 );
		$c->autoplay = self::on( $s, 'autoplay', ! $text );
		$c->delay    = self::range( $s['autoplay_delay'] ?? 6000, 6000, 1500, 30000 );
		$c->pause_hover = self::on( $s, 'pause_hover', true );
		$c->progress = $text ? self::pick( $s['progress'] ?? '', self::PROGRESS_TEXT, 'ink' ) : self::pick( $s['progress'] ?? '', self::PROGRESS, 'ring' );
		$c->loop     = self::on( $s, 'loop', true );
		$c->swipe    = self::on( $s, 'swipe', true );
		$c->mouse    = self::on( $s, 'mouse_drag', false );

		$count    = count( $c->slides );
		$c->start = $count ? min( $count - 1, max( 0, (int) ( $s['start_slide'] ?? 1 ) - 1 ) ) : 0;

		foreach ( [ 'prev_icon', 'next_icon' ] as $key ) {
			$c->{$key . '_type'} = 'custom' === ( $s[ $key . '_type' ] ?? '' ) ? 'custom' : 'design';
			$c->{$key}           = is_array( $s[ $key ] ?? null ) ? $s[ $key ] : [];
		}

		return $c;
	}

	/** پیکربندی اسکریپت (data-tk-ts) */
	public function script(): array {
		return [
			'effect'   => $this->effect,
			'speed'    => $this->speed,
			'autoplay' => $this->autoplay && ! $this->editing && count( $this->slides ) > 1,
			'delay'    => $this->delay,
			'pause'    => $this->pause_hover,
			'loop'     => $this->loop,
			'swipe'    => $this->swipe,
			'mouse'    => $this->mouse,
			'start'    => $this->start,
		];
	}

	/** متغیرهای حرکت روی ریشه (مدت، منحنی، تأخیر پخش خودکار) */
	public function style(): string {
		return '--tk-ts-speed:' . $this->speed . 'ms;--tk-ts-ease:' . self::EASING[ $this->easing ] . ';--tk-ts-delay:' . $this->delay . 'ms;--tk-ts-stagger:' . $this->stagger . 'ms';
	}

	private static function on( array $s, string $key, bool $default ): bool {
		if ( ! array_key_exists( $key, $s ) ) {
			return $default;
		}

		return 'yes' === $s[ $key ] || true === $s[ $key ];
	}

	private static function pick( $value, array $allowed, string $default ): string {
		$value = (string) $value;

		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	private static function range( $value, int $default, int $min, int $max ): int {
		if ( is_array( $value ) ) {
			$value = $value['size'] ?? '';
		}
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			return $default;
		}

		return max( $min, min( $max, (int) $value ) );
	}
}

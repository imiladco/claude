<?php

/**
 * Poolino — شورت‌کد فرم درخواست تسهیلات
 * File: includes/poolino/poolino-form.php (در child theme)
 *
 * شورت‌کد: [poolino_loan_form]
 *
 * نمونه با تنظیمات دلخواه:
 *   [poolino_loan_form title="درخواست تسهیلات" min="50000000" max="1000000000"
 *                      step="10000000" default="200000000" button="ثبت درخواست"]
 *
 * فیلدها: نام و نام خانوادگی، شماره تماس، شهر، اسلایدر مبلغ تسهیلات.
 * ارسال با AJAX به اکشن poolino_submit (poolino-ajax).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * پیدا کردن URL یک asset — اولین مسیر موجود از بین مسیرهای نامزد.
 * (اگر فایل‌ها را جای دیگری از پوسته فرزند گذاشته باشید هم کار می‌کند.)
 *
 * @param string[] $candidates مسیرهای نسبی از ریشه پوسته فرزند
 * @return string
 */
function poolino_asset_url(array $candidates)
{
    $dir = get_stylesheet_directory();
    $uri = get_stylesheet_directory_uri();

    foreach ($candidates as $relative) {
        if (file_exists($dir . $relative)) {
            return $uri . $relative;
        }
    }

    return $uri . $candidates[0];
}

/**
 * ثبت استایل و اسکریپت فرم (فقط رجیستر؛ enqueue هنگام رندر شورت‌کد).
 */
function poolino_register_assets()
{
    $css = poolino_asset_url(array('/assets/poolino/poolino-form.css', '/assets/css/poolino-form.css'));
    $js  = poolino_asset_url(array('/assets/poolino/poolino-form.js', '/assets/js/poolino-form.js'));

    wp_register_style('poolino-form', $css, array(), POOLINO_VERSION);
    wp_register_script('poolino-form', $js, array(), POOLINO_VERSION, true);

    wp_localize_script('poolino-form', 'poolinoForm', array(
        'ajaxUrl'      => admin_url('admin-ajax.php'),
        'nonce'        => wp_create_nonce('poolino_submit'),
        'supportPhone' => defined('POOLINO_SUPPORT_PHONE') ? POOLINO_SUPPORT_PHONE : '',
        'i18n'         => array(
            'sending'     => 'در حال ارسال…',
            'serverError' => 'خطا در برقراری ارتباط با سرور. لطفاً دوباره تلاش کنید.',
            'errName'     => 'نام و نام خانوادگی را با حروف و کامل وارد کنید.',
            'errPhone'    => 'شماره موبایل معتبر وارد کنید (مثل 09123456789).',
            'errCity'     => 'نام شهر را وارد کنید.',
        ),
    ));
}
add_action('wp_enqueue_scripts', 'poolino_register_assets');

/**
 * رندر شورت‌کد [poolino_loan_form].
 *
 * @param array $atts
 * @return string
 */
function poolino_loan_form_shortcode($atts)
{
    $atts = shortcode_atts(array(
        'title'   => 'درخواست تسهیلات پولینو',
        'desc'    => 'مشخصات خود را وارد کنید؛ کارشناسان ما با شما تماس می‌گیرند.',
        'min'     => POOLINO_LOAN_MIN,
        'max'     => POOLINO_LOAN_MAX,
        'step'    => POOLINO_LOAN_STEP,
        'default' => 0,
        'unit'    => 'تومان',
        'button'  => 'ثبت درخواست تسهیلات',
        'consent' => 'با ثبت درخواست، با تماس کارشناسان پولینو برای پیگیری موافقت می‌کنید.',
    ), $atts, 'poolino_loan_form');

    // مرزهای شورت‌کد نمی‌توانند از مرزهای مطلق config عبور کنند
    $min  = max((int) $atts['min'], POOLINO_LOAN_MIN);
    $max  = min((int) $atts['max'], POOLINO_LOAN_MAX);
    if ($max <= $min) {
        $min = POOLINO_LOAN_MIN;
        $max = POOLINO_LOAN_MAX;
    }
    $step = max(1, (int) $atts['step']);

    $default = (int) $atts['default'];
    if ($default < $min || $default > $max) {
        // پیش‌فرض: وسط بازه، گردشده روی گام
        $default = $min + (int) floor((($max - $min) / 2) / $step) * $step;
    }

    wp_enqueue_style('poolino-form');
    wp_enqueue_script('poolino-form');

    ob_start();
    ?>
    <div class="poolino-form-wrap" dir="rtl">
        <form class="poolino-form" method="post" novalidate
              data-min="<?php echo esc_attr($min); ?>"
              data-max="<?php echo esc_attr($max); ?>"
              data-unit="<?php echo esc_attr($atts['unit']); ?>">

            <div class="poolino-form__head">
                <?php if ($atts['title'] !== '') : ?>
                    <h3 class="poolino-form__title"><?php echo esc_html($atts['title']); ?></h3>
                <?php endif; ?>
                <?php if ($atts['desc'] !== '') : ?>
                    <p class="poolino-form__desc"><?php echo esc_html($atts['desc']); ?></p>
                <?php endif; ?>
            </div>

            <div class="poolino-form__grid">

                <?php // ستون راست — مشخصات ?>
                <div class="poolino-form__fields">
                    <div class="poolino-form__row">
                        <label class="poolino-form__label" for="poolino-name">نام و نام خانوادگی <span class="poolino-req">*</span></label>
                        <input class="poolino-form__input" type="text" id="poolino-name" name="name"
                               autocomplete="name" placeholder="مثال: علی محمدی" required
                               aria-describedby="poolino-name-error">
                        <small class="poolino-form__error" id="poolino-name-error" hidden></small>
                    </div>

                    <div class="poolino-form__row">
                        <label class="poolino-form__label" for="poolino-phone">شماره تماس <span class="poolino-req">*</span></label>
                        <input class="poolino-form__input poolino-form__input--ltr" type="tel" id="poolino-phone" name="phone"
                               inputmode="numeric" autocomplete="tel" maxlength="14" placeholder="09123456789" required
                               aria-describedby="poolino-phone-error">
                        <small class="poolino-form__error" id="poolino-phone-error" hidden></small>
                    </div>

                    <div class="poolino-form__row">
                        <label class="poolino-form__label" for="poolino-city">شهر <span class="poolino-req">*</span></label>
                        <input class="poolino-form__input" type="text" id="poolino-city" name="city"
                               autocomplete="address-level2" placeholder="مثال: تهران" required
                               aria-describedby="poolino-city-error">
                        <small class="poolino-form__error" id="poolino-city-error" hidden></small>
                    </div>
                </div>

                <?php // ستون چپ — مبلغ تسهیلات ?>
                <div class="poolino-slider">
                    <label class="poolino-form__label poolino-slider__label" for="poolino-amount-range">مبلغ تسهیلات مورد نیاز</label>

                    <div class="poolino-slider__readout" aria-live="polite">
                        <span class="poolino-slider__value" data-poolino-value></span>
                    </div>

                    <div class="poolino-slider__track">
                        <output class="poolino-slider__bubble" data-poolino-bubble aria-hidden="true"></output>
                        <input class="poolino-slider__range" type="range" id="poolino-amount-range" name="amount"
                               min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>"
                               step="<?php echo esc_attr($step); ?>" value="<?php echo esc_attr($default); ?>"
                               aria-describedby="poolino-slider-scale">
                    </div>

                    <div class="poolino-slider__scale" id="poolino-slider-scale">
                        <span data-poolino-min></span>
                        <span data-poolino-max></span>
                    </div>
                </div>

            </div>

            <?php // فیلد Honeypot ضد اسپم — کاربر واقعی آن را نمی‌بیند و خالی می‌ماند ?>
            <input class="poolino-form__hp" type="text" name="poolino_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">

            <button class="poolino-form__submit" type="submit">
                <span class="poolino-form__submit-label"><?php echo esc_html($atts['button']); ?></span>
                <span class="poolino-form__spinner" aria-hidden="true"></span>
            </button>

            <?php if ($atts['consent'] !== '') : ?>
                <p class="poolino-form__consent"><?php echo esc_html($atts['consent']); ?></p>
            <?php endif; ?>

            <div class="poolino-form__message" role="alert" hidden></div>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('poolino_loan_form', 'poolino_loan_form_shortcode');

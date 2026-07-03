<?php

/**
 * Poolino — ذخیره محلی درخواست‌ها (Custom Post Type)
 * File: includes/poolino/poolino-requests-cpt.php (در child theme)
 *
 * هر درخواست تسهیلات قبل از ارسال پیامک و ثبت در دیدار، در وردپرس ذخیره
 * می‌شود تا اگر هرکدام از سرویس‌های خارجی خطا داد، هیچ سرنخی از دست نرود.
 * فهرست درخواست‌ها فقط برای مدیران (manage_options) قابل مشاهده است —
 * این داده‌ها اطلاعات شخصی مشتریان است.
 *
 * ردیف‌های ناموفق/در صف، لینک «ارسال مجدد» دارند (poolino-dispatch).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت پست‌تایپ poolino_request (فقط در پیشخوان و فقط برای مدیر).
 */
function poolino_register_request_cpt()
{
    register_post_type('poolino_request', array(
        'labels' => array(
            'name'          => 'درخواست‌های تسهیلات',
            'singular_name' => 'درخواست تسهیلات',
            'menu_name'     => 'درخواست‌های تسهیلات',
            'edit_item'     => 'مشاهده درخواست',
            'search_items'  => 'جستجوی درخواست‌ها',
            'not_found'     => 'درخواستی یافت نشد.',
        ),
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_icon'           => 'dashicons-money-alt',
        'menu_position'       => 26,
        'supports'            => array('title'),
        'map_meta_cap'        => true,
        // حاوی اطلاعات شخصی مشتریان — فقط مدیر کل ببیند
        'capabilities'        => array(
            'edit_posts'          => 'manage_options',
            'edit_others_posts'   => 'manage_options',
            'delete_posts'        => 'manage_options',
            'delete_others_posts' => 'manage_options',
            'read_private_posts'  => 'manage_options',
            'publish_posts'       => 'do_not_allow',
            'create_posts'        => 'do_not_allow', // فقط ثبت از طریق فرم
        ),
        'exclude_from_search' => true,
    ));
}
add_action('init', 'poolino_register_request_cpt');

/**
 * ذخیره یک درخواست جدید (وضعیت‌ها «در صف» تا ارسال پس‌زمینه انجام شود).
 *
 * @param array $data آرایه با کلیدهای name, phone, city, amount
 * @return int شناسه پست (۰ در صورت خطا)
 */
function poolino_store_request(array $data)
{
    $post_id = wp_insert_post(array(
        'post_type'   => 'poolino_request',
        'post_status' => 'publish',
        'post_title'  => $data['name'] . ' — ' . number_format_i18n($data['amount']) . ' تومان',
    ), true);

    if (is_wp_error($post_id)) {
        poolino_log('CPT Error: ' . $post_id->get_error_message());
        return 0;
    }

    update_post_meta($post_id, '_poolino_name', $data['name']);
    update_post_meta($post_id, '_poolino_phone', $data['phone']);
    update_post_meta($post_id, '_poolino_city', $data['city']);
    update_post_meta($post_id, '_poolino_amount', $data['amount']);
    update_post_meta($post_id, '_poolino_sms_status', 'pending');
    update_post_meta($post_id, '_poolino_didar_status', 'pending');
    update_post_meta($post_id, '_poolino_job_status', 'pending');
    update_post_meta($post_id, '_poolino_attempts', 0);

    return (int) $post_id;
}

/**
 * برچسب خوانا برای وضعیت پیامک/دیدار.
 */
function poolino_status_label($status, $done_label)
{
    if ($status === 'sent' || $status === 'registered') {
        return '✅ ' . $done_label;
    }
    if ($status === 'pending') {
        return '⏳ در صف ارسال';
    }
    if ($status === 'blocked_config') {
        return '⚠️ نیاز به تنظیم';
    }
    return '❌ ناموفق';
}

/**
 * برچسب وضعیت صف (job) با تعداد تلاش و زمان تلاش بعدی.
 */
function poolino_job_label($post_id)
{
    $job      = get_post_meta($post_id, '_poolino_job_status', true);
    $attempts = (int) get_post_meta($post_id, '_poolino_attempts', true);
    $next     = (int) get_post_meta($post_id, '_poolino_next_retry', true);

    switch ($job) {
        case 'done':
            return '✅ انجام شد';
        case 'processing':
            return '🔄 در حال پردازش';
        case 'blocked_config':
            return '⚠️ نیاز به تنظیم (مرحله کاریز)';
        case 'failed':
            $label = "❌ ناموفق (تلاش {$attempts})";
            if ($next > 0) {
                $label .= ' — بعدی: ' . wp_date('H:i', $next);
            }
            return $label;
        case 'dead':
            return "⛔ متوقف پس از {$attempts} تلاش — فقط «ارسال مجدد» دستی";
        case 'pending':
            return '⏳ در صف';
        default:
            return '—';
    }
}

/* ------------------------------------------------------------------ */
/* متابکس جزئیات درخواست (صفحه ویرایش هر درخواست)                      */
/* ------------------------------------------------------------------ */

function poolino_request_metabox()
{
    add_meta_box(
        'poolino_request_details',
        'جزئیات درخواست و پاسخ سرویس‌ها',
        'poolino_render_request_metabox',
        'poolino_request',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'poolino_request_metabox');

function poolino_render_request_metabox($post)
{
    $rows = array(
        'کد پیگیری'          => 'P-' . $post->ID,
        'نام و نام خانوادگی' => get_post_meta($post->ID, '_poolino_name', true),
        'شماره تماس'         => get_post_meta($post->ID, '_poolino_phone', true),
        'شهر'                => get_post_meta($post->ID, '_poolino_city', true),
        'مبلغ تسهیلات'       => number_format_i18n((int) get_post_meta($post->ID, '_poolino_amount', true)) . ' تومان',
        'وضعیت صف'           => poolino_job_label($post->ID),
        'وضعیت پیامک'        => poolino_status_label(get_post_meta($post->ID, '_poolino_sms_status', true), 'ارسال شد'),
        'زمان ارسال پیامک'   => ($t = (int) get_post_meta($post->ID, '_poolino_sms_sent_at', true)) ? wp_date('Y-m-d H:i', $t) : '',
        'وضعیت دیدار'        => poolino_status_label(get_post_meta($post->ID, '_poolino_didar_status', true), 'ثبت شد'),
        'آخرین خطا'          => get_post_meta($post->ID, '_poolino_last_error', true),
        'شناسه مخاطب دیدار'  => get_post_meta($post->ID, '_poolino_didar_contact_id', true),
        'شناسه معامله دیدار' => get_post_meta($post->ID, '_poolino_didar_deal_id', true),
    );

    echo '<table class="widefat striped"><tbody>';
    foreach ($rows as $label => $value) {
        echo '<tr><td style="width:180px"><strong>' . esc_html($label) . '</strong></td><td dir="auto">'
            . ($value !== '' ? esc_html($value) : '—') . '</td></tr>';
    }
    echo '</tbody></table>';

    $sms   = get_post_meta($post->ID, '_poolino_sms_status', true);
    $didar = get_post_meta($post->ID, '_poolino_didar_status', true);
    if ($sms !== 'sent' || $didar !== 'registered') {
        echo '<p><a class="button button-secondary" href="' . esc_url(poolino_retry_url($post->ID)) . '">🔄 ارسال مجدد پیامک/دیدار</a></p>';
    }

    $trail = get_post_meta($post->ID, '_poolino_api_trail', true);
    echo '<h4 style="margin:14px 0 6px">گزارش تماس با کاوه‌نگار و دیدار</h4>';
    if ($trail !== '') {
        echo '<pre style="background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px;padding:10px;'
            . 'white-space:pre-wrap;direction:rtl;text-align:right;margin:0">' . esc_html($trail) . '</pre>';
    } else {
        echo '<p style="color:#646970">گزارشی ثبت نشده است.</p>';
    }
}

/* ------------------------------------------------------------------ */
/* ارسال مجدد ردیف‌های ناموفق                                          */
/* ------------------------------------------------------------------ */

/**
 * لینک امن «ارسال مجدد» برای یک درخواست.
 */
function poolino_retry_url($post_id)
{
    return wp_nonce_url(
        admin_url('admin-post.php?action=poolino_retry&post=' . (int) $post_id),
        'poolino_retry_' . (int) $post_id
    );
}

/**
 * هندلر ارسال مجدد (فقط مدیر): پیامک ارسال‌شده دوباره نمی‌رود و مخاطب
 * دیدار به لطف جستجوی شماره، تکراری نمی‌شود.
 */
function poolino_handle_retry()
{
    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;

    if (!current_user_can('manage_options')) {
        wp_die('دسترسی ندارید.');
    }
    check_admin_referer('poolino_retry_' . $post_id);

    // ارسال مجدد دستی: شمارنده تلاش صفر و همان لحظه پردازش می‌شود
    update_post_meta($post_id, '_poolino_attempts', 0);
    delete_post_meta($post_id, '_poolino_next_retry');
    poolino_process_lead($post_id);

    wp_safe_redirect(add_query_arg(
        array('post_type' => 'poolino_request', 'poolino_retried' => $post_id),
        admin_url('edit.php')
    ));
    exit;
}
add_action('admin_post_poolino_retry', 'poolino_handle_retry');

/**
 * هشدار دائمی پیشخوان: ثبت معامله دیدار بدون مرحله کاریز متوقف است.
 */
function poolino_stage_config_notice()
{
    if (!current_user_can('manage_options') || poolino_didar_stage_configured()) {
        return;
    }

    $key = defined('POOLINO_DIDAR_API_KEY') ? trim(POOLINO_DIDAR_API_KEY) : '';
    if ($key === '' || $key === 'YOUR-DIDAR-API-KEY') {
        return; // ماژول هنوز راه‌اندازی نشده — هشدار بی‌مورد نده
    }

    $tools = admin_url('edit.php?post_type=poolino_request&page=poolino-tools');
    echo '<div class="notice notice-error"><p><strong>پولینو:</strong> ثبت معامله در دیدار متوقف است — '
        . '<code>POOLINO_DIDAR_PIPELINE_STAGE_ID</code> تنظیم نشده. شناسه مرحله را از '
        . '<a href="' . esc_url($tools) . '">تست اتصال‌ها ← کاریزها و مراحل دیدار</a> بردارید و در '
        . 'poolino-config.php قرار دهید؛ درخواست‌های معطل (⚠️) خودکار ارسال می‌شوند.</p></div>';
}
add_action('admin_notices', 'poolino_stage_config_notice');

function poolino_retry_notice()
{
    if (empty($_GET['poolino_retried'])) {
        return;
    }
    $id = (int) $_GET['poolino_retried'];
    echo '<div class="notice notice-success is-dismissible"><p>ارسال مجدد درخواست P-' . esc_html($id)
        . ' انجام شد؛ نتیجه را در ستون‌های همین ردیف ببینید.</p></div>';
}
add_action('admin_notices', 'poolino_retry_notice');

/**
 * لینک «ارسال مجدد» در ردیف‌های فهرست (برای ناموفق/در صف).
 */
function poolino_request_row_actions($actions, $post)
{
    if ($post->post_type !== 'poolino_request' || !current_user_can('manage_options')) {
        return $actions;
    }

    $sms   = get_post_meta($post->ID, '_poolino_sms_status', true);
    $didar = get_post_meta($post->ID, '_poolino_didar_status', true);

    if ($sms !== 'sent' || $didar !== 'registered') {
        $actions['poolino_retry'] = '<a href="' . esc_url(poolino_retry_url($post->ID)) . '">ارسال مجدد</a>';
    }

    return $actions;
}
add_filter('post_row_actions', 'poolino_request_row_actions', 10, 2);

/* ------------------------------------------------------------------ */
/* ستون‌های فهرست پیشخوان                                              */
/* ------------------------------------------------------------------ */

function poolino_request_columns($columns)
{
    return array(
        'cb'            => $columns['cb'],
        'title'         => 'متقاضی',
        'poolino_code'  => 'کد پیگیری',
        'poolino_phone' => 'شماره تماس',
        'poolino_city'  => 'شهر',
        'poolino_amount'=> 'مبلغ تسهیلات',
        'poolino_sms'   => 'پیامک',
        'poolino_didar' => 'دیدار (CRM)',
        'poolino_job'   => 'صف',
        'date'          => 'تاریخ',
    );
}
add_filter('manage_poolino_request_posts_columns', 'poolino_request_columns');

function poolino_request_column_content($column, $post_id)
{
    switch ($column) {
        case 'poolino_code':
            echo '<code>P-' . (int) $post_id . '</code>';
            break;
        case 'poolino_phone':
            echo '<span dir="ltr">' . esc_html(get_post_meta($post_id, '_poolino_phone', true)) . '</span>';
            break;
        case 'poolino_city':
            echo esc_html(get_post_meta($post_id, '_poolino_city', true));
            break;
        case 'poolino_amount':
            $amount = (int) get_post_meta($post_id, '_poolino_amount', true);
            echo esc_html(number_format_i18n($amount)) . ' تومان';
            break;
        case 'poolino_sms':
            echo esc_html(poolino_status_label(get_post_meta($post_id, '_poolino_sms_status', true), 'ارسال شد'));
            break;
        case 'poolino_didar':
            echo esc_html(poolino_status_label(get_post_meta($post_id, '_poolino_didar_status', true), 'ثبت شد'));
            break;
        case 'poolino_job':
            echo esc_html(poolino_job_label($post_id));
            break;
    }
}
add_action('manage_poolino_request_posts_custom_column', 'poolino_request_column_content', 10, 2);

<?php

/**
 * Poolino — ذخیره محلی درخواست‌ها (Custom Post Type)
 * File: includes/poolino/poolino-requests-cpt.php (در child theme)
 *
 * هر درخواست تسهیلات قبل از ارسال پیامک و ثبت در دیدار، در وردپرس ذخیره
 * می‌شود تا اگر هرکدام از سرویس‌های خارجی خطا داد، هیچ سرنخی از دست نرود.
 * فهرست درخواست‌ها در پیشخوان: منوی «درخواست‌های تسهیلات».
 *
 * مصرف‌کننده: poolino-ajax
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت پست‌تایپ poolino_request (فقط در پیشخوان، بدون نمایش عمومی).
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
        'capability_type'     => 'post',
        'capabilities'        => array('create_posts' => 'do_not_allow'), // فقط ثبت از طریق فرم
        'map_meta_cap'        => true,
        'exclude_from_search' => true,
    ));
}
add_action('init', 'poolino_register_request_cpt');

/**
 * ذخیره یک درخواست جدید.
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

    return (int) $post_id;
}

/* ------------------------------------------------------------------ */
/* ستون‌های فهرست پیشخوان                                              */
/* ------------------------------------------------------------------ */

function poolino_request_columns($columns)
{
    return array(
        'cb'            => $columns['cb'],
        'title'         => 'متقاضی',
        'poolino_phone' => 'شماره تماس',
        'poolino_city'  => 'شهر',
        'poolino_amount'=> 'مبلغ تسهیلات',
        'poolino_sms'   => 'پیامک',
        'poolino_didar' => 'دیدار (CRM)',
        'date'          => 'تاریخ',
    );
}
add_filter('manage_poolino_request_posts_columns', 'poolino_request_columns');

function poolino_request_column_content($column, $post_id)
{
    switch ($column) {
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
            $ok = get_post_meta($post_id, '_poolino_sms_status', true);
            echo ($ok === 'sent') ? '✅ ارسال شد' : '❌ ' . esc_html($ok);
            break;
        case 'poolino_didar':
            $ok = get_post_meta($post_id, '_poolino_didar_status', true);
            echo ($ok === 'registered') ? '✅ ثبت شد' : '❌ ' . esc_html($ok);
            break;
    }
}
add_action('manage_poolino_request_posts_custom_column', 'poolino_request_column_content', 10, 2);

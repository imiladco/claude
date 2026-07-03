<?php
/**
 * Bootstrap تست‌های integration — وردپرس واقعی (wp-env / wp-phpunit).
 *
 * اجرا (نیازمند Docker):
 *   npx wp-env start
 *   npx wp-env run tests-cli --env-cwd=wp-content/poolino-src composer install
 *   npx wp-env run tests-cli --env-cwd=wp-content/poolino-src vendor/bin/phpunit
 */

$tests_dir = getenv('WP_TESTS_DIR');
if (!$tests_dir) {
    $tests_dir = getenv('WP_PHPUNIT__DIR') ?: '/wordpress-phpunit';
}

require_once $tests_dir . '/includes/functions.php';

tests_add_filter('muplugins_loaded', function () {
    // ثابت‌های تست قبل از لود ماژول
    define('POOLINO_KAVENEGAR_API_KEY', 'TEST-KAVE-KEY');
    define('POOLINO_DIDAR_API_KEY', 'TEST-DIDAR-KEY');
    define('POOLINO_DIDAR_PIPELINE_STAGE_ID', 'stage-test');

    require dirname(__DIR__, 2) . '/includes/poolino/poolino-loader.php';
});

require $tests_dir . '/includes/bootstrap.php';

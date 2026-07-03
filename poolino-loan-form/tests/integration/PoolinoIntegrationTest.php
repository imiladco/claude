<?php
/**
 * Poolino — تست‌های integration با وردپرس واقعی.
 *
 * HTTP خارجی با فیلتر استاندارد pre_http_request جعل می‌شود؛ هیچ درخواست
 * واقعی به کاوه‌نگار/دیدار نمی‌رود.
 */

class PoolinoIntegrationTest extends WP_UnitTestCase
{
    /** @var array فراخوانی‌های HTTP ضبط‌شده */
    protected $http_log = array();

    public function set_up(): void
    {
        parent::set_up();
        $this->http_log = array();

        add_filter('pre_http_request', array($this, 'mock_http'), 10, 3);

        // پاک‌سازی وضعیت بین تست‌ها
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'poolino\_lock\_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_poolino\_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_timeout\_poolino\_%'");
    }

    public function tear_down(): void
    {
        remove_filter('pre_http_request', array($this, 'mock_http'), 10);
        parent::tear_down();
    }

    /** پاسخ جعلی برای کاوه‌نگار و دیدار */
    public function mock_http($preempt, $args, $url)
    {
        $this->http_log[] = $url;

        if (strpos($url, 'kavenegar.com') !== false) {
            return array(
                'response' => array('code' => 200),
                'body'     => wp_json_encode(array('return' => array('status' => 200, 'message' => 'ok'))),
            );
        }

        if (strpos($url, 'PersonSearch') !== false) {
            return array(
                'response' => array('code' => 200),
                'body'     => wp_json_encode(array('Response' => array('TotalCount' => 0, 'List' => array()))),
            );
        }

        // بقیه متدهای دیدار: پاسخ موفق با Id
        return array(
            'response' => array('code' => 200),
            'body'     => wp_json_encode(array('Response' => array('Id' => 'guid-' . count($this->http_log)))),
        );
    }

    /** شبیه‌سازی یک ثبت فرم کامل (بدون die شدن پروسه تست) */
    protected function submit_form(array $overrides = array())
    {
        $_POST = array_merge(array(
            'nonce'           => wp_create_nonce('poolino_submit'),
            'name'            => 'علی محمدی',
            'phone'           => '09123456789',
            'city'            => 'تهران',
            'amount'          => '250000000',
            'poolino_website' => '',
            'request_id'      => 'req-' . wp_generate_password(16, false),
        ), $overrides);

        try {
            poolino_handle_submit();
        } catch (WPDieException $e) {
            // wp_send_json با wp_die تمام می‌شود — در تست گرفته می‌شود
        }

        return json_decode($this->last_json_output(), true);
    }

    protected function last_json_output()
    {
        // wp_send_json خروجی را echo می‌کند؛ در تست‌های ajax وردپرس بافر می‌شود
        return $this->_last_response ?? ob_get_contents() ?: '{}';
    }

    /* ---------------- سناریوها ---------------- */

    public function test_queue_submit_and_sweep_processes_lead()
    {
        // ثبت مستقیم job (مسیر ذخیره) + جارو — بدون درگیر شدن با بافر ajax
        $post_id = poolino_store_request(array(
            'name' => 'علی محمدی', 'phone' => '09123456789', 'city' => 'تهران', 'amount' => 250000000,
        ));

        $this->assertGreaterThan(0, $post_id);
        $this->assertSame('pending', get_post_meta($post_id, '_poolino_job_status', true));

        poolino_queue_sweep();

        $this->assertSame('done', get_post_meta($post_id, '_poolino_job_status', true));
        $this->assertSame('sent', get_post_meta($post_id, '_poolino_sms_status', true));
        $this->assertSame('registered', get_post_meta($post_id, '_poolino_didar_status', true));
        $this->assertNotEmpty(get_post_meta($post_id, '_poolino_didar_deal_id', true));
    }

    public function test_retry_never_repeats_sent_sms()
    {
        $post_id = poolino_store_request(array(
            'name' => 'علی محمدی', 'phone' => '09351111111', 'city' => 'شیراز', 'amount' => 100000000,
        ));

        poolino_queue_sweep();
        $sms_calls = count(preg_grep('/kavenegar/', $this->http_log));
        $this->assertSame(1, $sms_calls);

        // ارسال مجدد دستی
        update_post_meta($post_id, '_poolino_attempts', 0);
        poolino_process_lead($post_id);

        $this->assertSame(1, count(preg_grep('/kavenegar/', $this->http_log)), 'sent SMS must never repeat');
    }

    public function test_atomic_lock_prevents_concurrent_processing()
    {
        $this->assertTrue(poolino_acquire_lock('sweep', 120));
        $this->assertFalse(poolino_acquire_lock('sweep', 120), 'duplicate acquire must fail');
        poolino_release_lock('sweep');
        $this->assertTrue(poolino_acquire_lock('sweep', 120));
        poolino_release_lock('sweep');
    }

    public function test_requests_cpt_hidden_from_non_admins()
    {
        $cpt = get_post_type_object('poolino_request');

        wp_set_current_user(self::factory()->user->create(array('role' => 'author')));
        $this->assertFalse(current_user_can($cpt->cap->edit_posts), 'authors must not see leads');

        wp_set_current_user(self::factory()->user->create(array('role' => 'administrator')));
        $this->assertTrue(current_user_can($cpt->cap->edit_posts));
    }

    public function test_shortcode_renders_and_enqueues_assets()
    {
        do_action('wp_enqueue_scripts');
        $html = do_shortcode('[poolino_loan_form]');

        $this->assertStringContainsString('poolino-form', $html);
        $this->assertStringContainsString('poolino-slider__range', $html);
        $this->assertTrue(wp_style_is('poolino-form', 'enqueued'));
        $this->assertTrue(wp_script_is('poolino-form', 'enqueued'));
    }

    public function test_fresh_nonce_endpoint_returns_valid_nonce()
    {
        // شبیه‌سازی خروجی اکشن poolino_nonce
        ob_start();
        try {
            poolino_issue_nonce();
        } catch (WPDieException $e) {
            // انتظار می‌رود
        }
        $out = json_decode(ob_get_clean(), true);

        $this->assertTrue($out['success']);
        $this->assertSame(1, wp_verify_nonce($out['data']['nonce'], 'poolino_submit'));
    }
}

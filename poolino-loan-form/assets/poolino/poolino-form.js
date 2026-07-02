/**
 * Poolino — اسکریپت فرم درخواست تسهیلات
 * File: assets/poolino/poolino-form.js (در child theme)
 *
 * ▸ اسلایدر مبلغ: پرشدگی گرادیان، نمایش رقم با جداکننده هزارگان فارسی و
 *   معادل حروفی («۲۵۰ میلیون تومان»).
 * ▸ ارسال AJAX به اکشن poolino_submit با nonce (متغیر poolinoForm از PHP).
 */
(function () {
    'use strict';

    var faFormat = new Intl.NumberFormat('fa-IR');

    /** عدد → متن فارسی مثل «۱ میلیارد و ۲۵۰ میلیون تومان» */
    function amountInWords(value, unit) {
        var billions = Math.floor(value / 1e9);
        var millions = Math.floor((value % 1e9) / 1e6);
        var thousands = Math.floor((value % 1e6) / 1e3);
        var parts = [];

        if (billions) { parts.push(faFormat.format(billions) + ' میلیارد'); }
        if (millions) { parts.push(faFormat.format(millions) + ' میلیون'); }
        if (thousands) { parts.push(faFormat.format(thousands) + ' هزار'); }
        if (!parts.length) { parts.push(faFormat.format(value)); }

        return parts.join(' و ') + ' ' + unit;
    }

    /** تبدیل ارقام فارسی/عربی ورودی کاربر به لاتین */
    function normalizeDigits(str) {
        return String(str)
            .replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
            .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); });
    }

    function initForm(form) {
        // اگر اسکریپت دوبار لود شود (دو handle مختلف)، فرم دوبار مقداردهی
        // نمی‌شود — جلوگیری از ثبت دوباره هر درخواست
        if (form.dataset.poolinoInit) { return; }
        form.dataset.poolinoInit = '1';

        var range = form.querySelector('.poolino-slider__range');
        var valueEl = form.querySelector('[data-poolino-value]');
        var wordsEl = form.querySelector('[data-poolino-words]');
        var minEl = form.querySelector('[data-poolino-min]');
        var maxEl = form.querySelector('[data-poolino-max]');
        var phone = form.querySelector('#poolino-phone');
        var message = form.querySelector('.poolino-form__message');
        var submitBtn = form.querySelector('.poolino-form__submit');
        var submitLabel = form.querySelector('.poolino-form__submit-label');
        var unit = form.dataset.unit || 'تومان';

        /* ---------- اسلایدر ---------- */

        function renderSlider() {
            var val = Number(range.value);
            var min = Number(range.min);
            var max = Number(range.max);
            var percent = ((val - min) / (max - min)) * 100;

            range.style.setProperty('--poolino-fill', percent + '%');
            valueEl.textContent = faFormat.format(val) + ' ' + unit;
            wordsEl.textContent = amountInWords(val, unit);
        }

        if (range) {
            minEl.textContent = 'حداقل ' + amountInWords(Number(range.min), unit);
            maxEl.textContent = 'حداکثر ' + amountInWords(Number(range.max), unit);
            range.addEventListener('input', renderSlider);
            renderSlider();
        }

        /* ---------- شماره تماس: فقط رقم ---------- */

        if (phone) {
            phone.addEventListener('input', function () {
                phone.value = normalizeDigits(phone.value).replace(/\D/g, '').slice(0, 11);
            });
        }

        /* ---------- پیام‌ها ---------- */

        function showMessage(text, isError) {
            message.textContent = text;
            message.className = 'poolino-form__message poolino-form__message--' + (isError ? 'error' : 'success');
            message.hidden = false;
        }

        function setSending(sending) {
            form.classList.toggle('is-sending', sending);
            submitBtn.disabled = sending;
            if (sending) {
                submitLabel.dataset.original = submitLabel.textContent;
                submitLabel.textContent = poolinoForm.i18n.sending;
            } else if (submitLabel.dataset.original) {
                submitLabel.textContent = submitLabel.dataset.original;
            }
        }

        /* ---------- اعتبارسنجی سمت کلاینت ---------- */

        function validate() {
            var ok = true;
            ['#poolino-name', '#poolino-phone', '#poolino-city'].forEach(function (sel) {
                var input = form.querySelector(sel);
                var valid = input.value.trim().length >= 2;
                if (sel === '#poolino-phone') {
                    valid = /^09\d{9}$/.test(input.value.trim());
                }
                input.classList.toggle('is-invalid', !valid);
                if (!valid) { ok = false; }
            });
            return ok;
        }

        /* ---------- ارسال ---------- */

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            message.hidden = true;

            if (!validate()) {
                showMessage('لطفاً فیلدهای مشخص‌شده را به‌درستی تکمیل کنید.', true);
                return;
            }

            var data = new FormData(form);
            data.append('action', 'poolino_submit');
            data.append('nonce', poolinoForm.nonce);

            setSending(true);

            fetch(poolinoForm.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    var payload = json.data || {};
                    if (json.success) {
                        showMessage(payload.message, false);
                        form.reset();
                        renderSlider();
                    } else {
                        showMessage(payload.message || poolinoForm.i18n.serverError, true);
                    }
                })
                .catch(function () {
                    showMessage(poolinoForm.i18n.serverError, true);
                })
                .finally(function () {
                    setSending(false);
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.poolino-form').forEach(initForm);
    });
})();

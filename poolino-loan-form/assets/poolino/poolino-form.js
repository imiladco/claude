/**
 * Poolino — اسکریپت فرم درخواست تسهیلات (نسخه دوستونه)
 * File: assets/poolino/poolino-form.js (در child theme)
 *
 * ▸ اسلایدر مبلغ: پرشدگی نرم، حباب مقدار روی دستگیره، ویبره ظریف در موبایل.
 * ▸ خطای اختصاصی زیر هر فیلد + اعتبارسنجی زنده تا رسیدن به مقدار معتبر.
 * ▸ مودال موفقیت با کد پیگیری و شماره پشتیبانی.
 * ▸ nonce تازه از admin-ajax گرفته می‌شود (سازگار با افزونه‌های کش صفحه).
 */
(function () {
    'use strict';

    var faFormat = new Intl.NumberFormat('fa-IR');
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /** عدد → متن فارسی مثل «۱ میلیارد و ۲۵۰ میلیون» */
    function amountInWords(value, unit) {
        var billions = Math.floor(value / 1e9);
        var millions = Math.floor((value % 1e9) / 1e6);
        var thousands = Math.floor((value % 1e6) / 1e3);
        var parts = [];

        if (billions) { parts.push(faFormat.format(billions) + ' میلیارد'); }
        if (millions) { parts.push(faFormat.format(millions) + ' میلیون'); }
        if (thousands) { parts.push(faFormat.format(thousands) + ' هزار'); }
        if (!parts.length) { parts.push(faFormat.format(value)); }

        return parts.join(' و ') + (unit ? ' ' + unit : '');
    }

    /** تبدیل ارقام فارسی/عربی ورودی کاربر به لاتین */
    function normalizeDigits(str) {
        return String(str)
            .replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
            .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); });
    }

    /**
     * نرمال‌سازی شماره موبایل به فرم 09xxxxxxxxx.
     * پذیرفته: 09010742410 ، 9010742410 ، 989010742410 ، +98/0098…
     * @returns {string} شماره نرمال‌شده یا '' اگر هنوز معتبر نباشد
     */
    function normalizeMobile(raw) {
        var d = normalizeDigits(raw).replace(/\D/g, '');

        if (d.slice(0, 4) === '0098') {
            d = '0' + d.slice(4);
        } else if (d.slice(0, 2) === '98' && d.length === 12) {
            d = '0' + d.slice(2);
        } else if (d.slice(0, 1) === '9' && d.length === 10) {
            d = '0' + d;
        }

        return /^09\d{9}$/.test(d) ? d : '';
    }

    /** نام معتبر: حداقل ۳ حرف واقعی، بدون رقم */
    function validName(value) {
        if (/[\d۰-۹٠-٩]/.test(value)) { return false; }
        var letters = value.match(/[؀-ۿݐ-ݿﭐ-﷿ﹰ-﻿a-zA-Z]/g);
        return !!letters && letters.length >= 3;
    }

    /* ================= مودال موفقیت ================= */

    function showSuccessModal(messageText, trackingCode, onClose) {
        var modal = document.createElement('div');
        modal.className = 'poolino-modal';
        modal.setAttribute('dir', 'rtl');
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-label', 'ثبت موفق درخواست');
        modal.innerHTML =
            '<div class="poolino-modal__overlay"></div>' +
            '<div class="poolino-modal__card">' +
                '<div class="poolino-modal__glow" aria-hidden="true"></div>' +
                '<div class="poolino-modal__icon" aria-hidden="true">' +
                    '<svg viewBox="0 0 52 52">' +
                        '<circle class="poolino-modal__icon-circle" cx="26" cy="26" r="24" fill="none"/>' +
                        '<path class="poolino-modal__icon-check" fill="none" d="M15 27.2l7.6 7.6L37.4 20"/>' +
                    '</svg>' +
                '</div>' +
                '<h3 class="poolino-modal__title">درخواست شما ثبت شد</h3>' +
                '<p class="poolino-modal__text"></p>' +
                '<div class="poolino-modal__code" hidden><span>کد پیگیری شما</span><strong></strong></div>' +
                '<p class="poolino-modal__support" hidden></p>' +
                '<button type="button" class="poolino-modal__btn">متوجه شدم</button>' +
            '</div>';

        modal.querySelector('.poolino-modal__text').textContent = messageText;

        if (trackingCode) {
            var codeBox = modal.querySelector('.poolino-modal__code');
            codeBox.hidden = false;
            codeBox.querySelector('strong').textContent = trackingCode;
        }

        var support = (window.poolinoForm && poolinoForm.supportPhone) || '';
        if (support) {
            var supportEl = modal.querySelector('.poolino-modal__support');
            supportEl.hidden = false;
            supportEl.innerHTML = 'سؤالی دارید؟ با پشتیبانی تماس بگیرید: <a dir="ltr" href="tel:' +
                support.replace(/[^+\d]/g, '') + '"></a>';
            supportEl.querySelector('a').textContent = support;
        }

        document.body.appendChild(modal);

        var closed = false;
        function close() {
            if (closed) { return; }
            closed = true;
            modal.classList.remove('is-open');
            document.removeEventListener('keydown', onKey);
            setTimeout(function () {
                if (modal.parentNode) { modal.parentNode.removeChild(modal); }
                if (onClose) { onClose(); }
            }, reducedMotion ? 0 : 260);
        }
        function onKey(e) {
            if (e.key === 'Escape') {
                close();
                return;
            }
            // Focus trap: فوکوس با Tab داخل مودال می‌ماند
            if (e.key === 'Tab') {
                var focusables = modal.querySelectorAll('button, a[href]');
                if (!focusables.length) { return; }
                var first = focusables[0];
                var last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                } else if (!modal.contains(document.activeElement)) {
                    e.preventDefault();
                    first.focus();
                }
            }
        }

        modal.querySelector('.poolino-modal__btn').addEventListener('click', close);
        modal.querySelector('.poolino-modal__overlay').addEventListener('click', close);
        document.addEventListener('keydown', onKey);

        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                modal.classList.add('is-open');
                modal.querySelector('.poolino-modal__btn').focus();
            });
        });
    }

    /* ================= فرم ================= */

    function initForm(form) {
        // جلوگیری از مقداردهی دوباره (و ثبت دوباره) اگر اسکریپت دوبار لود شود
        if (form.dataset.poolinoInit) { return; }
        form.dataset.poolinoInit = '1';

        var range = form.querySelector('.poolino-slider__range');
        var trackWrap = form.querySelector('.poolino-slider__track');
        var bubble = form.querySelector('[data-poolino-bubble]');
        var valueEl = form.querySelector('[data-poolino-value]');
        var minEl = form.querySelector('[data-poolino-min]');
        var maxEl = form.querySelector('[data-poolino-max]');
        var phone = form.querySelector('#poolino-phone');
        var message = form.querySelector('.poolino-form__message');
        var submitBtn = form.querySelector('.poolino-form__submit');
        var submitLabel = form.querySelector('.poolino-form__submit-label');
        var unit = form.dataset.unit || 'تومان';
        var FIELDS = ['#poolino-name', '#poolino-phone', '#poolino-city'];

        /* ---------- nonce تازه (سازگار با کش صفحه) ---------- */

        var freshNonce = '';
        try {
            fetch(poolinoForm.ajaxUrl + '?action=poolino_nonce', { credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (json && json.success && json.data && json.data.nonce) {
                        freshNonce = json.data.nonce;
                    }
                })
                .catch(function () { /* fallback به nonce داخل صفحه */ });
        } catch (e) { /* fallback */ }

        /* ---------- اسلایدر ---------- */

        var THUMB = 28;      // هم‌اندازه با CSS دستگیره
        var lastValue = null;
        var lastVibe = 0;
        var hideTimer = null;

        function rangeNumbers() {
            return {
                val: Number(range.value),
                min: Number(range.min),
                max: Number(range.max)
            };
        }

        /** جای‌گذاری حباب بالای دستگیره (RTL) — با مهار در لبه‌ها تا بریده نشود */
        function positionBubble() {
            var n = rangeNumbers();
            var percent = (n.val - n.min) / (n.max - n.min);
            var width = range.offsetWidth;
            if (!width) { return; }

            bubble.textContent = amountInWords(n.val, '');

            var x = percent * (width - THUMB) + THUMB / 2;
            var half = bubble.offsetWidth / 2;
            // مهار مرکز حباب داخل مسیر تا از پنل بیرون نزند
            x = Math.max(half + 2, Math.min(width - half - 2, x));
            bubble.style.right = x + 'px';
        }

        function showBubble() {
            trackWrap.classList.add('is-active');
            if (hideTimer) { clearTimeout(hideTimer); }
        }

        function hideBubbleSoon() {
            if (hideTimer) { clearTimeout(hideTimer); }
            hideTimer = setTimeout(function () {
                trackWrap.classList.remove('is-active');
            }, 700);
        }

        function renderSlider() {
            var n = rangeNumbers();
            var percent = ((n.val - n.min) / (n.max - n.min)) * 100;

            range.style.setProperty('--poolino-fill', percent + '%');
            valueEl.textContent = faFormat.format(n.val) + ' ' + unit;
            // اسکرین‌ریدر «۲۵۰ میلیون تومان» می‌خواند نه «250000000»
            range.setAttribute('aria-valuetext', amountInWords(n.val, unit));
            positionBubble();
        }

        function onRangeInput() {
            var n = rangeNumbers();

            renderSlider();
            showBubble();
            hideBubbleSoon();

            // ویبره در موبایل — با فاصله، که در درگ سریع «ویز» نکند
            if (lastValue !== null && n.val !== lastValue && navigator.vibrate && !reducedMotion) {
                var now = Date.now();
                if (now - lastVibe > 120) {
                    try { navigator.vibrate(3); } catch (e) { /* بی‌صدا */ }
                    lastVibe = now;
                }
            }
            lastValue = n.val;
        }

        if (range) {
            var n = rangeNumbers();
            minEl.textContent = 'حداقل ' + amountInWords(n.min, unit);
            maxEl.textContent = 'حداکثر ' + amountInWords(n.max, unit);

            range.addEventListener('input', onRangeInput);
            range.addEventListener('pointerdown', showBubble);
            range.addEventListener('pointerup', hideBubbleSoon);
            range.addEventListener('focus', showBubble);
            range.addEventListener('blur', hideBubbleSoon);
            window.addEventListener('resize', positionBubble);

            renderSlider();
            lastValue = n.val;
        }

        /* ---------- اعتبارسنجی فیلدها ---------- */

        /** پیام خطای فیلد؛ '' یعنی معتبر */
        function fieldError(sel, input) {
            var v = input.value.trim();
            if (sel === '#poolino-phone') {
                return normalizeMobile(v) !== '' ? '' : poolinoForm.i18n.errPhone;
            }
            if (sel === '#poolino-name') {
                return validName(v) ? '' : poolinoForm.i18n.errName;
            }
            return v.length >= 2 ? '' : poolinoForm.i18n.errCity;
        }

        function setFieldState(input, errorText) {
            var slot = form.querySelector('#' + input.id + '-error');
            var invalid = errorText !== '';

            input.classList.toggle('is-invalid', invalid);
            input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
            if (slot) {
                slot.textContent = errorText;
                slot.hidden = !invalid;
            }
        }

        if (phone) {
            phone.addEventListener('input', function () {
                // فقط رقم؛ تا ۱۴ رقم برای فرمت 0098xxxxxxxxxx
                phone.value = normalizeDigits(phone.value).replace(/\D/g, '').slice(0, 14);
            });

            // با خروج از فیلد، شماره معتبر به فرم استاندارد 09 تبدیل می‌شود
            phone.addEventListener('blur', function () {
                var normalized = normalizeMobile(phone.value);
                if (normalized !== '') { phone.value = normalized; }
            });
        }

        // اعتبارسنجی زنده: خطا فقط وقتی برداشته می‌شود که فیلد واقعاً معتبر شود
        FIELDS.forEach(function (sel) {
            var input = form.querySelector(sel);
            if (!input) { return; }
            input.addEventListener('input', function () {
                if (input.classList.contains('is-invalid') && fieldError(sel, input) === '') {
                    setFieldState(input, '');
                }
            });
        });

        function clearInvalid() {
            FIELDS.forEach(function (sel) {
                var input = form.querySelector(sel);
                if (input) { setFieldState(input, ''); }
            });
        }

        function validate() {
            var ok = true;
            FIELDS.forEach(function (sel) {
                var input = form.querySelector(sel);
                var error = fieldError(sel, input);
                setFieldState(input, error);
                if (error !== '') { ok = false; }
            });
            return ok;
        }

        /* ---------- پیام‌ها و ارسال ---------- */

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

        /** نمایش خطاهای فیلدیِ برگشتی از سرور */
        function applyServerFieldErrors(fields) {
            var map = { name: '#poolino-name', phone: '#poolino-phone', city: '#poolino-city' };
            Object.keys(fields || {}).forEach(function (key) {
                var input = map[key] && form.querySelector(map[key]);
                if (input) { setFieldState(input, fields[key]); }
            });
        }

        /** شناسه یکتای هر ارسال — سرور با آن ثبت تکراری را دفع می‌کند */
        function makeRequestId() {
            if (window.crypto && crypto.randomUUID) {
                return crypto.randomUUID();
            }
            return 'req-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 14);
        }

        /** ارسال به سرور؛ اگر nonce منقضی بود، یک بار شفاف با nonce تازه تکرار می‌کند
            (همان request_id می‌رود، پس سرور درخواست تکراری نمی‌سازد) */
        function sendSubmit(data, isRetry) {
            return fetch(poolinoForm.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    var payload = json.data || {};

                    if (!json.success && payload.code === 'bad_nonce' && !isRetry) {
                        return fetch(poolinoForm.ajaxUrl + '?action=poolino_nonce', { credentials: 'same-origin' })
                            .then(function (res) { return res.json(); })
                            .then(function (fresh) {
                                if (fresh && fresh.success && fresh.data && fresh.data.nonce) {
                                    freshNonce = fresh.data.nonce;
                                    data.set('nonce', freshNonce);
                                }
                                return sendSubmit(data, true);
                            });
                    }

                    return json;
                });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            message.hidden = true;

            if (!validate()) {
                showMessage('لطفاً فیلدهای مشخص‌شده را به‌درستی تکمیل کنید.', true);
                return;
            }

            // شماره با هر فرمتی وارد شده باشد، استاندارد 09 ارسال می‌شود
            if (phone) { phone.value = normalizeMobile(phone.value); }

            var data = new FormData(form);
            data.append('action', 'poolino_submit');
            data.append('nonce', freshNonce || poolinoForm.nonce);
            data.append('request_id', makeRequestId());

            setSending(true);

            sendSubmit(data, false)
                .then(function (json) {
                    var payload = json.data || {};
                    if (json.success) {
                        form.reset();
                        clearInvalid();
                        renderSlider();
                        showSuccessModal(payload.message, payload.code || '', function () {
                            submitBtn.focus();
                        });
                    } else {
                        if (payload.fields) { applyServerFieldErrors(payload.fields); }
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

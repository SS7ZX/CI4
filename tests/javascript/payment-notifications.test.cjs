const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const script = fs.readFileSync(
    path.resolve(__dirname, '../../resources/js/payment-notifications.js'),
    'utf8',
);

test('payment notification bundle polls owner and admin status endpoints', () => {
    assert.match(script, /data-payment-status-url/);
    assert.match(script, /data-admin-payment-status-url/);
    assert.match(script, /setInterval/);
    assert.match(script, /Notification.requestPermission/);
    assert.match(script, /notificationEnableLabel/);
    assert.match(script, /adminNotificationMessage/);
    assert.match(script, /adminNotificationLiveMessage/);
    assert.match(script, /data-admin-payment-notice/);
    assert.match(script, /navigator\.clipboard\?\.writeText/);
    assert.match(script, /const countdownTimer = window\.setInterval/);
    assert.match(script, /data\.invoice_status === 'reported'/);
    assert.match(script, /fallback\.open = true/);
    assert.match(script, /const statusTimer = window\.setInterval/);
    assert.match(script, /pollPaymentStatus\(section\);\s*}, 5000\);/);
    assert.match(script, /ownerPollInFlight/);
    assert.match(script, /adminPollInFlight/);
    assert.match(script, /window\.AbortController/);
    assert.match(script, /document\.visibilityState === 'hidden'/);
    assert.match(script, /window\.sessionStorage\.getItem/);
    assert.match(script, /window\.sessionStorage\.setItem/);
    assert.match(script, /remainingSeconds === 0/);
    assert.doesNotMatch(script, /Aktifkan notifikasi browser|Pembayaran baru/);
});

test('admin queue announces a new payment in-page when browser notifications are denied', async () => {
    const listeners = new Map();
    const intervals = [];
    const values = new Map();
    const notice = {
        textContent: '',
        hidden: true,
        classList: { remove() {} },
    };
    const section = {
        dataset: {
            adminPaymentStatusUrl: '/dashboard/payments/admin/status',
            adminNotificationTitle: 'Pembayaran baru',
            adminNotificationMessage: '{0} bukti pembayaran menunggu pemeriksaan.',
            adminNotificationLiveMessage: '{0} pembayaran baru masuk ke antrean.',
        },
        querySelector() {
            return notice;
        },
    };
    let notificationCount = 0;
    function MockNotification() {
        notificationCount++;
    }
    MockNotification.permission = 'denied';

    const window = {
        AbortController: null,
        Notification: MockNotification,
        sessionStorage: {
            getItem(key) {
                return values.get(key) ?? null;
            },
            setItem(key, value) {
                values.set(key, value);
            },
        },
        addEventListener(name, listener) {
            listeners.set(name, listener);
        },
        setInterval(callback) {
            intervals.push(callback);
            return intervals.length;
        },
    };
    const document = {
        visibilityState: 'hidden',
        addEventListener() {},
        contains() {
            return true;
        },
        querySelector(selector) {
            return selector.includes('data-admin-payment-status-url') ? section : null;
        },
    };
    const queueCounts = [0, 1];
    const fetch = async () => ({
        ok: true,
        json: async () => ({ pending_count: queueCounts.shift() }),
    });

    vm.runInNewContext(script, { window, document, fetch, Notification: MockNotification });
    listeners.get('DOMContentLoaded')();
    await new Promise((resolve) => setImmediate(resolve));
    intervals[0]();
    await new Promise((resolve) => setImmediate(resolve));

    assert.equal(notice.hidden, false);
    assert.equal(notice.textContent, '1 pembayaran baru masuk ke antrean.');
    assert.equal(notificationCount, 0);
});

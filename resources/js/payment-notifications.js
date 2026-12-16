(() => {
    const STORAGE_PREFIX = 'cv-maker-payment-status:';
    const ADMIN_POLL_INTERVAL = 10000;
    const FETCH_TIMEOUT_MS = 8000;

    function readStorage(key, fallback = null) {
        try {
            return window.sessionStorage.getItem(key) ?? fallback;
        } catch {
            return fallback;
        }
    }

    function writeStorage(key, value) {
        try {
            window.sessionStorage.setItem(key, value);
        } catch {
            // Status polling tetap berfungsi bila penyimpanan tab diblokir.
        }
    }

    async function fetchStatus(url) {
        const controller = typeof window.AbortController === 'function'
            ? new window.AbortController()
            : null;
        const timeout = controller
            ? window.setTimeout(() => controller.abort(), FETCH_TIMEOUT_MS)
            : null;
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: controller?.signal,
            });
            if (!response.ok) {
                return null;
            }
            return await response.json();
        } finally {
            if (timeout !== null) {
                window.clearTimeout(timeout);
            }
        }
    }

    async function requestPermission() {
        if (!('Notification' in window)) {
            return false;
        }
        if (Notification.permission === 'granted') {
            return true;
        }
        if (Notification.permission === 'denied') {
            return false;
        }
        return (await Notification.requestPermission()) === 'granted';
    }

    function notify(title, message) {
        if (!('Notification' in window) || Notification.permission !== 'granted') {
            return;
        }
        try {
            new Notification(title, {
                body: message,
                tag: 'cv-maker-payment',
            });
        } catch (error) {
            console.warn('Notifikasi browser tidak dapat ditampilkan.', error);
        }
    }

    let ownerPollInFlight = false;
    async function pollPaymentStatus(section) {
        const url = section.dataset.paymentStatusUrl;
        if (!url || ownerPollInFlight || document.visibilityState === 'hidden') {
            return;
        }
        ownerPollInFlight = true;
        try {
            const data = await fetchStatus(url);
            if (!data || typeof data !== 'object' || typeof data.status !== 'string') {
                return;
            }
            const key = STORAGE_PREFIX + url;
            const previous = readStorage(key, section.dataset.initialStatus);
            writeStorage(key, data.status);
            if (typeof data.listener_online === 'boolean') {
                section.dataset.listenerOnline = String(data.listener_online);
                const listenerStatus = section.querySelector('[data-listener-status]');
                if (listenerStatus) {
                    listenerStatus.textContent = data.listener_online
                        ? section.dataset.listenerOnlineMessage
                        : section.dataset.listenerOfflineMessage;
                }
                if (!data.listener_online) {
                    const fallback = section.querySelector('[data-manual-proof]');
                    if (fallback) {
                        fallback.open = true;
                    }
                }
            }
            const checkoutMessage = section.querySelector('[data-checkout-message]');
            if (checkoutMessage) {
                if (data.invoice_status === 'reported') {
                    checkoutMessage.textContent = section.dataset.listenerReportedMessage;
                } else if (data.status !== 'pending') {
                    checkoutMessage.textContent = section.dataset.listenerWaitingMessage;
                }
            }
            const expiresAt = Date.parse(typeof data.expires_at === 'string' ? data.expires_at : '');
            const invoiceExpired = Number.isFinite(expiresAt) && expiresAt <= Date.now();
            if (data.invoice_status === 'expired' || (data.invoice_status === 'reported' && invoiceExpired)) {
                const renewLink = section.querySelector('[data-invoice-renew]');
                if (renewLink) {
                    renewLink.classList.remove('hidden');
                    renewLink.classList.add('inline-flex');
                }
            }
            if (previous !== null && previous !== data.status && data.status === 'approved' && document.contains(section)) {
                notify(section.dataset.paymentStatusLabel, section.dataset.paymentStatusMessage);
                window.location.reload();
            }
        } catch (error) {
            console.warn('Status pembayaran tidak dapat diperiksa.', error);
        } finally {
            ownerPollInFlight = false;
        }
    }

    let adminPollInFlight = false;
    async function pollAdminStatus(section) {
        const url = section.dataset.adminPaymentStatusUrl;
        if (!url || adminPollInFlight) {
            return;
        }
        adminPollInFlight = true;
        try {
            const data = await fetchStatus(url);
            if (
                !data
                || typeof data !== 'object'
                || !Number.isInteger(data.pending_count)
                || data.pending_count < 0
            ) {
                return;
            }
            const key = STORAGE_PREFIX + 'admin:' + url;
            const storedCount = readStorage(key);
            const previous = storedCount === null ? data.pending_count : Number(storedCount);
            writeStorage(key, String(data.pending_count));
            if (!Number.isInteger(previous) || previous < 0) {
                return;
            }
            if (data.pending_count > previous) {
                const addedCount = data.pending_count - previous;
                const notice = section.querySelector('[data-admin-payment-notice]');
                if (notice) {
                    notice.textContent = section.dataset.adminNotificationLiveMessage.replace(
                        '{0}',
                        String(addedCount),
                    );
                    notice.hidden = false;
                    notice.classList.remove('hidden');
                }
                notify(
                    section.dataset.adminNotificationTitle,
                    section.dataset.adminNotificationMessage.replace('{0}', String(addedCount)),
                );
            }
        } catch (error) {
            console.warn('Antrean pembayaran tidak dapat diperiksa.', error);
        } finally {
            adminPollInFlight = false;
        }
    }

    async function prepareNotificationAccess() {
        if (!('Notification' in window)) {
            return;
        }
        if (Notification.permission !== 'default') {
            return;
        }
        const paymentSection = document.querySelector('[data-payment-status-url], [data-admin-payment-status-url]');
        if (!paymentSection || paymentSection.querySelector('[data-notification-opt-in]')) {
            return;
        }
        const optIn = document.createElement('button');
        optIn.type = 'button';
        optIn.className = 'mt-3 inline-flex min-h-10 items-center rounded-md border border-line px-3 text-sm font-semibold text-ink';
        optIn.textContent = paymentSection.dataset.notificationEnableLabel;
        optIn.setAttribute('aria-label', paymentSection.dataset.notificationEnableAria);
        optIn.dataset.notificationOptIn = 'true';
        optIn.addEventListener('click', async () => {
            await requestPermission();
            optIn.remove();
        }, { once: true });
        paymentSection.prepend(optIn);
    }

    function initializeCheckout(section) {
        if (section.dataset.paymentCheckoutReady === 'true') {
            return;
        }
        section.dataset.paymentCheckoutReady = 'true';

        const expiry = Date.parse(section.dataset.invoiceExpiresAt ?? '');
        const countdown = section.querySelector('[data-payment-countdown]');
        const updateCountdown = () => {
            if (!countdown || !Number.isFinite(expiry)) {
                return;
            }
            const remainingSeconds = Math.max(0, Math.floor((expiry - Date.now()) / 1000));
            const minutes = Math.floor(remainingSeconds / 60).toString().padStart(2, '0');
            const seconds = (remainingSeconds % 60).toString().padStart(2, '0');
            countdown.textContent = remainingSeconds > 0
                ? `${minutes}:${seconds}`
                : section.dataset.invoiceExpiredMessage;
            if (remainingSeconds === 0) {
                const renewLink = section.querySelector('[data-invoice-renew]');
                if (renewLink) {
                    renewLink.classList.remove('hidden');
                    renewLink.classList.add('inline-flex');
                }
            }
        };
        updateCountdown();
        if (countdown && Number.isFinite(expiry) && expiry > Date.now()) {
            const countdownTimer = window.setInterval(() => {
                if (!document.contains(section)) {
                    window.clearInterval(countdownTimer);
                    return;
                }
                updateCountdown();
            }, 1000);
        }

        section.querySelectorAll('[data-copy-amount]').forEach((button) => {
            button.addEventListener('click', async () => {
                const status = section.querySelector('[data-copy-status]');
                try {
                    if (!navigator.clipboard?.writeText) {
                        throw new Error('Clipboard API unavailable.');
                    }
                    await navigator.clipboard.writeText(button.dataset.copyAmount);
                    if (status) {
                        status.textContent = button.dataset.copySuccess;
                    }
                } catch {
                    if (status) {
                        status.textContent = button.dataset.copyFailure;
                    }
                }
            });
        });

        pollPaymentStatus(section);
        const statusTimer = window.setInterval(() => {
            if (!document.contains(section)) {
                window.clearInterval(statusTimer);
                return;
            }
            pollPaymentStatus(section);
        }, 5000);
    }

    function initializePage() {
        prepareNotificationAccess();
        const paymentSection = document.querySelector('[data-payment-status-url]');
        if (paymentSection) {
            initializeCheckout(paymentSection);
        }
        const adminSection = document.querySelector('[data-admin-payment-status-url]');
        if (adminSection && adminSection.dataset.adminPaymentStatusReady !== 'true') {
            adminSection.dataset.adminPaymentStatusReady = 'true';
            pollAdminStatus(adminSection);
            const adminTimer = window.setInterval(() => {
                if (!document.contains(adminSection)) {
                    window.clearInterval(adminTimer);
                    return;
                }
                pollAdminStatus(adminSection);
            }, ADMIN_POLL_INTERVAL);
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            initializePage();
        }
    });
    window.addEventListener('DOMContentLoaded', initializePage, { once: true });
    document.addEventListener('htmx:afterSettle', initializePage);
})();

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<section class="mx-auto max-w-3xl" data-reveal
    data-payment-status-url="<?= esc(url_to('cv-payment-status', $cvId), 'attr') ?>"
    data-payment-status-label="<?= esc(lang('Payments.approved_title'), 'attr') ?>"
    data-payment-status-message="<?= esc(lang('Payments.approved_description'), 'attr') ?>"
    data-listener-online-message="<?= esc(lang('Payments.listener_online'), 'attr') ?>"
    data-listener-offline-message="<?= esc(lang('Payments.listener_offline'), 'attr') ?>"
    data-listener-reported-message="<?= esc(lang('Payments.listener_reported'), 'attr') ?>"
    data-listener-waiting-message="<?= esc(lang('Payments.listener_waiting'), 'attr') ?>"
    data-invoice-expired-message="<?= esc(lang('Payments.invoice_expired'), 'attr') ?>"
    data-invoice-renew-label="<?= esc(lang('Payments.invoice_renew_action'), 'attr') ?>"
    data-notification-enable-label="<?= esc(lang('Payments.notification_enable'), 'attr') ?>"
    data-notification-enable-aria="<?= esc(lang('Payments.notification_enable_aria'), 'attr') ?>"
    data-initial-status="<?= esc($paid ? 'approved' : (string) ($payment['status'] ?? $invoice['status'] ?? 'unpaid'), 'attr') ?>"
    data-initial-paid="<?= $paid ? 'true' : 'false' ?>"
    <?php if (is_array($invoice) && is_string($invoice['expires_at'] ?? null)): ?>
        data-invoice-expires-at="<?= esc(\App\Libraries\Payments\PaymentClock::toIso8601($invoice['expires_at']), 'attr') ?>"
    <?php endif; ?>
    <?php if (is_array($invoice)): ?>
        data-listener-online="<?= $listenerOnline ? 'true' : 'false' ?>"
        data-invoice-status="<?= esc((string) ($invoice['status'] ?? ''), 'attr') ?>"
    <?php endif; ?>>
    <header class="border-b border-line pb-5">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-accent-900"><?= esc(lang('Payments.title')) ?></p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink"><?= esc(lang('Payments.title')) ?></h1>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-muted"><?= esc(lang('Payments.description')) ?></p>
    </header>

    <div class="mt-6 grid gap-6 md:grid-cols-[minmax(0,1fr)_17rem]">
        <div class="space-y-5">
            <?php if (is_string($invoiceError) && $invoiceError !== ''): ?>
                <p class="rounded-md border border-amber-700 bg-amber-50 p-4 text-sm leading-6 text-amber-900" role="alert"><?= esc($invoiceError) ?></p>
            <?php endif; ?>
            <?php if (($payment['status'] ?? null) === 'pending'): ?>
                <section class="rounded-md border border-amber-700 bg-amber-50 p-5" role="status">
                    <h2 class="font-semibold text-amber-900"><?= esc(lang('Payments.pending_title')) ?></h2>
                    <p class="mt-2 text-sm leading-6 text-amber-900"><?= esc(lang('Payments.pending_description')) ?></p>
                    <p class="mt-2 text-sm leading-6 text-amber-900" data-checkout-message aria-live="polite">
                        <?= esc(($invoice['status'] ?? null) === 'reported' ? lang('Payments.listener_reported') : '') ?>
                    </p>
                </section>
            <?php elseif ($paid): ?>
                <section class="rounded-md border border-green-700 bg-green-50 p-5" role="status">
                    <h2 class="font-semibold text-green-900"><?= esc(lang('Payments.approved_title')) ?></h2>
                    <p class="mt-2 text-sm leading-6 text-green-900"><?= esc(lang('Payments.approved_description')) ?></p>
                    <a class="mt-4 inline-flex min-h-11 items-center justify-center rounded-md bg-accent-700 px-4 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900" href="<?= esc($downloadUrl) ?>"><?= esc(lang('Payments.download_action')) ?></a>
                </section>
            <?php elseif (($invoice['status'] ?? null) === 'reported'): ?>
                <section class="rounded-md border border-amber-700 bg-amber-50 p-5" role="status" aria-live="polite">
                    <h2 class="font-semibold text-amber-900"><?= esc(lang('Payments.pending_title')) ?></h2>
                    <p class="mt-2 text-sm leading-6 text-amber-900" data-checkout-message><?= esc(lang('Payments.listener_reported')) ?></p>
                </section>
            <?php elseif (($invoice['status'] ?? null) === 'pending'): ?>
                <section class="rounded-md border border-line bg-paper p-5" role="status" aria-live="polite">
                    <h2 class="font-semibold text-ink"><?= esc(lang('Payments.invoice_amount_label')) ?></h2>
                    <?php
                    $formattedAmount = number_format((int) $invoice['total_amount'], 0, ',', '.');
                    $amountPrefix = substr($formattedAmount, 0, -3);
                    $amountSuffix = substr($formattedAmount, -3);
                    ?>
                    <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-ink">
                        <span>Rp <?= esc($amountPrefix) ?></span><span class="text-accent-900"><?= esc($amountSuffix) ?></span>
                    </p>
                    <p class="mt-1 text-xs text-muted"><?= esc(lang('Payments.invoice_code_label')) ?>: <?= esc(str_pad((string) $invoice['unique_code'], 3, '0', STR_PAD_LEFT)) ?></p>
                    <button class="mt-3 inline-flex min-h-10 items-center rounded-md border border-line px-3 text-sm font-semibold text-ink hover:bg-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700"
                        type="button" data-copy-amount="<?= esc((string) $invoice['total_amount'], 'attr') ?>"
                        data-copy-label="<?= esc(lang('Payments.invoice_copy_action'), 'attr') ?>"
                        data-copy-success="<?= esc(lang('Payments.invoice_copied'), 'attr') ?>"
                        data-copy-failure="<?= esc(lang('Payments.invoice_copy_failed'), 'attr') ?>">
                        <?= esc(lang('Payments.invoice_copy_action')) ?>
                    </button>
                    <p class="mt-3 text-sm text-muted" role="status" aria-live="polite" data-copy-status></p>
                    <p class="mt-3 text-sm text-muted">
                        <?= esc(lang('Payments.invoice_expiry')) ?>:
                        <time datetime="<?= esc(\App\Libraries\Payments\PaymentClock::toIso8601((string) $invoice['expires_at']), 'attr') ?>"><?= esc(\App\Libraries\Payments\PaymentClock::toJakartaDisplay((string) $invoice['expires_at'])) ?> <?= esc(lang('Payments.timezone_wib')) ?></time>
                    </p>
                    <p class="mt-1 text-sm font-medium text-ink">
                        <?= esc(lang('Payments.invoice_countdown')) ?>:
                        <span data-payment-countdown><?= esc(lang('Payments.invoice_expired')) ?></span>
                    </p>
                    <a class="mt-3 hidden min-h-10 items-center text-sm font-semibold text-accent-900 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700"
                        href="<?= esc(url_to('cv-payment', $cvId), 'attr') ?>" data-invoice-renew>
                        <?= esc(lang('Payments.invoice_renew_action')) ?>
                    </a>
                    <p class="mt-3 text-sm leading-6 text-muted" data-listener-status role="status" aria-live="polite">
                        <?= esc($listenerOnline ? lang('Payments.listener_online') : lang('Payments.listener_offline')) ?>
                    </p>
                    <p class="mt-2 text-sm text-muted" data-checkout-message><?= esc(lang('Payments.listener_waiting')) ?></p>
                </section>
            <?php endif; ?>

            <?php if (($payment['status'] ?? null) === 'rejected'): ?>
                <section class="rounded-md border border-red-700 bg-red-50 p-5" role="alert">
                    <h2 class="font-semibold text-red-900"><?= esc(lang('Payments.rejected_title')) ?></h2>
                    <p class="mt-2 text-sm leading-6 text-red-900"><?= esc(lang('Payments.rejected_description')) ?></p>
                    <?php if (is_string($payment['review_note'] ?? null) && $payment['review_note'] !== ''): ?>
                        <p class="mt-3 text-sm leading-6 text-red-900"><?= esc($payment['review_note']) ?></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($invoice === null && ! $paid): ?>
                <section class="rounded-md border border-line bg-paper p-5">
                    <p class="mt-4 text-sm leading-6 text-muted"><?= esc(lang('Payments.pay_instructions')) ?></p>
                    <?php if ($qrConfigured): ?>
                        <img class="mt-5 mx-auto size-64 max-w-full border border-line bg-white object-contain p-2" src="<?= esc($qrUrl) ?>" alt="<?= esc(lang('Payments.qr_image_alt')) ?>">
                    <?php else: ?>
                        <p class="mt-5 rounded-md border border-amber-700 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900" role="status"><?= esc(lang('Payments.qr_not_configured')) ?></p>
                    <?php endif; ?>
                </section>
            <?php elseif ($invoice !== null && ! $paid): ?>
                <section class="rounded-md border border-line bg-paper p-5">
                    <h2 class="text-lg font-semibold text-ink"><?= esc(lang('Payments.qr_image_alt')) ?></h2>
                    <p class="mt-2 text-sm leading-6 text-muted"><?= esc(lang('Payments.pay_instructions')) ?></p>
                    <?php if ($qrConfigured): ?>
                        <img class="mt-5 mx-auto size-64 max-w-full border border-line bg-white object-contain p-2" src="<?= esc($qrUrl) ?>" alt="<?= esc(lang('Payments.qr_image_alt')) ?>">
                    <?php else: ?>
                        <p class="mt-5 rounded-md border border-amber-700 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900" role="status"><?= esc(lang('Payments.qr_not_configured')) ?></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($qrConfigured && $invoice !== null && ($payment['status'] ?? null) !== 'pending' && ! $paid): ?>
                <details class="rounded-md border border-line bg-paper p-5" data-manual-proof <?= ! $listenerOnline || ($invoice['status'] ?? null) === 'reported' ? 'open' : '' ?>>
                    <summary class="cursor-pointer font-semibold text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700"><?= esc(lang('Payments.manual_fallback_title')) ?></summary>
                    <p class="mt-3 text-sm leading-6 text-muted"><?= esc(lang('Payments.manual_fallback_help')) ?></p>
                    <form action="<?= esc(same_origin_url((string) $uploadUrl)) ?>" method="post" enctype="multipart/form-data" class="mt-4">
                        <?= csrf_field() ?>
                        <label class="block text-sm font-semibold text-ink" for="payment-proof"><?= esc(lang('Payments.proof_label')) ?></label>
                        <input class="mt-2 block min-h-11 w-full rounded-md border border-line bg-canvas px-3 py-2 text-sm text-ink file:mr-3 file:rounded-sm file:border-0 file:bg-paper file:px-3 file:py-1.5 file:text-sm file:font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" id="payment-proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" required>
                        <p class="mt-2 text-xs leading-5 text-muted"><?= esc(lang('Payments.proof_help')) ?></p>
                        <button class="mt-4 inline-flex min-h-11 items-center justify-center rounded-md bg-accent-700 px-4 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900" type="submit"><?= esc(lang('Payments.proof_submit')) ?></button>
                    </form>
                </details>
            <?php endif; ?>
        </div>

        <aside class="h-fit rounded-md border border-line bg-canvas p-5">
            <h2 class="font-semibold text-ink"><?= esc(lang('Payments.title')) ?></h2>
            <p class="mt-2 wrap-break-word text-sm leading-6 text-muted"><?= esc($cvId) ?></p>
            <a class="mt-5 inline-flex min-h-10 items-center text-sm font-semibold text-accent-900 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc(url_to('cv-step', $cvId, 8)) ?>"><?= esc(lang('Payments.back_to_editor')) ?></a>
        </aside>
    </div>
</section>
<?= $this->endSection() ?>

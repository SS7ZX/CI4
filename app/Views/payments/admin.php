<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$matchedLogsByInvoice = [];
foreach ($matchedNotificationLogs as $notificationLog) {
    $matchedInvoiceId = $notificationLog['matched_invoice_id'] ?? null;
    if (is_string($matchedInvoiceId) && ! isset($matchedLogsByInvoice[$matchedInvoiceId])) {
        $matchedLogsByInvoice[$matchedInvoiceId] = $notificationLog;
    }
}
?>
<section class="mx-auto max-w-5xl" data-reveal
    data-admin-payment-status-url="<?= esc(url_to('cv-payment-admin-status'), 'attr') ?>"
    data-notification-enable-label="<?= esc(lang('Payments.notification_enable'), 'attr') ?>"
    data-notification-enable-aria="<?= esc(lang('Payments.notification_enable_aria'), 'attr') ?>"
    data-admin-notification-title="<?= esc(lang('Payments.admin_notification_title'), 'attr') ?>"
    data-admin-notification-message="<?= esc(lang('Payments.admin_notification_message', ['{0}']), 'attr') ?>"
    data-admin-notification-live-message="<?= esc(lang('Payments.admin_notification_live_message', ['{0}']), 'attr') ?>">
    <header class="border-b border-line pb-5">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-accent-900"><?= esc(lang('Payments.admin_title')) ?></p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink"><?= esc(lang('Payments.admin_title')) ?></h1>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-muted"><?= esc(lang('Payments.admin_description')) ?></p>
    </header>

    <section class="mt-6 grid gap-3 sm:grid-cols-3" aria-label="<?= esc(lang('Payments.admin_queue_summary')) ?>">
        <article class="rounded-md border border-line bg-paper p-4">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted"><?= esc(lang('Payments.admin_manual_queue')) ?></p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-ink"><?= esc((string) $pendingPaymentCount) ?></p>
        </article>
        <article class="rounded-md border border-line bg-paper p-4">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted"><?= esc(lang('Payments.admin_listener_queue')) ?></p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-ink"><?= esc((string) $reportedCandidateCount) ?></p>
        </article>
        <article class="rounded-md border border-line bg-paper p-4">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted"><?= esc(lang('Payments.admin_unmatched_queue')) ?></p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-ink"><?= esc((string) $unmatchedNotificationCount) ?></p>
        </article>
    </section>
    <p class="mt-4 hidden border-b border-line py-3 text-sm font-medium text-ink"
        role="status" aria-live="polite" data-admin-payment-notice hidden></p>

    <section class="mt-6 rounded-md border border-line bg-paper p-5">
        <h2 class="text-lg font-semibold text-ink"><?= esc(lang('Payments.qr_setup_title')) ?></h2>
        <?php if ($qrConfigured): ?>
            <img class="mt-4 size-56 border border-line bg-white object-contain p-2" src="<?= esc($qrUrl) ?>" alt="<?= esc(lang('Payments.qr_image_alt')) ?>">
        <?php endif; ?>
        <form action="<?= esc(same_origin_url((string) $qrUploadUrl)) ?>" method="post" enctype="multipart/form-data" class="mt-4 max-w-xl">
            <?= csrf_field() ?>
            <label class="block text-sm font-semibold text-ink" for="payment-qr"><?= esc(lang('Payments.qr_upload_label')) ?></label>
            <input class="mt-2 block min-h-11 w-full rounded-md border border-line bg-canvas px-3 py-2 text-sm text-ink file:mr-3 file:rounded-sm file:border-0 file:bg-paper file:px-3 file:py-1.5 file:text-sm file:font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" id="payment-qr" name="qr_image" type="file" accept="image/jpeg,image/png,image/webp" required>
            <p class="mt-2 text-xs leading-5 text-muted"><?= esc(lang('Payments.qr_setup_help')) ?></p>
            <button class="mt-4 inline-flex min-h-11 items-center justify-center rounded-md bg-accent-700 px-4 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900" type="submit"><?= esc(lang('Payments.qr_upload_action')) ?></button>
        </form>
    </section>

    <section class="mt-8">
        <h2 class="text-xl font-semibold tracking-tight text-ink"><?= esc(lang('Payments.admin_title')) ?></h2>
        <?php if ($pendingPayments === []): ?>
            <p class="mt-4 rounded-md border border-line bg-canvas p-5 text-sm text-muted" role="status"><?= esc(lang('Payments.admin_empty')) ?></p>
        <?php else: ?>
            <ul class="mt-4 space-y-4">
                <?php foreach ($pendingPayments as $payment): ?>
                    <li class="rounded-md border border-line bg-paper p-5">
                        <div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_14rem]">
                            <div>
                                <h3 class="font-semibold text-ink"><?= esc(lang('Payments.admin_payment_for')) ?>: <?= esc($payment['cv_title']) ?></h3>
                                <p class="mt-2 text-sm text-muted"><?= esc(lang('Payments.admin_user_id')) ?>: <?= esc((string) $payment['user_id']) ?></p>
                                <p class="mt-1 text-sm text-muted"><?= esc(lang('Payments.admin_amount')) ?>: <?= esc(lang('Payments.price_amount', [number_format((int) $payment['amount_idr'], 0, ',', '.')])) ?></p>
                                <a class="mt-3 inline-flex min-h-10 items-center text-sm font-semibold text-accent-900 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc($proofUrl((string) $payment['id'])) ?>" target="_blank" rel="noopener noreferrer"><?= esc(lang('Payments.admin_open_proof')) ?></a>
                            </div>
                            <div class="flex items-start justify-center">
                                <img class="max-h-56 max-w-full border border-line object-contain" src="<?= esc($proofUrl((string) $payment['id'])) ?>" alt="<?= esc(lang('Payments.admin_open_proof')) ?>">
                            </div>
                        </div>
                        <form action="<?= esc(same_origin_url((string) $reviewUrl((string) $payment['id']))) ?>" method="post" class="mt-5 border-t border-line pt-4">
                            <?= csrf_field() ?>
                            <label class="block text-sm font-semibold text-ink" for="review-note-<?= esc($payment['id'], 'attr') ?>"><?= esc(lang('Payments.admin_note_label')) ?></label>
                            <input class="mt-2 min-h-11 w-full rounded-md border border-line bg-canvas px-3 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" id="review-note-<?= esc($payment['id'], 'attr') ?>" name="review_note" type="text" maxlength="500" aria-describedby="review-help-<?= esc($payment['id'], 'attr') ?>">
                            <p class="mt-1 text-xs text-muted" id="review-help-<?= esc($payment['id'], 'attr') ?>"><?= esc(lang('Payments.admin_note_help')) ?></p>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <button class="inline-flex min-h-10 items-center rounded-md bg-accent-700 px-4 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900" type="submit" name="status" value="approved"><?= esc(lang('Payments.admin_approve')) ?></button>
                                <button class="inline-flex min-h-10 items-center rounded-md border border-red-700 px-4 text-sm font-semibold text-red-900 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700" type="submit" name="status" value="rejected"><?= esc(lang('Payments.admin_reject')) ?></button>
                            </div>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="mt-10 border-t border-line pt-8">
        <h2 class="text-xl font-semibold tracking-tight text-ink"><?= esc(lang('Payments.admin_candidate_title')) ?></h2>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-muted"><?= esc(lang('Payments.admin_candidate_help')) ?></p>
        <?php if ($reportedInvoices === []): ?>
            <p class="mt-4 rounded-md border border-line bg-canvas p-5 text-sm text-muted" role="status"><?= esc(lang('Payments.admin_candidate_empty')) ?></p>
        <?php else: ?>
            <ul class="mt-4 space-y-4">
                <?php foreach ($reportedInvoices as $invoice): ?>
                    <?php $notificationLog = $matchedLogsByInvoice[(string) $invoice['id']] ?? null; ?>
                    <li class="rounded-md border border-line bg-paper p-5">
                        <div class="grid gap-2 text-sm text-muted">
                            <p><span class="font-semibold text-ink"><?= esc(lang('Payments.admin_payment_for')) ?>:</span> <?= esc((string) $invoice['cv_title']) ?></p>
                            <p><span class="font-semibold text-ink"><?= esc(lang('Payments.admin_user_id')) ?>:</span> <?= esc((string) $invoice['user_id']) ?></p>
                            <p><span class="font-semibold text-ink"><?= esc(lang('Payments.admin_invoice_no')) ?>:</span> <?= esc((string) $invoice['invoice_no']) ?></p>
                            <p><span class="font-semibold text-ink"><?= esc(lang('Payments.admin_amount')) ?>:</span> <?= esc(lang('Payments.price_amount', [number_format((int) $invoice['total_amount'], 0, ',', '.')])) ?></p>
                            <p><span class="font-semibold text-ink"><?= esc(lang('Payments.invoice_code_label')) ?>:</span> <?= esc(str_pad((string) $invoice['unique_code'], 3, '0', STR_PAD_LEFT)) ?></p>
                            <?php if (is_array($notificationLog)): ?>
                                <?php if (is_string($notificationLog['title'] ?? null) && $notificationLog['title'] !== ''): ?>
                                    <p><span class="font-semibold text-ink"><?= esc(lang('Payments.admin_notification_title')) ?>:</span> <?= esc($notificationLog['title']) ?></p>
                                <?php endif; ?>
                                <?php if (is_string($notificationLog['created_at'] ?? null)): ?>
                                    <p><span class="font-semibold text-ink"><?= esc(lang('Payments.admin_notification_time')) ?>:</span> <time datetime="<?= esc(\App\Libraries\Payments\PaymentClock::toIso8601($notificationLog['created_at']), 'attr') ?>"><?= esc(\App\Libraries\Payments\PaymentClock::toJakartaDisplay($notificationLog['created_at'])) ?> <?= esc(lang('Payments.timezone_wib')) ?></time></p>
                                <?php endif; ?>
                                <p><span class="font-semibold text-ink"><?= esc(lang('Payments.admin_notification')) ?>:</span> <?= esc((string) $notificationLog['raw_message']) ?></p>
                            <?php endif; ?>
                            <?php if (is_string($invoice['proof_payment_id'] ?? null) && is_string($invoice['proof_path'] ?? null)): ?>
                                <a class="mt-2 inline-flex min-h-10 items-center text-sm font-semibold text-accent-900 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" href="<?= esc($proofUrl($invoice['proof_payment_id'])) ?>" target="_blank" rel="noopener noreferrer"><?= esc(lang('Payments.admin_open_proof')) ?></a>
                            <?php endif; ?>
                        </div>
                        <?php if (is_string($invoice['proof_payment_id'] ?? null) && is_string($invoice['proof_path'] ?? null)): ?>
                            <img class="mt-4 max-h-56 max-w-full border border-line object-contain" src="<?= esc($proofUrl($invoice['proof_payment_id'])) ?>" alt="<?= esc(lang('Payments.admin_open_proof')) ?>">
                        <?php endif; ?>
                        <form action="<?= esc(same_origin_url((string) url_to('cv-payment-invoice-review', (string) $invoice['id']))) ?>" method="post" class="mt-4 border-t border-line pt-4">
                            <?= csrf_field() ?>
                            <label class="block text-sm font-semibold text-ink" for="invoice-note-<?= esc((string) $invoice['id'], 'attr') ?>"><?= esc(lang('Payments.admin_note_label')) ?></label>
                            <input class="mt-2 min-h-11 w-full rounded-md border border-line bg-canvas px-3 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" id="invoice-note-<?= esc((string) $invoice['id'], 'attr') ?>" name="review_note" type="text" maxlength="500">
                            <label class="mt-4 flex items-start gap-3 text-sm leading-6 text-ink">
                                <input class="mt-1 size-4 accent-accent-700" type="checkbox" name="verify_dana" value="yes" required>
                                <span><?= esc(lang('Payments.admin_verify_dana')) ?></span>
                            </label>
                            <p class="mt-2 text-xs leading-5 text-muted"><?= esc(lang('Payments.admin_verify_note')) ?></p>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <button class="inline-flex min-h-10 items-center rounded-md bg-accent-700 px-4 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900" type="submit" name="status" value="approved"><?= esc(lang('Payments.admin_approve')) ?></button>
                                <button class="inline-flex min-h-10 items-center rounded-md border border-red-700 px-4 text-sm font-semibold text-red-900 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700" type="submit" name="status" value="rejected" formnovalidate><?= esc(lang('Payments.admin_reject')) ?></button>
                            </div>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="mt-10 border-t border-line pt-8">
        <h2 class="text-xl font-semibold tracking-tight text-ink"><?= esc(lang('Payments.admin_unmatched_title')) ?></h2>
        <?php if ($unmatchedNotifications === []): ?>
            <p class="mt-4 rounded-md border border-line bg-canvas p-5 text-sm text-muted" role="status"><?= esc(lang('Payments.admin_unmatched_empty')) ?></p>
        <?php else: ?>
            <ul class="mt-4 space-y-4">
                <?php foreach ($unmatchedNotifications as $notification): ?>
                    <li class="rounded-md border border-line bg-paper p-5">
                        <?php if (is_string($notification['created_at'] ?? null)): ?>
                            <p class="text-xs text-muted"><time datetime="<?= esc(\App\Libraries\Payments\PaymentClock::toIso8601($notification['created_at']), 'attr') ?>"><?= esc(\App\Libraries\Payments\PaymentClock::toJakartaDisplay($notification['created_at'])) ?> <?= esc(lang('Payments.timezone_wib')) ?></time></p>
                        <?php endif; ?>
                        <p class="text-sm font-semibold text-ink"><?= esc((string) ($notification['title'] ?? '')) ?></p>
                        <p class="mt-2 text-sm leading-6 text-muted"><?= esc((string) $notification['raw_message']) ?></p>
                        <p class="mt-2 text-sm text-muted"><?= esc(lang('Payments.admin_amount')) ?>: <?= esc(is_numeric($notification['parsed_amount'] ?? null) ? lang('Payments.price_amount', [number_format((int) $notification['parsed_amount'], 0, ',', '.')]) : '—') ?></p>
                        <form action="<?= esc(same_origin_url((string) url_to('cv-payment-notification-match', (string) $notification['id']))) ?>" method="post" class="mt-4 border-t border-line pt-4">
                            <?= csrf_field() ?>
                            <label class="block text-sm font-semibold text-ink" for="notification-invoice-<?= esc((string) $notification['id'], 'attr') ?>"><?= esc(lang('Payments.admin_match_invoice')) ?></label>
                            <select class="mt-2 min-h-11 w-full rounded-md border border-line bg-canvas px-3 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" id="notification-invoice-<?= esc((string) $notification['id'], 'attr') ?>" name="invoice_id" required>
                                <option value=""><?= esc(lang('Payments.admin_match_invoice')) ?></option>
                                <?php foreach ($invoiceMatchTargets as $target): ?>
                                    <option value="<?= esc((string) $target['id'], 'attr') ?>">
                                        <?= esc((string) $target['invoice_no']) ?> — <?= esc((string) $target['cv_title']) ?> — <?= esc(lang('Payments.price_amount', [number_format((int) $target['total_amount'], 0, ',', '.')])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="mt-2 text-xs leading-5 text-muted"><?= esc(lang('Payments.admin_verify_note')) ?></p>
                            <button class="mt-4 inline-flex min-h-10 items-center rounded-md border border-line px-4 text-sm font-semibold text-ink hover:bg-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" type="submit"><?= esc(lang('Payments.admin_match_invoice')) ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</section>
<?= $this->endSection() ?>

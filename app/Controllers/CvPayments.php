<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Payments\PaymentException;
use App\Libraries\Payments\PaymentClock;
use App\Services\CvPaymentService;
use App\Services\QrisInvoiceService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;

final class CvPayments extends BaseController
{
    public function checkout(string $cvId): string
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $payment = $payments->findForOwner($user->id, $cvId);
        $invoices = new QrisInvoiceService();
        $paid = $payments->hasPaid($user->id, $cvId);
        $invoiceError = null;
        if ($paid) {
            $invoice = ($payment['status'] ?? null) === 'approved'
                ? null
                : $invoices->findForOwner($user->id, $cvId);
        } else {
            try {
                $invoice = ($payment['status'] ?? null) === 'pending'
                    ? $invoices->findForOwner($user->id, $cvId)
                    : ($payments->hasQr() ? $invoices->getOrCreateInvoice($user->id, $cvId) : null);
            } catch (PaymentException $exception) {
                $invoice = null;
                $invoiceError = $exception->getMessage();
            }
        }

        return view('payments/checkout', [
            'title' => lang('Payments.title'),
            'cvId' => $cvId,
            'payment' => $payment,
            'invoice' => $invoice,
            'invoiceError' => $invoiceError,
            'paid' => $paid,
            'listenerOnline' => $invoices->isListenerOnline(),
            'priceIdr' => $invoice['total_amount'] ?? $payment['amount_idr'] ?? $payments->priceIdr(),
            'qrConfigured' => $payments->hasQr(),
            'qrUrl' => url_to('cv-payment-qr'),
            'uploadUrl' => url_to('cv-payment-submit', $cvId),
            'downloadUrl' => url_to('cv-download', $cvId),
        ]);
    }

    public function submit(string $cvId): ResponseInterface
    {
        $user = $this->currentUser();
        $proof = $this->request->getFile('proof');
        if ($proof === null) {
            return redirect()->to(url_to('cv-payment', $cvId))->with('error', lang('Payments.image_invalid'));
        }
        if (! service('throttler')->check('cv-payment-proof-' . $user->id, 5, 3600)) {
            return redirect()->to(url_to('cv-payment', $cvId))->with('error', lang('Payments.rate_limited'));
        }

        try {
            (new CvPaymentService())->submitProof($user->id, $cvId, $proof);
        } catch (PaymentException $exception) {
            return redirect()->to(url_to('cv-payment', $cvId))->with('error', $exception->getMessage());
        }

        return redirect()->to(url_to('cv-payment', $cvId))->with('success', lang('Payments.proof_submitted'));
    }

    public function qr(): ResponseInterface
    {
        $this->currentUser();
        $image = (new CvPaymentService())->readQr();

        return $this->response
            ->setHeader('Content-Type', $image['mime'])
            ->setHeader('Content-Disposition', 'inline; filename="payment-qr"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($image['contents']);
    }

    public function paymentStatus(string $cvId): ResponseInterface
    {
        $user = $this->currentUser();
        $payment = (new CvPaymentService())->findForOwner($user->id, $cvId);
        $payments = new CvPaymentService();
        $invoices = new QrisInvoiceService();
        $invoice = $invoices->findForOwner($user->id, $cvId);
        if (
            is_array($invoice)
            && in_array($invoice['status'], ['pending', 'reported'], true)
            && PaymentClock::toUnixTimestamp((string) $invoice['expires_at']) <= time()
        ) {
            $invoices->expireStaleInvoices();
            $invoice = $invoices->findForOwner($user->id, $cvId);
        }

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store')
            ->setContentType('application/json')
            ->setJSON([
                'status' => $payments->hasPaid($user->id, $cvId)
                    ? 'approved'
                    : (string) ($payment['status'] ?? $invoice['status'] ?? 'unpaid'),
                'invoice_status' => (string) ($invoice['status'] ?? ''),
                'amount_idr' => (int) ($invoice['total_amount'] ?? $payment['amount_idr'] ?? 0),
                'expires_at' => is_string($invoice['expires_at'] ?? null)
                    ? PaymentClock::toIso8601($invoice['expires_at'])
                    : '',
                'listener_online' => $invoices->isListenerOnline(),
            ]);
    }

    public function adminStatus(): ResponseInterface
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $this->requireAdmin($payments, $user);

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store')
            ->setContentType('application/json')
            ->setJSON([
                'pending_count' => $payments->pendingPaymentCount()
                    + (new QrisInvoiceService())->reportedCandidateCount(),
            ]);
    }

    public function danaWebhook(): ResponseInterface
    {
        $payments = new CvPaymentService();
        $config = $payments->danaConfig();
        if (! $config['enabled']) {
            return $this->response->setStatusCode(503)->setJSON(['ok' => false, 'message' => 'DANA belum diaktifkan']);
        }

        $rawBody = (string) $this->request->getBody();
        $signature = $config['signatureHeader'] !== ''
            ? (string) $this->request->getHeaderLine($config['signatureHeader'])
            : '';
        if (
            $config['webhookSecret'] === ''
            || $config['signatureHeader'] === ''
            || $signature === ''
        ) {
            log_message('warning', 'Callback DANA diterima tetapi konfigurasi tanda tangan belum lengkap.');
            return $this->response->setStatusCode(503)->setJSON(['ok' => false, 'message' => 'Konfigurasi callback belum lengkap']);
        }

        $expected = hash_hmac($config['signatureAlgorithm'], $rawBody, $config['webhookSecret']);
        if (! hash_equals($expected, $signature)) {
            log_message('warning', 'Callback DANA ditolak karena tanda tangan tidak valid.');
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }

        log_message('warning', 'Callback DANA bertanda tangan valid belum diproses karena integrasi pembayaran belum tersedia.');
        return $this->response->setStatusCode(503)->setJSON([
            'ok' => false,
            'message' => 'Callback belum dapat diproses; integrasi pembayaran belum tersedia.',
        ]);
    }

    public function admin(): string
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $this->requireAdmin($payments, $user);
        $invoices = new QrisInvoiceService();

        return view('payments/admin', [
            'title' => lang('Payments.admin_title'),
            'qrConfigured' => $payments->hasQr(),
            'qrUrl' => url_to('cv-payment-qr'),
            'qrUploadUrl' => url_to('cv-payment-qr-upload'),
            'pendingPayments' => $payments->pendingPayments(),
            'pendingPaymentCount' => $payments->pendingPaymentCount(),
            'reportedInvoices' => $invoices->reportedCandidates(),
            'reportedCandidateCount' => $invoices->reportedCandidateCount(),
            'matchedNotificationLogs' => $invoices->matchedNotificationLogs(),
            'unmatchedNotifications' => $invoices->unmatchedNotifications(),
            'unmatchedNotificationCount' => $invoices->unmatchedNotificationCount(),
            'invoiceMatchTargets' => $invoices->invoiceMatchTargets(),
            'proofUrl' => static fn (string $paymentId): string => url_to('cv-payment-proof', $paymentId),
            'reviewUrl' => static fn (string $paymentId): string => url_to('cv-payment-review', $paymentId),
        ]);
    }

    public function uploadQr(): ResponseInterface
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $this->requireAdmin($payments, $user);
        $image = $this->request->getFile('qr_image');
        if ($image === null) {
            return redirect()->to(url_to('cv-payment-admin'))->with('error', lang('Payments.image_invalid'));
        }

        try {
            $payments->storeQr($image);
        } catch (PaymentException $exception) {
            return redirect()->to(url_to('cv-payment-admin'))->with('error', $exception->getMessage());
        }

        return redirect()->to(url_to('cv-payment-admin'))->with('success', lang('Payments.qr_saved'));
    }

    public function proof(string $paymentId): ResponseInterface
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $this->requireAdmin($payments, $user);
        $payment = $payments->findForReviewWithCv($paymentId);
        if (! is_array($payment)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $image = $payments->readProof((string) $payment['proof_path']);

        return $this->response
            ->setHeader('Content-Type', $image['mime'])
            ->setHeader('Content-Disposition', 'inline; filename="payment-proof"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($image['contents']);
    }

    public function review(string $paymentId): ResponseInterface
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $this->requireAdmin($payments, $user);
        $status = (string) $this->request->getPost('status');
        $note = trim((string) $this->request->getPost('review_note'));
        if (! $payments->review($paymentId, $user->id, $status, $note)) {
            return redirect()->to(url_to('cv-payment-admin'))->with('error', lang('Payments.review_failed'));
        }

        return redirect()->to(url_to('cv-payment-admin'))->with('success', lang('Payments.review_saved'));
    }

    public function reviewInvoice(string $invoiceId): ResponseInterface
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $this->requireAdmin($payments, $user);
        $status = (string) $this->request->getPost('status');
        $note = trim((string) $this->request->getPost('review_note'));
        if ($status === 'approved' && $this->request->getPost('verify_dana') !== 'yes') {
            return redirect()->to(url_to('cv-payment-admin'))->with('error', lang('Payments.invoice_verify_required'));
        }

        if (! (new QrisInvoiceService())->reviewReportedInvoice($invoiceId, (int) $user->id, $status, $note)) {
            return redirect()->to(url_to('cv-payment-admin'))->with('error', lang('Payments.review_failed'));
        }

        return redirect()->to(url_to('cv-payment-admin'))->with('success', lang('Payments.review_saved'));
    }

    public function matchNotification(int $logId): ResponseInterface
    {
        $user = $this->currentUser();
        $payments = new CvPaymentService();
        $this->requireAdmin($payments, $user);
        $invoiceId = (string) $this->request->getPost('invoice_id');

        if (! (new QrisInvoiceService())->matchUnmatchedNotification($logId, $invoiceId)) {
            return redirect()->to(url_to('cv-payment-admin'))->with('error', lang('Payments.match_failed'));
        }

        return redirect()->to(url_to('cv-payment-admin'))->with('success', lang('Payments.match_saved'));
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $user;
    }

    private function requireAdmin(CvPaymentService $payments, User $user): void
    {
        if (! $payments->isAdmin((string) $user->email)) {
            throw PageNotFoundException::forPageNotFound();
        }
    }
}

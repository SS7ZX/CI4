<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Payments\PaymentException;
use App\Libraries\Payments\PaymentEmailNotifier;
use App\Libraries\Payments\PaymentDatabaseTransaction;
use App\Libraries\Payments\PaymentClock;
use App\Libraries\Payments\PaymentImageStorage;
use App\Libraries\Payments\PaymentNotifierInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use Config\CvPayments;
use Config\Demo;
use Throwable;

final class CvPaymentService
{
    private CvPayments $config;

    private PaymentImageStorage $storage;

    private CvService $cvs;

    private PaymentNotifierInterface $notifier;

    public function __construct(
        ?CvPayments $config = null,
        ?PaymentImageStorage $storage = null,
        ?CvService $cvs = null,
        ?PaymentNotifierInterface $notifier = null,
    ) {
        $this->config = $config ?? config('CvPayments');
        $this->storage = $storage ?? new PaymentImageStorage($this->config->storageDirectory);
        $this->cvs = $cvs ?? new CvService();
        $this->notifier = $notifier ?? new PaymentEmailNotifier($this->config);
    }

    public function priceIdr(): int
    {
        return $this->config->priceIdr;
    }

    /**
     * @return array{enabled: bool, environment: string, apiBaseUrl: string, merchantId: string,
     *     clientId: string, webhookSecret: string, signatureHeader: string, signatureAlgorithm: string}
     */
    public function danaConfig(): array
    {
        return [
            'enabled' => $this->config->danaEnabled,
            'environment' => $this->config->danaEnvironment,
            'apiBaseUrl' => $this->config->danaApiBaseUrl,
            'merchantId' => $this->config->danaMerchantId,
            'clientId' => $this->config->danaClientId,
            'webhookSecret' => $this->config->danaWebhookSecret,
            'signatureHeader' => $this->config->danaWebhookSignatureHeader,
            'signatureAlgorithm' => $this->config->danaWebhookSignatureAlgorithm,
        ];
    }

    public function isAdmin(string $email): bool
    {
        $normalizedEmail = strtolower(trim($email));

        return in_array($normalizedEmail, $this->config->adminEmails, true)
            || (
                config(Demo::class)->isLoginEnabled()
                && $normalizedEmail === DemoAccountService::ADMIN_EMAIL
            );
    }

    public function hasQr(): bool
    {
        return $this->storage->hasQr();
    }

    public function hasPaid(int $userId, string $cvId): bool
    {
        $database = db_connect();
        $manualApproval = $database->table('cv_download_payments')
            ->where('user_id', $userId)
            ->where('cv_id', $cvId)
            ->where('status', 'approved')
            ->countAllResults() > 0;
        if ($manualApproval) {
            return true;
        }

        return $database->table('qris_payment_invoices')
            ->where('user_id', $userId)
            ->where('cv_id', $cvId)
            ->where('status', 'approved')
            ->countAllResults() > 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForOwner(int $userId, string $cvId): ?array
    {
        if ($this->cvs->findOwned($userId, $cvId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return db_connect()->table('cv_download_payments')
            ->where('user_id', $userId)
            ->where('cv_id', $cvId)
            ->get()
            ->getRowArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function submitProof(int $userId, string $cvId, UploadedFile $file): array
    {
        $cv = $this->cvs->findOwned($userId, $cvId);
        if ($cv === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $this->storage->hasQr()) {
            throw new PaymentException(lang('Payments.qr_not_configured'));
        }

        $invoice = (new QrisInvoiceService($this->config, $this->cvs))->getOrCreateInvoice($userId, $cvId);
        if (! is_array($invoice) || ($invoice['status'] ?? null) === 'approved') {
            throw new PaymentException(lang('Payments.already_approved'));
        }

        $existing = $this->findForOwner($userId, $cvId);
        if (($existing['status'] ?? null) === 'approved') {
            throw new PaymentException(lang('Payments.already_approved'));
        }
        if (($existing['status'] ?? null) === 'pending') {
            throw new PaymentException(lang('Payments.already_pending'));
        }

        $proofPath = $this->storage->storeProof($file, $this->config->maxImageSizeBytes);
        $database = db_connect();

        try {
            PaymentDatabaseTransaction::begin($database);
            if ($database->DBDriver === 'Postgre') {
                $table = 'public.' . $database->protectIdentifiers(
                    $database->prefixTable('cv_download_payments'),
                    false,
                    true,
                );
                $existing = $database->query(
                    'SELECT * FROM ' . $table . ' WHERE user_id = ? AND cv_id = ? FOR UPDATE',
                    [$userId, $cvId],
                )->getRowArray();
            } else {
                $existing = $database->table('cv_download_payments')
                    ->where('user_id', $userId)
                    ->where('cv_id', $cvId)
                    ->get()
                    ->getRowArray();
            }

            if (($existing['status'] ?? null) === 'approved') {
                throw new PaymentException(lang('Payments.already_approved'));
            }
            if (($existing['status'] ?? null) === 'pending') {
                throw new PaymentException(lang('Payments.already_pending'));
            }

            $timestamp = date('Y-m-d H:i:s');
            $payment = [
                'user_id'           => $userId,
                'cv_id'             => $cvId,
                'invoice_id'        => $invoice['id'],
                'amount_idr'        => (int) $invoice['total_amount'],
                'status'            => 'pending',
                'proof_path'        => $proofPath,
                'reviewed_by'       => null,
                'review_note'       => null,
                'proof_uploaded_at' => $timestamp,
                'reviewed_at'       => null,
                'updated_at'        => $timestamp,
            ];

            if (is_array($existing)) {
                $database->table('cv_download_payments')
                    ->where('id', $existing['id'])
                    ->where('user_id', $userId)
                    ->where('cv_id', $cvId)
                    ->update($payment);
            } else {
                $database->table('cv_download_payments')->insert([
                    'id'         => $this->uuidV4(),
                    ...$payment,
                    'created_at' => $timestamp,
                ]);
            }

            PaymentDatabaseTransaction::commit($database);
        } catch (Throwable $exception) {
            $database->transRollback();
            try {
                $this->storage->deleteProof($proofPath);
            } catch (Throwable $cleanupException) {
                log_message('error', 'Bukti pembayaran gagal dibersihkan setelah transaksi gagal: {message}', [
                    'message' => $cleanupException->getMessage(),
                ]);
            }
            throw $exception;
        }

        if (is_array($existing) && is_string($existing['proof_path'] ?? null)) {
            try {
                $this->storage->deleteProof($existing['proof_path']);
            } catch (Throwable $exception) {
                log_message('warning', 'Bukti pembayaran lama tidak dapat dibersihkan: {message}', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $savedPayment = $this->findForOwner($userId, $cvId)
            ?? throw new PaymentException(lang('Payments.proof_submit_failed'));
        $this->notifier->notifyAdminsOfProof($cv->title, (int) $savedPayment['amount_idr']);

        return $savedPayment;
    }

    public function storeQr(UploadedFile $file): void
    {
        $this->storage->storeQr($file, $this->config->maxImageSizeBytes);
    }

    /**
     * @return array{contents: string, mime: string}
     */
    public function readQr(): array
    {
        return $this->storage->readQr();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pendingPayments(): array
    {
        return db_connect()->table('cv_download_payments')
            ->select('cv_download_payments.*, cvs.title AS cv_title')
            ->join('cvs', 'cvs.id = cv_download_payments.cv_id')
            ->where('cv_download_payments.status', 'pending')
            ->orderBy('cv_download_payments.created_at', 'ASC')
            ->limit(50)
            ->get()
            ->getResultArray();
    }

    public function pendingPaymentCount(): int
    {
        return db_connect()->table('cv_download_payments')
            ->where('status', 'pending')
            ->countAllResults();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForReviewWithCv(string $paymentId): ?array
    {
        return db_connect()->table('cv_download_payments')
            ->select('cv_download_payments.*, cvs.title AS cv_title')
            ->join('cvs', 'cvs.id = cv_download_payments.cv_id')
            ->where('cv_download_payments.id', $paymentId)
            ->get()
            ->getRowArray();
    }

    /**
     * @return array{contents: string, mime: string}
     */
    public function readProof(string $filename): array
    {
        return $this->storage->readProof($filename);
    }

    public function review(string $paymentId, int $reviewerId, string $status, string $note): bool
    {
        if (! in_array($status, ['approved', 'rejected'], true) || mb_strlen($note, 'UTF-8') > 500) {
            return false;
        }

        $database = db_connect();
        try {
            PaymentDatabaseTransaction::begin($database);
            \App\Libraries\Payments\PaymentDatabaseLock::acquire($database);
            if ($database->DBDriver === 'Postgre') {
                $paymentTable = 'public.' . $database->protectIdentifiers(
                    $database->prefixTable('cv_download_payments'),
                    false,
                    true,
                );
                $payment = $database->query(
                    'SELECT * FROM ' . $paymentTable . ' WHERE id = ? AND status = ? FOR UPDATE',
                    [$paymentId, 'pending'],
                )->getRowArray();
            } else {
                $payment = $database->table('cv_download_payments')
                    ->where('id', $paymentId)
                    ->where('status', 'pending')
                    ->get()
                    ->getRowArray();
            }
            if (! is_array($payment)) {
                $database->transRollback();
                return false;
            }

            $updated = $database->table('cv_download_payments')
                ->where('id', $paymentId)
                ->where('status', 'pending')
                ->update([
                    'status'      => $status,
                    'reviewed_by' => $reviewerId,
                    'review_note' => $note === '' ? null : $note,
                    'reviewed_at' => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
            if (! $updated || $database->affectedRows() !== 1 || $database->transStatus() === false) {
                $database->transRollback();
                return false;
            }

            $invoiceId = $payment['invoice_id'] ?? null;
            if (is_string($invoiceId) && $invoiceId !== '') {
                $now = PaymentClock::nowForDatabase($database);
                $database->table('qris_payment_invoices')
                    ->where('id', $invoiceId)
                    ->whereIn('status', ['pending', 'reported', 'expired'])
                    ->update([
                        'status' => $status,
                        'paid_at' => $status === 'approved' ? $now : null,
                        'verified_by' => 'ADMIN_' . $reviewerId,
                        'admin_note' => $note === '' ? null : $note,
                        'active_unique_code' => null,
                        'active_amount' => null,
                        'active_cv_id' => null,
                        'updated_at' => $now,
                    ]);
                if ($database->affectedRows() !== 1 || $database->transStatus() === false) {
                    $database->transRollback();

                    return false;
                }
            }
            PaymentDatabaseTransaction::commit($database);
        } catch (Throwable $exception) {
            $database->transRollback();
            throw $exception;
        }

        $payment = $this->findForReviewWithCv($paymentId);
        if (! is_array($payment)) {
            log_message('warning', 'Pembayaran telah diperbarui tetapi data hasil peninjauan tidak dapat dibaca kembali.');
            return true;
        }

        $payer = model(UserModel::class)->findById((int) $payment['user_id']);
        if ($payer instanceof User && is_string($payer->email) && $payer->email !== '') {
            $this->notifier->notifyPayerOfReview(
                $payer->email,
                (string) $payment['cv_title'],
                (int) $payment['amount_idr'],
                $status,
                $note === '' ? null : $note,
            );
        } else {
            log_message('warning', 'Email hasil pemeriksaan pembayaran tidak dikirim karena akun tidak memiliki alamat email.');
        }

        return true;
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}

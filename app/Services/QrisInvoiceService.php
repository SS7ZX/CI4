<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Payments\PaymentDatabaseLock;
use App\Libraries\Payments\PaymentDatabaseTransaction;
use App\Libraries\Payments\PaymentException;
use App\Libraries\Payments\PaymentClock;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\CvPayments;
use Throwable;

final class QrisInvoiceService
{
    private CvPayments $config;

    private CvService $cvs;

    public function __construct(?CvPayments $config = null, ?CvService $cvs = null)
    {
        $this->config = $config ?? config('CvPayments');
        $this->cvs = $cvs ?? new CvService();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOrCreateInvoice(int $userId, string $cvId): ?array
    {
        if ($this->cvs->findOwned($userId, $cvId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $database = db_connect();
        if ($database->table('cv_download_payments')
            ->where('user_id', $userId)
            ->where('cv_id', $cvId)
            ->where('status', 'approved')
            ->countAllResults() > 0) {
            return null;
        }

        PaymentDatabaseTransaction::begin($database);

        try {
            PaymentDatabaseLock::acquire($database);
            $now = PaymentClock::nowForDatabase($database);
            $this->releaseExpiredInvoices($database, $now);

            $approvedInvoice = $database->table('qris_payment_invoices')
                ->where('user_id', $userId)
                ->where('cv_id', $cvId)
                ->where('status', 'approved')
                ->orderBy('created_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if (is_array($approvedInvoice)) {
                PaymentDatabaseTransaction::commit($database);

                return $approvedInvoice;
            }

            $active = $database->table('qris_payment_invoices')
                ->where('active_cv_id', $cvId)
                ->where('expires_at >', $now)
                ->whereIn('status', ['pending', 'reported'])
                ->orderBy('created_at', 'DESC')
                ->get()
                ->getRowArray();
            if (is_array($active)) {
                PaymentDatabaseTransaction::commit($database);

                return $active;
            }

            $usedRows = $database->table('qris_payment_invoices')
                ->select('active_unique_code')
                ->where('active_amount IS NOT NULL', null, false)
                ->get()
                ->getResultArray();
            $usedCodes = [];
            foreach ($usedRows as $row) {
                $usedCodes[(int) $row['active_unique_code']] = true;
            }
            if (count($usedCodes) >= 999) {
                throw new PaymentException(lang('Payments.invoice_pool_exhausted'));
            }

            $start = random_int(1, 999);
            $uniqueCode = null;
            for ($offset = 0; $offset < 999; $offset++) {
                $candidate = (($start - 1 + $offset) % 999) + 1;
                if (! isset($usedCodes[$candidate])) {
                    $uniqueCode = $candidate;
                    break;
                }
            }
            if ($uniqueCode === null) {
                throw new PaymentException(lang('Payments.invoice_pool_exhausted'));
            }

            $invoice = [
                'id' => $this->uuidV4(),
                'invoice_no' => 'CV-' . gmdate('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(5))),
                'user_id' => $userId,
                'cv_id' => $cvId,
                'base_amount' => $this->config->qrisBaseAmount,
                'unique_code' => $uniqueCode,
                'active_unique_code' => $uniqueCode,
                'total_amount' => $this->config->qrisBaseAmount + $uniqueCode,
                'active_amount' => $this->config->qrisBaseAmount + $uniqueCode,
                'active_cv_id' => $cvId,
                'status' => 'pending',
                'expires_at' => PaymentClock::afterMinutesForDatabase($database, $this->config->qrisExpiryMinutes),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $database->table('qris_payment_invoices')->insert($invoice);

            PaymentDatabaseTransaction::commit($database);

            return $invoice;
        } catch (Throwable $exception) {
            $database->transRollback();
            throw $exception;
        }
    }

    public function isListenerOnline(): bool
    {
        $lastSeen = db_connect()->table('dana_listener_status')
            ->select('last_seen')
            ->where('id', 1)
            ->get()
            ->getRowArray();

        if (! is_array($lastSeen) || ! is_string($lastSeen['last_seen'] ?? null)) {
            return false;
        }

        $lastSeenAt = PaymentClock::toUnixTimestamp($lastSeen['last_seen']);
        $age = time() - $lastSeenAt;

        return $age >= 0 && $age <= 600;
    }

    public function expireStaleInvoices(): int
    {
        $database = db_connect();
        PaymentDatabaseTransaction::begin($database);

        try {
            PaymentDatabaseLock::acquire($database);
            $affected = $this->releaseExpiredInvoices($database, PaymentClock::nowForDatabase($database));
            PaymentDatabaseTransaction::commit($database);

            return $affected;
        } catch (Throwable $exception) {
            $database->transRollback();
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForOwner(int $userId, string $cvId): ?array
    {
        if ($this->cvs->findOwned($userId, $cvId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return db_connect()->table('qris_payment_invoices')
            ->where('user_id', $userId)
            ->where('cv_id', $cvId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reportedCandidates(): array
    {
        return db_connect()->table('qris_payment_invoices')
            ->select(
                'qris_payment_invoices.*, cvs.title AS cv_title,'
                . ' cv_download_payments.id AS proof_payment_id, cv_download_payments.proof_path AS proof_path',
            )
            ->join('cvs', 'cvs.id = qris_payment_invoices.cv_id')
            ->join('cv_download_payments', 'cv_download_payments.invoice_id = qris_payment_invoices.id', 'left')
            ->where('qris_payment_invoices.status', 'reported')
            ->orderBy('qris_payment_invoices.updated_at', 'ASC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function reportedCandidateCount(): int
    {
        return db_connect()->table('qris_payment_invoices')
            ->where('status', 'reported')
            ->countAllResults();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function unmatchedNotifications(): array
    {
        return db_connect()->table('dana_notification_logs')
            ->where('status', 'UNMATCHED')
            ->orderBy('created_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function unmatchedNotificationCount(): int
    {
        return db_connect()->table('dana_notification_logs')
            ->where('status', 'UNMATCHED')
            ->countAllResults();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function matchedNotificationLogs(): array
    {
        return db_connect()->table('dana_notification_logs')
            ->where('status', 'MATCHED')
            ->orderBy('created_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function invoiceMatchTargets(): array
    {
        return db_connect()->table('qris_payment_invoices')
            ->select('qris_payment_invoices.*, cvs.title AS cv_title')
            ->join('cvs', 'cvs.id = qris_payment_invoices.cv_id')
            ->whereIn('qris_payment_invoices.status', ['pending', 'reported', 'expired'])
            ->orderBy('qris_payment_invoices.created_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function reviewReportedInvoice(string $invoiceId, int $adminId, string $status, string $note = ''): bool
    {
        if (! in_array($status, ['approved', 'rejected'], true) || mb_strlen($note, 'UTF-8') > 500) {
            return false;
        }

        $database = db_connect();
        PaymentDatabaseTransaction::begin($database);

        try {
            PaymentDatabaseLock::acquire($database);
            $invoice = $this->lockedInvoice($invoiceId);
            if (! is_array($invoice) || $invoice['status'] !== 'reported') {
                $database->transRollback();

                return false;
            }
            $now = PaymentClock::nowForDatabase($database);
            $legacyNow = date('Y-m-d H:i:s');
            $database->table('qris_payment_invoices')
                ->where('id', $invoiceId)
                ->where('status', 'reported')
                ->update([
                    'status' => $status,
                    'paid_at' => $status === 'approved' ? $now : null,
                    'verified_by' => 'ADMIN_' . $adminId,
                    'admin_note' => $note === '' ? null : $note,
                    'active_unique_code' => null,
                    'active_amount' => null,
                    'active_cv_id' => null,
                    'updated_at' => $now,
                ]);
            if ($database->affectedRows() !== 1 || ! $database->transStatus()) {
                $database->transRollback();

                return false;
            }
            $database->table('cv_download_payments')
                ->where('invoice_id', $invoiceId)
                ->where('status', 'pending')
                ->update([
                    'status' => $status,
                    'reviewed_by' => $adminId,
                    'review_note' => $note === '' ? null : $note,
                    'reviewed_at' => $legacyNow,
                    'updated_at' => $legacyNow,
                ]);
            PaymentDatabaseTransaction::commit($database);

            return true;
        } catch (Throwable $exception) {
            $database->transRollback();
            throw $exception;
        }
    }

    public function matchUnmatchedNotification(int $logId, string $invoiceId): bool
    {
        $database = db_connect();
        PaymentDatabaseTransaction::begin($database);

        try {
            PaymentDatabaseLock::acquire($database);
            $log = $this->lockedNotification($logId);
            $invoice = $this->lockedInvoice($invoiceId);
            if (
                ! is_array($log)
                || $log['status'] !== 'UNMATCHED'
                || ! is_array($invoice)
                || ! in_array($invoice['status'], ['pending', 'reported', 'expired'], true)
            ) {
                $database->transRollback();

                return false;
            }

            $now = PaymentClock::nowForDatabase($database);
            $database->table('qris_payment_invoices')
                ->where('id', $invoiceId)
                ->update([
                    'status' => 'reported',
                    'updated_at' => $now,
                ]);
            $database->table('dana_notification_logs')
                ->where('id', $logId)
                ->where('status', 'UNMATCHED')
                ->update([
                    'status' => 'MATCHED',
                    'matched_invoice_id' => $invoiceId,
                ]);
            if ($database->affectedRows() !== 1 || ! $database->transStatus()) {
                $database->transRollback();

                return false;
            }
            PaymentDatabaseTransaction::commit($database);

            return true;
        } catch (Throwable $exception) {
            $database->transRollback();
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockedInvoice(string $invoiceId): ?array
    {
        $database = db_connect();
        $builder = $database->table('qris_payment_invoices')
            ->where('id', $invoiceId);

        if ($database->DBDriver === 'Postgre') {
            $table = 'public.' . $database->protectIdentifiers(
                $database->prefixTable('qris_payment_invoices'),
                false,
                true,
            );

            return $database->query(
                'SELECT * FROM ' . $table . ' WHERE id = ? FOR UPDATE',
                [$invoiceId],
            )->getRowArray();
        }

        return $builder->get()->getRowArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockedNotification(int $logId): ?array
    {
        $database = db_connect();
        $builder = $database->table('dana_notification_logs')
            ->where('id', $logId);

        if ($database->DBDriver === 'Postgre') {
            $table = 'public.' . $database->protectIdentifiers(
                $database->prefixTable('dana_notification_logs'),
                false,
                true,
            );

            return $database->query(
                'SELECT * FROM ' . $table . ' WHERE id = ? FOR UPDATE',
                [$logId],
            )->getRowArray();
        }

        return $builder->get()->getRowArray();
    }

    private function releaseExpiredInvoices(\CodeIgniter\Database\BaseConnection $database, string $now): int
    {
        $rows = $database->table('qris_payment_invoices')
            ->select('id, status')
            ->where('expires_at <=', $now)
            ->where('active_amount IS NOT NULL', null, false)
            ->whereIn('status', ['pending', 'reported'])
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $database->table('qris_payment_invoices')
                ->where('id', $row['id'])
                ->update([
                    'status' => $row['status'] === 'pending' ? 'expired' : 'reported',
                    'active_unique_code' => null,
                    'active_amount' => null,
                    'active_cv_id' => null,
                    'updated_at' => $now,
                ]);
        }

        return count($rows);
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}

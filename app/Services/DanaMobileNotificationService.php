<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Payments\PaymentDatabaseLock;
use App\Libraries\Payments\PaymentDatabaseTransaction;
use App\Libraries\Payments\PaymentClock;
use Config\CvPayments;
use RuntimeException;
use Throwable;

final class DanaMobileNotificationService
{
    private const MAX_BODY_BYTES = 8192;
    private const MAX_MESSAGE_LENGTH = 2048;
    private const ALLOWED_PACKAGES = ['id.dana.merchant', 'id.dana'];

    private CvPayments $config;

    public function __construct(?CvPayments $config = null)
    {
        $this->config = $config ?? config('CvPayments');
    }

    public function isConfigured(): bool
    {
        return strlen($this->config->danaMobileWebhookSecret) >= 32;
    }

    public function authorizes(string $incomingSecret): bool
    {
        return $this->isConfigured()
            && $incomingSecret !== ''
            && hash_equals($this->config->danaMobileWebhookSecret, $incomingSecret);
    }

    public function recordHeartbeat(string $deviceId, string $ipAddress): void
    {
        $database = db_connect();
        $table = $database->protectIdentifiers($database->prefixTable('dana_listener_status'));
        if ($database->DBDriver === 'Postgre') {
            $table = 'public.' . $database->protectIdentifiers(
                $database->prefixTable('dana_listener_status'),
                false,
                true,
            );
        }

        $deviceId = $this->cleanText($deviceId, 64);
        $ipAddress = $this->cleanText($ipAddress, 45);
        $result = $database->query(
            'INSERT INTO ' . $table
            . ' (id, device_id, last_seen, ip_address, updated_at)'
            . ' VALUES (1, ?, CURRENT_TIMESTAMP, ?, CURRENT_TIMESTAMP)'
            . ' ON CONFLICT (id) DO UPDATE SET'
            . ' device_id = EXCLUDED.device_id,'
            . ' last_seen = EXCLUDED.last_seen,'
            . ' ip_address = EXCLUDED.ip_address,'
            . ' updated_at = EXCLUDED.updated_at',
            [$deviceId === '' ? null : $deviceId, $ipAddress],
        );

        if ($result === false) {
            throw new RuntimeException('Listener heartbeat could not be persisted.');
        }
    }

    /**
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function receive(string $rawBody, string $incomingSecret, string $deviceId, string $ipAddress): array
    {
        if (! $this->isConfigured()) {
            return ['http_status' => 503, 'body' => ['status' => 'webhook_not_configured']];
        }
        if (! $this->authorizes($incomingSecret)) {
            $this->writeLog(null, null, null, '', null, null, null, 'INVALID_AUTH', $ipAddress);

            return ['http_status' => 401, 'body' => ['status' => 'unauthorized']];
        }

        $payloadHash = hash('sha256', $rawBody);
        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            $this->writeLog(null, null, null, '', null, $payloadHash, null, 'INVALID_PAYLOAD', $ipAddress);

            return ['http_status' => 413, 'body' => ['status' => 'payload_too_large']];
        }

        try {
            $payload = json_decode($rawBody, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->writeLog(null, null, null, '', null, $payloadHash, null, 'INVALID_PAYLOAD', $ipAddress);

            return ['http_status' => 400, 'body' => ['status' => 'invalid_payload']];
        }
        if (! is_array($payload) || ! is_string($payload['message'] ?? null) || trim($payload['message']) === '') {
            $this->writeLog(null, null, null, '', null, $payloadHash, null, 'INVALID_PAYLOAD', $ipAddress);

            return ['http_status' => 400, 'body' => ['status' => 'invalid_payload']];
        }

        $deviceId = $this->cleanText($deviceId, 64);
        $packageName = $this->cleanText(is_string($payload['package_name'] ?? null) ? $payload['package_name'] : '', 100);
        $title = $this->cleanText(is_string($payload['title'] ?? null) ? $payload['title'] : '', 255);
        $message = $this->cleanText($payload['message'], self::MAX_MESSAGE_LENGTH);

        if (! in_array($packageName, self::ALLOWED_PACKAGES, true)) {
            $this->writeLog($deviceId, $packageName, $title, $message, null, $payloadHash, null, 'IGNORED_PACKAGE', $ipAddress);

            return ['http_status' => 200, 'body' => ['status' => 'ignored_package']];
        }
        if (! $this->isIncomingPaymentIntent($title . ' ' . $message)) {
            $this->writeLog($deviceId, $packageName, $title, $message, null, $payloadHash, null, 'IGNORED_INTENT', $ipAddress);

            return ['http_status' => 200, 'body' => ['status' => 'ignored_intent']];
        }

        $parsed = $this->extractRupiahAmount($message);
        if ($parsed === null) {
            $this->writeLog($deviceId, $packageName, $title, $message, null, $payloadHash, null, 'IGNORED_NO_AMOUNT', $ipAddress);

            return ['http_status' => 200, 'body' => ['status' => 'ignored_no_amount']];
        }

        $database = db_connect();

        try {
            PaymentDatabaseTransaction::begin($database);
            PaymentDatabaseLock::acquire($database);
            $duplicate = $database->table('dana_notification_logs')
                ->where('payload_hash', $payloadHash)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            if (is_array($duplicate)) {
                $this->writeLog(
                    $deviceId,
                    $packageName,
                    $title,
                    $message,
                    $parsed,
                    $payloadHash,
                    is_string($duplicate['matched_invoice_id'] ?? null) ? $duplicate['matched_invoice_id'] : null,
                    'DUPLICATE',
                    $ipAddress,
                );
                PaymentDatabaseTransaction::commit($database);

                return ['http_status' => 200, 'body' => ['status' => 'duplicate']];
            }

            $invoice = $this->findMatchingInvoice($parsed);
            if (! is_array($invoice)) {
                $this->writeLog(
                    $deviceId,
                    $packageName,
                    $title,
                    $message,
                    $parsed,
                    $payloadHash,
                    null,
                    'UNMATCHED',
                    $ipAddress,
                );
                PaymentDatabaseTransaction::commit($database);

                return ['http_status' => 200, 'body' => ['status' => 'unmatched']];
            }

            $now = PaymentClock::nowForDatabase($database);
            $database->table('qris_payment_invoices')
                ->where('id', $invoice['id'])
                ->where('status', 'pending')
                ->update(['status' => 'reported', 'updated_at' => $now]);
            if ($database->affectedRows() !== 1) {
                throw new \RuntimeException('Invoice state changed while processing a notification.');
            }
            $this->writeLog(
                $deviceId,
                $packageName,
                $title,
                $message,
                $parsed,
                $payloadHash,
                (string) $invoice['id'],
                'MATCHED',
                $ipAddress,
            );
            PaymentDatabaseTransaction::commit($database);

            return [
                'http_status' => 200,
                'body' => [
                    'status' => 'candidate_for_review',
                    'invoice_no' => (string) $invoice['invoice_no'],
                ],
            ];
        } catch (Throwable $exception) {
            $database->transRollback();
            log_message('error', 'DANA mobile notification processing failed ({exception}).', [
                'exception' => $exception::class,
            ]);

            return ['http_status' => 500, 'body' => ['status' => 'processing_error']];
        }
    }

    public function extractRupiahAmount(string $text): ?int
    {
        $matched = preg_match(
            '/(?<![\p{L}\d])(?:Rp\.?|IDR)\s*([0-9]{1,3}(?:[.,][0-9]{3})+|[0-9]+)(?:[.,]([0-9]{2}))?(?![\d])/iu',
            $text,
            $matches,
        );
        if ($matched !== 1 || (($matches[2] ?? '') !== '' && $matches[2] !== '00')) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $matches[1]);
        if (! is_string($digits) || $digits === '') {
            return null;
        }
        $amount = filter_var($digits, FILTER_VALIDATE_INT);

        return is_int($amount) && $amount > 0 ? $amount : null;
    }

    private function isIncomingPaymentIntent(string $text): bool
    {
        if (preg_match('/\b(berhasil\s+dikirim|transfer\s+ke|kirim\s+uang|cashback|voucher|promo|diskon|refund|pengembalian)\b/iu', $text) === 1) {
            return false;
        }

        return preg_match('/\b(diterima|masuk|pembayaran\s+qris|berhasil\s+dibayar)\b/iu', $text) === 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findMatchingInvoice(int $amount): ?array
    {
        $database = db_connect();
        $now = PaymentClock::nowForDatabase($database);
        if ($database->DBDriver === 'Postgre') {
            $table = 'public.' . $database->protectIdentifiers(
                $database->prefixTable('qris_payment_invoices'),
                false,
                true,
            );

            return $database->query(
                'SELECT * FROM ' . $table
                . ' WHERE active_amount = ? AND status = ? AND expires_at > ?'
                . ' ORDER BY created_at ASC LIMIT 1 FOR UPDATE',
                [$amount, 'pending', $now],
            )->getRowArray();
        }

        return $database->table('qris_payment_invoices')
            ->where('active_amount', $amount)
            ->where('status', 'pending')
            ->where('expires_at >', $now)
            ->orderBy('created_at', 'ASC')
            ->get(1)
            ->getRowArray();
    }

    private function writeLog(
        ?string $deviceId,
        ?string $packageName,
        ?string $title,
        string $message,
        ?int $parsedAmount,
        ?string $payloadHash,
        ?string $matchedInvoiceId,
        string $status,
        string $ipAddress,
    ): void {
        db_connect()->table('dana_notification_logs')->insert([
            'device_id' => $deviceId,
            'package_name' => $packageName,
            'title' => $title,
            'raw_message' => mb_substr($message, 0, self::MAX_MESSAGE_LENGTH, 'UTF-8'),
            'parsed_amount' => $parsedAmount,
            'matched_invoice_id' => $matchedInvoiceId,
            'payload_hash' => $payloadHash,
            'status' => $status,
            'ip_address' => $this->cleanText($ipAddress, 45),
            'created_at' => PaymentClock::nowForDatabase(db_connect()),
        ]);
    }

    private function cleanText(string $value, int $maxLength): string
    {
        $withoutControls = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);

        return mb_substr(is_string($withoutControls) ? $withoutControls : '', 0, $maxLength, 'UTF-8');
    }
}

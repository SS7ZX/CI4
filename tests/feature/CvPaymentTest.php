<?php

declare(strict_types=1);

use App\Database\Migrations\AddDanaPaymentIntegration;
use App\Database\Migrations\AddDurableDanaListenerStatus;
use App\Database\Migrations\AddQrisNotificationReconciliation;
use App\Libraries\Payments\PaymentClock;
use App\Libraries\Payments\PaymentImageStorage;
use App\Libraries\Payments\PaymentNotifierInterface;
use App\Services\CvBuilderService;
use App\Services\CvPaymentService;
use App\Services\DanaMobileNotificationService;
use App\Services\QrisInvoiceService;
use App\Services\CvService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\CvPayments;

/**
 * @internal
 */
final class CvPaymentTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = ['CodeIgniter\\Settings', 'CodeIgniter\\Shield', 'App'];

    public function testDanaWebhookFailsClosedWhenProviderIsDisabled(): void
    {
        $response = $this->post('/webhooks/dana', [
            'merchantId' => 'sandbox',
            'status' => 'PAID',
        ]);

        $response->assertStatus(503);
        $response->assertJSONFragment(['ok' => false]);
    }

    public function testQrisReconciliationMigrationRollsBackAndRestoresItsSchemaOnSqlite(): void
    {
        $database = db_connect();
        $migration = new AddQrisNotificationReconciliation();
        $statusMigration = new AddDurableDanaListenerStatus();

        $this->assertTrue($database->tableExists('qris_payment_invoices'));
        $this->assertTrue($database->tableExists('dana_notification_logs'));
        $this->assertTrue($database->tableExists('dana_listener_status'));
        $migration->up();
        $migration->up();
        $statusMigration->up();
        $statusMigration->up();
        $this->assertContains('invoice_id', $database->getFieldNames('cv_download_payments'));
        $statusMigration->down();
        $statusMigration->down();
        $migration->down();
        $migration->down();

        try {
            $this->assertFalse($database->tableExists('qris_payment_invoices'));
            $this->assertFalse($database->tableExists('dana_notification_logs'));
            $this->assertFalse($database->tableExists('dana_listener_status'));
            $this->assertNotContains('invoice_id', $database->getFieldNames('cv_download_payments'));
        } finally {
            $migration->up();
            $statusMigration->up();
        }
    }

    public function testExpiredQrisInvoiceReleasesItsUniqueSlotsAndCanBeReissued(): void
    {
        $userId = $this->createUser('invoice-expiry@example.test', 'invoice-expiry');
        $cvId = (new CvService())->create($userId, 'Tagihan kedaluwarsa');
        $invoices = new QrisInvoiceService();
        $invoice = $invoices->getOrCreateInvoice($userId, $cvId);
        $this->assertIsArray($invoice);

        db_connect()->table('qris_payment_invoices')
            ->where('id', $invoice['id'])
            ->update(['expires_at' => gmdate('Y-m-d H:i:s', time() - 60)]);

        $this->assertSame(1, $invoices->expireStaleInvoices());
        $expired = db_connect()->table('qris_payment_invoices')
            ->where('id', $invoice['id'])
            ->get()
            ->getRowArray();
        $this->assertSame('expired', $expired['status']);
        $this->assertNull($expired['active_unique_code']);
        $this->assertNull($expired['active_amount']);
        $this->assertNull($expired['active_cv_id']);

        $replacement = $invoices->getOrCreateInvoice($userId, $cvId);
        $this->assertIsArray($replacement);
        $this->assertNotSame($invoice['id'], $replacement['id']);
    }

    public function testPaymentClockSerializesExplicitUtcAndJakartaDisplayTimes(): void
    {
        $this->assertSame(
            '2026-12-13T22:00:00Z',
            PaymentClock::toIso8601('2026-12-13 22:00:00'),
        );
        $this->assertSame(
            '14/12/2026 05:00',
            PaymentClock::toJakartaDisplay('2026-12-13 22:00:00+00:00'),
        );
    }

    public function testQrisInvoiceCodesAreUniqueAndActiveInvoiceIsReused(): void
    {
        $firstUserId = $this->createUser('invoice-first@example.test', 'invoice-first');
        $secondUserId = $this->createUser('invoice-second@example.test', 'invoice-second');
        $cvs = new CvService();
        $firstCvId = $cvs->create($firstUserId, 'Tagihan pertama');
        $secondCvId = $cvs->create($secondUserId, 'Tagihan kedua');
        $invoices = new QrisInvoiceService();

        $first = $invoices->getOrCreateInvoice($firstUserId, $firstCvId);
        $reused = $invoices->getOrCreateInvoice($firstUserId, $firstCvId);
        $second = $invoices->getOrCreateInvoice($secondUserId, $secondCvId);

        $this->assertIsArray($first);
        $this->assertIsArray($reused);
        $this->assertIsArray($second);
        $this->assertSame($first['id'], $reused['id']);
        $this->assertGreaterThanOrEqual(1, (int) $first['unique_code']);
        $this->assertLessThanOrEqual(999, (int) $first['unique_code']);
        $this->assertSame(15000 + (int) $first['unique_code'], (int) $first['total_amount']);
        $this->assertNotSame((int) $first['unique_code'], (int) $second['unique_code']);
        $this->assertNotSame((int) $first['total_amount'], (int) $second['total_amount']);
        $this->assertGreaterThan(time(), PaymentClock::toUnixTimestamp((string) $first['expires_at']));
    }

    public function testDanaNotificationIsIdempotentlyRecordedAsCandidateButCannotUnlockDownload(): void
    {
        $userId = $this->createUser('listener-owner@example.test', 'listener-owner');
        $adminId = $this->createUser('listener-admin@example.test', 'listener-admin');
        $cvId = (new CvService())->create($userId, 'CV dengan pembayaran listener');
        $invoice = (new QrisInvoiceService())->getOrCreateInvoice($userId, $cvId);
        $this->assertIsArray($invoice);

        $config = config(CvPayments::class);
        $original = [$config->danaMobileWebhookSecret, $config->adminEmails];
        $config->danaMobileWebhookSecret = str_repeat('a', 64);
        $config->adminEmails = ['listener-admin@example.test'];
        $amount = number_format((int) $invoice['total_amount'], 0, ',', '.');
        $body = json_encode([
            'package_name' => 'id.dana.merchant',
            'title' => 'Pembayaran QRIS berhasil',
            'message' => 'Pembayaran QRIS diterima Rp ' . $amount,
        ], JSON_THROW_ON_ERROR);

        try {
            $headers = [
                'X-Webhook-Secret' => $config->danaMobileWebhookSecret,
                'X-Device-ID' => 'test-device',
                'Content-Type' => 'application/json',
            ];
            $heartbeat = $this->withHeaders($headers)->withBody('{}')->post('/api/webhooks/dana-mobile/heartbeat');
            $heartbeat->assertStatus(200);
            $heartbeat->assertJSONFragment(['status' => 'alive']);
            cache()->delete('dana_listener_last_seen');
            $this->assertTrue((new QrisInvoiceService())->isListenerOnline());
            $this->assertSame(
                'test-device',
                db_connect()->table('dana_listener_status')->where('id', 1)->get()->getRowArray()['device_id'],
            );

            $matched = $this->withHeaders($headers)->withBody($body)->post('/api/webhooks/dana-mobile');
            $matched->assertStatus(200);
            $matched->assertJSONFragment(['status' => 'candidate_for_review']);
            $this->assertFalse((new CvPaymentService())->hasPaid($userId, $cvId));
            $this->assertSame(
                'reported',
                db_connect()->table('qris_payment_invoices')->where('id', $invoice['id'])->get()->getRowArray()['status'],
            );

            $duplicate = $this->withHeaders($headers)->withBody($body)->post('/api/webhooks/dana-mobile');
            $duplicate->assertStatus(200);
            $duplicate->assertJSONFragment(['status' => 'duplicate']);
            $this->assertSame(1, db_connect()->table('dana_notification_logs')->where('status', 'MATCHED')->countAllResults());
            $this->assertSame(1, db_connect()->table('dana_notification_logs')->where('status', 'DUPLICATE')->countAllResults());

            auth()->loginById($adminId);
            $this->withSession($_SESSION);
            $blockedApproval = $this->post('/dashboard/payments/admin/invoice/' . $invoice['id'] . '/review', [
                'status' => 'approved',
                'csrf_test_name' => csrf_hash(),
            ]);
            $blockedApproval->assertRedirect();
            $this->assertFalse((new CvPaymentService())->hasPaid($userId, $cvId));

            $this->withSession($_SESSION);
            $approved = $this->post('/dashboard/payments/admin/invoice/' . $invoice['id'] . '/review', [
                'status' => 'approved',
                'verify_dana' => 'yes',
                'csrf_test_name' => csrf_hash(),
            ]);
            $approved->assertRedirect();
            $this->assertTrue((new CvPaymentService())->hasPaid($userId, $cvId));
        } finally {
            [$config->danaMobileWebhookSecret, $config->adminEmails] = $original;
            cache()->delete('dana_listener_last_seen');
            auth()->logout();
        }
    }

    public function testReportedCandidateMessageRemainsVisibleWhenManualProofIsPending(): void
    {
        $userId = $this->createUser('reported-with-proof@example.test', 'reported-with-proof');
        $cvId = (new CvService())->create($userId, 'CV dengan bukti manual dan kandidat');
        $invoice = (new QrisInvoiceService())->getOrCreateInvoice($userId, $cvId);
        $this->assertIsArray($invoice);

        $now = date('Y-m-d H:i:s');
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $paymentId = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        db_connect()->table('qris_payment_invoices')
            ->where('id', $invoice['id'])
            ->update(['status' => 'reported']);
        db_connect()->table('cv_download_payments')->insert([
            'id' => $paymentId,
            'user_id' => $userId,
            'cv_id' => $cvId,
            'invoice_id' => $invoice['id'],
            'amount_idr' => (int) $invoice['total_amount'],
            'status' => 'pending',
            'proof_path' => 'synthetic-proof.png',
            'reviewed_by' => null,
            'review_note' => null,
            'proof_uploaded_at' => $now,
            'reviewed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        auth()->loginById($userId);
        $this->withSession($_SESSION);

        try {
            $checkout = $this->get('/dashboard/cv/' . $cvId . '/payment');

            $checkout->assertOK();
            $checkout->assertSee(lang('Payments.pending_description'));
            $checkout->assertSee(lang('Payments.listener_reported'));
            $this->assertFalse((new CvPaymentService())->hasPaid($userId, $cvId));
        } finally {
            auth()->logout();
        }
    }

    public function testDanaNotificationRejectsSpoofedIntentAndUnmatchedAmountAndParsesRupiah(): void
    {
        $config = config(CvPayments::class);
        $originalSecret = $config->danaMobileWebhookSecret;
        $config->danaMobileWebhookSecret = str_repeat('b', 64);
        $service = new DanaMobileNotificationService($config);

        try {
            $this->assertSame(15142, $service->extractRupiahAmount('Rp15.142'));
            $this->assertSame(15142, $service->extractRupiahAmount('Rp 15.142,00'));
            $this->assertSame(15142, $service->extractRupiahAmount('IDR 15,142'));
            $this->assertNull($service->extractRupiahAmount('Rp 15.142,50'));

            $outgoingBody = json_encode([
                'package_name' => 'id.dana',
                'title' => 'Transfer berhasil',
                'message' => 'Berhasil dikirim ke tujuan Rp 15.142',
            ], JSON_THROW_ON_ERROR);
            $outgoing = $service->receive($outgoingBody, $config->danaMobileWebhookSecret, 'test-device', '127.0.0.1');
            $this->assertSame(200, $outgoing['http_status']);
            $this->assertSame('ignored_intent', $outgoing['body']['status']);

            $unmatchedUserId = $this->createUser('listener-unmatched@example.test', 'listener-unmatched');
            $unmatchedCvId = (new CvService())->create($unmatchedUserId, 'CV nominal salah');
            $unmatchedInvoice = (new QrisInvoiceService())->getOrCreateInvoice($unmatchedUserId, $unmatchedCvId);
            $this->assertIsArray($unmatchedInvoice);
            $wrongAmountBody = json_encode([
                'package_name' => 'id.dana.merchant',
                'title' => 'Pembayaran QRIS diterima',
                'message' => 'Uang masuk Rp 15.000',
            ], JSON_THROW_ON_ERROR);
            $unmatched = $service->receive($wrongAmountBody, $config->danaMobileWebhookSecret, 'test-device', '127.0.0.1');
            $this->assertSame('unmatched', $unmatched['body']['status']);
            $unmatchedLog = db_connect()->table('dana_notification_logs')->where('status', 'UNMATCHED')->get()->getRowArray();
            $this->assertSame(15000, (int) $unmatchedLog['parsed_amount']);
            $this->assertTrue((new QrisInvoiceService())->matchUnmatchedNotification((int) $unmatchedLog['id'], (string) $unmatchedInvoice['id']));
            $this->assertSame(
                'reported',
                db_connect()->table('qris_payment_invoices')->where('id', $unmatchedInvoice['id'])->get()->getRowArray()['status'],
            );
            $this->assertFalse((new CvPaymentService())->hasPaid($unmatchedUserId, $unmatchedCvId));

            $unauthorized = $service->receive($wrongAmountBody, 'wrong-secret', 'test-device', '127.0.0.1');
            $this->assertSame(401, $unauthorized['http_status']);
            $this->assertSame(1, db_connect()->table('dana_notification_logs')->where('status', 'INVALID_AUTH')->countAllResults());
        } finally {
            $config->danaMobileWebhookSecret = $originalSecret;
        }
    }

    public function testDanaWebhookDoesNotAcknowledgeAnUnhandledValidEvent(): void
    {
        $config = config(CvPayments::class);
        $original = [
            $config->danaEnabled,
            $config->danaWebhookSecret,
            $config->danaWebhookSignatureHeader,
            $config->danaWebhookSignatureAlgorithm,
        ];
        $config->danaEnabled = true;
        $config->danaWebhookSecret = 'test-only-secret';
        $config->danaWebhookSignatureHeader = 'X-Dana-Signature';
        $config->danaWebhookSignatureAlgorithm = 'sha256';
        $body = '{"event":"payment.completed"}';

        try {
            $response = $this->withHeaders([
                'X-Dana-Signature' => hash_hmac('sha256', $body, 'test-only-secret'),
            ])->withBody($body)->post('/webhooks/dana');

            $response->assertStatus(503);
            $response->assertJSONFragment(['ok' => false]);
        } finally {
            [
                $config->danaEnabled,
                $config->danaWebhookSecret,
                $config->danaWebhookSignatureHeader,
                $config->danaWebhookSignatureAlgorithm,
            ] = $original;
        }
    }

    public function testDanaMigrationRollsBackItsColumnsOnSqlite(): void
    {
        $database = db_connect();
        $migration = new AddDanaPaymentIntegration();

        $this->assertContains('provider', $database->getFieldNames('cv_download_payments'));
        $migration->down();

        try {
            $columns = $database->getFieldNames('cv_download_payments');
            foreach (['provider', 'external_order_id', 'external_transaction_id', 'provider_paid_at'] as $column) {
                $this->assertNotContains($column, $columns);
            }
            $this->assertFalse($database->tableExists('payment_provider_events'));
        } finally {
            $migration->up();
        }
    }

    public function testAdminPaymentNotificationCopyIsLocalized(): void
    {
        $userId = $this->createUser('payment-notifications@example.test', 'payment-notifications');
        $config = config(CvPayments::class);
        $originalAdminEmails = $config->adminEmails;
        $config->adminEmails = ['payment-notifications@example.test'];
        auth()->loginById($userId);
        $this->withSession($_SESSION);

        try {
            $result = $this->get('/dashboard/payments/admin');

            $result->assertOK();
            $alias = $this->get('/admin');
            $alias->assertOK();
            $alias->assertSee('Ringkasan antrean pemeriksaan');
            $this->assertStringContainsString(
                'data-admin-notification-live-message="',
                $result->getBody(),
            );
            $this->assertStringContainsString(
                'data-admin-payment-notice hidden',
                $result->getBody(),
            );
            $adminStatus = $this->get('/dashboard/payments/admin/status');
            $adminStatus->assertOK();
            $adminStatus->assertJSONFragment(['pending_count' => 0]);

            $cvId = (new CvService())->create($userId, 'CV status pembayaran');
            $paymentStatus = $this->get('/dashboard/cv/' . $cvId . '/payment/status');
            $paymentStatus->assertOK();
            $paymentStatus->assertJSONFragment(['status' => 'unpaid']);

            $this->assertStringContainsString(
                'data-notification-enable-label="Aktifkan notifikasi browser"',
                $result->getBody(),
            );
            $this->assertStringContainsString(
                'data-admin-notification-title="Pembayaran baru"',
                $result->getBody(),
            );
            $this->assertStringContainsString(
                'data-admin-notification-message="{0} bukti pembayaran menunggu pemeriksaan."',
                $result->getBody(),
            );
        } finally {
            $config->adminEmails = $originalAdminEmails;
            auth()->logout();
        }
    }

    public function testPendingPaymentNotificationCountIsNotLimitedByAdminPageSize(): void
    {
        $userId = $this->createUser('payment-count@example.test', 'payment-count');
        $cvs = new CvService();
        $database = db_connect();
        $timestamp = date('Y-m-d H:i:s');

        for ($index = 0; $index < 51; $index++) {
            $cvId = $cvs->create($userId, 'CV pembayaran ' . $index);
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
            $paymentId = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
            $database->table('cv_download_payments')->insert([
                'id' => $paymentId,
                'cv_id' => $cvId,
                'user_id' => $userId,
                'amount_idr' => 15000,
                'status' => 'pending',
                'proof_path' => 'proof-' . $index . '.png',
                'reviewed_by' => null,
                'review_note' => null,
                'proof_uploaded_at' => $timestamp,
                'reviewed_at' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        $payments = new CvPaymentService();
        $this->assertCount(50, $payments->pendingPayments());
        $this->assertSame(51, $payments->pendingPaymentCount());
    }

    public function testUnmatchedNotificationCountIsNotLimitedByAdminPageSize(): void
    {
        $database = db_connect();
        $timestamp = date('Y-m-d H:i:s');

        for ($index = 0; $index < 101; $index++) {
            $database->table('dana_notification_logs')->insert([
                'raw_message' => 'Notifikasi contoh tidak cocok',
                'status' => 'UNMATCHED',
                'created_at' => $timestamp,
            ]);
        }

        $invoices = new QrisInvoiceService();
        $this->assertCount(100, $invoices->unmatchedNotifications());
        $this->assertSame(101, $invoices->unmatchedNotificationCount());
    }

    public function testUnpaidCvDownloadOpensPaymentPageAndShowsConfiguredPrice(): void
    {
        $userId = $this->createUser('payment-user@example.test', 'payment-user');
        $cvId = (new CvService())->create($userId, 'CV untuk pembayaran');
        auth()->loginById($userId);
        $this->withSession($_SESSION);

        $download = $this->get('/dashboard/cv/' . $cvId . '/download');
        $download->assertRedirect();
        $this->assertStringEndsWith('/dashboard/cv/' . $cvId . '/payment', $download->response()->getHeaderLine('Location'));

        $this->withSession($_SESSION);
        $payment = $this->get('/dashboard/cv/' . $cvId . '/payment');
        $payment->assertOK();
        $payment->assertSee('QR pembayaran belum tersedia');
        $this->assertFalse((new CvPaymentService())->hasPaid($userId, $cvId));

        $otherId = $this->createUser('payment-other@example.test', 'payment-other');
        auth()->logout();
        auth()->loginById($otherId);
        $this->withSession($_SESSION);
        try {
            $this->get('/dashboard/cv/' . $cvId . '/payment');
            $this->fail('Pengguna lain tidak boleh membuka halaman pembayaran CV.');
        } catch (PageNotFoundException $exception) {
            $this->assertSame(404, $exception->getCode());
        }
        try {
            $this->get('/dashboard/payments/admin');
            $this->fail('Pengguna yang tidak diizinkan tidak boleh membuka panel admin.');
        } catch (PageNotFoundException $exception) {
            $this->assertSame(404, $exception->getCode());
        }

        auth()->logout();
    }

    public function testPrivateQrProofRequiresAdminApprovalBeforeDownload(): void
    {
        $userId = $this->createUser('payment-owner@example.test', 'payment-owner');
        $adminId = $this->createUser('payment-admin@example.test', 'payment-admin');
        $cvId = (new CvService())->create($userId, 'CV berbayar');
        (new CvBuilderService())->saveStep($userId, $cvId, 1, [
            'title' => 'CV berbayar',
            'profile' => ['full_name' => 'Nama Pembayaran'],
            'links' => [],
        ]);
        $storagePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cv-payment-' . bin2hex(random_bytes(10));
        $storage = new PaymentImageStorage($storagePath);
        $config = new CvPayments();
        $config->adminEmails = ['payment-admin@example.test'];
        $notifier = new class implements PaymentNotifierInterface {
            /**
             * @var list<array{string, int}>
             */
            public array $adminProofs = [];

            /**
             * @var list<array{string, string, int, string, ?string}>
             */
            public array $payerReviews = [];

            public function notifyAdminsOfProof(string $cvTitle, int $amountIdr): void
            {
                $this->adminProofs[] = [$cvTitle, $amountIdr];
            }

            public function notifyPayerOfReview(
                string $email,
                string $cvTitle,
                int $amountIdr,
                string $status,
                ?string $reviewNote,
            ): void {
                $this->payerReviews[] = [$email, $cvTitle, $amountIdr, $status, $reviewNote];
            }
        };
        $service = new CvPaymentService($config, $storage, notifier: $notifier);
        $qrUpload = $this->createPngUpload('merchant-qr.png');
        $proofUpload = $this->createPngUpload('payment-proof.png');
        $proofPath = null;

        try {
            $service->storeQr($qrUpload);
            $payment = $service->submitProof($userId, $cvId, $proofUpload);
            $proofPath = (string) $payment['proof_path'];
            $this->assertSame('pending', $payment['status']);
            $this->assertGreaterThan(15000, (int) $payment['amount_idr']);
            $this->assertSame(36, strlen((string) $payment['invoice_id']));
            $this->assertFalse($service->hasPaid($userId, $cvId));
            $this->assertTrue($service->isAdmin('PAYMENT-ADMIN@example.test'));
            $this->assertSame('CV berbayar', $service->findForReviewWithCv((string) $payment['id'])['cv_title']);
            $this->assertSame([['CV berbayar', (int) $payment['amount_idr']]], $notifier->adminProofs);

            auth()->loginById($userId);
            $this->withSession($_SESSION);
            $blocked = $this->get('/dashboard/cv/' . $cvId . '/download');
            $blocked->assertRedirect();

            $this->assertTrue($service->review((string) $payment['id'], $adminId, 'approved', ''));
            $this->assertTrue($service->hasPaid($userId, $cvId));
            $this->assertFalse($service->review((string) $payment['id'], $adminId, 'approved', ''));
            $this->assertSame([
                ['payment-owner@example.test', 'CV berbayar', (int) $payment['amount_idr'], 'approved', null],
            ], $notifier->payerReviews);

            $this->withSession($_SESSION);
            $checkout = $this->get('/dashboard/cv/' . $cvId . '/payment');
            $checkout->assertOK();
            $checkout->assertSee('Pembayaran disetujui');
            $this->withSession($_SESSION);
            $download = $this->get('/dashboard/cv/' . $cvId . '/download');
            $download->assertOK();
            $this->assertStringStartsWith('%PDF-', $download->response()->getBody());
            $this->assertStringContainsString('image/png', $service->readQr()['mime']);

            auth()->logout();
        } finally {
            if (is_string($proofPath)) {
                $storage->deleteProof($proofPath);
            }
            foreach ([$qrUpload->getTempName(), $proofUpload->getTempName()] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            $qrPath = $storagePath . DIRECTORY_SEPARATOR . 'merchant-qr.img';
            if (is_file($qrPath)) {
                unlink($qrPath);
            }
            if (is_dir($storagePath)) {
                rmdir($storagePath);
            }
        }
    }

    private function createPngUpload(string $filename): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'cv-payment-image-');
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lS8AAAAASUVORK5CYII=',
            true,
        );
        if (
            $path === false
            || $contents === false
            || file_put_contents($path, $contents) !== strlen($contents)
        ) {
            if (is_string($path) && is_file($path)) {
                unlink($path);
            }

            throw new RuntimeException('File test untuk pembayaran tidak dapat dibuat.');
        }

        return new class($path, $filename, 'image/png', strlen($contents), UPLOAD_ERR_OK) extends UploadedFile {
            public function isValid(): bool
            {
                return $this->getError() === UPLOAD_ERR_OK && is_file($this->getTempName());
            }
        };
    }

    private function createUser(string $email, string $username): int
    {
        $users = model(UserModel::class);
        $user = $users->createNewUser([
            'username' => $username,
            'email' => $email,
            'password' => 'AmanSekali!123',
        ]);
        $users->save($user);

        return $users->getInsertID();
    }
}

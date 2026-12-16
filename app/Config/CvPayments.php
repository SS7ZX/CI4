<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;
use InvalidArgumentException;

final class CvPayments extends BaseConfig
{
    public int $priceIdr = 15000;

    public int $qrisBaseAmount = 15000;

    public int $qrisExpiryMinutes = 30;

    public int $maxImageSizeBytes = 5_242_880;

    public string $storageDirectory;

    public bool $danaEnabled = false;

    public string $danaEnvironment = 'sandbox';

    public string $danaApiBaseUrl = 'https://api.sandbox.dana.id';

    public string $danaMerchantId = '';

    public string $danaClientId = '';

    public string $danaClientSecret = '';

    public string $danaWebhookSecret = '';

    public string $danaWebhookSignatureHeader = '';

    public string $danaWebhookSignatureAlgorithm = 'sha256';

    public string $danaMobileWebhookSecret = '';

    /**
     * @var list<string>
     */
    public array $adminEmails = [];

    public function __construct()
    {
        parent::__construct();

        $defaultStorageDirectory = WRITEPATH
            . 'uploads'
            . DIRECTORY_SEPARATOR
            . (ENVIRONMENT === 'testing' ? 'cv-payments-test' : 'cv-payments');
        $configuredStorageDirectory = trim((string) env('CV_PAYMENT_STORAGE_DIR', ''));
        $this->storageDirectory = $configuredStorageDirectory === ''
            ? $defaultStorageDirectory
            : rtrim($configuredStorageDirectory, DIRECTORY_SEPARATOR);
        if ($this->storageDirectory === '') {
            throw new InvalidArgumentException('CV_PAYMENT_STORAGE_DIR harus menunjuk ke direktori penyimpanan.');
        }
        $this->assertStorageOutsidePublicDirectory();

        $this->danaEnabled = filter_var(env('DANA_PAYMENT_ENABLED', false), FILTER_VALIDATE_BOOL);
        $this->danaEnvironment = strtolower(trim((string) env('DANA_PAYMENT_ENVIRONMENT', 'sandbox')));
        $this->danaApiBaseUrl = rtrim((string) env('DANA_PAYMENT_API_BASE_URL', $this->danaApiBaseUrl), '/');
        $this->danaMerchantId = trim((string) env('DANA_PAYMENT_MERCHANT_ID', ''));
        $this->danaClientId = trim((string) env('DANA_PAYMENT_CLIENT_ID', ''));
        $this->danaClientSecret = (string) env('DANA_PAYMENT_CLIENT_SECRET', '');
        $this->danaWebhookSecret = (string) env('DANA_PAYMENT_WEBHOOK_SECRET', '');
        $this->danaWebhookSignatureHeader = trim((string) env('DANA_PAYMENT_SIGNATURE_HEADER', ''));
        $this->danaWebhookSignatureAlgorithm = strtolower(trim((string) env('DANA_PAYMENT_SIGNATURE_ALGORITHM', 'sha256')));

        if (! in_array($this->danaEnvironment, ['sandbox', 'production'], true)) {
            throw new InvalidArgumentException('DANA_PAYMENT_ENVIRONMENT harus sandbox atau production.');
        }
        if (! in_array($this->danaWebhookSignatureAlgorithm, ['sha256', 'sha512'], true)) {
            throw new InvalidArgumentException('DANA_PAYMENT_SIGNATURE_ALGORITHM harus sha256 atau sha512.');
        }

        $configuredPrice = env('CV_DOWNLOAD_PRICE_IDR', null);
        if ($configuredPrice !== null) {
            $price = filter_var($configuredPrice, FILTER_VALIDATE_INT);
            if ($price === false || $price < 1) {
                throw new InvalidArgumentException('CV_DOWNLOAD_PRICE_IDR harus berupa bilangan bulat positif.');
            }
            $this->priceIdr = $price;
        }

        $configuredBaseAmount = env('QRIS_BASE_AMOUNT', $this->priceIdr);
        $baseAmount = filter_var($configuredBaseAmount, FILTER_VALIDATE_INT);
        if ($baseAmount === false || $baseAmount < 1 || $baseAmount > 2_147_482_648) {
            throw new InvalidArgumentException('QRIS_BASE_AMOUNT harus berupa bilangan bulat antara 1 dan 2147482648.');
        }
        $this->qrisBaseAmount = $baseAmount;

        $configuredExpiry = env('QRIS_EXPIRY_MINUTES', 30);
        $expiryMinutes = filter_var($configuredExpiry, FILTER_VALIDATE_INT);
        if ($expiryMinutes === false || $expiryMinutes < 1 || $expiryMinutes > 1440) {
            throw new InvalidArgumentException('QRIS_EXPIRY_MINUTES harus berupa bilangan bulat antara 1 dan 1440.');
        }
        $this->qrisExpiryMinutes = $expiryMinutes;
        $this->danaMobileWebhookSecret = (string) env('DANA_MOBILE_WEBHOOK_SECRET', '');

        $emails = (string) env('CV_PAYMENT_ADMIN_EMAILS', '');
        $configuredEmails = array_values(array_filter(array_map('trim', explode(',', $emails))));
        foreach ($configuredEmails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('CV_PAYMENT_ADMIN_EMAILS harus berisi alamat email yang valid.');
            }
        }
        $this->adminEmails = array_values(array_unique(array_filter(array_map(
            static fn (string $email): string => strtolower(trim($email)),
            explode(',', $emails),
        ), static fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)));
    }

    private function assertStorageOutsidePublicDirectory(): void
    {
        $publicPath = realpath(FCPATH);
        if ($publicPath === false) {
            throw new InvalidArgumentException('Direktori public aplikasi tidak dapat ditentukan.');
        }

        $candidate = $this->storageDirectory;
        $missingSegments = [];
        while (! file_exists($candidate)) {
            $parent = dirname($candidate);
            if ($parent === $candidate) {
                throw new InvalidArgumentException('CV_PAYMENT_STORAGE_DIR harus berupa path yang dapat ditentukan.');
            }
            array_unshift($missingSegments, basename($candidate));
            $candidate = $parent;
        }

        $resolvedParent = realpath($candidate);
        if ($resolvedParent === false) {
            throw new InvalidArgumentException('CV_PAYMENT_STORAGE_DIR tidak dapat di-resolve.');
        }

        $resolvedStorage = rtrim($resolvedParent, DIRECTORY_SEPARATOR);
        if ($missingSegments !== []) {
            $resolvedStorage .= DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $missingSegments);
        }

        $public = rtrim(str_replace('\\', '/', $publicPath), '/');
        $storage = rtrim(str_replace('\\', '/', $resolvedStorage), '/');
        if (DIRECTORY_SEPARATOR === '\\') {
            $public = strtolower($public);
            $storage = strtolower($storage);
        }

        if ($storage === $public || str_starts_with($storage, $public . '/')) {
            throw new InvalidArgumentException('CV_PAYMENT_STORAGE_DIR harus berada di luar direktori public.');
        }
    }
}

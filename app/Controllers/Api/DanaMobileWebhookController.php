<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Services\DanaMobileNotificationService;
use CodeIgniter\Cache\Handlers\RedisHandler;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Cache;
use Throwable;

final class DanaMobileWebhookController extends BaseController
{
    public function receive(): ResponseInterface
    {
        $ipAddress = $this->request->getIPAddress();
        $rateAllowed = $this->checkRateLimit('dana-mobile-webhook-' . hash('sha256', $ipAddress), 120);
        if ($rateAllowed === null) {
            return $this->response
                ->setStatusCode(503)
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON(['status' => 'rate_limiter_unavailable']);
        }
        if (! $rateAllowed) {
            return $this->response
                ->setStatusCode(429)
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON(['status' => 'rate_limited']);
        }

        $result = (new DanaMobileNotificationService())->receive(
            (string) $this->request->getBody(),
            (string) $this->request->getHeaderLine('X-Webhook-Secret'),
            (string) $this->request->getHeaderLine('X-Device-ID'),
            $ipAddress,
        );

        return $this->response
            ->setStatusCode($result['http_status'])
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON($result['body']);
    }

    public function heartbeat(): ResponseInterface
    {
        $ipAddress = $this->request->getIPAddress();
        $rateAllowed = $this->checkRateLimit('dana-mobile-heartbeat-' . hash('sha256', $ipAddress), 20);
        if ($rateAllowed === null) {
            return $this->response
                ->setStatusCode(503)
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON(['status' => 'rate_limiter_unavailable']);
        }
        if (! $rateAllowed) {
            return $this->response
                ->setStatusCode(429)
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON(['status' => 'rate_limited']);
        }

        $notifications = new DanaMobileNotificationService();
        if (! $notifications->isConfigured()) {
            return $this->response->setStatusCode(503)->setJSON(['status' => 'webhook_not_configured']);
        }
        if (! $notifications->authorizes((string) $this->request->getHeaderLine('X-Webhook-Secret'))) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'unauthorized']);
        }

        try {
            $notifications->recordHeartbeat(
                (string) $this->request->getHeaderLine('X-Device-ID'),
                $ipAddress,
            );
        } catch (Throwable $exception) {
            log_message('error', 'DANA mobile heartbeat could not be persisted ({exception}).', [
                'exception' => $exception::class,
            ]);

            return $this->response
                ->setStatusCode(503)
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON(['status' => 'heartbeat_unavailable']);
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON(['status' => 'alive']);
    }

    private function checkRateLimit(string $key, int $capacity): ?bool
    {
        if (ENVIRONMENT === 'production' && config(Cache::class)->handler === 'redis') {
            $cache = service('cache');
            if (! $cache instanceof RedisHandler) {
                log_message('error', 'DANA mobile webhook unavailable because the configured Redis cache is not active.');

                return null;
            }

            $probeKey = 'dana-rate-check-' . bin2hex(random_bytes(16));
            $probeValue = bin2hex(random_bytes(16));
            try {
                if (! $cache->save($probeKey, $probeValue, 5)) {
                    return null;
                }
                $storedValue = $cache->get($probeKey);
                $cache->delete($probeKey);
                if ($storedValue !== $probeValue) {
                    return null;
                }
            } catch (Throwable $exception) {
                log_message('error', 'DANA mobile webhook unavailable because the shared rate-limit store failed ({exception}).', [
                    'exception' => $exception::class,
                ]);

                return null;
            }
        }

        try {
            return service('throttler')->check($key, $capacity, 60);
        } catch (Throwable $exception) {
            log_message('error', 'DANA mobile webhook rate limiting failed ({exception}).', [
                'exception' => $exception::class,
            ]);

            return null;
        }
    }
}

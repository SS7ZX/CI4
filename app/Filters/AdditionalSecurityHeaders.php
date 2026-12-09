<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Security;

final class AdditionalSecurityHeaders implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        $response
            ->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->setHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->setHeader('Cross-Origin-Resource-Policy', 'same-origin');

        if (in_array(strtoupper($request->getMethod()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $response
                ->setHeader(config(Security::class)->headerName, csrf_hash())
                ->setHeader('X-CSRF-TOKEN-VERSION', (string) csrf_token_version());
        }

        return $response;
    }
}

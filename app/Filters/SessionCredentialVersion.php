<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Entities\User;
use Config\Auth;
use LogicException;

final class SessionCredentialVersion implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ResponseInterface|null
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return null;
        }

        $field = config(Auth::class)->sessionConfig['field'] ?? null;
        if (! is_string($field) || $field === '') {
            throw new LogicException('The authenticated user session field is not configured.');
        }
        $sessionUser = session()->get($field);
        $storedVersion = is_array($sessionUser) ? ($sessionUser['credential_version'] ?? null) : null;
        $currentVersion = hash('sha256', $user->getPasswordHash() ?? '');

        if (is_string($storedVersion) && hash_equals($currentVersion, $storedVersion)) {
            return null;
        }

        auth()->logout();

        return redirect()->route('login')->with('error', lang('Auth.sessionCredentialChanged'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        return $response->setHeader('Cache-Control', 'private, no-store');
    }
}

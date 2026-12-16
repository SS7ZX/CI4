<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DemoAccountService;
use App\Services\EmailNormalizer;
use CodeIgniter\Shield\Controllers\LoginController as ShieldLoginController;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

final class AuthLogin extends ShieldLoginController
{
    public function loginAction(): \CodeIgniter\HTTP\RedirectResponse
    {
        $data = $this->request->getPost();
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = EmailNormalizer::normalize($data['email']);
            $this->request->setGlobal('post', $data);
        }

        return parent::loginAction();
    }

    public function demoLoginAction(): RedirectResponse
    {
        return $this->loginDemo(false);
    }

    public function demoAdminLoginAction(): RedirectResponse
    {
        return $this->loginDemo(true);
    }

    private function loginDemo(bool $asAdmin): RedirectResponse
    {
        $demo = new DemoAccountService();
        if (! $demo->isEnabled()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if (! service('throttler')->check(
            'cv-demo-login-' . ($asAdmin ? 'admin-' : '') . hash('sha256', $this->request->getIPAddress()),
            3,
            60,
        )) {
            return redirect()->to(url_to('login'))->with('error', lang('Auth.demoLoginRateLimited'));
        }

        try {
            if ($asAdmin) {
                $demo->loginAdmin();
            } else {
                $demo->login();
            }
        } catch (Throwable $exception) {
            log_message('error', 'Akun demo tidak dapat disiapkan: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()->to(url_to('login'))->with('error', lang('Auth.demoLoginFailed'));
        }

        return redirect()->to($asAdmin ? url_to('admin') : url_to('dashboard'));
    }
}

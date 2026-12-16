<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Seeds\CvExampleSeeder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Shield\Models\UserModel;
use Config\Demo;
use RuntimeException;
use Throwable;

final class DemoAccountService
{
    public const ADMIN_EMAIL = 'admin-demo@example.test';

    private readonly Demo $config;

    public function __construct(?Demo $config = null)
    {
        $this->config = $config ?? config(Demo::class);
    }

    public function isEnabled(): bool
    {
        return $this->config->isLoginEnabled();
    }

    public function login(): void
    {
        $this->loginAs(CvExampleSeeder::SAMPLE_EMAIL, true);
    }

    public function loginAdmin(): void
    {
        $this->loginAs(self::ADMIN_EMAIL, true);
    }

    private function loginAs(string $email, bool $seedCv = false): void
    {
        if (! $this->isEnabled()) {
            throw PageNotFoundException::forPageNotFound();
        }

        $database = db_connect();
        $database->transBegin();

        try {
            $users = model(UserModel::class);
            $user = $users->findByCredentials(['email' => $email]);
            if ($user === null) {
                $user = $users->createNewUser([
                    'username' => $email === self::ADMIN_EMAIL ? 'admin-presentasi' : 'cv-contoh',
                    'email'    => $email,
                    'password' => bin2hex(random_bytes(24)),
                    'active'   => true,
                ]);
                $users->save($user);
                $user = $users->findByCredentials(['email' => $email]);
            }
            if ($user === null || $user->id === null) {
                throw new RuntimeException('Akun demo CV tidak dapat disiapkan.');
            }
            if ($database->transStatus() === false) {
                throw new RuntimeException('Data demo CV gagal disimpan.');
            }

            if ($seedCv) {
                (new CvExampleSeeder(config(\Config\Database::class), $database))->seedDemoAccount(
                    $email,
                    $email === self::ADMIN_EMAIL ? 'admin-presentasi' : 'cv-contoh',
                );
            }
            $database->transCommit();
        } catch (Throwable $exception) {
            $database->transRollback();

            throw $exception;
        }

        auth()->logout();
        auth()->loginById($user->id);
    }
}

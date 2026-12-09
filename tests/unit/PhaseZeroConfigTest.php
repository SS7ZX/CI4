<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Database;

/**
 * @internal
 */
final class PhaseZeroConfigTest extends CIUnitTestCase
{
    public function testAppUsesIndonesianLocaleAndJakartaTimezone(): void
    {
        $app = new App();

        $this->assertSame('id', $app->defaultLocale);
        $this->assertSame(['id'], $app->supportedLocales);
        $this->assertSame('Asia/Jakarta', $app->appTimezone);
    }

    public function testDefaultDatabaseUsesPostgreWithSsl(): void
    {
        $keys = [
            'database.default.hostname',
            'database.default.username',
            'database.default.password',
            'database.default.database',
            'database.default.schema',
            'database.default.DBDriver',
            'database.default.sslmode',
            'database.default.port',
        ];
        $previous = [];

        foreach ($keys as $key) {
            $previous[$key] = [
                'env'       => $_ENV[$key] ?? null,
                'server'    => $_SERVER[$key] ?? null,
                'hasEnv'    => array_key_exists($key, $_ENV),
                'hasServer' => array_key_exists($key, $_SERVER),
                'process'   => getenv($key),
            ];
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }

        try {
            $database = new Database();

            $this->assertSame('Postgre', $database->default['DBDriver']);
            $this->assertSame(5432, $database->default['port']);
            $this->assertContains($database->default['sslmode'], ['require', 'verify-ca', 'verify-full']);
        } finally {
            foreach ($previous as $key => $values) {
                if ($values['hasEnv']) {
                    $_ENV[$key] = $values['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($values['hasServer']) {
                    $_SERVER[$key] = $values['server'];
                } else {
                    unset($_SERVER[$key]);
                }

                putenv($values['process'] === false ? $key : $key . '=' . $values['process']);
            }
        }
    }
}

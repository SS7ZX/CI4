<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Email;
use Throwable;

final class TestEmail extends BaseCommand
{
    protected $group = 'Development';
    protected $name = 'email:test';
    protected $description = 'Mengirim satu email uji melalui konfigurasi SMTP.';
    protected $usage = 'email:test <email>';
    protected $arguments = [
        'email' => 'Alamat email tujuan untuk menerima pesan uji.',
    ];

    /**
     * @param array<array-key, string|null> $params
     */
    public function run(array $params): int
    {
        if (! in_array(ENVIRONMENT, ['development', 'testing'], true)) {
            CLI::error('Perintah email:test hanya tersedia pada environment development atau testing.');

            return EXIT_ERROR;
        }
        if (count($params) !== 1 || ! is_string($params[0] ?? null)) {
            CLI::error('Gunakan: php spark ' . $this->usage);

            return EXIT_ERROR;
        }

        $recipient = trim($params[0]);
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            CLI::error('Alamat email tujuan tidak valid.');

            return EXIT_ERROR;
        }

        $config = config(Email::class);
        if (! $config->isSmtpConfigured()) {
            CLI::error('Konfigurasi SMTP belum lengkap di file .env.');

            return EXIT_ERROR;
        }

        $email = null;
        try {
            $email = service('email');
            $email->clear(true);
            $email->setFrom($config->fromEmail, $config->fromName);
            $email->setTo($recipient);
            $email->setSubject('Tes email CV Maker');
            $email->setMessage('Konfigurasi SMTP CV Maker berhasil digunakan.');
            $email->setMailType('text');

            if (! $email->send(false)) {
                $this->logger->error('Pengiriman email uji gagal: layanan SMTP mengembalikan status gagal.');
                CLI::error('SMTP menolak atau gagal mengirim email uji. Periksa host, port, TLS, dan kredensial SMTP.');

                return EXIT_ERROR;
            }

            CLI::write('Email uji berhasil dikirim.', 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            $this->logger->error('Pengiriman email uji gagal: ' . $exception::class . '.');
            CLI::error('Email uji gagal diproses (' . $exception::class . '). Periksa konfigurasi SMTP dan log aplikasi.');

            return EXIT_ERROR;
        } finally {
            $email?->clear(true);
        }
    }
}

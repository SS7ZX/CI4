<?php

declare(strict_types=1);

use App\Commands\TestEmail;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockInputOutput;
use Config\Email as EmailConfig;
use Config\Services;

/**
 * @internal
 */
final class TestEmailCommandTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        Services::resetSingle('email');
        CLI::resetInputOutput();
        CLI::resetLastWrite();

        parent::tearDown();
    }

    public function testRejectsMissingExtraAndMalformedRecipients(): void
    {
        $output = new MockInputOutput();
        CLI::setInputOutput($output);
        $command = $this->command();

        $this->assertSame(EXIT_ERROR, $command->run([]));
        $this->assertSame(EXIT_ERROR, $command->run(['valid@example.test', 'extra@example.test']));
        $this->assertSame(EXIT_ERROR, $command->run([null]));
        $this->assertSame(EXIT_ERROR, $command->run(['not-an-email']));
        $this->assertStringContainsString('email:test <email>', $output->getOutput());
        $this->assertStringContainsString('Alamat email tujuan tidak valid.', $output->getOutput());
    }

    public function testRejectsIncompleteSmtpConfigurationBeforeOpeningTheMailer(): void
    {
        $config = config(EmailConfig::class);
        $originalProtocol = $config->protocol;
        $config->protocol = 'mail';

        $email = $this->createMock(Email::class);
        $email->expects($this->never())->method('send');
        Services::injectMock('email', $email);

        $output = new MockInputOutput();
        CLI::setInputOutput($output);

        try {
            $this->assertSame(EXIT_ERROR, $this->command()->run(['recipient@example.test']));
            $this->assertStringContainsString('Konfigurasi SMTP belum lengkap di file .env.', $output->getOutput());
        } finally {
            $config->protocol = $originalProtocol;
        }
    }

    public function testSmtpSuccessSetsSenderAndAlwaysClearsTheEmailService(): void
    {
        [$config, $original] = $this->configuredSmtp();
        $email = $this->createMock(Email::class);
        $email->expects($this->once())->method('setFrom')->with($config->fromEmail, $config->fromName)->willReturnSelf();
        $email->expects($this->once())->method('setTo')->with('recipient@example.test')->willReturnSelf();
        $email->expects($this->once())->method('setSubject')->with('Tes email CV Maker')->willReturnSelf();
        $email->expects($this->once())
            ->method('setMessage')
            ->with('Konfigurasi SMTP CV Maker berhasil digunakan.')
            ->willReturnSelf();
        $email->expects($this->once())->method('setMailType')->with('text')->willReturnSelf();
        $email->expects($this->once())->method('send')->with(false)->willReturn(true);
        $email->expects($this->exactly(2))->method('clear')->with(true);
        Services::injectMock('email', $email);

        $output = new MockInputOutput();
        CLI::setInputOutput($output);

        try {
            $this->assertSame(EXIT_SUCCESS, $this->command()->run(['recipient@example.test']));
            $this->assertStringContainsString('Email uji berhasil dikirim.', $output->getOutput());
        } finally {
            $this->restoreSmtp($config, $original);
        }
    }

    public function testSmtpFailureIsReportedAndStillClearsTheEmailService(): void
    {
        [$config, $original] = $this->configuredSmtp();
        $email = $this->createMock(Email::class);
        $email->method('setFrom')->willReturnSelf();
        $email->method('setTo')->willReturnSelf();
        $email->method('setSubject')->willReturnSelf();
        $email->method('setMessage')->willReturnSelf();
        $email->method('setMailType')->willReturnSelf();
        $email->expects($this->once())->method('send')->with(false)->willReturn(false);
        $email->expects($this->exactly(2))->method('clear')->with(true);
        Services::injectMock('email', $email);

        $output = new MockInputOutput();
        CLI::setInputOutput($output);

        try {
            $this->assertSame(EXIT_ERROR, $this->command()->run(['recipient@example.test']));
            $this->assertStringContainsString('SMTP menolak atau gagal mengirim email uji.', $output->getOutput());
            $this->assertStringContainsString('Periksa host, port, TLS, dan kredensial SMTP.', $output->getOutput());
        } finally {
            $this->restoreSmtp($config, $original);
        }
    }

    public function testThrownTransportErrorIsReportedWithoutExposingItsMessageAndStillClearsMailer(): void
    {
        [$config, $original] = $this->configuredSmtp();
        $email = $this->createMock(Email::class);
        $email->method('setFrom')->willReturnSelf();
        $email->method('setTo')->willReturnSelf();
        $email->method('setSubject')->willReturnSelf();
        $email->method('setMessage')->willReturnSelf();
        $email->method('setMailType')->willReturnSelf();
        $email->expects($this->once())
            ->method('send')
            ->with(false)
            ->willThrowException(new RuntimeException('private SMTP details'));
        $email->expects($this->exactly(2))->method('clear')->with(true);
        Services::injectMock('email', $email);

        $output = new MockInputOutput();
        CLI::setInputOutput($output);

        try {
            $this->assertSame(EXIT_ERROR, $this->command()->run(['recipient@example.test']));
            $this->assertStringContainsString('Email uji gagal diproses (RuntimeException).', $output->getOutput());
            $this->assertStringContainsString('Periksa konfigurasi SMTP dan log aplikasi.', $output->getOutput());
            $this->assertStringNotContainsString('private SMTP details', $output->getOutput());
        } finally {
            $this->restoreSmtp($config, $original);
        }
    }

    private function command(): TestEmail
    {
        return new TestEmail(service('logger'), service('commands'));
    }

    /**
     * @return array{EmailConfig, array<string, int|string>}
     */
    private function configuredSmtp(): array
    {
        $config = config(EmailConfig::class);
        $original = [
            'fromEmail' => $config->fromEmail,
            'fromName' => $config->fromName,
            'protocol' => $config->protocol,
            'SMTPHost' => $config->SMTPHost,
            'SMTPUser' => $config->SMTPUser,
            'SMTPPass' => $config->SMTPPass,
            'SMTPPort' => $config->SMTPPort,
        ];
        $config->fromEmail = 'sender@cv-maker.test';
        $config->fromName = 'CV Maker';
        $config->protocol = 'smtp';
        $config->SMTPHost = 'smtp.testprovider.net';
        $config->SMTPUser = 'test-user';
        $config->SMTPPass = 'test-password';
        $config->SMTPPort = 587;

        return [$config, $original];
    }

    /**
     * @param array<string, int|string> $original
     */
    private function restoreSmtp(EmailConfig $config, array $original): void
    {
        $config->fromEmail = (string) $original['fromEmail'];
        $config->fromName = (string) $original['fromName'];
        $config->protocol = (string) $original['protocol'];
        $config->SMTPHost = (string) $original['SMTPHost'];
        $config->SMTPUser = (string) $original['SMTPUser'];
        $config->SMTPPass = (string) $original['SMTPPass'];
        $config->SMTPPort = (int) $original['SMTPPort'];
    }
}

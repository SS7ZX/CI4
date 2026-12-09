<?php

declare(strict_types=1);

use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Config\Services;
use CodeIgniter\Email\Email as EmailService;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Models\RememberModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\App;
use Config\Email;

/**
 * @internal
 */
final class PasswordResetTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = ['CodeIgniter\\Settings', 'CodeIgniter\\Shield', 'App'];

    protected function setUp(): void
    {
        parent::setUp();

        service('throttler')->remove(md5('0.0.0.0'));
    }

    protected function tearDown(): void
    {
        auth()->logout();
        parent::tearDown();
    }

    public function testRegisteredUserCanRequestAndCompletePasswordReset(): void
    {
        $userId = $this->createUser('reset-password@example.test', 'resetpassword');
        $emailConfig = config(Email::class);
        $emailConfig->protocol = 'smtp';
        $emailConfig->SMTPHost = '';
        $emailConfig->SMTPUser = '';
        $emailConfig->SMTPPass = '';
        $emailConfig->fromEmail = '';

        $request = $this->withHeaders([
            'X-CSRF-TOKEN' => csrf_hash(),
            'Accept'       => 'text/html',
        ])->post('/login/magic-link', [
            'email' => 'reset-password@example.test',
        ]);

        $request->assertRedirect();
        $this->assertStringContainsString('/password/reset-requested', (string) $request->getRedirectUrl());

        $confirmation = $this->get('/password/reset-requested');
        $confirmation->assertOK();
        $this->assertStringContainsString('<title>' . esc(lang('Auth.checkYourEmail')) . '</title>', $confirmation->getBody());
        $confirmation->assertSee(lang('Auth.checkYourEmail'));
        $confirmation->assertSee(lang('Auth.confirmationNextSteps'));
        $confirmation->assertSee(lang('Auth.requestAnotherReset'));
        $confirmation->assertDontSee('reset-password@example.test');

        $identity = (new UserIdentityModel())
            ->where('user_id', $userId)
            ->where('type', 'password-reset')
            ->first();
        $this->assertNotNull($identity);
        $this->assertIsString($identity->secret);

        $this->withSession($_SESSION);
        $resetPage = $this->get('/password/reset/' . $identity->secret);
        $resetPage->assertOK();
        $resetPage->assertSee(lang('Auth.resetPassword'));

        $reset = $this->withHeaders([
            'X-CSRF-TOKEN' => csrf_hash(),
            'Accept'       => 'text/html',
        ])->post('/password/reset/' . $identity->secret, [
            'password'         => 'ResetBaru!123',
            'password_confirm' => 'ResetBaru!123',
        ]);

        $reset->assertRedirect();
        $this->assertStringContainsString('/login', (string) $reset->getRedirectUrl());

        $this->withSession($_SESSION);
        $login = $this->get('/login');
        $login->assertOK();
        $login->assertSee(lang('Auth.passwordResetSuccess'));

        $userModel = model(UserModel::class);
        $user = $userModel->findById($userId);
        $this->assertNotNull($user);
        $this->assertTrue(password_verify('ResetBaru!123', (string) $user->getPasswordHash()));

        $remaining = (new UserIdentityModel())
            ->where('user_id', $userId)
            ->where('type', 'password-reset')
            ->countAllResults();
        $this->assertSame(0, $remaining);

        $reused = $this->get('/password/reset/' . $identity->secret);
        $reused->assertRedirect();
    }

    public function testPasswordResetInvalidatesOtherAuthenticatedSessions(): void
    {
        $userId = $this->createUser('session-reset@example.test', 'sessionreset');
        auth()->loginById($userId);
        $this->withSession($_SESSION);
        $otherSession = $_SESSION;
        $authSessionField = setting('Auth.sessionConfig')['field'];
        $this->assertArrayHasKey('credential_version', $otherSession[$authSessionField]);
        $user = model(UserModel::class)->findById($userId);
        $this->assertNotNull($user);
        model(RememberModel::class)->rememberUser($user, 'reset-selector', 'hashed-validator', Time::now()->addDays(1)->toDateTimeString());
        $token = 'session-reset-token-for-regression-test';
        (new UserIdentityModel())->insert([
            'user_id' => $userId,
            'type'    => 'password-reset',
            'secret'  => $token,
            'expires' => Time::now()->addHours(1),
        ]);

        $reset = $this->withHeaders([
            'X-CSRF-TOKEN' => csrf_hash(),
            'Accept'       => 'text/html',
        ])->post('/password/reset/' . $token, [
            'password'         => 'ResetBaru!123',
            'password_confirm' => 'ResetBaru!123',
        ]);
        $reset->assertRedirectTo('/login');
        $this->assertSame(0, model(RememberModel::class)->where('user_id', $userId)->countAllResults());

        $this->withSession($otherSession);
        Services::resetSingle('auth');
        $this->get('/dashboard')->assertRedirectTo('/login');
    }

    public function testUnknownEmailReturnsTheSameResetRequestedResponse(): void
    {
        $response = $this->withHeaders([
            'X-CSRF-TOKEN' => csrf_hash(),
            'Accept'       => 'text/html',
        ])->post('/login/magic-link', [
            'email' => 'tidak-terdaftar@example.test',
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('/password/reset-requested', (string) $response->getRedirectUrl());

        $confirmation = $this->get('/password/reset-requested');
        $confirmation->assertOK();
        $confirmation->assertSee(lang('Auth.checkYourEmail'));
        $confirmation->assertSee(lang('Auth.passwordResetDetails'));
        $confirmation->assertDontSee('tidak-terdaftar@example.test');
    }

    public function testDevelopmentResetLinkAppearsOnTheConfirmationPage(): void
    {
        $resetUrl = 'http://example.test/password/reset/development-token';
        session()->setFlashdata('developmentResetUrl', $resetUrl);
        $this->withSession($_SESSION);

        $confirmation = $this->get('/password/reset-requested');
        $confirmation->assertOK();
        $confirmation->assertSee(lang('Auth.developmentResetDescription'));
        $confirmation->assertSee(lang('Auth.developmentResetAction'));
        $confirmation->assertSee($resetUrl);
    }

    public function testMagicLinkConfirmationUsesSignInInstructionsInsteadOfPasswordResetCopy(): void
    {
        $html = view('auth/forgot_password_sent', [
            'confirmationType' => 'magic_link',
        ]);

        $this->assertStringContainsString(
            lang('Auth.magicLinkDetails', [setting('Auth.magicLinkLifetime') / 60]),
            $html,
        );
        $this->assertStringNotContainsString(lang('Auth.passwordResetDetails'), $html);
        $this->assertStringContainsString(lang('Auth.magicLinkNextSteps')[0], $html);
    }

    public function testResetEmailUsesHtmlAndOmitsDebugViewMarkers(): void
    {
        $this->createUser('reset-email@example.test', 'resetemail');

        $emailConfig = config(Email::class);
        $originalConfig = [
            'protocol'   => $emailConfig->protocol,
            'SMTPHost'   => $emailConfig->SMTPHost,
            'SMTPUser'   => $emailConfig->SMTPUser,
            'SMTPPass'   => $emailConfig->SMTPPass,
            'SMTPPort'   => $emailConfig->SMTPPort,
            'fromEmail'  => $emailConfig->fromEmail,
            'fromName'   => $emailConfig->fromName,
        ];
        $emailConfig->protocol = 'smtp';
        $emailConfig->SMTPHost = 'smtp.mail.test';
        $emailConfig->SMTPUser = 'user';
        $emailConfig->SMTPPass = 'password';
        $emailConfig->SMTPPort = 587;
        $emailConfig->fromEmail = 'no-reply@cv-maker.test';
        $emailConfig->fromName = 'CV Maker';

        $resetUrlPrefix = rtrim(config(App::class)->baseURL, '/') . '/password/reset/';
        $email = $this->createMock(EmailService::class);
        $email->expects($this->once())
            ->method('setMailType')
            ->with('html')
            ->willReturnSelf();
        $email->expects($this->once())
            ->method('setMessage')
            ->with($this->callback(static fn (string $message): bool => str_contains($message, '<!doctype html>')
                && str_contains($message, 'href="' . $resetUrlPrefix)
                && ! str_contains($message, 'DEBUG-VIEW')))
            ->willReturnSelf();
        $email->expects($this->once())
            ->method('setAltMessage')
            ->with($this->callback(static fn (string $message): bool => str_contains($message, $resetUrlPrefix)
                && str_contains($message, lang('Auth.passwordResetEmailInstructions'))))
            ->willReturnSelf();
        $email->expects($this->once())->method('send')->with(false)->willReturn(true);
        $email->expects($this->once())->method('clear')->with(true);
        Services::injectMock('email', $email);

        try {
            $response = $this->withHeaders([
                'X-CSRF-TOKEN' => csrf_hash(),
                'Accept'       => 'text/html',
            ])->post('/login/magic-link', [
                'email' => 'reset-email@example.test',
            ]);

            $response->assertRedirect();
            $this->assertStringContainsString('/password/reset-requested', (string) $response->getRedirectUrl());
        } finally {
            Services::resetSingle('email');
            foreach ($originalConfig as $key => $value) {
                $emailConfig->{$key} = $value;
            }
        }
    }

    public function testAuthViewsRenderAccessibleResponsiveControlsAndLanguageStrings(): void
    {
        $login = $this->get('/login');
        $login->assertOK();
        $login->assertSee(lang('Auth.loginDescription'));
        $login->assertSee(lang('Auth.processingLogin'));
        $this->assertStringContainsString('autocomplete="email"', $login->getBody());
        $this->assertStringContainsString('csrf_test_name', $login->getBody());

        $register = $this->get('/register');
        $register->assertOK();
        $register->assertSee(lang('Auth.registerDescription'));
        $register->assertSee(lang('Auth.passwordHelp'));
        $this->assertStringContainsString('autocomplete="new-password"', $register->getBody());

        $forgot = $this->get('/login/magic-link');
        $forgot->assertOK();
        $forgot->assertSee(lang('Auth.forgotPasswordDescription'));
        $forgot->assertSee(lang('Auth.processingResetRequest'));

        $userId = $this->createUser('auth-view@example.test', 'authview');
        auth()->loginById($userId);
        $this->withSession($_SESSION);

        $changePassword = $this->get('/dashboard/password');
        $changePassword->assertOK();
        $changePassword->assertSee(lang('Auth.changePasswordDescription'));
        $changePassword->assertSee(lang('Auth.passwordHelp'));
        $this->assertStringContainsString('autocomplete="current-password"', $changePassword->getBody());

        auth()->logout();
    }

    private function createUser(string $email, string $username): int
    {
        $users = model(UserModel::class);
        $user = $users->createNewUser([
            'username' => $username,
            'email'    => $email,
            'password' => 'PasswordLama!123',
        ]);
        $users->save($user);

        return (int) $users->getInsertID();
    }
}

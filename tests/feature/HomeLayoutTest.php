<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Shield\Models\UserModel;

/**
 * @internal
 */
final class HomeLayoutTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $namespace = ['CodeIgniter\\Settings', 'CodeIgniter\\Shield', 'App'];

    public function testHomePageRendersResponsiveBaseLayout(): void
    {
        $result = $this->get('/');

        $result->assertOK();
        $this->assertStringContainsString('<html lang="id">', $result->getBody());
        $this->assertStringContainsString('<meta name="robots" content="index,follow">', $result->getBody());
        $this->assertStringContainsString(
            'name="theme-color" content="#f4f0e8" data-light-color="#f4f0e8" data-dark-color="#0e0e10"',
            $result->getBody(),
        );
        $this->assertStringContainsString('rel="canonical"', $result->getBody());
        $this->assertStringContainsString('rel="manifest"', $result->getBody());
        $this->assertStringContainsString('property="og:type" content="website"', $result->getBody());
        $this->assertStringContainsString('application/ld+json', $result->getBody());
        $result->assertSee('assets/css/app.css');
        $result->assertSee('assets/js/motion.js');
        $result->assertSee('assets/js/theme.js');
        $result->assertSee('assets/js/foundation.js');
        $result->assertSee('assets/js/alpine.min.js');
        $this->assertStringContainsString(
            'name="htmx-config" content=\'{"includeIndicatorStyles":false}\'',
            $result->getBody(),
        );
        $result->assertSee('data-command-palette');
        $result->assertSee('data-theme-toggle');
        $result->assertSee('data-home-primary-action');
        $result->assertSee('Buat akun untuk menyimpan dan melanjutkan draf.');
        $this->assertStringContainsString('x-on:click="menuOpen = false"', $result->getBody());
        $navigationPosition = strpos($result->getBody(), 'id="main-navigation"');
        $themeTogglePosition = strpos($result->getBody(), 'data-theme-toggle');
        $this->assertNotFalse($navigationPosition);
        $this->assertNotFalse($themeTogglePosition);
        $this->assertLessThan($themeTogglePosition, $navigationPosition);
        $this->assertStringContainsString('role="combobox"', $result->getBody());
        $this->assertStringContainsString('role="listbox"', $result->getBody());
        $this->assertStringContainsString('aria-live="polite"', $result->getBody());
        $result->assertSee('data-reveal');
        $result->assertSee('Susun pengalaman kerja menjadi CV yang jelas.');
        $result->assertSee('Pelajari alur kerja');
        $result->assertSee('Dari cerita kerja menjadi butir yang mudah ditinjau.');
        $result->assertSee('Contoh ilustratif, bukan data pengguna atau klaim hasil otomatis.');
        $result->assertSee('Gunakan AI hanya jika Anda memilihnya.');
        $result->assertSee('Apakah CV Maker menjamin CV lolos ATS?');
        $result->assertSee('Penyamaran otomatis dapat melewatkan data pribadi.');
        $result->assertSee('bukti pembayaran diperiksa secara manual.');
        $result->assertSee('Biaya unduhan');
        $result->assertSee('Mulai buat CV');
        $result->assertSee('Pilih format yang sesuai dengan posisi.');
        $this->assertStringContainsString('id="cara-kerja"', $result->getBody());
        $this->assertStringContainsString('href="' . esc(site_url('/#cara-kerja')) . '" data-nav-key="process"', $result->getBody());
        $this->assertStringContainsString('href="' . esc(site_url('/#biaya')) . '" data-nav-key="price"', $result->getBody());
        $this->assertStringContainsString('href="' . esc(site_url('/#faq')) . '" data-nav-key="faq"', $result->getBody());
        $this->assertStringContainsString('id="biaya"', $result->getBody());
        $this->assertStringContainsString('id="faq"', $result->getBody());
        $primaryActionPosition = strpos($result->getBody(), 'data-home-primary-action');
        $processPosition = strpos($result->getBody(), 'id="cara-kerja"');
        $faqPosition = strpos($result->getBody(), 'id="faq"');
        $finalActionPosition = strpos($result->getBody(), 'id="mulai"');
        $this->assertNotFalse($primaryActionPosition);
        $this->assertNotFalse($processPosition);
        $this->assertNotFalse($faqPosition);
        $this->assertNotFalse($finalActionPosition);
        $this->assertLessThan($processPosition, $primaryActionPosition);
        $this->assertLessThan($finalActionPosition, $faqPosition);
        $this->assertStringContainsString(
            'href="' . esc(url_to('register')) . '" data-home-primary-action',
            $result->getBody(),
        );
        $currentPrice = number_format(config(\Config\CvPayments::class)->priceIdr, 0, ',', '.');
        $this->assertStringContainsString('Rp ' . $currentPrice . ' per CV', $result->getBody());
        preg_match_all('/class="theme-preview(?:\\s|")/', $result->getBody(), $matches);
        $this->assertSame(22, count($matches[0]));
        preg_match_all('/class="theme-preview theme-preview--featured(?:\\s|")/', $result->getBody(), $featuredPreviews);
        preg_match_all('/class="theme-preview theme-preview--compact(?:\\s|")/', $result->getBody(), $compactPreviews);
        $this->assertCount(1, $featuredPreviews[0]);
        $this->assertCount(21, $compactPreviews[0]);
        preg_match('/<div class="theme-preview[^"]*" data-theme-key="ats-classic"[^>]*>(.*?)<\\/div>\\s*<\\/div>\\s*<\\/div>/s', $result->getBody(), $atsPreview);
        $this->assertNotEmpty($atsPreview, 'ATS Classic preview should have a dedicated document structure.');
        foreach (['Ringkasan', 'Keahlian', 'Proyek', 'Pengalaman', 'Pendidikan', 'Bahasa'] as $section) {
            $this->assertStringContainsString($section, $atsPreview[1]);
        }
        $this->assertStringContainsString('Dian Puspita', $atsPreview[1]);
        $this->assertStringContainsString('<ul>', $atsPreview[1]);
        $this->assertStringNotContainsString('style=', strtolower($atsPreview[1]));
        $result->assertSee('Lewati ke konten utama');
        $response = $result->response();
        $response->getCSP()->finalize($response);
        $this->assertStringContainsString("default-src 'self'", $response->getHeaderLine('Content-Security-Policy'));
        $this->assertStringContainsString("script-src-attr 'none'", $response->getHeaderLine('Content-Security-Policy'));
        $this->assertStringContainsString("form-action 'self'", $response->getHeaderLine('Content-Security-Policy'));
        $this->assertStringNotContainsString('http://localhost:', $response->getHeaderLine('Content-Security-Policy'));
        $this->assertStringNotContainsString('http://127.0.0.1:', $response->getHeaderLine('Content-Security-Policy'));
        $this->assertSame('nosniff', $result->response()->getHeaderLine('X-Content-Type-Options'));
        $this->assertSame('same-origin', $result->response()->getHeaderLine('Referrer-Policy'));
        $this->assertSame('camera=(), microphone=(), geolocation=(), payment=()', $result->response()->getHeaderLine('Permissions-Policy'));
        $this->assertSame('same-origin', $result->response()->getHeaderLine('Cross-Origin-Opener-Policy'));
    }

    public function testHomePageForSignedInUserLinksToDashboardAndUsesAccountCopy(): void
    {
        $users = model(UserModel::class);
        $user = $users->createNewUser([
            'username' => 'home-cta-state',
            'email' => 'home-cta-state@example.test',
            'password' => 'AmanSekali!123',
        ]);
        $users->save($user);
        auth()->loginById($users->getInsertID());
        $this->withSession($_SESSION);

        $result = $this->get('/');

        $result->assertOK();
        $result->assertSee('Draf tersimpan di akun Anda dan dapat dilanjutkan dari dashboard.');
        $this->assertStringNotContainsString('Buat akun untuk menyimpan dan melanjutkan draf.', $result->getBody());
        $this->assertStringContainsString(
            'href="' . esc(url_to('dashboard')) . '" data-home-primary-action',
            $result->getBody(),
        );
    }

    public function testLogoutIsCsrfProtectedPost(): void
    {
        $users = model(UserModel::class);
        $user = $users->createNewUser([
            'username' => 'logout-accessibility',
            'email' => 'logout-accessibility@example.test',
            'password' => 'AmanSekali!123',
        ]);
        $users->save($user);
        auth()->loginById($users->getInsertID());
        $this->withSession($_SESSION);

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOK();
        $this->assertMatchesRegularExpression('/<form(?:[^>]*)action="[^"]*\/logout" method="post"/', $dashboard->getBody());
        $this->assertStringContainsString('csrf_test_name', $dashboard->getBody());

        $this->withSession($_SESSION);
        $logout = $this->post('/logout', [csrf_token() => csrf_hash()]);
        $logout->assertRedirect();
        $this->assertFalse(auth()->loggedIn());
    }
}

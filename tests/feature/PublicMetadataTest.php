<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\App;

/**
 * @internal
 */
final class PublicMetadataTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testHealthAndOfflineResponsesAreProductionUsable(): void
    {
        $health = $this->get('/healthz');
        $health->assertOK();
        $this->assertStringContainsString('"status":"ok"', str_replace(' ', '', $health->getBody()));
        $this->assertStringContainsString('no-store', $health->response()->getHeaderLine('Cache-Control'));

        $offline = $this->get('/offline');
        $offline->assertOK();
        $offline->assertSee('Anda sedang offline');
        $offline->assertSee('Coba lagi');
    }

    public function testManifestAndIconAreAvailableForGlobalInstallation(): void
    {
        $manifest = $this->get('/manifest.webmanifest');
        $manifest->assertOK();
        $manifestBody = $manifest->getBody();
        preg_match('/(\{.*\})/s', html_entity_decode($manifestBody, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $manifestMatch);
        $this->assertNotEmpty($manifestMatch[1] ?? null);
        $manifestJson = json_decode($manifestMatch[1], true);
        $this->assertIsArray($manifestJson);
        $this->assertSame('CV Maker', $manifestJson['name']);
        $this->assertSame('id', $manifestJson['lang']);
        $this->assertSame('standalone', $manifestJson['display']);
        $this->assertSame('/assets/icon.svg', $manifestJson['icons'][0]['src']);

        $icon = $this->get('/assets/icon.svg');
        $icon->assertOK();
        $this->assertStringContainsString('<svg', $icon->getBody());
    }

    public function testRobotsAndSitemapExposeOnlyTheConfiguredPublicHomepage(): void
    {
        $baseUrl = rtrim((new App())->baseURL, '/');

        $robots = $this->get('/robots.txt');
        $robots->assertOK();
        $this->assertStringContainsString('text/plain', $robots->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('Disallow: /dashboard', $robots->getBody());
        $this->assertStringContainsString('Sitemap: ' . $baseUrl . '/sitemap.xml', $robots->getBody());

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOK();
        $this->assertStringContainsString('application/xml', $sitemap->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('<loc>' . $baseUrl . '/</loc>', $sitemap->getBody());
        $this->assertStringNotContainsString('/dashboard', $sitemap->getBody());
        $this->assertStringNotContainsString('/login', $sitemap->getBody());
    }

    public function testUnknownRouteUsesCustomIndonesianNotFoundPage(): void
    {
        try {
            $this->get('/alamat-yang-tidak-ada');
            $this->fail('Rute yang tidak dikenal harus menghasilkan 404.');
        } catch (PageNotFoundException $exception) {
            $this->assertSame(404, $exception->getCode());
        }

        $html = view('errors/html/error_404', ['message' => 'detail internal']);
        $this->assertStringContainsString('Kesalahan 404', $html);
        $this->assertStringContainsString('Alamat yang Anda buka tidak tersedia atau sudah berubah.', $html);
        $this->assertStringContainsString('Kembali ke beranda', $html);
        $this->assertStringNotContainsString('detail internal', $html);
    }

    public function testBadRequestPageUsesAtelierShellAndEscapesDiagnosticMessage(): void
    {
        $html = view('errors/html/error_400', [
            'message' => '<script>alert("private")</script>',
        ]);

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('content="#f4f0e8" data-light-color="#f4f0e8" data-dark-color="#0e0e10"', $html);
        $this->assertStringContainsString('app.css', $html);
        $this->assertStringContainsString('theme.js', $html);
        $this->assertStringContainsString('400', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;private&quot;)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert("private")</script>', $html);
        $this->assertStringContainsString(lang('Errors.return_home'), $html);
    }

    public function testProductionErrorPageHidesExceptionDetails(): void
    {
        $html = view('errors/html/production');

        $this->assertStringContainsString('Kesalahan 500', $html);
        $this->assertStringContainsString('Permintaan belum dapat diproses.', $html);
        $this->assertStringNotContainsString('Whoops', $html);
    }
}

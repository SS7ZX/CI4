<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

final class SiteMetadata extends BaseController
{
    public function health(): ResponseInterface
    {
        try {
            $database = db_connect();
            $database->query('SELECT 1');
        } catch (\Throwable) {
            log_message('error', 'Health check database gagal.');

            return $this->response
                ->setStatusCode(503)
                ->setHeader('Cache-Control', 'no-store')
                ->setJSON([
                    'status' => 'unavailable',
                    'service' => 'cv-maker',
                ]);
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON([
                'status' => 'ok',
                'service' => 'cv-maker',
            ]);
    }

    public function offline(): string
    {
        return view('offline');
    }

    public function manifest(): ResponseInterface
    {
        $contents = [
            'name' => 'CV Maker',
            'short_name' => 'CV Maker',
            'description' => 'Buat, tata, dan unduh CV profesional dalam format PDF.',
            'lang' => 'id',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#f4f3ed',
            'theme_color' => '#245b65',
            'icons' => [[
                'src' => '/assets/icon.svg',
                'sizes' => 'any',
                'type' => 'image/svg+xml',
                'purpose' => 'any',
            ]],
        ];

        return $this->response
            ->setJSON($contents)
            ->setHeader('Cache-Control', 'public, max-age=86400');
    }

    public function icon(): ResponseInterface
    {
        $contents = file_get_contents(FCPATH . 'assets/icon.svg');
        if (! is_string($contents)) {
            throw new \RuntimeException('Ikon aplikasi tidak tersedia.');
        }

        return $this->response
            ->setHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=604800')
            ->setBody($contents);
    }

    public function robots(): ResponseInterface
    {
        $sitemapUrl = $this->absoluteUrl('sitemap.xml');
        $contents = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /logout',
            'Sitemap: ' . $sitemapUrl,
            '',
        ]);

        return $this->response
            ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->setBody($contents);
    }

    public function sitemap(): ResponseInterface
    {
        $homepage = htmlspecialchars($this->absoluteUrl(''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $contents = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            . '<url><loc>' . $homepage . '</loc></url>'
            . '</urlset>';

        return $this->response
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setHeader('X-Robots-Tag', 'noindex')
            ->setBody($contents);
    }

    private function absoluteUrl(string $path): string
    {
        return rtrim(config('App')->baseURL, '/') . ($path === '' ? '/' : '/' . ltrim($path, '/'));
    }
}

<?php

declare(strict_types=1);

use App\Services\CvBuilderService;
use App\Services\CvRenderService;
use App\Services\CvService;
use App\Services\CvValidationException;
use App\Services\ThemeRegistry;
use App\Libraries\Pdf\DompdfRenderer;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class CvThemeTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = ['CodeIgniter\\Settings', 'CodeIgniter\\Shield', 'App'];

    public function testThemeChangeKeepsCvDataAndPreviewUsesAtsSafeMarkup(): void
    {
        $userId  = $this->createUser('theme-owner@example.test', 'theme-owner');
        $cvId    = (new CvService())->create($userId, 'CV tanpa perubahan');
        $builder = new CvBuilderService();
        $builder->saveStep($userId, $cvId, 1, [
            'title'   => 'CV tanpa perubahan',
            'profile' => [
                'full_name' => 'Nama <script>alert(1)</script>',
                'headline'  => 'Analis',
            ],
            'links' => [],
        ]);
        $builder->saveStep($userId, $cvId, 3, [
            'experiences' => [[
                'company'    => 'Perusahaan',
                'position'   => 'Analis',
                'start_date' => '2024-01-01',
                'end_date'   => '2025-01-01',
                'bullets'    => ['Menyusun laporan'],
            ]],
        ]);

        auth()->loginById($userId);
        $this->withSession($_SESSION);

        $editor = $this->get('/dashboard/cv/' . $cvId . '/step/7');
        $editor->assertOK();
        $editor->assertSee('ATS Klasik');
        $editor->assertSee('Tidak dioptimalkan untuk ATS');
        preg_match_all('/class="theme-preview(?:\\s|")/', $editor->getBody(), $matches);
        $this->assertSame(21, count($matches[0]));
        preg_match_all('/data-ats="true"/', $editor->getBody(), $atsThemes);
        $this->assertSame(9, count($atsThemes[0]));
        $editor->assertSee('Label ramah ATS menjelaskan struktur dokumen, bukan jaminan lolos seleksi.');
        $editor->assertSee('Gunakan tema ini');
        $editor->assertSee('previewThemeIsAtsFriendly()');
        $this->assertDoesNotMatchRegularExpression(
            '/(?:bg|border|text)-neutral-(?:[0-9]+)\b/',
            $editor->getBody(),
        );
        $this->assertStringContainsString('border border-line bg-paper', $editor->getBody());

        $preview = $this->get('/dashboard/cv/' . $cvId . '/preview/ats-classic');
        $preview->assertOK();
        $html = $preview->getBody();
        $this->assertMatchesRegularExpression('/<style(?: nonce="[^"]+")?>/', $html);
        $this->assertStringNotContainsString('{csp-style-nonce}', $html);
        $this->assertStringContainsString('font-family: Arial, "Liberation Sans", Arimo, Helvetica, sans-serif;', $html);
        $this->assertStringContainsString('--cv-font: Arial, "Liberation Sans", Arimo, Helvetica, sans-serif;', $html);
        $this->assertStringContainsString('text-transform: uppercase;', $html);
        $this->assertStringContainsString('size: A4;', $html);
        $this->assertDoesNotMatchRegularExpression('/<(?:table|img|svg)\b/i', $html);
        $this->assertStringContainsString('Menyusun laporan', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $previewResponse = $preview->response();
        $previewResponse->getCSP()->finalize($previewResponse);
        $renderedHtml = $previewResponse->getBody();
        $csp = $previewResponse->getHeaderLine('Content-Security-Policy');
        $styleNonceMatch = [];
        $hasStyleNonce = preg_match('/<style nonce="([^"]+)">/', $renderedHtml, $styleNonceMatch) === 1;
        preg_match_all('/(?:^|[,;])\s*style-src(?:-elem)?\s+([^,;]+)/', $csp, $stylePolicies);
        $nonceRequired = false;
        $nonceAuthorized = false;
        $inlineStylesAllowed = false;
        foreach ($stylePolicies[1] as $stylePolicy) {
            $inlineStylesAllowed = $inlineStylesAllowed || str_contains($stylePolicy, "'unsafe-inline'");
            if (preg_match("/'nonce-([^']+)'/", $stylePolicy, $nonceMatch) === 1) {
                $nonceRequired = true;
                $nonceAuthorized = $nonceAuthorized || (
                    $hasStyleNonce
                    && hash_equals($nonceMatch[1], $styleNonceMatch[1])
                );
            }
        }
        $this->assertTrue($nonceRequired ? $nonceAuthorized : $inlineStylesAllowed);
        $this->assertSame('ats-classic', (new CvService())->findOwned($userId, $cvId)?->theme_key);
        $document = (new CvRenderService())->buildDocument($userId, $cvId);
        $this->assertSame(
            ['profile', 'summary', 'experience', 'education', 'skills', 'links', 'projects', 'certifications', 'organizations', 'awards', 'languages', 'custom_sections'],
            array_column($document['sections'], 'key'),
        );
        $this->assertSame('Nama <script>alert(1)</script>', $document['profile']['full_name']);
        $this->assertStringStartsWith('%PDF-', (new DompdfRenderer())->render($html));

        $builder->saveStep($userId, $cvId, 6, [
            'projects'        => [],
            'certifications'  => [],
            'organizations'   => [],
            'awards'           => [],
            'languages'        => [],
            'custom_sections'  => [],
            'sections'         => [
                ['section_key' => 'experience', 'sort_order' => 0, 'is_visible' => false],
                ['section_key' => 'profile', 'sort_order' => 1, 'is_visible' => true],
                ['section_key' => 'summary', 'sort_order' => 2, 'is_visible' => true],
            ],
        ]);
        $orderedDocument = (new CvRenderService())->buildDocument($userId, $cvId);
        $this->assertSame(
            ['experience', 'profile', 'summary'],
            array_slice(array_column($orderedDocument['sections'], 'key'), 0, 3),
        );
        $this->assertFalse($orderedDocument['sections'][0]['visible']);

        $this->withSession($_SESSION);
        $autosave = $this->withBodyFormat('json')
            ->withHeaders(['X-CSRF-TOKEN' => csrf_hash(), 'Accept' => 'application/json'])
            ->post('/dashboard/cv/' . $cvId . '/autosave/7', ['theme_key' => 'professional']);
        $autosave->assertOK();
        $this->assertSame('professional', (new CvService())->findOwned($userId, $cvId)?->theme_key);
        $this->assertSame(1, $this->db->table('cv_profiles')->where('cv_id', $cvId)->countAllResults());
        $this->assertSame(1, $this->db->table('cv_experiences')->where('cv_id', $cvId)->countAllResults());

        $review = $this->get('/dashboard/cv/' . $cvId . '/step/8');
        $review->assertOK();
        $review->assertSee(lang('Themes.professional_name'));
        $review->assertSee(lang('Themes.non_ats_badge'));
        $review->assertSee(lang('Themes.change_theme'));
        $review->assertSee('Ringkasan peninjauan');
        $review->assertSee('Pengaturan dokumen');
        $review->assertSee('Unduh hanya setelah isi dokumen sudah sesuai.');
        $review->assertSee('title="Pratinjau dokumen"');
        $this->assertDoesNotMatchRegularExpression(
            '/(?:bg|border|text)-neutral-(?:[0-9]+)\b/',
            $review->getBody(),
        );
        $this->assertStringContainsString('border border-line bg-white', $review->getBody());

        $this->withSession($_SESSION);
        $currentPreview = $this->get('/dashboard/cv/' . $cvId . '/preview');
        $currentPreview->assertOK();
        $this->assertStringContainsString('cv-document--sidebar', $currentPreview->getBody());
        auth()->logout();
    }

    public function testAtsClassicRendersReferenceSectionsEscapesTextAndRejectsUnsafeLinks(): void
    {
        $document = [
            'cv' => ['theme_key' => 'ats-classic', 'locale' => 'en', 'paper_size' => 'a4', 'font_scale' => 'medium'],
            'profile' => [
                'full_name' => 'Adnan <script>alert(1)</script>',
                'headline' => 'Full-Stack Developer | Security-Minded Engineer',
                'email' => 'adnan@example.test',
                'phone' => '+62 896-0112-1014',
                'city' => 'Jakarta Selatan',
                'country' => 'Indonesia',
                'summary' => '',
            ],
            'section_order_customized' => false,
            'sections' => [
                ['key' => 'profile', 'label' => 'Profile', 'visible' => true, 'content' => [], 'items' => []],
                ['key' => 'summary', 'label' => 'Ringkasan', 'visible' => true, 'content' => 'Built <b>secure</b> services.', 'items' => []],
                ['key' => 'skills', 'label' => 'Keahlian', 'visible' => true, 'content' => [], 'items' => [['name' => 'Backend', 'items' => ['PHP', 'PostgreSQL']]]],
                ['key' => 'projects', 'label' => 'Proyek', 'visible' => true, 'content' => [], 'items' => [['name' => 'C-Pay', 'role' => 'Solo Developer', 'tech_stack' => ['React', 'Node.js'], 'bullets' => ['Designed an audited wallet']]]],
                ['key' => 'experience', 'label' => 'Pengalaman', 'visible' => true, 'content' => [], 'items' => [['position' => 'Network Engineer Intern', 'company' => 'Cyber Sinergi', 'start_date' => '2025-01-01', 'end_date' => '2025-04-01', 'is_current' => true, 'bullets' => ['Designed a four-building network']]]],
                ['key' => 'education', 'label' => 'Pendidikan', 'visible' => true, 'content' => [], 'items' => [['institution' => 'Universitas Siber Indonesia', 'degree' => 'B.Sc.', 'field_of_study' => 'Information Systems', 'start_date' => '2024-01-01', 'end_date' => '2028-01-01']]],
                ['key' => 'certifications', 'label' => 'Sertifikasi', 'visible' => true, 'content' => [], 'items' => [['name' => 'BNSP Certified Network Engineer', 'issuer' => 'BNSP']]],
                ['key' => 'languages', 'label' => 'Bahasa', 'visible' => true, 'content' => [], 'items' => [['name' => 'Indonesian', 'level' => 'native'], ['name' => 'English', 'level' => 'professional']]],
                ['key' => 'links', 'label' => 'Tautan', 'visible' => true, 'content' => [], 'items' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/SS7ZX'],
                    ['label' => 'Unsafe', 'url' => 'javascript:alert(1)'],
                ]],
                ['key' => 'organizations', 'label' => 'Organisasi', 'visible' => true, 'content' => [], 'items' => []],
                ['key' => 'awards', 'label' => 'Penghargaan', 'visible' => true, 'content' => [], 'items' => []],
                ['key' => 'custom_sections', 'label' => 'Tambahan', 'visible' => true, 'content' => [], 'items' => []],
            ],
        ];

        $html = (new CvRenderService())->renderDocumentHtml($document);

        $this->assertStringContainsString('<h1 class="cv-ats__name">Adnan &lt;script&gt;alert(1)&lt;/script&gt;</h1>', $html);
        $this->assertStringContainsString('<h2 class="cv-ats__section-title">Professional Summary</h2>', $html);
        $this->assertStringContainsString('<h2 class="cv-ats__section-title">Education and Certifications</h2>', $html);
        $this->assertStringContainsString('January 2025 - Present', $html);
        $this->assertStringContainsString('January 2024 - January 2028', $html);
        $this->assertStringContainsString('<strong>B.Sc. Information Systems</strong>', $html);
        $this->assertStringContainsString('Universitas Siber Indonesia', $html);
        $this->assertStringContainsString('<li>BNSP Certified Network Engineer | BNSP</li>', $html);
        preg_match_all('/href="([^"]+)"/', $html, $hrefMatches);
        $hrefs = array_map(
            static fn (string $href): string => html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            $hrefMatches[1],
        );
        $this->assertContains('mailto:adnan@example.test', $hrefs);
        $this->assertContains('https://github.com/SS7ZX', $hrefs);
        $this->assertStringContainsString('github.com/SS7ZX', $html);
        $this->assertStringNotContainsString('>GitHub</a>', $html);
        $this->assertStringNotContainsString('javascript:alert(1)', $html);
        $this->assertStringNotContainsString('<b>secure</b>', $html);
        $this->assertStringContainsString('Built &lt;b&gt;secure&lt;/b&gt; services.', $html);
        preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/s', $html, $headingMatches);
        $headings = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            $headingMatches[1],
        );
        $this->assertSame([
            'Professional Summary',
            'Technical Skills',
            'Projects',
            'Experience',
            'Education and Certifications',
            'Languages',
        ], $headings);
        $this->assertDoesNotMatchRegularExpression('/<(?:table|script)\b/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertStringContainsString('page-break-inside: avoid;', $html);
        $this->assertStringContainsString('orphans: 2;', $html);

        $compactDocument = $document;
        $compactDocument['cv']['font_scale'] = 'small';
        $compactHtml = (new CvRenderService())->renderDocumentHtml($compactDocument);
        $this->assertStringContainsString('cv-ats--compact', $compactHtml);

        $indonesianDocument = $document;
        $indonesianDocument['cv']['locale'] = 'id';
        $indonesianHtml = (new CvRenderService())->renderDocumentHtml($indonesianDocument);
        $this->assertStringContainsString('Januari 2024 - Januari 2028', $indonesianHtml);

        $emptyDocument = $document;
        $emptyDocument['sections'] = array_map(
            static fn (array $section): array => [...$section, 'content' => '', 'items' => []],
            $document['sections'],
        );
        $emptyHtml = (new CvRenderService())->renderDocumentHtml($emptyDocument);
        $this->assertDoesNotMatchRegularExpression('/<h2\b/', $emptyHtml);
    }

    public function testUnknownThemeIsRejectedBySaveAndPreview(): void
    {
        $userId = $this->createUser('theme-invalid@example.test', 'theme-invalid');
        $cvId   = (new CvService())->create($userId, 'CV');
        $this->assertFalse((new ThemeRegistry())->has('unknown-theme'));

        try {
            (new CvBuilderService())->saveStep($userId, $cvId, 7, ['theme_key' => 'unknown-theme']);
            $this->fail('Tema yang tidak terdaftar harus ditolak.');
        } catch (CvValidationException $exception) {
            $this->assertArrayHasKey('theme_key', $exception->errors());
        }

        auth()->loginById($userId);
        $this->withSession($_SESSION);
        try {
            $this->get('/dashboard/cv/' . $cvId . '/preview/unknown-theme');
            $this->fail('Pratinjau tema yang tidak terdaftar harus menghasilkan 404.');
        } catch (PageNotFoundException) {
            $this->assertTrue(true);
        }
        auth()->logout();
    }

    private function createUser(string $email, string $username): int
    {
        $users = model(UserModel::class);
        $user  = $users->createNewUser([
            'username' => $username,
            'email'    => $email,
            'password' => 'AmanSekali!123',
        ]);
        $users->save($user);

        return $users->getInsertID();
    }
}

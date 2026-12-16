<?php

declare(strict_types=1);

use App\Libraries\CvAi\OllamaCvAiDraftGenerator;
use CodeIgniter\Test\CIUnitTestCase;
use Config\CvAi;

/**
 * @internal
 */
final class OllamaCvAiLiveTest extends CIUnitTestCase
{
    public function testSyntheticStoryUsesTheConfiguredLocalOllamaModel(): void
    {
        if (! filter_var(env('CV_AI_LIVE_TEST', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->markTestSkipped('Set CV_AI_LIVE_TEST=true to run the local Ollama integration test.');
        }

        $config = new CvAi();
        $config->enabled = true;
        $config->timeoutSeconds = max($config->timeoutSeconds, 120);
        $generator = new OllamaCvAiDraftGenerator($config);
        $status = $generator->status();
        $this->assertTrue($status['available']);
        $this->assertTrue($status['model_installed']);

        $draft = $generator->generate(
            'Mengelola proyek perangkat lunak, menyusun laporan mingguan, mengatur jadwal tim, memantau progres, dan menyimpan dokumen proyek. Menggunakan Excel untuk laporan.',
            'Koordinator Proyek',
        );

        $this->assertSame('Koordinator Proyek', $draft->headline);
        $this->assertStringContainsString('Mengelola proyek perangkat lunak', $draft->experience);
        $this->assertStringContainsString('Menyusun laporan mingguan', $draft->experience);
        $this->assertStringContainsString('Mengatur jadwal tim', $draft->experience);
        $this->assertStringContainsString('Menyimpan dokumen proyek', $draft->experience);
        $this->assertStringContainsString('Microsoft Excel', $draft->skills);
        $this->assertStringNotContainsString('efisien', mb_strtolower($draft->summary, 'UTF-8'));
    }
}

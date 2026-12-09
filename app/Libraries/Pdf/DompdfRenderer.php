<?php

declare(strict_types=1);

namespace App\Libraries\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

final class DompdfRenderer implements PdfRendererInterface
{
    private const FONT_STYLES = [
        ['weight' => 'normal', 'style' => 'normal', 'file' => 'DejaVuSans.ttf'],
        ['weight' => 'bold', 'style' => 'normal', 'file' => 'DejaVuSans-Bold.ttf'],
        ['weight' => 'normal', 'style' => 'italic', 'file' => 'DejaVuSans-Oblique.ttf'],
        ['weight' => 'bold', 'style' => 'italic', 'file' => 'DejaVuSans-BoldOblique.ttf'],
    ];

    private const ATS_FONT_STYLES = [
        ['weight' => 'normal', 'file' => 'arimo-regular.ttf'],
        ['weight' => 'bold', 'file' => 'arimo-bold.ttf'],
    ];

    public function render(string $html, string $paperSize = 'a4'): string
    {
        return $this->renderWithPageCount($html, $paperSize)->contents;
    }

    public function renderWithPageCount(string $html, string $paperSize = 'a4'): RenderedPdf
    {
        if (! in_array($paperSize, ['a4', 'letter'], true)) {
            throw new RuntimeException('Ukuran kertas PDF tidak valid.');
        }

        $fontDirectory  = WRITEPATH . 'fonts' . DIRECTORY_SEPARATOR . 'dompdf';
        $cacheDirectory = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'dompdf';
        foreach ([$fontDirectory, $cacheDirectory] as $directory) {
            if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
                throw new RuntimeException('Direktori font PDF tidak dapat disiapkan.');
            }
        }

        $vendorFontDirectory = ROOTPATH . 'vendor' . DIRECTORY_SEPARATOR . 'dompdf' . DIRECTORY_SEPARATOR . 'dompdf' . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'fonts';
        $options = new Options();
        $options->set('defaultFont', 'CVMaker Sans');
        $options->set('fontDir', $fontDirectory);
        $options->set('fontCache', $cacheDirectory);
        $options->set('tempDir', WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'dompdf');
        $options->set('chroot', ROOTPATH);
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultMediaType', 'print');
        $options->setAllowedProtocols(['file://']);

        $dompdf = new Dompdf($options);
        $isAtsTemplate = str_contains($html, 'cv-document--theme-ats-classic');
        foreach (self::FONT_STYLES as $style) {
            $fontFile = $vendorFontDirectory . DIRECTORY_SEPARATOR . $style['file'];
            if (! is_file($fontFile)) {
                throw new RuntimeException('Font bawaan Dompdf tidak ditemukan: ' . $style['file']);
            }

            $families = $isAtsTemplate ? ['CVMaker Sans'] : ['CVMaker Sans', 'Arial'];
            foreach ($families as $family) {
                $registered = $dompdf->getFontMetrics()->registerFont([
                    'family' => $family,
                    'weight' => $style['weight'],
                    'style'  => $style['style'],
                ], 'file://' . str_replace('\\', '/', $fontFile));
                if (! $registered) {
                    throw new RuntimeException('Font CV Maker tidak dapat didaftarkan: ' . $style['file']);
                }
            }
        }

        if ($isAtsTemplate) {
            $atsFontDirectory = ROOTPATH . 'resources' . DIRECTORY_SEPARATOR . 'fonts';
            foreach (self::ATS_FONT_STYLES as $style) {
                $fontFile = $atsFontDirectory . DIRECTORY_SEPARATOR . $style['file'];
                if (! is_file($fontFile)) {
                    throw new RuntimeException('Font Arimo berlisensi tidak ditemukan: ' . $style['file']);
                }

                $registered = $dompdf->getFontMetrics()->registerFont([
                    'family' => 'Arimo',
                    'weight' => $style['weight'],
                    'style'  => 'normal',
                ], 'file://' . str_replace('\\', '/', $fontFile));
                if (! $registered) {
                    throw new RuntimeException('Font Arimo tidak dapat didaftarkan: ' . $style['file']);
                }
            }
        }

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paperSize);
        $dompdf->render();

        return new RenderedPdf($dompdf->output(), $dompdf->getCanvas()->get_page_count());
    }
}

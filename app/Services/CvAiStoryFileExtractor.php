<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use ZipArchive;

final class CvAiStoryFileExtractor
{
    public const MAX_FILE_BYTES = 2_000_000;

    private const TEXT_EXTENSIONS = ['txt', 'md', 'markdown', 'csv', 'json', 'rtf'];

    public function extract(UploadedFile $file): string
    {
        $size = $file->getSize();
        if ($size === false || $size < 1 || $size > self::MAX_FILE_BYTES) {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_size'));
        }
        if (! $file->isValid() || $file->hasMoved()) {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_invalid'));
        }

        $extension = strtolower(trim($file->getClientExtension()));
        if (! in_array($extension, [...self::TEXT_EXTENSIONS, 'docx'], true)) {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_type'));
        }

        $contents = $extension === 'docx'
            ? $this->extractDocx($file)
            : $this->extractText($file);

        $contents = preg_replace('/\x{FEFF}/u', '', $contents) ?? $contents;
        $contents = preg_replace('/[ \t]+\R/u', "\n", $contents) ?? $contents;
        $contents = preg_replace('/\R{3,}/u', "\n\n", $contents) ?? $contents;
        $contents = trim($contents);

        if ($contents === '') {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_empty'));
        }

        return mb_substr($contents, 0, 8000, 'UTF-8');
    }

    private function extractText(UploadedFile $file): string
    {
        $path = $file->getTempName();
        $contents = is_string($path) ? @file_get_contents($path) : false;
        if (! is_string($contents) || $contents === '' || str_contains($contents, "\0")) {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_empty'));
        }

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'UTF-8, Windows-1252, ISO-8859-1');
        }

        $extension = strtolower(trim($file->getClientExtension()));
        if ($extension === 'rtf') {
            $contents = $this->extractRtfText($contents);
        }

        return $contents;
    }

    private function extractRtfText(string $rtf): string
    {
        $rtf = preg_replace('/\\\\([a-z]+)(-?\d+)? ?/i', ' ', $rtf) ?? $rtf;
        $rtf = preg_replace('/\{|\}/', '', $rtf) ?? $rtf;
        $rtf = preg_replace('/\\\\[\\\\\'{}]/', '', $rtf) ?? $rtf;

        return html_entity_decode(strip_tags($rtf), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function extractDocx(UploadedFile $file): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_type'));
        }

        $zip = new ZipArchive();
        if ($zip->open($file->getTempName()) !== true) {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_invalid'));
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (! is_string($xml) || $xml === '') {
            throw new CvAiStoryFileException(lang('Dashboard.ai_file_empty'));
        }

        $xml = preg_replace('/<w:(p|br|tab)[^>]*\/?>/iu', "\n", $xml) ?? $xml;
        $text = strip_tags($xml);
        $text = html_entity_decode($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return $text;
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

final class CvAiSanitizer
{
    /**
     * @param array<string, string> $personalData
     */
    public function sanitize(string $story, array $personalData): string
    {
        foreach ($personalData as $value) {
            $value = trim($value);
            if ($value !== '') {
                $story = str_ireplace($value, '[disamarkan]', $story);
            }
        }

        $story = preg_replace(
            '/(?<![\w.+-])[\w.!#$%&\'*+\/=?^_`{|}~-]+@[\w-]+(?:\.[\w-]+)+(?![\w-])/u',
            '[email disamarkan]',
            $story,
        ) ?? $story;
        $story = preg_replace(
            '/(?<!\w)(?:\+?62|0)(?:[\s().-]*\d){8,13}(?!\w)/u',
            '[nomor telepon disamarkan]',
            $story,
        ) ?? $story;
        $story = preg_replace(
            '/(?<![\p{L}\d@])(?:(?:https?:\/\/|www\.)?[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+)(?:\/[^\s<>"\'(),;!?]*)?/iu',
            '[tautan disamarkan]',
            $story,
        ) ?? $story;
        $story = preg_replace(
            '/(?<!\d)(?:\d[\s.-]?){9,19}\d(?!\d)/u',
            '[nomor identitas atau rekening disamarkan]',
            $story,
        ) ?? $story;
        $story = preg_replace(
            '/(?<![\p{L}])(?:nol|kosong|satu|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan)(?:(?:[\s,.-]+)(?:nol|kosong|satu|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan)){7,}(?![\p{L}])/iu',
            '[nomor telepon disamarkan]',
            $story,
        ) ?? $story;
        $story = preg_replace(
            '/(?<![\p{L}])(?:jalan|jl\.?|jln\.?|gang|gg\.?)\s+[^,\r\n]+?(?=\s+\b(?:tinggal|berdomisili|mengelola|bekerja|memiliki|membuat|menyusun|mengembangkan)\b|[,;\r\n]|$)/iu',
            '[alamat disamarkan]',
            $story,
        ) ?? $story;
        $story = preg_replace(
            '/(?<![\p{L}\d])(?:RT\s*\d{1,3}\s*(?:[\/.-]\s*)?RW\s*\d{1,3}|RW\s*\d{1,3}\s*(?:[\/.-]\s*)?RT\s*\d{1,3})\b/iu',
            '[alamat disamarkan]',
            $story,
        ) ?? $story;

        return trim($story);
    }
}

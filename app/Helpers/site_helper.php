<?php

/**
 * 공통 도우미 함수 (app/Config/Autoload.php 에서 자동 로드).
 */

if (! function_exists('format_bytes')) {
    /** 파일 크기 표시: 30318187 → "28.9 MB" */
    function format_bytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '';
        }

        return $bytes >= 1048576 ? sprintf('%.1f MB', $bytes / 1048576) : sprintf('%d KB', max(1, (int) round($bytes / 1024)));
    }
}

if (! function_exists('lines_to_array')) {
    /** 관리자 textarea(한 줄에 하나) → 배열 */
    function lines_to_array(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $out[] = $line;
            }
        }

        return $out;
    }
}

if (! function_exists('array_to_lines')) {
    /** 배열 → 관리자 textarea(한 줄에 하나) */
    function array_to_lines(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map('strval', $value)) : (string) $value;
    }
}

if (! function_exists('make_slug')) {
    /** 영문 소문자·숫자·하이픈 식별자 (URL·이미지 파일명에 사용) */
    function make_slug(string $text, int $max = 60): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');

        return substr($slug, 0, $max);
    }
}

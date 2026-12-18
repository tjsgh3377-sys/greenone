<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * 관리자 파일 업로드 — 표준 보안 규칙 적용
 *  - 화이트리스트: 이미지 jpg/png, 문서 pdf (확장자 + MIME + 파일 내용 모두 확인)
 *  - 최대 용량: Config\Upload (기본 5MB)
 *  - 파일명은 서버에서 새로 만든다(원래 이름 사용 안 함)
 *  - 이미지는 웹용 WebP 로 변환·축소해 저장한다(원본 파일은 보관하지 않음)
 *  - DB 에는 public/ 기준 상대 경로(uploads/…)만 저장한다
 */
class Uploader
{
    private const IMAGE_EXT  = ['jpg', 'jpeg', 'png'];
    private const IMAGE_MIME = ['image/jpeg', 'image/png'];

    private \Config\Upload $config;

    public function __construct()
    {
        $this->config = config('Upload');
    }

    /**
     * 이미지 업로드 → WebP 변환.
     *
     * @param string $dir   uploads/ 아래 폴더 (예: products/lt-accent)
     * @param string $name  파일명 앞부분 (영문). 뒤에 임의 문자열이 붙는다.
     * @param list<array{max:int,q?:int,sub?:string}> $sizes 긴 변 최대 px, 품질, 하위 폴더(예: thumb/)
     *
     * @return list<array{src:string,w:int,h:int}> sizes 순서대로
     */
    public function image(UploadedFile $file, string $dir, string $name, array $sizes = [['max' => 2000]]): array
    {
        $this->checkFile($file, self::IMAGE_EXT, self::IMAGE_MIME, $this->config->maxImageMB);
        $tmp  = $file->getTempName();
        $info = @getimagesize($tmp);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new RuntimeException('이미지 파일이 아니거나 손상된 파일입니다.');
        }
        $src = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($tmp) : @imagecreatefromjpeg($tmp);
        if (! $src) {
            throw new RuntimeException('이미지를 읽을 수 없습니다.');
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $src = $this->applyExifOrientation($src, $tmp);
        }
        $base = make_slug($name, 40) ?: 'image';
        $file_name = $base . '-' . bin2hex(random_bytes(4)) . '.webp';
        $out  = [];
        foreach ($sizes as $size) {
            $w0    = imagesx($src);
            $h0    = imagesy($src);
            $ratio = min(1, ($size['max'] ?? 2000) / max($w0, $h0));
            $w     = max(1, (int) round($w0 * $ratio));
            $h     = max(1, (int) round($h0 * $ratio));
            $dst   = imagecreatetruecolor($w, $h);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $w0, $h0);
            $rel = $this->relPath($dir . '/' . ($size['sub'] ?? '') . $file_name);
            $this->ensureDir(dirname(FCPATH . $rel));
            if (! imagewebp($dst, FCPATH . $rel, (int) ($size['q'] ?? 86))) {
                imagedestroy($dst);
                throw new RuntimeException('이미지를 저장하지 못했습니다.');
            }
            imagedestroy($dst);
            $out[] = ['src' => $rel, 'w' => $w, 'h' => $h];
        }
        imagedestroy($src);

        return $out;
    }

    /**
     * PDF 업로드.
     *
     * @return array{path:string,size:int}
     */
    public function pdf(UploadedFile $file, string $dir = 'docs', string $name = 'file'): array
    {
        $this->checkFile($file, ['pdf'], ['application/pdf'], $this->config->maxPdfMB);
        $fh    = fopen($file->getTempName(), 'rb');
        $magic = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($magic !== '%PDF-') {
            throw new RuntimeException('PDF 파일이 아닙니다.');
        }
        $file_name = (make_slug($name, 40) ?: 'file') . '-' . bin2hex(random_bytes(4)) . '.pdf';
        $rel       = $this->relPath($dir . '/' . $file_name);
        $this->ensureDir(dirname(FCPATH . $rel));
        $size = $file->getSize();
        $file->move(dirname(FCPATH . $rel), basename($rel));

        return ['path' => $rel, 'size' => (int) $size];
    }

    /** uploads/ 안의 파일만 삭제 (기존 images/ 폴더의 기본 이미지는 지우지 않는다) */
    public function remove(?string $rel): void
    {
        $rel = (string) $rel;
        if ($rel === '' || str_contains($rel, '..') || ! str_starts_with($rel, $this->config->baseDir . '/')) {
            return;
        }
        if (is_file(FCPATH . $rel)) {
            @unlink(FCPATH . $rel);
        }
    }

    private function checkFile(UploadedFile $file, array $exts, array $mimes, int $maxMB): void
    {
        if (! $file->isValid()) {
            throw new RuntimeException('파일 업로드에 실패했습니다: ' . $file->getErrorString());
        }
        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, $exts, true)) {
            throw new RuntimeException('허용되지 않는 파일 형식입니다. (' . strtoupper(implode(', ', array_unique(array_map(fn ($e) => $e === 'jpeg' ? 'jpg' : $e, $exts)))) . '만 가능)');
        }
        if (! in_array($file->getMimeType(), $mimes, true)) {
            throw new RuntimeException('파일 내용이 확장자와 맞지 않습니다.');
        }
        if ($file->getSize() > $maxMB * 1048576) {
            throw new RuntimeException('파일 용량이 너무 큽니다. (최대 ' . $maxMB . 'MB)');
        }
    }

    private function relPath(string $path): string
    {
        $path = preg_replace('#[^A-Za-z0-9/_.-]#', '-', $path);
        $path = preg_replace('#/+#', '/', str_replace('..', '', $path));

        return $this->config->baseDir . '/' . trim($path, '/');
    }

    private function ensureDir(string $dir): void
    {
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('업로드 폴더를 만들 수 없습니다. public/uploads 쓰기 권한을 확인하세요.');
        }
    }

    /** 휴대폰 사진의 회전 정보(EXIF) 반영 */
    private function applyExifOrientation(\GdImage $img, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $deg  = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $deg ? (imagerotate($img, $deg, 0) ?: $img) : $img;
    }
}

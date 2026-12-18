<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * 파일 업로드 설정 (표준: 화이트리스트 jpg/png/pdf, 최대 5MB, 파일명 재생성)
 * .env 에서 바꿀 수 있다. 예) upload.maxPdfMB = 40  (카탈로그 PDF 가 5MB 를 넘는 경우)
 */
class Upload extends BaseConfig
{
    /** 이미지 최대 용량(MB) — jpg, png */
    public int $maxImageMB = 5;

    /** PDF 최대 용량(MB) */
    public int $maxPdfMB = 5;

    /** 업로드 저장 위치 (public/ 기준). DB 에는 이 경로로 시작하는 상대 경로만 저장한다. */
    public string $baseDir = 'uploads';
}

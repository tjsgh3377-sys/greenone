# 그린원 주식회사 (GreenOne Co., Ltd.) 홈페이지 — CodeIgniter 4

도로표지병 · LED 경관조명 전문 제조기업 그린원의 국문/영문 홈페이지와 관리자 페이지입니다.
「AI 웹사이트 제작 표준」(PHP 8.2 + CodeIgniter 4 + MySQL 5.6 + HTML/CSS/JS)에 맞춰 기존 정적 사이트(main 브랜치)를 다시 만든 버전입니다.

- 홈페이지: 서버에서 DB 내용을 읽어 화면을 만든다 (`/ko/…`, `/en/…`). 화면 구성·문구는 기존 정적 사이트와 동일.
- 관리자: `/admin` — 제품·카테고리·설치사례·인증서·자료실·페이지 문구·회사 정보·메뉴·SEO·문의 내역·관리자 계정
- 문의하기: 양식 → `/api/contact` → DB 저장 → 관리자 [문의 내역]에서 확인

## 서버 요구사항

| 항목 | 내용 |
| --- | --- |
| PHP | 8.2 이상, 확장 `intl` `mbstring` `mysqli` `gd`(WebP 지원) `fileinfo` `json` |
| DB | MySQL 5.6 이상 (5.7 이상 권장), 문자셋 `utf8mb4_unicode_ci` |
| 웹서버 | Apache(mod_rewrite) 또는 Nginx. **문서 루트는 `public/`** |
| 쓰기 권한 | `writable/`, `public/uploads/` (775) |

## 설치 · 실행 순서

```bash
composer install                       # vendor/ 생성 (CI4 의 system 은 vendor/codeigniter4/framework/system)
cp .env.example .env                   # .env 복사 후 도메인·DB 정보 입력
php spark migrate                      # 테이블 생성 (16개)
php spark db:seed InitialDataSeeder    # 기존 사이트 콘텐츠(app/Database/Seeds/data/*.json)를 DB 로 이전 — 최초 1회
php spark admin:create 아이디 "이름"    # 첫 관리자 계정 (임시 비밀번호가 표시됨 → 로그인 후 바로 변경)
chmod -R 775 writable/
chmod -R 775 public/uploads/
php spark serve                        # 로컬 실행 → http://localhost:8080
```

이 PC처럼 MySQL 이 없는 환경에서는 `.env.example` 맨 아래의 SQLite 설정으로 로컬 확인만 할 수 있습니다. 운영 서버는 MySQL 을 사용합니다.

## 폴더 구조

```
app/
├── Config/            Routes.php(라우트) · Filters.php(adminAuth·csrf) · Database.php · Session.php(DB 세션) · Upload.php(업로드 한도)
├── Controllers/
│   ├── Admin/         관리자 (AdminController 공통 → 화면별 컨트롤러)
│   ├── Api/           Contact.php — 문의 접수 API
│   └── *.php          홈페이지: Home · Company · Product · Page · Seo(sitemap·robots) · Errors(404)
├── Models/            테이블별 모델 (ContentModel: 저장 시 홈페이지 캐시 자동 갱신)
├── Views/
│   ├── admin/         관리자 화면 (layout.php 공통 레이아웃)
│   └── front/         홈페이지 화면 (layout.php 공통 레이아웃, partials/)
├── Filters/AdminAuth.php
├── Libraries/         SiteData(DB → 화면 데이터 조립·캐시) · Site(화면 도우미) · Uploader(업로드 보안)
├── Commands/          admin:create
├── Helpers/site_helper.php
└── Database/
    ├── Migrations/    테이블 16개
    └── Seeds/         InitialDataSeeder + data/(기존 사이트 원본 JSON)
public/                문서 루트
├── index.html         언어 선택(브라우저 언어 → /ko/ 또는 /en/)
├── index.php          CI4 진입점
├── css/  site.css(홈페이지) · admin.css(관리자)
├── js/   site.js(홈페이지) · admin.js(관리자) · lang-redirect.js
├── images/            기본 이미지(브랜드·제품·설치사례·인증서)
└── uploads/           관리자 업로드 파일 (DB 에는 상대 경로만 저장)
writable/              캐시·로그·세션 (775)
docs/                  카탈로그 매핑·확인 필요 항목·디자인 시스템, legacy/(정적 사이트 시절 문서)
```

## 주소

| 화면 | 주소 |
| --- | --- |
| 메인 | `/ko/`, `/en/` (`/` 는 브라우저 언어에 따라 이동) |
| 회사소개 | `/ko/about`, `/ko/greeting`, `/ko/philosophy`, `/ko/certificates`, `/ko/location` |
| 제품 목록 · 상세 | `/ko/road-stud`, `/ko/lighting`, `/ko/products/lt-accent` |
| 설치사례 · 자료실 · 문의 | `/ko/applications`, `/ko/resources`, `/ko/contact` |
| 검색엔진 | `/sitemap.xml`, `/robots.txt` (DB 내용으로 자동 생성) |
| 관리자 | `/admin` |

예전 정적 사이트 주소(`/ko/about.html`, `/ko/products/lt-accent.html`)는 새 주소로 301 이동합니다.

관리자는 비공개로 저장한 항목도 주소 끝에 `?preview=1` 을 붙여 미리 볼 수 있습니다(로그인한 관리자에게만 적용).

## 표준 적용 내역

| 표준 항목 | 적용 |
| --- | --- |
| 디렉토리 · 네이밍 | 위 구조. 컨트롤러 PascalCase, 모델 `…Model`, 뷰 snake_case, 메서드 camelCase, 변수 snake_case, 테이블 snake_case 복수형, 라우트 kebab-case |
| SQL 인젝션 | 모델 · Query Builder 만 사용 |
| XSS | 뷰 출력은 모두 `esc()` |
| CSRF | 전역 `csrf` 필터. 관리자 폼은 `csrf_field()`, 문의 API 는 `X-CSRF-TOKEN` 헤더 |
| 비밀번호 | `password_hash(…, PASSWORD_DEFAULT)` / `password_verify`, 로그인 시도 제한(5분 10회) |
| 파일 업로드 | jpg·png·pdf 만 (확장자 + MIME + 내용 확인), 최대 5MB, 파일명 서버에서 재생성, 이미지는 WebP 로 변환, `public/uploads/.htaccess` 로 스크립트 실행 차단 |
| 세션 | DB 저장 (`ci_sessions`) |
| API 응답 | `{ status, message, data }` (메시지는 한국어) |
| adminAuth 필터 | 세션에 `admin_id` 없으면 `/admin/login` |
| DB | PK `id` INT UNSIGNED, `created_at`·`updated_at`, 삭제 기능 테이블 `deleted_at`(소프트 딜리트), 논리 외래키, utf8mb4_unicode_ci |
| 인라인 CSS/JS 금지 | 뷰에 `style=""`·스크립트 없음 (간격은 `site.css` 의 `u-` 유틸리티 클래스) |

### 표준과 다르게 처리한 부분 (사유)

- **홈페이지 컨트롤러·뷰 위치**: 표준에는 `Controllers/Admin`·`Api`, `Views/admin` 만 있어, 서버 렌더링 홈페이지용으로 `Controllers/*.php` 와 `Views/front/` 를 추가했습니다.
- **`ci_sessions` 테이블**: CI4 세션 핸들러가 정한 구조라 `id` 가 VARCHAR(128) 이고 `created_at`·`updated_at` 대신 `timestamp` 컬럼을 씁니다.
- **JSON 값 컬럼**: MySQL 5.6 에는 JSON 타입이 없어 사양·설명 목록 등은 TEXT 에 JSON 문자열로 저장합니다. 인덱스 컬럼은 utf8mb4 길이 제한(767바이트) 안으로 잡았습니다.
- **`security.csrfProtection`**: 표준 예시의 `true` 는 CI4 에서 쓰는 값이 아니어서 `'cookie'` 로 두고, CSRF 검사 자체는 전역 필터로 켭니다.
- **`<script type="application/ld+json">`**: 검색엔진용 구조화 데이터(실행 코드 아님)라 뷰에 둡니다.
- **카탈로그 PDF**: 현재 파일이 약 29MB 라 5MB 업로드 한도를 넘습니다. 초기 파일은 저장소에 포함했고, 관리자에서 교체하려면 PDF 를 압축하거나 `.env` 의 `upload.maxPdfMB` 를 올려야 합니다.

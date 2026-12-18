<?php

use CodeIgniter\Router\RouteCollection;

/**
 * 라우트 — 주소는 kebab-case.
 *  /admin/*  관리자 (로그인 외에는 adminAuth 필터)
 *  /api/*    API (JSON 응답, CSRF 필터 적용)
 *  /ko/*, /en/*  홈페이지 (서버 렌더링)
 *
 * @var RouteCollection $routes
 */
$routes->addPlaceholder('lang', 'ko|en');

// ───────────── 관리자 ─────────────
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::doLogin');
    $routes->get('logout', 'Auth::logout');

    // adminAuth 필터 적용 구간
    $routes->group('', ['filter' => 'adminAuth'], static function ($routes) {
        $routes->get('/', 'Dashboard::index');
        $routes->get('dashboard', 'Dashboard::index');

        // 목록 · 등록 · 수정 · 삭제 공통 주소 규칙
        $crud = static function (string $path, string $controller) use ($routes) {
            $routes->get($path, $controller . '::index');
            $routes->get($path . '/create', $controller . '::create');
            $routes->post($path . '/store', $controller . '::store');
            $routes->get($path . '/edit/(:num)', $controller . '::edit/$1');
            $routes->post($path . '/update/(:num)', $controller . '::update/$1');
            $routes->post($path . '/delete/(:num)', $controller . '::delete/$1');
        };

        $crud('product-groups', 'ProductGroup');
        $routes->get('products/create/(:num)', 'Product::create/$1');
        $routes->post('products/store', 'Product::store');
        $routes->get('products/edit/(:num)', 'Product::edit/$1');
        $routes->post('products/update/(:num)', 'Product::update/$1');
        $routes->post('products/delete/(:num)', 'Product::delete/$1');
        $routes->post('product-images/delete/(:num)', 'Product::deleteImage/$1');

        $crud('categories', 'Category');
        $routes->post('subcategories/store', 'Category::storeSubcategory');
        $routes->post('subcategories/update/(:num)', 'Category::updateSubcategory/$1');
        $routes->post('subcategories/delete/(:num)', 'Category::deleteSubcategory/$1');

        $crud('installations', 'Installation');
        $routes->get('installation-scenes', 'InstallationScene::index');
        $routes->post('installation-scenes/store', 'InstallationScene::store');
        $routes->post('installation-scenes/update/(:num)', 'InstallationScene::update/$1');
        $routes->post('installation-scenes/delete/(:num)', 'InstallationScene::delete/$1');

        $crud('certificates', 'Certificate');
        $crud('downloads', 'Download');
        $crud('navigation', 'Navigation');
        $crud('seo-pages', 'SeoPage');
        $crud('admin-users', 'AdminUser');

        $routes->get('site-texts', 'SiteText::index');
        $routes->post('site-texts/update', 'SiteText::update');
        $routes->get('settings', 'Setting::index');
        $routes->post('settings/update', 'Setting::update');

        $routes->get('inquiries', 'Inquiry::index');
        $routes->get('inquiries/show/(:num)', 'Inquiry::show/$1');
        $routes->post('inquiries/update/(:num)', 'Inquiry::update/$1');
        $routes->post('inquiries/delete/(:num)', 'Inquiry::delete/$1');

        $routes->get('account', 'Account::index');
        $routes->post('account/password', 'Account::updatePassword');
    });
});

// ───────────── API ─────────────
$routes->group('api', ['namespace' => 'App\Controllers\Api'], static function ($routes) {
    $routes->post('contact', 'Contact::submit');
});

// ───────────── 홈페이지 ─────────────
$routes->get('/', 'Home::root');
$routes->get('sitemap.xml', 'Seo::sitemap');
$routes->get('robots.txt', 'Seo::robots');
$routes->get('(:lang)', 'Home::index/$1');
$routes->get('(:lang)/about', 'Company::overview/$1');
$routes->get('(:lang)/greeting', 'Company::greeting/$1');
$routes->get('(:lang)/philosophy', 'Company::philosophy/$1');
$routes->get('(:lang)/certificates', 'Company::certificates/$1');
$routes->get('(:lang)/location', 'Company::location/$1');
$routes->get('(:lang)/applications', 'Page::applications/$1');
$routes->get('(:lang)/resources', 'Page::resources/$1');
$routes->get('(:lang)/contact', 'Page::contact/$1');
$routes->get('(:lang)/products/(:segment)', 'Product::detail/$1/$2');
// 예전 정적 사이트 주소(…/about.html)는 새 주소로 영구 이동
$routes->get('(:lang)/(.+)\.html', 'Home::legacy/$1/$2');
// 제품 카테고리 목록 (/ko/road-stud, /ko/lighting …) — 맨 마지막에 둔다
$routes->get('(:lang)/(:segment)', 'Product::category/$1/$2');

$routes->set404Override('App\Controllers\Errors::show404');

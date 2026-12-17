<?php
/**
 * Front Controller — ETK Equipamentos
 */

declare(strict_types=1);

$bootstrapCandidates = [
    dirname(__DIR__) . '/app/bootstrap.php',
    dirname(__DIR__) . '/etk_app/app/bootstrap.php',
];

$bootstrapFile = null;
foreach ($bootstrapCandidates as $cand) {
    if (is_file($cand)) {
        $bootstrapFile = $cand;
        break;
    }
}

if ($bootstrapFile === null) {
    http_response_code(500);
    echo 'Aplicação ETK não encontrada. Verifique a localização da pasta app/.';
    exit;
}

$container = require $bootstrapFile;
/** @var array $config */
$config = $container['config'];
/** @var Auth $auth */
$auth = $container['auth'];
/** @var CatalogRepository $repo */
$repo = $container['repo'];

$publicCtrl = new PublicController($repo, $config);
$adminCtrl = new AdminController($auth, $repo, $config);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = '/' . trim($uriPath, '/');
if ($path !== '/') {
    $path = rtrim($path, '/');
}

// Rotas de API Admin (exigem método adequado)
if (strpos($path, '/api/admin/') === 0) {
    set_exception_handler(function (Throwable $e) {
        error_log('ETK API error: ' . $e->getMessage());
        Security::jsonResponse(['ok' => false, 'error' => 'Erro interno ao processar requisição.'], 500);
    });
    $postRoutes = [
        '/api/admin/bootstrap'            => 'apiBootstrapAdmin',
        '/api/admin/login'                => 'apiLogin',
        '/api/admin/logout'               => 'apiLogout',
        '/api/admin/upload-image'         => 'apiUploadImage',
        '/api/admin/home'                 => 'apiSaveHome',
        '/api/admin/categories'           => 'apiSaveCategory',
        '/api/admin/categories/toggle'    => 'apiToggleCategory',
        '/api/admin/products'             => 'apiSaveProduct',
        '/api/admin/products/toggle'      => 'apiToggleProduct',
        '/api/admin/parts'                => 'apiSavePart',
        '/api/admin/parts/toggle'         => 'apiTogglePart',
        '/api/admin/parts/delete'         => 'apiDeletePart',
        '/api/admin/representatives/approve' => 'apiApproveRepresentative',
        '/api/admin/representatives/create'  => 'apiCreateRepresentative',
        '/api/admin/representatives/toggle'  => 'apiToggleRepresentative',
        '/api/admin/representatives/update'  => 'apiUpdateRepresentative',
        '/api/admin/representatives/delete'  => 'apiDeleteRepresentative',
        '/api/admin/about'                => 'apiSaveAbout',
        '/api/admin/restore-previous'     => 'apiRestorePrevious',
        '/api/admin/change-password'      => 'apiChangeOwnPassword',
        '/api/admin/users/create'         => 'apiCreateUser',
        '/api/admin/users/toggle'         => 'apiToggleUser',
        '/api/admin/users/reset-password' => 'apiResetUserPassword',
    ];

    $getRoutes = [
        '/api/admin/me'    => 'apiMe',
        '/api/admin/state' => 'apiState',
    ];

    if ($method === 'POST' && isset($postRoutes[$path])) {
        $action = $postRoutes[$path];
        $adminCtrl->$action();
        exit;
    }

    if ($method === 'GET' && isset($getRoutes[$path])) {
        $action = $getRoutes[$path];
        $adminCtrl->$action();
        exit;
    }

    Security::jsonResponse(['ok' => false, 'error' => 'Endpoint ou método não suportado.'], 404);
}

// API pública de busca em tempo real
if ($path === '/api/search' && $method === 'GET') {
    $publicCtrl->searchApi();
    exit;
}

// API pública de candidatura a representante
if ($path === '/api/representatives/apply' && $method === 'POST') {
    $publicCtrl->apiApplyRepresentative();
    exit;
}

// SEO: Sitemap & Robots
if ($path === '/sitemap.xml' && $method === 'GET') {
    $publicCtrl->renderSitemapXml();
    exit;
}
if ($path === '/robots.txt' && $method === 'GET') {
    $publicCtrl->renderRobotsTxt();
    exit;
}

// Painel Administrativo SSR
if ($path === '/admin' && $method === 'GET') {
    $adminCtrl->renderAdminPage();
    exit;
}

// Rotas Públicas SSR
if ($path === '/' && $method === 'GET') {
    $publicCtrl->renderHome();
    exit;
}
if ($path === '/pecas' && $method === 'GET') {
    $publicCtrl->renderPieces();
    exit;
}
if ($path === '/assistencia-tecnica' && $method === 'GET') {
    $publicCtrl->renderSupport();
    exit;
}
if ($path === '/contato' && $method === 'GET') {
    $publicCtrl->renderContact();
    exit;
}
if ($path === '/representantes' && $method === 'GET') {
    $publicCtrl->renderRepresentatives();
    exit;
}

if (preg_match('#^/categorias/([a-zA-Z0-9\-_]+)$#', $path, $matches) && $method === 'GET') {
    $publicCtrl->renderCategory($matches[1]);
    exit;
}

if (preg_match('#^/produtos/([a-zA-Z0-9\-_]+)$#', $path, $matches) && $method === 'GET') {
    $publicCtrl->renderProduct($matches[1]);
    exit;
}

$publicCtrl->renderNotFound();

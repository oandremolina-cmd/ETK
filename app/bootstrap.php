<?php
/**
 * Bootstrap da aplicação ETK Equipamentos (PHP + MySQL)
 */

declare(strict_types=1);

define('ETK_APP_ROOT', __DIR__);
define('ETK_BASE_ROOT', dirname(__DIR__));

// Localiza config.php fora da pasta pública (prioriza pasta config irmã de app/)
$configCandidates = [
    ETK_BASE_ROOT . '/config/config.php',
    dirname(ETK_BASE_ROOT) . '/etk_config/config.php',
];

$configPath = null;
foreach ($configCandidates as $candidate) {
    if (is_file($candidate)) {
        $configPath = $candidate;
        break;
    }
}

if ($configPath === null) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Configuração Pendente</title></head>'
       . '<body style="font-family:sans-serif;padding:40px;max-width:640px;margin:auto;color:#111827">'
       . '<h1>Configuração inicial pendente</h1>'
       . '<p>O arquivo <code>config/config.php</code> ainda não foi criado fora da pasta pública.</p>'
       . '<p>Consulte o guia <code>DEPLOY_GODADDY.md</code> para concluir a configuração do MySQL.</p>'
       . '</body></html>';
    exit;
}

/** @var array $config */
$config = require $configPath;

date_default_timezone_set((string) ($config['timezone'] ?? 'America/Sao_Paulo'));

$isProd = ($config['app_env'] ?? 'production') === 'production';
ini_set('display_errors', $isProd ? '0' : '1');
ini_set('log_errors', '1');

require_once ETK_APP_ROOT . '/Security.php';
require_once ETK_APP_ROOT . '/Auth.php';
require_once ETK_APP_ROOT . '/CatalogRepository.php';
require_once ETK_APP_ROOT . '/PublicController.php';
require_once ETK_APP_ROOT . '/AdminController.php';

$dbCfg = $config['db'] ?? [];
$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    $dbCfg['host'] ?? 'localhost',
    (int) ($dbCfg['port'] ?? 3306),
    $dbCfg['name'] ?? 'etk_catalogo',
    $dbCfg['charset'] ?? 'utf8mb4'
);

try {
    $pdo = new PDO($dsn, (string) ($dbCfg['user'] ?? ''), (string) ($dbCfg['pass'] ?? ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (Throwable $e) {
    error_log('ETK DB connection error: ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Serviço Temporariamente Indisponível</title></head>'
       . '<body style="font-family:sans-serif;padding:40px;max-width:640px;margin:auto;color:#111827">'
       . '<h1>Banco de dados indisponível</h1>'
       . '<p>Não foi possível conectar ao MySQL no momento. Verifique as credenciais em <code>config/config.php</code> e se o schema foi importado.</p>'
       . '</body></html>';
    exit;
}

return [
    'config' => $config,
    'pdo'    => $pdo,
    'auth'   => new Auth($pdo, $config),
    'repo'   => new CatalogRepository($pdo),
];

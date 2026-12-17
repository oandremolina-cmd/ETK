<?php
/**
 * Script CLI para criar o primeiro usuário administrador (ou novos administradores) com senha forte hasheada.
 * Uso via SSH no servidor:
 *   php cli/create-admin.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script só pode ser executado via linha de comando (CLI).');
}

$container = require dirname(__DIR__) . '/app/bootstrap.php';
/** @var Auth $auth */
$auth = $container['auth'];

echo "=== ETK Equipamentos — Criação de Usuário Admin ===\n\n";
echo "Usuário (ex: admin.etk): ";
$username = trim((string) fgets(STDIN));

echo "E-mail: ";
$email = trim((string) fgets(STDIN));

echo "Nome completo: ";
$fullName = trim((string) fgets(STDIN));

echo "Papel (admin/editor) [admin]: ";
$role = strtolower(trim((string) fgets(STDIN)));
if ($role === '') {
    $role = 'admin';
}

echo "Senha forte (mín. 12 chars, maiúscula, minúscula, número e símbolo): ";
$password = trim((string) fgets(STDIN));

$res = $auth->createUser($username, $email, $fullName, $password, $role, null, 'cli');
if (!$res['ok']) {
    fwrite(STDERR, "\n[ERRO] " . ($res['error'] ?? 'Falha ao criar usuário.') . "\n");
    exit(1);
}

echo "\n[OK] Usuário '{$username}' ({$role}) criado com sucesso (ID: {$res['user_id']}).\n";

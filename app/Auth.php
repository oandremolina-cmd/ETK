<?php
/**
 * Autenticação Server-Side, sessões opacas no MySQL, CSRF, rate limit e RBAC.
 */

class Auth
{
    private PDO $pdo;
    private array $config;
    private ?array $currentSession = null;

    public function __construct(PDO $pdo, array $config)
    {
        $this->pdo = $pdo;
        $this->config = $config;
    }

    public function hasAnyAdminUser(): bool
    {
        $count = (int) $this->pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
        return $count > 0;
    }

    public function createInitialAdmin(string $bootstrapToken, string $username, string $email, string $fullName, string $password): array
    {
        if ($this->hasAnyAdminUser()) {
            return ['ok' => false, 'status' => 403, 'error' => 'Configuração inicial já foi concluída.'];
        }

        $expected = (string) ($this->config['security']['bootstrap_token'] ?? '');
        if ($expected === '' || $expected === 'ALTERE_ESTE_TOKEN_ALEATORIO_PARA_PRIMEIRO_ACESSO') {
            return ['ok' => false, 'status' => 403, 'error' => 'Defina um bootstrap_token exclusivo no arquivo config/config.php antes de criar o primeiro admin.'];
        }

        if (!hash_equals($expected, trim($bootstrapToken))) {
            return ['ok' => false, 'status' => 403, 'error' => 'Token de configuração inválido.'];
        }

        return $this->createUser($username, $email, $fullName, $password, 'admin', null, 'bootstrap');
    }

    public function createUser(string $username, string $email, string $fullName, string $password, string $role, ?int $actorId, string $actorUsername): array
    {
        $username = strtolower(trim($username));
        $email = strtolower(trim($email));
        $fullName = trim($fullName);
        $role = in_array($role, ['admin', 'editor', 'operador'], true) ? $role : 'editor';

        if (!preg_match('/^[a-z0-9._-]{3,40}$/', $username)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Usuário deve ter de 3 a 40 caracteres (letras minúsculas, números, ., _ ou -).'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 422, 'error' => 'E-mail inválido.'];
        }

        [$validPass, $passErr] = Security::validatePasswordStrength($password);
        if (!$validPass) {
            return ['ok' => false, 'status' => 422, 'error' => $passErr];
        }

        $check = $this->pdo->prepare('SELECT id FROM admin_users WHERE username = :u OR email = :e LIMIT 1');
        $check->execute([':u' => $username, ':e' => $email]);
        if ($check->fetch()) {
            return ['ok' => false, 'status' => 409, 'error' => 'Usuário ou e-mail já cadastrado.'];
        }

        $hash = Security::hashPassword($password);
        $stmt = $this->pdo->prepare(
            'INSERT INTO admin_users (username, email, full_name, password_hash, role, is_active, password_changed_at)
             VALUES (:u, :e, :n, :h, :r, 1, NOW())'
        );
        $stmt->execute([
            ':u' => $username,
            ':e' => $email,
            ':n' => $fullName !== '' ? $fullName : $username,
            ':h' => $hash,
            ':r' => $role,
        ]);

        $newId = (int) $this->pdo->lastInsertId();
        $this->logAudit($actorId, $actorUsername, 'user_create', 'admin_user', (string) $newId, [
            'username' => $username,
            'role' => $role,
        ]);

        return ['ok' => true, 'user_id' => $newId];
    }

    public function login(string $identifier, string $password): array
    {
        $ip = Security::getClientIp();
        $identifier = strtolower(trim($identifier));

        // 1. Rate limiting por IP
        if ($this->isIpBlocked($ip)) {
            $this->logAudit(null, $identifier ?: 'unknown', 'login_blocked_ip', 'auth', '', ['ip' => $ip]);
            return ['ok' => false, 'status' => 429, 'error' => 'Muitas tentativas deste IP. Aguarde alguns minutos e tente novamente.'];
        }

        if ($identifier === '' || $password === '') {
            $this->recordIpAttempt($ip);
            return ['ok' => false, 'status' => 422, 'error' => 'Informe usuário/e-mail e senha.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, username, email, full_name, password_hash, role, is_active, failed_login_attempts, locked_until
             FROM admin_users
             WHERE username = :uname OR email = :uemail
             LIMIT 1'
        );
        $stmt->execute([':uname' => $identifier, ':uemail' => $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || (int) $user['is_active'] !== 1) {
            $this->recordIpAttempt($ip);
            $this->logAudit(null, $identifier, 'login_failed', 'auth', '', ['reason' => 'not_found_or_inactive']);
            return ['ok' => false, 'status' => 401, 'error' => 'Credenciais inválidas.'];
        }

        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $this->logAudit((int) $user['id'], $user['username'], 'login_blocked_lockout', 'auth', (string) $user['id'], []);
            return ['ok' => false, 'status' => 423, 'error' => 'Conta temporariamente bloqueada por excesso de tentativas inválidas. Tente novamente em alguns minutos.'];
        }

        if (!Security::verifyPassword($password, $user['password_hash'])) {
            $this->recordIpAttempt($ip);
            $maxFails = (int) ($this->config['security']['max_login_attempts_user'] ?? 5);
            $lockMinutes = (int) ($this->config['security']['user_lockout_minutes'] ?? 15);
            $fails = (int) $user['failed_login_attempts'] + 1;
            $lockedUntil = $fails >= $maxFails
                ? date('Y-m-d H:i:s', time() + ($lockMinutes * 60))
                : null;

            $upd = $this->pdo->prepare(
                'UPDATE admin_users SET failed_login_attempts = :f, locked_until = :l WHERE id = :id'
            );
            $upd->execute([':f' => $fails, ':l' => $lockedUntil, ':id' => $user['id']]);

            $this->logAudit((int) $user['id'], $user['username'], 'login_failed', 'auth', (string) $user['id'], ['attempts' => $fails]);
            return ['ok' => false, 'status' => 401, 'error' => 'Credenciais inválidas.'];
        }

        // Sucesso: zera tentativas e cria sessão opaca no banco
        $this->pdo->prepare('UPDATE admin_users SET failed_login_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = :id')
            ->execute([':id' => $user['id']]);
        $this->clearIpAttempts($ip);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $csrfToken = bin2hex(random_bytes(32));
        $ttl = (int) ($this->config['security']['session_ttl_seconds'] ?? 28800);
        $expiresAt = date('Y-m-d H:i:s', time() + $ttl);
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

        $ins = $this->pdo->prepare(
            'INSERT INTO admin_sessions (id, admin_user_id, csrf_token, ip_address, user_agent, expires_at)
             VALUES (:sid, :uid, :csrf, :ip, :ua, :exp)'
        );
        $ins->execute([
            ':sid'  => $tokenHash,
            ':uid'  => $user['id'],
            ':csrf' => $csrfToken,
            ':ip'   => $ip,
            ':ua'   => $ua,
            ':exp'  => $expiresAt,
        ]);

        $this->setSessionCookie($rawToken, time() + $ttl);
        $this->logAudit((int) $user['id'], $user['username'], 'login_success', 'auth', (string) $user['id'], []);

        return [
            'ok' => true,
            'user' => [
                'id'        => (int) $user['id'],
                'username'  => $user['username'],
                'email'     => $user['email'],
                'full_name' => $user['full_name'],
                'role'      => $user['role'],
            ],
            'csrf_token' => $csrfToken,
        ];
    }

    public function getSessionUser(): ?array
    {
        if ($this->currentSession !== null) {
            return $this->currentSession ?: null;
        }

        $cookieName = (string) ($this->config['security']['session_cookie_name'] ?? 'etk_admin_sid');
        $rawToken = (string) ($_COOKIE[$cookieName] ?? '');
        if ($rawToken === '' || !preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            $this->currentSession = [];
            return null;
        }

        $tokenHash = hash('sha256', $rawToken);
        $stmt = $this->pdo->prepare(
            'SELECT s.id AS session_hash, s.csrf_token, s.expires_at,
                    u.id, u.username, u.email, u.full_name, u.role, u.is_active
             FROM admin_sessions s
             INNER JOIN admin_users u ON u.id = s.admin_user_id
             WHERE s.id = :sid
               AND s.revoked_at IS NULL
               AND s.expires_at > NOW()
               AND u.is_active = 1
             LIMIT 1'
        );
        $stmt->execute([':sid' => $tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $this->currentSession = [];
            return null;
        }

        $this->currentSession = [
            'id'           => (int) $row['id'],
            'username'     => $row['username'],
            'email'        => $row['email'],
            'full_name'    => $row['full_name'],
            'role'         => $row['role'],
            'csrf_token'   => $row['csrf_token'],
            'session_hash' => $row['session_hash'],
        ];

        return $this->currentSession;
    }

    public function requireAuth(): array
    {
        $user = $this->getSessionUser();
        if (!$user) {
            Security::jsonResponse(['ok' => false, 'error' => 'Sessão expirada ou não autenticada.'], 401);
        }
        return $user;
    }

    public function requireCsrf(array $sessionUser): void
    {
        $headerToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (string) ($sessionUser['csrf_token'] ?? '');
        if ($headerToken === '' || $expected === '' || !hash_equals($expected, $headerToken)) {
            Security::jsonResponse(['ok' => false, 'error' => 'Token de segurança (CSRF) inválido. Recarregue a página.'], 403);
        }
    }

    public function requireRole(array $sessionUser, array $allowedRoles): void
    {
        if (!in_array($sessionUser['role'], $allowedRoles, true)) {
            Security::jsonResponse(['ok' => false, 'error' => 'Você não tem permissão para esta ação.'], 403);
        }
    }

    public function logout(): void
    {
        $user = $this->getSessionUser();
        if ($user) {
            $this->pdo->prepare('UPDATE admin_sessions SET revoked_at = NOW() WHERE id = :sid')
                ->execute([':sid' => $user['session_hash']]);
            $this->logAudit($user['id'], $user['username'], 'logout', 'auth', (string) $user['id'], []);
        }
        $this->clearSessionCookie();
        $this->currentSession = [];
    }

    public function changeOwnPassword(array $sessionUser, string $currentPassword, string $newPassword): array
    {
        $stmt = $this->pdo->prepare('SELECT password_hash FROM admin_users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $sessionUser['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !Security::verifyPassword($currentPassword, $row['password_hash'])) {
            return ['ok' => false, 'status' => 403, 'error' => 'Senha atual incorreta.'];
        }

        [$valid, $err] = Security::validatePasswordStrength($newPassword);
        if (!$valid) {
            return ['ok' => false, 'status' => 422, 'error' => $err];
        }

        $newHash = Security::hashPassword($newPassword);
        $this->pdo->prepare('UPDATE admin_users SET password_hash = :h, password_changed_at = NOW() WHERE id = :id')
            ->execute([':h' => $newHash, ':id' => $sessionUser['id']]);

        // Revoga outras sessões ativas do usuário por segurança
        $this->pdo->prepare('UPDATE admin_sessions SET revoked_at = NOW() WHERE admin_user_id = :uid AND id <> :sid AND revoked_at IS NULL')
            ->execute([':uid' => $sessionUser['id'], ':sid' => $sessionUser['session_hash']]);

        $this->logAudit($sessionUser['id'], $sessionUser['username'], 'password_change', 'admin_user', (string) $sessionUser['id'], []);
        return ['ok' => true];
    }

    public function listUsers(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, username, email, full_name, role, is_active, failed_login_attempts, locked_until, last_login_at, password_changed_at, created_at
             FROM admin_users
             ORDER BY id ASC'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function toggleUserActive(int $targetUserId, array $actor): array
    {
        if ($targetUserId === (int) $actor['id']) {
            return ['ok' => false, 'status' => 422, 'error' => 'Você não pode desativar sua própria conta logada.'];
        }

        $stmt = $this->pdo->prepare('SELECT id, username, is_active FROM admin_users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $targetUserId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$target) {
            return ['ok' => false, 'status' => 404, 'error' => 'Usuário não encontrado.'];
        }

        $next = (int) $target['is_active'] === 1 ? 0 : 1;
        $this->pdo->prepare('UPDATE admin_users SET is_active = :a WHERE id = :id')
            ->execute([':a' => $next, ':id' => $targetUserId]);

        if ($next === 0) {
            $this->pdo->prepare('UPDATE admin_sessions SET revoked_at = NOW() WHERE admin_user_id = :uid AND revoked_at IS NULL')
                ->execute([':uid' => $targetUserId]);
        }

        $this->logAudit($actor['id'], $actor['username'], $next ? 'user_activate' : 'user_deactivate', 'admin_user', (string) $targetUserId, [
            'target_username' => $target['username'],
        ]);

        return ['ok' => true, 'is_active' => (bool) $next];
    }

    public function resetUserPassword(int $targetUserId, string $newPassword, array $actor): array
    {
        [$valid, $err] = Security::validatePasswordStrength($newPassword);
        if (!$valid) {
            return ['ok' => false, 'status' => 422, 'error' => $err];
        }

        $stmt = $this->pdo->prepare('SELECT id, username FROM admin_users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $targetUserId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$target) {
            return ['ok' => false, 'status' => 404, 'error' => 'Usuário não encontrado.'];
        }

        $hash = Security::hashPassword($newPassword);
        $this->pdo->prepare('UPDATE admin_users SET password_hash = :h, failed_login_attempts = 0, locked_until = NULL, password_changed_at = NOW() WHERE id = :id')
            ->execute([':h' => $hash, ':id' => $targetUserId]);

        $this->pdo->prepare('UPDATE admin_sessions SET revoked_at = NOW() WHERE admin_user_id = :uid AND revoked_at IS NULL')
            ->execute([':uid' => $targetUserId]);

        $this->logAudit($actor['id'], $actor['username'], 'user_password_reset', 'admin_user', (string) $targetUserId, [
            'target_username' => $target['username'],
        ]);

        return ['ok' => true];
    }

    public function logAudit(?int $userId, string $username, string $action, string $entityType, string $entityId = '', array $details = []): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (admin_user_id, actor_username, action, entity_type, entity_id, details_json, ip_address)
             VALUES (:uid, :uname, :act, :etype, :eid, :det, :ip)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':uname' => substr($username, 0, 80),
            ':act'   => substr($action, 0, 80),
            ':etype' => substr($entityType, 0, 80),
            ':eid'   => substr($entityId, 0, 80),
            ':det'   => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':ip'    => Security::getClientIp(),
        ]);
    }

    private function setSessionCookie(string $rawToken, int $expiresTimestamp): void
    {
        $cookieName = (string) ($this->config['security']['session_cookie_name'] ?? 'etk_admin_sid');
        $secure = !empty($this->config['security']['force_https_cookies']) && Security::isHttpsRequest();

        setcookie($cookieName, $rawToken, [
            'expires'  => $expiresTimestamp,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearSessionCookie(): void
    {
        $cookieName = (string) ($this->config['security']['session_cookie_name'] ?? 'etk_admin_sid');
        $secure = !empty($this->config['security']['force_https_cookies']) && Security::isHttpsRequest();

        setcookie($cookieName, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function isIpBlocked(string $ip): bool
    {
        $stmt = $this->pdo->prepare('SELECT blocked_until FROM login_rate_limits WHERE ip_address = :ip LIMIT 1');
        $stmt->execute([':ip' => $ip]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && !empty($row['blocked_until']) && strtotime($row['blocked_until']) > time();
    }

    private function recordIpAttempt(string $ip): void
    {
        $windowMinutes = (int) ($this->config['security']['ip_window_minutes'] ?? 15);
        $maxAttempts = (int) ($this->config['security']['max_login_attempts_ip'] ?? 15);

        $stmt = $this->pdo->prepare('SELECT attempts, window_started_at FROM login_rate_limits WHERE ip_address = :ip LIMIT 1');
        $stmt->execute([':ip' => $ip]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $now = time();
        if (!$row || (strtotime($row['window_started_at']) + ($windowMinutes * 60)) < $now) {
            $ins = $this->pdo->prepare(
                'INSERT INTO login_rate_limits (ip_address, attempts, window_started_at, blocked_until)
                 VALUES (:ip, 1, NOW(), NULL)
                 ON DUPLICATE KEY UPDATE attempts = 1, window_started_at = NOW(), blocked_until = NULL'
            );
            $ins->execute([':ip' => $ip]);
            return;
        }

        $nextAttempts = (int) $row['attempts'] + 1;
        $blockedUntil = $nextAttempts >= $maxAttempts
            ? date('Y-m-d H:i:s', $now + ($windowMinutes * 60))
            : null;

        $this->pdo->prepare('UPDATE login_rate_limits SET attempts = :a, blocked_until = :b WHERE ip_address = :ip')
            ->execute([':a' => $nextAttempts, ':b' => $blockedUntil, ':ip' => $ip]);
    }

    private function clearIpAttempts(string $ip): void
    {
        $this->pdo->prepare('DELETE FROM login_rate_limits WHERE ip_address = :ip')->execute([':ip' => $ip]);
    }
}

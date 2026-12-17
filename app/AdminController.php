<?php
/**
 * Controlador do Painel Administrativo (/admin) e APIs autenticadas (/api/admin/*).
 */

class AdminController
{
    private Auth $auth;
    private CatalogRepository $repo;
    private array $config;

    public function __construct(Auth $auth, CatalogRepository $repo, array $config)
    {
        $this->auth = $auth;
        $this->repo = $repo;
        $this->config = $config;
    }

    public function renderAdminPage(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Robots-Tag: noindex, nofollow');

        $data = $this->repo->getFullCatalogState(true);
        $hasAdminUsers = $this->auth->hasAnyAdminUser();
        $sessionUser = $this->auth->getSessionUser();
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $adminBootstrap = [
            'hasAnyAdmin' => $hasAdminUsers,
            'authenticated' => (bool) $sessionUser,
            'user' => $sessionUser ? [
                'id'        => $sessionUser['id'],
                'username'  => $sessionUser['username'],
                'email'     => $sessionUser['email'],
                'full_name' => $sessionUser['full_name'],
                'role'      => $sessionUser['role'],
            ] : null,
            'csrfToken' => $sessionUser['csrf_token'] ?? '',
            'hasPreviousSnapshot' => $sessionUser && $sessionUser['role'] === 'admin'
                ? $this->repo->hasPreviousSnapshot()
                : false,
            'catalog' => $sessionUser ? $data : null,
            'representatives' => ($sessionUser && in_array($sessionUser['role'], ['admin', 'operador'], true)) ? $this->repo->listRepresentatives(false) : [],
            'users'   => ($sessionUser && $sessionUser['role'] === 'admin') ? $this->auth->listUsers() : [],
            'auditLogs' => ($sessionUser && $sessionUser['role'] === 'admin') ? $this->repo->listAuditLogs(50) : [],
        ];

        $seo = [
            'title'         => 'Painel Administrativo | ETK Equipamentos',
            'description'   => 'Área restrita de gerenciamento ETK Equipamentos.',
            'canonical'     => $baseUrl . '/admin',
            'ogImage'       => '',
            'productJsonLd' => null,
        ];
        $viewName = 'admin';

        ob_start();
        require ETK_APP_ROOT . '/views/admin.php';
        $contentHtml = (string) ob_get_clean();

        require ETK_APP_ROOT . '/views/layout.php';
    }

    public function apiBootstrapAdmin(): void
    {
        $body = Security::readJsonBody();
        $res = $this->auth->createInitialAdmin(
            (string) ($body['bootstrapToken'] ?? ''),
            (string) ($body['username'] ?? ''),
            (string) ($body['email'] ?? ''),
            (string) ($body['fullName'] ?? ''),
            (string) ($body['password'] ?? '')
        );

        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Falha na configuração inicial.'], (int) ($res['status'] ?? 400));
        }

        Security::jsonResponse(['ok' => true, 'message' => 'Administrador inicial criado com sucesso. Faça login para continuar.']);
    }

    public function apiLogin(): void
    {
        $body = Security::readJsonBody();
        $identifier = (string) ($body['identifier'] ?? '');
        $password = (string) ($body['password'] ?? '');

        $res = $this->auth->login($identifier, $password);
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Falha de autenticação.'], (int) ($res['status'] ?? 401));
        }

        Security::jsonResponse($res);
    }

    public function apiLogout(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->logout();
        Security::jsonResponse(['ok' => true]);
    }

    public function apiMe(): void
    {
        $user = $this->auth->getSessionUser();
        if (!$user) {
            Security::jsonResponse(['ok' => false, 'authenticated' => false], 401);
        }

        Security::jsonResponse([
            'ok'            => true,
            'authenticated' => true,
            'user'          => [
                'id'        => $user['id'],
                'username'  => $user['username'],
                'email'     => $user['email'],
                'full_name' => $user['full_name'],
                'role'      => $user['role'],
            ],
            'csrfToken'     => $user['csrf_token'],
        ]);
    }

    public function apiState(): void
    {
        $user = $this->auth->requireAuth();
        $catalog = $this->repo->getFullCatalogState(true);
        Security::jsonResponse([
            'ok'                  => true,
            'catalog'             => $catalog,
            'representatives'     => in_array($user['role'], ['admin', 'operador'], true) ? $this->repo->listRepresentatives(false) : [],
            'hasPreviousSnapshot' => $user['role'] === 'admin' ? $this->repo->hasPreviousSnapshot() : false,
            'users'               => $user['role'] === 'admin' ? $this->auth->listUsers() : [],
            'auditLogs'           => $user['role'] === 'admin' ? $this->repo->listAuditLogs(50) : [],
        ]);
    }

    public function apiUploadImage(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor']);

        if (empty($_FILES['image'])) {
            Security::jsonResponse(['ok' => false, 'error' => 'Nenhum arquivo enviado.'], 422);
        }

        $uploadDir = dirname(ETK_APP_ROOT) . '/public_html/uploads';
        if (!is_dir($uploadDir) && !empty($_SERVER['DOCUMENT_ROOT'])) {
            $docCandidate = rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') . '/uploads';
            if (is_dir($docCandidate)) {
                $uploadDir = $docCandidate;
            }
        }

        $maxBytes = (int) ($this->config['security']['max_upload_bytes'] ?? (2 * 1024 * 1024));
        $res = Security::handleImageUpload($_FILES['image'], $uploadDir, $maxBytes);
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Erro no upload.'], 422);
        }

        $this->auth->logAudit($user['id'], $user['username'], 'upload_image', 'media', '', ['url' => $res['url']]);
        Security::jsonResponse(['ok' => true, 'url' => $res['url']]);
    }

    public function apiSaveHome(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->repo->saveHomeSettings($body, $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiSaveCategory(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor']);

        $body = Security::readJsonBody();
        $res = $this->repo->saveCategory($body, $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiToggleCategory(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor']);

        $body = Security::readJsonBody();
        $res = $this->repo->toggleCategory((string) ($body['id'] ?? ''), $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiSaveProduct(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor']);

        $body = Security::readJsonBody();
        $res = $this->repo->saveProduct($body, $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiToggleProduct(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor', 'operador']);

        $body = Security::readJsonBody();
        $res = $this->repo->toggleProduct((string) ($body['id'] ?? ''), $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiTogglePart(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor', 'operador']);

        $body = Security::readJsonBody();
        $res = $this->repo->togglePart((string) ($body['id'] ?? ''), $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiApproveRepresentative(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->repo->approveRepresentative((string) ($body['id'] ?? ''), $this->auth, $user);
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Falha ao aprovar representante.'], (int) ($res['status'] ?? 400));
        }

        Security::jsonResponse([
            'ok'              => true,
            'representative'  => $res['representative'],
            'representatives' => $this->repo->listRepresentatives(false),
            'auditLogs'       => $this->repo->listAuditLogs(50),
        ]);
    }

    public function apiCreateRepresentative(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->repo->createRepresentativeDirect($body, $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiToggleRepresentative(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'operador']);

        $body = Security::readJsonBody();
        $res = $this->repo->toggleRepresentative((string) ($body['id'] ?? ''), $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiUpdateRepresentative(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'operador']);

        $body = Security::readJsonBody();
        $res = $this->repo->updateRepresentative((string) ($body['id'] ?? ''), $body, $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiDeleteRepresentative(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->repo->deleteRepresentative((string) ($body['id'] ?? ''), $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiSavePart(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor']);

        $body = Security::readJsonBody();
        $res = $this->repo->savePart($body, $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiDeletePart(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin', 'editor']);

        $body = Security::readJsonBody();
        $res = $this->repo->deletePart((string) ($body['id'] ?? ''), $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiSaveAbout(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->repo->saveAboutSettings($body, $this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiRestorePrevious(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $res = $this->repo->restorePreviousSnapshot($this->auth, $user);
        $this->respondRepositoryResult($res, $user);
    }

    public function apiChangeOwnPassword(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);

        $body = Security::readJsonBody();
        $res = $this->auth->changeOwnPassword(
            $user,
            (string) ($body['currentPassword'] ?? ''),
            (string) ($body['newPassword'] ?? '')
        );
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Falha ao alterar senha.'], (int) ($res['status'] ?? 400));
        }
        Security::jsonResponse(['ok' => true, 'message' => 'Senha alterada com sucesso. Outras sessões foram encerradas.']);
    }

    public function apiCreateUser(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->auth->createUser(
            (string) ($body['username'] ?? ''),
            (string) ($body['email'] ?? ''),
            (string) ($body['fullName'] ?? ''),
            (string) ($body['password'] ?? ''),
            (string) ($body['role'] ?? 'editor'),
            $user['id'],
            $user['username']
        );
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Falha ao criar usuário.'], (int) ($res['status'] ?? 400));
        }
        Security::jsonResponse([
            'ok'    => true,
            'users' => $this->auth->listUsers(),
            'auditLogs' => $this->repo->listAuditLogs(50),
        ]);
    }

    public function apiToggleUser(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->auth->toggleUserActive((int) ($body['userId'] ?? 0), $user);
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Falha ao atualizar usuário.'], (int) ($res['status'] ?? 400));
        }
        Security::jsonResponse([
            'ok'    => true,
            'users' => $this->auth->listUsers(),
            'auditLogs' => $this->repo->listAuditLogs(50),
        ]);
    }

    public function apiResetUserPassword(): void
    {
        $user = $this->auth->requireAuth();
        $this->auth->requireCsrf($user);
        $this->auth->requireRole($user, ['admin']);

        $body = Security::readJsonBody();
        $res = $this->auth->resetUserPassword((int) ($body['userId'] ?? 0), (string) ($body['newPassword'] ?? ''), $user);
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Falha ao redefinir senha.'], (int) ($res['status'] ?? 400));
        }
        Security::jsonResponse([
            'ok'    => true,
            'users' => $this->auth->listUsers(),
            'auditLogs' => $this->repo->listAuditLogs(50),
        ]);
    }

    private function respondRepositoryResult(array $res, array $user): void
    {
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Operação falhou.'], (int) ($res['status'] ?? 400));
        }

        Security::jsonResponse([
            'ok'                  => true,
            'catalog'             => $this->repo->getFullCatalogState(true),
            'representatives'     => in_array($user['role'], ['admin', 'operador'], true) ? $this->repo->listRepresentatives(false) : [],
            'hasPreviousSnapshot' => $user['role'] === 'admin' ? $this->repo->hasPreviousSnapshot() : false,
            'auditLogs'           => $user['role'] === 'admin' ? $this->repo->listAuditLogs(50) : [],
        ]);
    }
}

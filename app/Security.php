<?php
/**
 * Utilitários de segurança, sanitização, hashing de senha e upload seguro.
 */

class Security
{
    public static function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Valida URLs impedindo esquemas perigosos (javascript:, data:, vbscript:)
     * e URLs protocol-relative (//malicioso.com).
     */
    public static function sanitizeUrl(?string $url, bool $allowRelative = true, bool $allowAnchor = false): string
    {
        $raw = trim((string) ($url ?? ''));
        if ($raw === '') {
            return '';
        }

        // Remove caracteres de controle e espaços invisíveis que burlam filtros
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', $raw);
        if ($cleaned === null || $cleaned === '') {
            return '';
        }

        $lower = strtolower($cleaned);
        foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $blocked) {
            if (strpos($lower, $blocked) !== false) {
                return '';
            }
        }

        if ($allowAnchor && strpos($cleaned, '#') === 0) {
            return preg_match('/^#[a-zA-Z0-9\-_]+$/', $cleaned) ? $cleaned : '';
        }

        if ($allowRelative && strpos($cleaned, '/') === 0) {
            // Bloqueia //host.com
            if (strpos($cleaned, '//') === 0) {
                return '';
            }
            return $cleaned;
        }

        $parsed = parse_url($cleaned);
        if (!is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return '';
        }

        $scheme = strtolower($parsed['scheme']);
        if (!in_array($scheme, ['https', 'http'], true)) {
            return '';
        }

        return filter_var($cleaned, FILTER_VALIDATE_URL) ? $cleaned : '';
    }

    public static function hashPassword(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost'   => 4,
                'threads'     => 1,
            ]);
        }

        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        if ($password === '' || $hash === '') {
            return false;
        }
        return password_verify($password, $hash);
    }

    /**
     * Exige senha forte: mínimo 12 caracteres, maiúscula, minúscula, número e símbolo.
     *
     * @return array{0: bool, 1: string}
     */
    public static function validatePasswordStrength(string $password): array
    {
        if (strlen($password) < 12) {
            return [false, 'A senha deve ter pelo menos 12 caracteres.'];
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return [false, 'A senha deve conter pelo menos uma letra maiúscula.'];
        }
        if (!preg_match('/[a-z]/', $password)) {
            return [false, 'A senha deve conter pelo menos uma letra minúscula.'];
        }
        if (!preg_match('/[0-9]/', $password)) {
            return [false, 'A senha deve conter pelo menos um número.'];
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return [false, 'A senha deve conter pelo menos um caractere especial.'];
        }
        return [true, ''];
    }

    public static function slugify(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return 'item-' . bin2hex(random_bytes(4));
        }

        $map = [
            'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','Á'=>'a','À'=>'a','Ã'=>'a','Â'=>'a','Ä'=>'a',
            'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e',
            'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','Í'=>'i','Ì'=>'i','Î'=>'i','Ï'=>'i',
            'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o','Ó'=>'o','Ò'=>'o','Õ'=>'o','Ô'=>'o','Ö'=>'o',
            'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','Ú'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u',
            'ç'=>'c','Ç'=>'c','ñ'=>'n','Ñ'=>'n'
        ];
        $text = strtr($text, $map);
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

        return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(4));
    }

    public static function getClientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function isHttpsRequest(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
    }

    public static function jsonResponse(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Valida e salva imagem enviada pelo painel administrativo.
     * Aceita apenas JPG, PNG e WEBP (bloqueia SVG, PHP e executáveis).
     *
     * @return array{ok: bool, url?: string, error?: string}
     */
    public static function handleImageUpload(array $file, string $uploadRootDir, int $maxBytes): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'error' => 'Arquivo de upload inválido.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Falha no envio do arquivo (código ' . (int) $file['error'] . ').'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "A imagem deve ter no máximo {$mb} MB."];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Arquivo temporário inválido.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mime])) {
            return ['ok' => false, 'error' => 'Formato não permitido. Envie apenas PNG, JPG ou WEBP.'];
        }

        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false) {
            return ['ok' => false, 'error' => 'O arquivo enviado não é uma imagem válida.'];
        }

        $ext = $allowed[$mime];
        $subDir = date('Y-m');
        $targetDir = rtrim($uploadRootDir, '/\\') . DIRECTORY_SEPARATOR . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Não foi possível preparar o diretório de uploads.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            return ['ok' => false, 'error' => 'Não foi possível gravar a imagem no servidor.'];
        }

        @chmod($targetPath, 0644);
        return ['ok' => true, 'url' => '/uploads/' . $subDir . '/' . $filename];
    }
}

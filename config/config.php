<?php
/**
 * Configuração LOCAL (Docker) — NÃO subir este arquivo para produção com estas senhas.
 */
return [
    'app_env'  => 'local',
    'app_url'  => 'http://localhost:8088',
    'timezone' => 'America/Sao_Paulo',
    'db' => [
        'host'    => 'db',
        'port'    => 3306,
        'name'    => 'etk_catalogo',
        'user'    => 'etk_user',
        'pass'    => 'EtkLocalDb!2026Password',
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'session_cookie_name'     => 'etk_admin_sid',
        'session_ttl_seconds'     => 28800,
        'max_login_attempts_user' => 5,
        'user_lockout_minutes'    => 15,
        'max_login_attempts_ip'   => 15,
        'ip_window_minutes'       => 15,
        'force_https_cookies'     => false,
        'max_upload_bytes'        => 2 * 1024 * 1024,
        'bootstrap_token'         => 'ETK-LOCAL-SETUP-2026-TOKEN',
    ],
];

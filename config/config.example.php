<?php
/**
 * ETK Equipamentos — Configuração Segura (Exemplo)
 *
 * INSTRUÇÕES PARA GODADDY CPANEL:
 * 1. Copie este arquivo para `config/config.php` FORA da pasta `public_html`
 *    (ex.: /home/seu_usuario/etk_app/config/config.php).
 * 2. Nunca envie `config.php` para repositórios Git públicos.
 * 3. Preencha os dados do banco MySQL criado no cPanel.
 */

return [
    // 'production' na GoDaddy; 'local' apenas em testes locais
    'app_env' => 'production',

    // URL base oficial (sem barra no final)
    'app_url' => 'https://www.etkequipamentos.com.br',

    // Fuso horário padrão
    'timezone' => 'America/Sao_Paulo',

    // Credenciais do MySQL (GoDaddy cPanel -> Bancos de dados MySQL)
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'etk_catalogo',
        'user' => 'etk_db_user',
        'pass' => 'ALTERE_ESTA_SENHA_FORTE_DO_MYSQL',
        'charset' => 'utf8mb4',
    ],

    // Segurança de sessão e cookies administrativos
    'security' => [
        'session_cookie_name' => 'etk_admin_sid',
        'session_ttl_seconds' => 28800, // 8 horas
        'max_login_attempts_user' => 5,
        'user_lockout_minutes' => 15,
        'max_login_attempts_ip' => 15,
        'ip_window_minutes' => 15,
        // Defina true em produção com HTTPS ativo na GoDaddy
        'force_https_cookies' => true,
        // Limite de upload de imagem (2 MB)
        'max_upload_bytes' => 2 * 1024 * 1024,
        // Token temporário usado apenas se ainda não houver nenhum admin cadastrado no banco.
        // Defina um texto aleatório longo antes de criar o primeiro admin e mantenha este arquivo fora da public_html.
        'bootstrap_token' => 'ALTERE_ESTE_TOKEN_ALEATORIO_PARA_PRIMEIRO_ACESSO',
    ],
];

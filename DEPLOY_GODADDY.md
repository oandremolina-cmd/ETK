# Guia de Implantação na GoDaddy (cPanel — PHP + MySQL)

Este projeto foi estruturado especificamente para rodar com segurança na hospedagem **GoDaddy cPanel (PHP + MySQL)** no domínio `https://www.etkequipamentos.com.br/`.

---

## 1. Estrutura de Pastas no Servidor (cPanel)

No Gerenciador de Arquivos do cPanel (`/home/seu_usuario/`):

1. Crie uma pasta **fora da `public_html`** chamada `etk_app/`:
   - `/home/seu_usuario/etk_app/app/` (copie toda a pasta `app/`)
   - `/home/seu_usuario/etk_app/config/` (copie `config.example.php` e renomeie para `config.php`)
2. Dentro de `/home/seu_usuario/public_html/`, envie o conteúdo da pasta `public_html/` deste projeto:
   - `public_html/index.php`
   - `public_html/.htaccess`
   - `public_html/assets/app.js`
   - `public_html/uploads/.htaccess` (crie a pasta `uploads` com permissão `755`)

> **Por que deixar `app/` e `config/` fora de `public_html/`?**  
> Assim, mesmo em caso de falha de configuração no Apache, ninguém na internet consegue baixar `config.php` ou arquivos PHP internos via URL.

---

## 2. Banco de Dados MySQL (cPanel + phpMyAdmin)

1. No cPanel da GoDaddy, acesse **Bancos de dados MySQL**:
   - Crie o banco (ex.: `etk_catalogo`).
   - Crie um usuário MySQL dedicado com senha forte e vincule-o ao banco com **Todos os privilégios**.
2. Acesse o **phpMyAdmin** no cPanel, selecione o banco criado e importe **nesta ordem**:
   1. `database/schema.sql` (cria todas as 13 tabelas InnoDB UTF8MB4)
   2. `database/seed.sql` (popula as 5 categorias, produtos incluindo `ETKF21`, peças, slides, logos de clientes, bloco de confiança e 5 FAQs)

---

## 3. Configuração (`config.php`)

Edite `/home/seu_usuario/etk_app/config/config.php`:

- Preencha `db.name`, `db.user`, `db.pass` com os dados criados no passo 2.
- Confirme `'app_env' => 'production'` e `'app_url' => 'https://www.etkequipamentos.com.br'`.
- Em `'security'`, defina um `'bootstrap_token'` longo e aleatório (ex.: uma frase secreta de 32+ caracteres).
- Mantenha `'force_https_cookies' => true`.

---

## 4. Criação Segura do Primeiro Usuário Administrador

Nenhuma senha padrão existe no código nem no banco.

- **Sem SSH (via navegador — configuração única):**
  1. Acesse `https://www.etkequipamentos.com.br/admin`.
  2. Como a tabela `admin_users` ainda está vazia, será exibida a tela **Criar Primeiro Administrador**.
  3. Informe o `bootstrap_token` que você colocou em `config.php`, seu usuário, e-mail e uma **senha forte** (mínimo 12 caracteres, com maiúscula, minúscula, número e símbolo).
  4. Assim que o primeiro administrador for criado, essa tela e o endpoint `/api/admin/bootstrap` ficam **bloqueados permanentemente**.
- **Com SSH (opcional):**
  - Execute `php cli/create-admin.php` no servidor.

---

## 5. Checklist de Segurança e Verificação Pós-Deploy

1. **HTTPS e Cookies:** Confirme que `https://www.etkequipamentos.com.br/` abre com cadeado SSL válido e que `/admin` redireciona HTTP -> HTTPS.
2. **Proteção de Pastas:** Tente acessar `/uploads/teste.php` (se existir) ou `/.htaccess` — deve retornar **403 Forbidden**.
3. **Autenticação e Papéis:**
   - Crie um usuário `editor` na aba **Usuários** do painel e teste que ele acessa apenas **Categorias**, **Produtos**, **Peças** e **Minha Senha** (e recebe `403` se tentar chamar `/api/admin/home` ou `/api/admin/about`).
   - Teste que 5 senhas erradas bloqueiam temporariamente o login.
4. **Uploads e URLs:** Teste enviar uma imagem pela aba **Produtos** e verifique se ela salva em `/uploads/AAAA-MM/` e aparece no site público após recarregar a página.
5. **Restauração:** Altere um texto na aba **Sobre ETK**, salve e teste **Restaurar Atualização Anterior**.

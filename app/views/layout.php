<?php
/**
 * Layout Principal SSR — ETK Equipamentos
 */
$c = $data['contactInfo'];
$activeCats = array_values(array_filter($data['categories'], fn($cat) => !empty($cat['active'])));
$logoUrl = Security::sanitizeUrl($data['logoUrl'] ?? CatalogRepository::OFFICIAL_LOGO_URL, true, false) ?: CatalogRepository::OFFICIAL_LOGO_URL;
$logoFallback = 'https://placehold.co/320x100/FFFFFF/E30613?font=inter&text=ETK';
$directWhatsAppUrl = PublicController::buildWhatsAppUrl(
    $c['whatsappNumber'],
    'Olá, equipe da ' . $c['companyName'] . '! Gostaria de atendimento sobre os equipamentos do catálogo.'
);
$footerWaUrl = PublicController::buildWhatsAppUrl(
    $c['whatsappNumber'],
    'Olá, equipe da ' . $c['companyName'] . '! Gostaria de falar com um consultor.'
);
$baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');
$orgJsonLd = [
    '@context' => 'https://schema.org',
    '@type'    => 'Organization',
    'name'     => $c['companyName'],
    'url'      => $baseUrl . '/',
    'logo'     => $logoUrl,
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= Security::e($seo['title'] ?? 'ETK Equipamentos') ?></title>
  <meta name="description" content="<?= Security::e($seo['description'] ?? '') ?>" />
  <link rel="canonical" href="<?= Security::e($seo['canonical'] ?? ($baseUrl . '/')) ?>" />
  <meta property="og:title" content="<?= Security::e($seo['title'] ?? 'ETK Equipamentos') ?>" />
  <meta property="og:description" content="<?= Security::e($seo['description'] ?? '') ?>" />
  <meta property="og:type" content="<?= ($viewName ?? '') === 'product' ? 'product' : 'website' ?>" />
  <meta property="og:url" content="<?= Security::e($seo['canonical'] ?? ($baseUrl . '/')) ?>" />
  <?php if (!empty($seo['ogImage'])): ?>
  <meta property="og:image" content="<?= Security::e($seo['ogImage']) ?>" />
  <?php endif; ?>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />

  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'sans-serif']
          },
          colors: {
            etk: {
              red: '#E30613',
              redDark: '#B8040F',
              redSoft: '#FFF1F2',
              ink: '#111827',
              muted: '#4B5563',
              surface: '#F8F9FA'
            }
          },
          boxShadow: {
            card: '0 10px 30px -10px rgba(17, 24, 39, 0.08)',
            hero: '0 20px 50px -15px rgba(17, 24, 39, 0.12)',
            dropdown: '0 16px 36px -8px rgba(17, 24, 39, 0.16)'
          }
        }
      }
    };
  </script>

  <style>
    html { scroll-behavior: smooth; }
    body {
      font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
      background-color: #FFFFFF;
      color: #111827;
      overflow-x: hidden;
    }
    .etk-container {
      width: 100%;
      max-width: 1200px;
      margin-left: auto;
      margin-right: auto;
    }
    @keyframes fadeSlideUp {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes floatSoft {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-6px); }
    }
    @keyframes marqueeScroll {
      0% { transform: translateX(0%); }
      100% { transform: translateX(-50%); }
    }
    .etk-fade-in { animation: fadeSlideUp 0.28s ease-out forwards; }
    .etk-float { animation: floatSoft 3.4s ease-in-out infinite; }
    .etk-marquee-track {
      display: flex;
      width: max-content;
      animation: marqueeScroll 24s linear infinite;
    }
    .etk-marquee-track:hover { animation-play-state: paused; }
    .etk-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
    .etk-scroll::-webkit-scrollbar-thumb { background: #D1D5DB; border-radius: 9999px; }
    .etk-scroll::-webkit-scrollbar-track { background: transparent; }
  </style>

  <script type="application/ld+json"><?= json_encode($orgJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <?php if (!empty($seo['productJsonLd'])): ?>
  <script type="application/ld+json"><?= json_encode($seo['productJsonLd'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <?php endif; ?>
</head>
<body class="bg-white text-[#111827] antialiased selection:bg-[#E30613] selection:text-white"
      data-whatsapp="<?= Security::e(preg_replace('/\D+/', '', $c['whatsappNumber']) ?: '5511999999999') ?>"
      data-company="<?= Security::e($c['companyName']) ?>">

  <div class="min-h-screen flex flex-col bg-white">
    <!-- HEADER -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-gray-200/80 shadow-sm">
      <div class="etk-container px-4 sm:px-6">
        <div class="flex h-20 items-center justify-between gap-3 lg:gap-5">

          <a href="/" class="flex items-center shrink-0 focus:outline-none group" title="ETK Equipamentos — Início">
            <img
              src="<?= Security::e($logoUrl) ?>"
              alt="Logo ETK Equipamentos"
              onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src='<?= Security::e($logoFallback) ?>';}"
              class="h-10 sm:h-11 w-auto object-contain transition-transform duration-200 group-hover:scale-[1.03]"
            />
          </a>

          <div class="relative flex-1 max-w-md">
            <div class="relative flex items-center">
              <span class="pointer-events-none absolute left-3.5 text-gray-400">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
                </svg>
              </span>
              <input
                id="header-search-input"
                type="text"
                dir="ltr"
                placeholder="Buscar por nome, código ou categoria..."
                autocomplete="off"
                class="w-full rounded-full border border-gray-200 bg-[#F8F9FA] hover:bg-white focus:bg-white focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/15 pl-10 pr-8 py-2.5 text-left text-xs sm:text-sm text-[#111827] placeholder:text-gray-400 outline-none transition"
              />
              <button id="header-search-clear" type="button" aria-label="Limpar busca"
                class="hidden absolute right-2.5 h-6 w-6 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-200/70 flex items-center justify-center text-xs">
                ✕
              </button>
            </div>
            <div id="header-search-dropdown-container"></div>
          </div>

          <nav aria-label="Navegação principal" class="hidden xl:flex items-center gap-1 shrink-0">
            <div class="relative">
              <button type="button" data-nav-toggle="produtos"
                class="inline-flex items-center gap-1 rounded-xl px-3.5 py-2 text-sm font-bold text-[#111827] hover:text-[#E30613] hover:bg-[#FFF1F2]/70 transition">
                <span>Produtos</span>
                <span class="text-xs opacity-70">▾</span>
              </button>
              <div id="nav-dropdown-produtos" class="hidden absolute right-0 mt-2 w-64 rounded-2xl bg-white border border-gray-200 shadow-dropdown py-2 z-[70] etk-fade-in">
                <div class="px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                  Escolha o tipo de produto
                </div>
                <?php foreach ($activeCats as $cat): ?>
                <a href="/categorias/<?= Security::e($cat['slug']) ?>"
                  class="w-full text-left px-4 py-2.5 text-sm font-semibold text-[#111827] hover:bg-[#FFF1F2] hover:text-[#E30613] flex items-center justify-between transition">
                  <span><?= Security::e($cat['name']) ?></span>
                  <span class="text-xs text-gray-400">→</span>
                </a>
                <?php endforeach; ?>
              </div>
            </div>

            <a href="/pecas"
              class="rounded-xl px-3.5 py-2 text-sm font-bold text-[#111827] hover:text-[#E30613] hover:bg-[#FFF1F2]/70 transition">
              Peças
            </a>

            <a href="/assistencia-tecnica"
              class="rounded-xl px-3.5 py-2 text-sm font-bold text-[#111827] hover:text-[#E30613] hover:bg-[#FFF1F2]/70 transition">
              Assistência Técnica
            </a>

            <a href="/representantes"
              class="rounded-xl px-3.5 py-2 text-sm font-bold text-[#111827] hover:text-[#E30613] hover:bg-[#FFF1F2]/70 transition">
              Representantes
            </a>
          </nav>

          <div class="flex items-center gap-2 shrink-0">
            <a href="<?= Security::e($directWhatsAppUrl) ?>" target="_blank" rel="noopener noreferrer"
              class="hidden sm:inline-flex items-center gap-2 rounded-full bg-[#E30613] hover:bg-[#B8040F] text-white text-xs sm:text-sm font-extrabold px-4 sm:px-5 py-2.5 shadow-sm shadow-[#E30613]/25 transition">
              <span>Atendimento</span>
            </a>

            <button id="mobile-menu-btn" type="button" aria-label="Abrir menu"
              class="xl:hidden h-10 w-10 rounded-xl border border-gray-200 flex items-center justify-center text-[#111827] hover:border-[#E30613] hover:text-[#E30613] transition">
              ☰
            </button>
          </div>
        </div>

        <div id="mobile-menu-panel" class="hidden xl:hidden py-4 border-t border-gray-100 space-y-3 etk-fade-in">
          <div class="space-y-1">
            <div class="px-2 text-[11px] font-bold uppercase tracking-wider text-gray-400">Produtos</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
              <?php foreach ($activeCats as $cat): ?>
              <a href="/categorias/<?= Security::e($cat['slug']) ?>"
                class="w-full text-left rounded-xl px-3 py-2 text-sm font-semibold text-[#111827] hover:bg-[#FFF1F2] hover:text-[#E30613] transition">
                <?= Security::e($cat['name']) ?>
              </a>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="pt-2 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-3 gap-2">
            <a href="/pecas" class="rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm font-bold text-[#111827] hover:border-[#E30613]">Peças</a>
            <a href="/assistencia-tecnica" class="rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm font-bold text-[#111827] hover:border-[#E30613]">Assistência Técnica</a>
            <a href="/representantes" class="rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm font-bold text-[#111827] hover:border-[#E30613]">Representantes</a>
          </div>

          <div class="pt-1">
            <a href="<?= Security::e($directWhatsAppUrl) ?>" target="_blank" rel="noopener noreferrer"
              class="w-full inline-flex items-center justify-center rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white text-sm font-extrabold px-4 py-3 transition">
              Atendimento no WhatsApp
            </a>
          </div>
        </div>
      </div>
    </header>

    <main class="flex-1">
      <?= $contentHtml ?>
    </main>

    <!-- FOOTER -->
    <footer class="mt-auto bg-[#111827] text-gray-300 pt-12 pb-8 px-4 sm:px-6 border-t border-gray-800">
      <div class="etk-container">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 pb-10 border-b border-gray-800">

          <div class="lg:col-span-4 space-y-3">
            <div class="inline-block bg-white rounded-2xl px-3.5 py-2">
              <img
                src="<?= Security::e($logoUrl) ?>"
                alt="Logo ETK Equipamentos"
                onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src='<?= Security::e($logoFallback) ?>';}"
                class="h-9 w-auto object-contain"
              />
            </div>
            <p class="text-sm text-gray-400 leading-relaxed">
              <?= Security::e($c['tagline'] ?? '') ?>
            </p>
            <p class="text-xs text-gray-400">
              <?= Security::e($c['regionText'] ?? '') ?>
            </p>
          </div>

          <div class="lg:col-span-3 space-y-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-white">Produtos</h3>
            <ul class="space-y-2 text-sm">
              <?php foreach ($activeCats as $cat): ?>
              <li>
                <a href="/categorias/<?= Security::e($cat['slug']) ?>" class="hover:text-white transition text-left">
                  <?= Security::e($cat['name']) ?>
                </a>
              </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="lg:col-span-2 space-y-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-white">Atendimento</h3>
            <ul class="space-y-2 text-sm">
              <li><a href="/pecas" class="hover:text-white transition">Solicitar Peças</a></li>
              <li><a href="/assistencia-tecnica" class="hover:text-white transition">Assistência Técnica</a></li>
              <li><a href="/representantes" class="hover:text-white transition">Representantes</a></li>
              <li><a href="/#fale-conosco-section" class="hover:text-white transition">Fale Conosco</a></li>
            </ul>
          </div>

          <div class="lg:col-span-3 space-y-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-white">Canais de Contato</h3>
            <div class="space-y-2 text-sm">
              <div>
                <span class="text-gray-500 block text-xs">WhatsApp Comercial</span>
                <a href="<?= Security::e($footerWaUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-white font-semibold hover:text-[#E30613] transition">
                  <?= Security::e($c['whatsappDisplay']) ?>
                </a>
              </div>
              <div>
                <span class="text-gray-500 block text-xs">Telefone</span>
                <span class="text-gray-200"><?= Security::e($c['phoneDisplay']) ?></span>
              </div>
              <div>
                <span class="text-gray-500 block text-xs">E-mail</span>
                <span class="text-gray-200 break-all"><?= Security::e($c['email']) ?></span>
              </div>
              <div>
                <span class="text-gray-500 block text-xs">Instagram</span>
                <a href="https://www.instagram.com/etkequipamentos/" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 text-white font-semibold hover:text-[#E30613] transition mt-0.5">
                  <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2Zm0 1.8A3.95 3.95 0 0 0 3.8 7.75v8.5a3.95 3.95 0 0 0 3.95 3.95h8.5a3.95 3.95 0 0 0 3.95-3.95v-8.5a3.95 3.95 0 0 0-3.95-3.95h-8.5Zm9.65 1.45a1.15 1.15 0 1 1 0 2.3 1.15 1.15 0 0 1 0-2.3ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 1.8a3.2 3.2 0 1 0 0 6.4 3.2 3.2 0 0 0 0-6.4Z"/>
                  </svg>
                  <span>etkequipamentos</span>
                </a>
              </div>
            </div>
          </div>
        </div>

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-500">
          <div>
            © <?= date('Y') ?> <?= Security::e($c['companyName']) ?>. Todos os direitos reservados.
          </div>
          <div class="flex items-center gap-4">
            <a href="/admin" class="text-gray-400 hover:text-white font-semibold underline underline-offset-4 transition">
              Painel Administrativo
            </a>
          </div>
        </div>
      </div>
    </footer>
  </div>

  <!-- TELA BRANCA DE BUSCA MOBILE (Autocomplete Dropdown abaixo do input) -->
  <div id="mobile-search-overlay" class="fixed inset-0 z-[100] hidden bg-white flex flex-col">
    <div class="border-b border-gray-200 px-4 py-3 flex items-center gap-2.5 bg-white">
      <button id="mobile-search-close" type="button" aria-label="Fechar busca"
        class="h-10 w-10 rounded-full border border-gray-200 flex items-center justify-center text-[#111827] hover:border-[#E30613] shrink-0">
        ←
      </button>
      <div class="relative flex-1 flex items-center">
        <span class="pointer-events-none absolute left-3.5 text-gray-400">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
          </svg>
        </span>
        <input
          id="mobile-search-input"
          type="text"
          dir="ltr"
          placeholder="Buscar por nome, código ou categoria..."
          autocomplete="off"
          class="w-full rounded-full border border-gray-200 bg-[#F8F9FA] focus:bg-white focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/15 pl-10 pr-9 py-2.5 text-left text-sm text-[#111827] placeholder:text-gray-400 outline-none transition"
        />
        <button id="mobile-search-clear" type="button" aria-label="Limpar busca"
          class="hidden absolute right-2.5 h-6 w-6 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-200/70 flex items-center justify-center text-xs">
          ✕
        </button>
      </div>
    </div>
    <div id="mobile-search-dropdown-container" class="flex-1 overflow-y-auto px-4 py-3 bg-white"></div>
  </div>

  <div id="etk-toast" class="fixed bottom-5 right-5 z-[90] hidden max-w-sm rounded-2xl bg-[#111827] text-white px-4 py-3.5 shadow-2xl border border-white/10 transition-all">
    <div class="flex items-start gap-3">
      <span id="etk-toast-badge" class="mt-0.5 inline-flex h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-400"></span>
      <p id="etk-toast-text" class="text-xs sm:text-sm font-medium leading-snug"></p>
    </div>
  </div>

  <?php
  $appJsPath = (is_file(dirname(ETK_APP_ROOT) . '/public_html/assets/app.js'))
      ? dirname(ETK_APP_ROOT) . '/public_html/assets/app.js'
      : rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\') . '/assets/app.js';
  $appJsVer = @filemtime($appJsPath) ?: time();
  ?>
  <script src="/assets/app.js?v=<?= (int) $appJsVer ?>"></script>
</body>
</html>

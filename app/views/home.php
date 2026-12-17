<?php
/**
 * View: Página Inicial (Home) — SSR
 */
$slides = array_values(array_filter($data['slides'] ?? [], fn($s) => !empty($s['active']) && !empty($s['desktopImageUrl'])));
$slides = array_slice($slides, 0, 3);

$catMap = [];
foreach ($data['categories'] as $cat) {
    $catMap[$cat['id']] = $cat;
}

$getProductsByCat = function (string $catId) use ($data, $catMap): array {
    if (empty($catMap[$catId]) || empty($catMap[$catId]['active'])) {
        return [];
    }
    return array_values(array_filter($data['products'], fn($p) => !empty($p['active']) && $p['categoryId'] === $catId));
};

$clients = $data['clients'] ?? [];
$trust = $data['trustSection'] ?? [];
$faqs = $data['faqs'] ?? [];
$c = $data['contactInfo'];
?>
<div class="etk-fade-in">
  <h1 class="sr-only">
    ETK Equipamentos — Catálogo Profissional de Fritadeiras Abertas, Máquinas de Gelo, Lava-Louças, Fornos Combinados e Refrigeração
  </h1>

  <!-- CARROSSEL PRINCIPAL (Desktop proporcional sem cortes em tablet/desktop + Mobile 800x900 + Link do slide) -->
  <?php if (count($slides) > 0): ?>
  <section id="etk-carousel" aria-label="Destaques ETK Equipamentos" class="relative w-full overflow-hidden bg-white select-none border-b border-gray-100">
    <div class="relative w-full">
      <?php foreach ($slides as $idx => $s):
        $desktopSrc = Security::sanitizeUrl($s['desktopImageUrl'], true, false);
        $mobileSrc = Security::sanitizeUrl($s['mobileImageUrl'] ?: $s['desktopImageUrl'], true, false);
        $linkUrl = Security::sanitizeUrl($s['linkUrl'] ?? '', true, true);
        $isExternal = strpos($linkUrl, 'http://') === 0 || strpos($linkUrl, 'https://') === 0;
      ?>
      <div data-carousel-slide="<?= $idx ?>" class="<?= $idx === 0 ? 'block' : 'hidden' ?> w-full">
        <?php if ($linkUrl !== ''): ?>
        <a href="<?= Security::e($linkUrl) ?>"<?= $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="block w-full">
        <?php endif; ?>
          <picture class="block w-full md:aspect-[1420/470] lg:aspect-auto overflow-hidden">
            <source media="(max-width: 767px)" srcset="<?= Security::e($mobileSrc) ?>" />
            <img
              src="<?= Security::e($desktopSrc) ?>"
              alt="<?= Security::e($s['title'] ?: ('Slide ' . ($idx + 1))) ?>"
              class="w-full h-[440px] sm:h-[480px] md:h-full lg:h-auto object-cover object-center block transition-opacity duration-500"
            />
          </picture>
        <?php if ($linkUrl !== ''): ?>
        </a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>

      <?php if (count($slides) > 1): ?>
      <button type="button" id="carousel-prev" aria-label="Slide anterior"
        class="hidden sm:flex absolute left-4 top-1/2 -translate-y-1/2 h-11 w-11 rounded-full bg-black/35 hover:bg-black/60 text-white items-center justify-center backdrop-blur-sm transition z-10">
        ‹
      </button>
      <button type="button" id="carousel-next" aria-label="Próximo slide"
        class="hidden sm:flex absolute right-4 top-1/2 -translate-y-1/2 h-11 w-11 rounded-full bg-black/35 hover:bg-black/60 text-white items-center justify-center backdrop-blur-sm transition z-10">
        ›
      </button>
      <?php endif; ?>

      <div class="absolute bottom-4 left-1/2 -translate-x-1/2 flex items-center gap-2 bg-black/25 px-3 py-1.5 rounded-full backdrop-blur-sm z-10">
        <?php foreach ($slides as $idx => $s): ?>
        <button type="button" data-carousel-dot="<?= $idx ?>" aria-label="Ir para slide <?= $idx + 1 ?>"
          class="h-2.5 rounded-full transition-all <?= $idx === 0 ? 'w-8 bg-[#E30613]' : 'w-2.5 bg-white/75 hover:bg-white' ?>"></button>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- MAIS BUSCADO (Foto ampliada +50% dentro da caixa vermelha sem alterar o tamanho da caixa) -->
  <?php if ($featured):
    $featCat = $catMap[$featured['categoryId']] ?? null;
    $featWaUrl = PublicController::buildWhatsAppUrl(
        $c['whatsappNumber'],
        "Olá, equipe da {$c['companyName']}!\nVim pelo Site Catálogo e gostaria de solicitar um orçamento para o equipamento:\n• Produto: {$featured['name']}\n• Código: {$featured['code']}\n• Categoria: " . ($featCat['name'] ?? 'Geral')
    );
    $featImg = Security::sanitizeUrl($featured['imageUrl'], true, false);
  ?>
  <section aria-label="Produto em Destaque" class="pt-10 sm:pt-14 pb-4 px-4 sm:px-6 etk-fade-in">
    <div class="etk-container space-y-4">
      <div class="flex items-center gap-2.5">
        <span class="h-2.5 w-2.5 rounded-full bg-[#E30613]"></span>
        <h2 class="text-xs sm:text-sm font-black uppercase tracking-widest text-[#111827]">
          MAIS BUSCADO
        </h2>
      </div>

      <div class="rounded-3xl bg-white border border-gray-200/90 shadow-hero overflow-hidden hover:border-[#E30613]/30 transition-all duration-300">
        <div class="grid grid-cols-1 lg:grid-cols-12">

          <div class="lg:col-span-6 bg-[#E30613] border-b lg:border-b-0 lg:border-r border-[#B8040F]/30 flex items-center justify-center min-h-[300px] sm:min-h-[380px] overflow-hidden p-2 relative">
            <div class="w-full h-full flex items-center justify-center etk-float">
              <img
                src="<?= Security::e($featImg) ?>"
                alt="<?= Security::e($featured['name']) ?>"
                class="w-[95%] max-h-[420px] object-contain scale-[1.22] sm:scale-[1.30] transition-transform duration-500 hover:scale-[1.36]"
              />
            </div>
          </div>

          <div class="lg:col-span-6 bg-white p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6">
            <div class="space-y-4">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-[#E30613]">
                  Mais Buscado • Cód. <?= Security::e($featured['code']) ?>
                </span>
                <span class="text-gray-300">•</span>
                <span class="text-xs font-semibold text-gray-500">
                  <?= Security::e($featCat['name'] ?? '') ?>
                </span>
              </div>

              <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111827] tracking-tight leading-tight">
                <?= Security::e($featured['name']) ?>
              </h2>

              <p class="text-sm sm:text-base text-[#4B5563] leading-relaxed">
                <?= Security::e($featured['shortDescription']) ?>
              </p>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-3.5 hover:-translate-y-0.5 transition">
                  <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                    <?= Security::e($featured['highlightStat1Label'] ?: 'Destaque Técnico') ?>
                  </div>
                  <div class="text-base sm:text-lg font-extrabold text-[#111827] mt-0.5">
                    <?= Security::e($featured['highlightStat1Value'] ?: 'Alta Performance') ?>
                  </div>
                </div>
                <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-3.5 hover:-translate-y-0.5 transition">
                  <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                    <?= Security::e($featured['highlightStat2Label'] ?: 'Construção') ?>
                  </div>
                  <div class="text-base sm:text-lg font-extrabold text-[#111827] mt-0.5">
                    <?= Security::e($featured['highlightStat2Value'] ?: 'Aço Inoxidável') ?>
                  </div>
                </div>
              </div>

              <?php if (!empty($featured['specs'])): ?>
              <div class="pt-1">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
                  Principais Diferenciais
                </div>
                <ul class="space-y-1.5">
                  <?php foreach (array_slice($featured['specs'], 0, 3) as $sp): ?>
                  <li class="flex items-start gap-2 text-xs sm:text-sm text-[#4B5563]">
                    <span class="mt-1.5 h-1.5 w-1.5 rounded-full bg-[#E30613] shrink-0"></span>
                    <span><?= Security::e($sp) ?></span>
                  </li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <?php endif; ?>
            </div>

            <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
              <a href="<?= Security::e($featWaUrl) ?>" target="_blank" rel="noopener noreferrer"
                class="flex-1 inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#E30613] hover:bg-[#B8040F] text-white font-extrabold text-sm sm:text-base px-6 py-4 shadow-lg shadow-[#E30613]/25 hover:-translate-y-0.5 transition">
                <span>Solicitar Orçamento no WhatsApp</span>
                <span aria-hidden="true">→</span>
              </a>

              <a href="/produtos/<?= Security::e($featured['slug']) ?>"
                class="inline-flex items-center justify-center rounded-2xl border border-gray-200 hover:border-[#E30613] hover:text-[#E30613] bg-white text-[#111827] font-bold text-sm px-5 py-4 hover:-translate-y-0.5 transition">
                Ficha &amp; Detalhes
              </a>
            </div>
          </div>

        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- DUAS SEÇÕES DE CATEGORIAS DA HOME -->
  <?php
  $homeCatConfigs = [
      ['id' => $data['homeFirstCategoryId'] ?? '', 'eyebrow' => 'Categoria em Destaque'],
      ['id' => $data['homeSecondCategoryId'] ?? '', 'eyebrow' => 'Linha Especializada'],
  ];
  foreach ($homeCatConfigs as $hc):
    $cat = $catMap[$hc['id']] ?? null;
    if (!$cat || empty($cat['active'])) continue;
    $activeItems = $getProductsByCat($cat['id']);
    $total = count($activeItems);
    if ($total === 0) continue;

    $showDesktopSeeMore = ($total === 5 || $total > 8);
    $desktopLimit = ($total === 5) ? 4 : min($total, 8);
    $desktopItems = array_slice($activeItems, 0, $desktopLimit);
    $mobileItems = array_slice($activeItems, 0, 8);
  ?>
  <section aria-label="<?= Security::e($cat['name']) ?>" class="py-8 sm:py-10 px-4 sm:px-6 etk-fade-in">
    <div class="etk-container space-y-5">
      <div class="flex flex-wrap items-end justify-between gap-3 border-b border-gray-100 pb-3">
        <div>
          <span class="text-[11px] font-bold uppercase tracking-wider text-[#E30613]">
            <?= Security::e($hc['eyebrow']) ?>
          </span>
          <h2 class="text-2xl sm:text-3xl font-black text-[#111827] tracking-tight">
            <?= Security::e($cat['name']) ?>
          </h2>
        </div>

        <a href="/categorias/<?= Security::e($cat['slug']) ?>"
          class="text-xs sm:text-sm font-bold text-[#E30613] hover:text-[#B8040F] inline-flex items-center gap-1 transition">
          <span>Ver categoria completa</span>
          <span aria-hidden="true">→</span>
        </a>
      </div>

      <div class="grid grid-cols-2 gap-3.5 md:hidden">
        <?php foreach ($mobileItems as $product): $categoryName = $cat['name']; require __DIR__ . '/partials/product-card.php'; endforeach; ?>
      </div>

      <div class="hidden md:grid md:grid-cols-4 gap-5">
        <?php foreach ($desktopItems as $product): $categoryName = $cat['name']; require __DIR__ . '/partials/product-card.php'; endforeach; ?>
      </div>

      <?php if ($showDesktopSeeMore): ?>
      <div class="hidden md:flex justify-center pt-2">
        <a href="/categorias/<?= Security::e($cat['slug']) ?>"
          class="inline-flex items-center gap-2 rounded-2xl border border-[#E30613] text-[#E30613] hover:bg-[#E30613] hover:text-white font-extrabold text-sm px-6 py-3 transition">
          <span>Ver mais em <?= Security::e($cat['name']) ?></span>
          <span aria-hidden="true">→</span>
        </a>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <!-- LOGOS PNG DOS CLIENTES -->
  <?php if (count($clients) > 0):
    $repeatedClients = array_merge($clients, $clients, $clients);
  ?>
  <section aria-label="Clientes que confiam na ETK" class="py-10 sm:py-12 bg-[#F8F9FA] border-y border-gray-200/70 overflow-hidden">
    <div class="etk-container px-4 sm:px-6 mb-7">
      <div class="text-center max-w-2xl mx-auto">
        <span class="text-xs font-bold uppercase tracking-wider text-[#E30613]">Prova Social &amp; Autoridade</span>
        <h2 class="text-xl sm:text-2xl lg:text-3xl font-black text-[#111827] mt-1">
          Clientes ETK
        </h2>
      </div>
    </div>

    <div class="relative w-full overflow-hidden">
      <div class="etk-marquee-track items-center gap-10 sm:gap-14 py-2">
        <?php foreach ($repeatedClients as $cl):
          $clSrc = Security::sanitizeUrl($cl['logoUrl'], true, false);
        ?>
        <div class="h-16 sm:h-20 px-4 flex items-center justify-center shrink-0 transition-transform duration-300 hover:scale-105">
          <img
            src="<?= Security::e($clSrc) ?>"
            alt="<?= Security::e($cl['name'] ?: 'Cliente ETK') ?>"
            loading="lazy"
            class="max-h-14 sm:max-h-16 w-auto object-contain grayscale hover:grayscale-0 transition-all duration-300"
          />
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- POR QUE CONFIAR NA ETK -->
  <?php if (!empty($trust)): ?>
  <section aria-label="Por que confiar na ETK" class="py-10 sm:py-14 px-4 sm:px-6">
    <div class="etk-container">
      <div class="rounded-3xl bg-[#E30613] text-white p-6 sm:p-10 lg:p-12 shadow-xl">
        <div class="w-10 h-1 bg-white/80 rounded-full mb-5"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-start">
          <div class="lg:col-span-5">
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight leading-tight">
              <?= Security::e($trust['title'] ?? 'Por que confiar na ETK') ?>
            </h2>
          </div>
          <div class="lg:col-span-7">
            <p class="text-sm sm:text-base text-white/95 leading-relaxed">
              <?= Security::e($trust['description'] ?? '') ?>
            </p>
          </div>
        </div>

        <hr class="border-white/25 my-7 sm:my-8" />

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
          <?php foreach (($trust['metrics'] ?? []) as $m): ?>
          <div class="rounded-2xl bg-black/15 backdrop-blur-[1px] p-4 border border-white/15">
            <div class="text-2xl sm:text-3xl font-black tracking-tight text-white">
              <?= Security::e($m['value']) ?>
            </div>
            <div class="text-xs sm:text-sm text-white/90 mt-1 leading-snug">
              <?= Security::e($m['label']) ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- FALE CONOSCO NA HOME (MESMA LARGURA DO BLOCO POR QUE CONFIAR NA ETK) -->
  <section id="fale-conosco-section" aria-label="Fale Conosco" class="py-10 sm:py-12 px-4 sm:px-6 bg-[#F8F9FA] border-t border-gray-200/60">
    <div class="etk-container">
      <?php require __DIR__ . '/partials/contact-form.php'; ?>
    </div>
  </section>

  <!-- 5 PERGUNTAS FREQUENTES -->
  <?php if (count($faqs) > 0): ?>
  <section aria-label="Perguntas Frequentes" class="py-10 sm:py-12 px-4 sm:px-6">
    <div class="etk-container max-w-4xl">
      <div class="text-center mb-7">
        <span class="text-xs font-bold uppercase tracking-wider text-[#E30613]">Tire suas Dúvidas</span>
        <h2 class="text-2xl sm:text-3xl font-black text-[#111827] mt-1">
          Perguntas Frequentes
        </h2>
      </div>

      <div class="space-y-3" id="etk-faq-list">
        <?php foreach ($faqs as $idx => $fq):
          $isOpen = ($idx === 0);
        ?>
        <div data-faq-card="<?= Security::e($fq['id']) ?>"
             class="rounded-2xl border <?= $isOpen ? 'border-[#E30613]/40 bg-[#FFF1F2]/30' : 'border-gray-200 bg-white' ?> overflow-hidden transition">
          <button type="button" data-faq-toggle="<?= Security::e($fq['id']) ?>"
            class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm sm:text-base text-[#111827]">
            <span><?= Security::e($fq['question']) ?></span>
            <span data-faq-icon class="h-7 w-7 rounded-full bg-white border border-gray-200 flex items-center justify-center text-[#E30613] font-extrabold shrink-0">
              <?= $isOpen ? '−' : '+' ?>
            </span>
          </button>
          <div data-faq-answer class="<?= $isOpen ? '' : 'hidden' ?> px-5 pb-4 text-xs sm:text-sm text-[#4B5563] leading-relaxed border-t border-gray-100/80 pt-3">
            <?= Security::e($fq['answer']) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>
</div>

<?php
$popup = $data['homePopup'] ?? [];
$popupImg = Security::sanitizeUrl((string) ($popup['imageUrl'] ?? ''), true, false);
$popupLink = Security::sanitizeUrl((string) ($popup['linkUrl'] ?? ''), true, true);
$popupIsExternal = strpos($popupLink, 'http://') === 0 || strpos($popupLink, 'https://') === 0;
if (!empty($popup['active']) && $popupImg !== ''):
?>
<div id="etk-home-popup" class="fixed inset-0 z-[110] hidden items-center justify-center bg-black/65 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-label="Destaque ETK">
  <div class="relative w-full max-w-lg rounded-3xl bg-white shadow-2xl overflow-hidden etk-fade-in">
    <button type="button" id="etk-home-popup-close" aria-label="Fechar aviso"
      class="absolute top-3 right-3 z-10 h-9 w-9 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center text-sm font-bold transition">
      ✕
    </button>
    <?php if ($popupLink !== ''): ?>
    <a href="<?= Security::e($popupLink) ?>"<?= $popupIsExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="block">
    <?php endif; ?>
      <img src="<?= Security::e($popupImg) ?>" alt="Aviso ETK Equipamentos" class="w-full max-h-[80vh] object-contain bg-white block" />
    <?php if ($popupLink !== ''): ?>
    </a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

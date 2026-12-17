<?php
/**
 * View: Página de Produto + Spec Sheet — SSR
 */
$c = $data['contactInfo'];
$sheet = $product['technicalSheet'] ?? [];
$prodImg = Security::sanitizeUrl($product['imageUrl'], true, false);
$waQuoteUrl = PublicController::buildWhatsAppUrl(
    $c['whatsappNumber'],
    "Olá, equipe da {$c['companyName']}!\nVim pelo Site Catálogo e gostaria de solicitar um orçamento para o equipamento:\n• Produto: {$product['name']}\n• Código: {$product['code']}\n• Categoria: " . ($category['name'] ?? 'Geral')
);
?>
<section class="py-10 sm:py-14 px-4 sm:px-6 etk-fade-in">
  <div class="etk-container space-y-12">
    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-gray-500">
      <a href="/" class="hover:text-[#E30613]">Início</a>
      <span>/</span>
      <?php if ($category): ?>
      <a href="/categorias/<?= Security::e($category['slug']) ?>" class="hover:text-[#E30613]"><?= Security::e($category['name']) ?></a>
      <span>/</span>
      <?php endif; ?>
      <span class="text-[#111827] font-bold"><?= Security::e($product['name']) ?></span>
    </div>

    <div class="rounded-3xl bg-white border border-gray-200/90 shadow-hero overflow-hidden">
      <div class="grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-6 bg-[#F8F9FA] border-b lg:border-b-0 lg:border-r border-gray-100 p-6 sm:p-10 flex items-center justify-center min-h-[320px] sm:min-h-[420px]">
          <img
            src="<?= Security::e($prodImg) ?>"
            alt="<?= Security::e($product['name']) ?>"
            class="max-h-[360px] sm:max-h-[420px] w-full object-contain etk-float"
          />
        </div>

        <div class="lg:col-span-6 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6">
          <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
              <span class="rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1 uppercase tracking-wide">
                <?= Security::e($category['name'] ?? 'Equipamento ETK') ?>
              </span>
              <span class="text-xs font-bold text-gray-600 bg-[#F8F9FA] border border-gray-200 px-3 py-1 rounded-full">
                Código: <?= Security::e($product['code']) ?>
              </span>
            </div>

            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#111827] leading-tight">
              <?= Security::e($product['name']) ?>
            </h1>

            <p class="text-sm sm:text-base text-[#4B5563] leading-relaxed">
              <?= Security::e($product['shortDescription']) ?>
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
              <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                  <?= Security::e($product['highlightStat1Label'] ?: 'Destaque Técnico') ?>
                </div>
                <div class="text-base sm:text-lg font-extrabold text-[#111827] mt-0.5">
                  <?= Security::e($product['highlightStat1Value'] ?: 'Padrão ETK') ?>
                </div>
              </div>
              <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                  <?= Security::e($product['highlightStat2Label'] ?: 'Especificação') ?>
                </div>
                <div class="text-base sm:text-lg font-extrabold text-[#111827] mt-0.5">
                  <?= Security::e($product['highlightStat2Value'] ?: 'Linha Profissional') ?>
                </div>
              </div>
            </div>

            <?php if (!empty($product['specs'])): ?>
            <div class="pt-2">
              <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2.5">
                Características e Vantagens
              </div>
              <ul class="space-y-2">
                <?php foreach ($product['specs'] as $sp): ?>
                <li class="flex items-start gap-2.5 text-sm text-[#4B5563]">
                  <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#E30613]"></span>
                  <span><?= Security::e($sp) ?></span>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>
          </div>

          <div class="pt-5 border-t border-gray-100 flex flex-col sm:flex-row gap-3">
            <a href="<?= Security::e($waQuoteUrl) ?>" target="_blank" rel="noopener noreferrer"
              class="flex-1 inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#E30613] hover:bg-[#B8040F] text-white font-extrabold text-sm sm:text-base px-6 py-4 shadow-lg shadow-[#E30613]/25 hover:-translate-y-0.5 transition">
              <span>Solicitar Orçamento no WhatsApp</span>
              <span aria-hidden="true">→</span>
            </a>
            <?php if ($category): ?>
            <a href="/categorias/<?= Security::e($category['slug']) ?>"
              class="inline-flex items-center justify-center rounded-2xl border border-gray-200 hover:border-[#E30613] hover:text-[#E30613] bg-white text-[#111827] font-bold text-sm px-5 py-4 transition">
              Ver toda a categoria
            </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- SPEC SHEET -->
    <div class="rounded-3xl bg-white border border-gray-200/90 shadow-card p-6 sm:p-8 lg:p-10 space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
        <div>
          <h2 class="text-xl sm:text-2xl font-black text-[#111827]">
            Spec Sheet
          </h2>
        </div>
        <span class="text-xs font-bold text-gray-500 bg-[#F8F9FA] border border-gray-200 px-3.5 py-1.5 rounded-full">
          <?= Security::e($category['name'] ?? 'Equipamento ETK') ?>
        </span>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Modelo / Referência</div>
          <div class="text-sm font-extrabold text-[#111827] mt-1"><?= Security::e($sheet['modelo'] ?? $product['code']) ?></div>
        </div>
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Capacidade / Produção</div>
          <div class="text-sm font-extrabold text-[#111827] mt-1"><?= Security::e($sheet['capacidade'] ?: ($product['highlightStat1Value'] ?: 'Conforme linha')) ?></div>
        </div>
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Dimensões (LxPxH)</div>
          <div class="text-sm font-extrabold text-[#111827] mt-1"><?= Security::e($sheet['dimensoes'] ?: 'Consulte especificação') ?></div>
        </div>
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Peso Bruto</div>
          <div class="text-sm font-extrabold text-[#111827] mt-1"><?= Security::e($sheet['pesoBruto'] ?: 'Consulte especificação') ?></div>
        </div>
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4 md:col-span-2">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Potência, Tensão e Conexão</div>
          <div class="text-sm font-extrabold text-[#111827] mt-1"><?= Security::e($sheet['potenciaConexao'] ?: 'Consulte especificação elétrica / térmica') ?></div>
        </div>
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Embalagem e Volume</div>
          <div class="text-sm font-semibold text-[#111827] mt-1"><?= Security::e($sheet['dimensoesEmbalada'] ?: 'Embalagem reforçada para transporte') ?></div>
        </div>
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Espaçamentos e Instalação</div>
          <div class="text-sm font-semibold text-[#111827] mt-1"><?= Security::e($sheet['espacamentos'] ?: 'Manter folga adequada para ventilação e manutenção') ?></div>
        </div>
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/70 p-4 md:col-span-2">
          <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Certificações e Conformidade</div>
          <div class="text-sm font-extrabold text-[#111827] mt-1"><?= Security::e($sheet['certificacoes'] ?: 'Padrão ETK Equipamentos') ?></div>
        </div>
      </div>

      <div class="pt-4 border-t border-gray-100 flex justify-center sm:justify-start">
        <a href="<?= Security::e($waQuoteUrl) ?>" target="_blank" rel="noopener noreferrer"
          class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#E30613] hover:bg-[#B8040F] text-white font-extrabold text-sm sm:text-base px-8 py-4 shadow-lg shadow-[#E30613]/25 hover:-translate-y-0.5 transition">
          <span>SOLICITAR ORÇAMENTO AGORA</span>
          <span aria-hidden="true">→</span>
        </a>
      </div>
    </div>

    <?php if (count($related) > 0): ?>
    <div class="space-y-5">
      <h2 class="text-xl sm:text-2xl font-black text-[#111827]">
        Outros equipamentos em <?= Security::e($category['name'] ?? 'esta linha') ?>
      </h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-5">
        <?php foreach ($related as $rp): $product = $rp; $categoryName = $category['name'] ?? ''; require __DIR__ . '/partials/product-card.php'; endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

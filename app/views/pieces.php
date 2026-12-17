<?php
/**
 * View: Solicitação de Peças — SSR
 */
$activeProducts = $data['products'] ?? [];
$parts = $data['parts'] ?? [];
$firstProduct = $activeProducts[0] ?? null;
$initialParts = $firstProduct
    ? array_values(array_filter($parts, fn($pt) => $pt['productId'] === $firstProduct['id']))
    : [];
?>
<section class="py-10 sm:py-14 px-4 sm:px-6 etk-fade-in">
  <div class="etk-container max-w-4xl">
    <a href="/" class="mb-5 inline-flex items-center gap-1.5 text-xs font-bold text-gray-500 hover:text-[#E30613]">
      <span>← Voltar para a Home</span>
    </a>

    <div class="rounded-3xl bg-white border border-gray-200 shadow-card p-6 sm:p-10 space-y-6">
      <div class="space-y-2">
        <span class="inline-block rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1">
          Reposição Original ETK
        </span>
        <h1 class="text-2xl sm:text-3xl font-black text-[#111827]">
          Solicitação de Peças
        </h1>
        <p class="text-sm sm:text-base text-[#4B5563]">
          Selecione o equipamento, escolha a peça desejada e informe seus contatos para enviar a solicitação diretamente para o WhatsApp da ETK.
        </p>
      </div>

      <form id="pieces-request-form" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="piece-product-select" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
              1. Selecione o Produto *
            </label>
            <select id="piece-product-select" required
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm bg-white outline-none">
              <?php foreach ($activeProducts as $p): ?>
              <option value="<?= Security::e($p['id']) ?>"><?= Security::e($p['code'] . ' — ' . $p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="piece-item-select" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
              2. Selecione a Peça *
            </label>
            <select id="piece-item-select" required
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm bg-white outline-none">
              <?php if (count($initialParts) > 0): ?>
                <?php foreach ($initialParts as $pt): ?>
                <option value="<?= Security::e($pt['id']) ?>"><?= Security::e($pt['code'] . ' — ' . $pt['name']) ?></option>
                <?php endforeach; ?>
              <?php else: ?>
                <option value="CUSTOM">Peça avulsa / informar no WhatsApp</option>
              <?php endif; ?>
            </select>
          </div>
        </div>

        <div id="piece-preview-box" class="hidden rounded-2xl border border-gray-200 bg-[#F8F9FA] p-3 flex items-center gap-3">
          <img id="piece-preview-img" src="" alt="Imagem da peça" class="h-14 w-14 rounded-xl object-contain bg-white border border-gray-100 p-1 shrink-0" />
          <div id="piece-preview-label" class="text-xs font-semibold text-gray-600"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label for="piece-contact-name" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
              Seu Nome *
            </label>
            <input id="piece-contact-name" type="text" required placeholder="Ex.: Carlos Eduardo"
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
          </div>

          <div>
            <label for="piece-contact-phone" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
              WhatsApp / Telefone *
            </label>
            <input id="piece-contact-phone" type="tel" required placeholder="(11) 99999-9999"
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
          </div>

          <div>
            <label for="piece-contact-company" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
              Empresa
            </label>
            <input id="piece-contact-company" type="text" placeholder="Nome do estabelecimento"
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
          </div>
        </div>

        <button type="submit"
          class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#E30613] hover:bg-[#B8040F] text-white font-extrabold text-sm px-7 py-4 shadow-lg shadow-[#E30613]/20 transition">
          <span>Enviar Solicitação de Peça no WhatsApp</span>
          <span>→</span>
        </button>
      </form>
    </div>
  </div>
</section>
<script id="etk-parts-data" type="application/json"><?= json_encode($parts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

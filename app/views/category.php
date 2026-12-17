<?php
/**
 * View: Página Completa de Categoria — SSR
 */
$activeCats = array_values(array_filter($data['categories'], fn($c) => !empty($c['active'])));
?>
<section class="py-10 sm:py-12 px-4 sm:px-6 etk-fade-in">
  <div class="etk-container">
    <div class="mb-6 flex flex-wrap items-center gap-2 text-xs font-semibold text-gray-500">
      <a href="/" class="hover:text-[#E30613]">Início</a>
      <span>/</span>
      <span class="text-[#111827] font-bold"><?= Security::e($category['name']) ?></span>
    </div>

    <div class="rounded-3xl bg-[#F8F9FA] border border-gray-200/80 p-6 sm:p-8 mb-8 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
      <div class="max-w-2xl space-y-2">
        <span class="inline-block rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1">
          Linha de Equipamentos
        </span>
        <h1 class="text-2xl sm:text-4xl font-black text-[#111827] tracking-tight">
          <?= Security::e($category['name']) ?>
        </h1>
        <p class="text-sm sm:text-base text-[#4B5563]">
          <?= Security::e($category['description']) ?>
        </p>
      </div>

      <div class="flex flex-wrap gap-2">
        <?php foreach ($activeCats as $c): ?>
        <a href="/categorias/<?= Security::e($c['slug']) ?>"
          class="rounded-xl px-3.5 py-2 text-xs sm:text-sm font-bold border transition <?= $c['id'] === $category['id'] ? 'bg-[#E30613] border-[#E30613] text-white' : 'bg-white border-gray-200 text-[#111827] hover:border-[#E30613]' ?>">
          <?= Security::e($c['name']) ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (count($items) > 0): ?>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
      <?php foreach ($items as $product): $categoryName = $category['name']; require __DIR__ . '/partials/product-card.php'; endforeach; ?>
    </div>
    <?php else: ?>
    <div class="rounded-2xl border border-dashed border-gray-300 p-12 text-center space-y-3">
      <p class="text-base font-bold text-[#111827]">Nenhum produto ativo nesta categoria no momento.</p>
      <a href="/" class="inline-block rounded-xl bg-[#E30613] text-white font-bold px-5 py-2.5 text-sm">
        Voltar ao Catálogo Principal
      </a>
    </div>
    <?php endif; ?>
  </div>
</section>

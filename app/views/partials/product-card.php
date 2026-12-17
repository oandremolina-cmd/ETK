<?php
/**
 * Partial: Card de Produto na Grade
 * Espera variáveis: $product (array), $categoryName (string)
 */
$prodUrl = '/produtos/' . rawurlencode($product['slug']);
$imgSrc = Security::sanitizeUrl($product['imageUrl'], true, false);
?>
<article class="rounded-2xl bg-white border border-gray-200/90 shadow-card hover:shadow-xl hover:border-[#E30613]/40 hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col justify-between">
  <div>
    <a href="<?= Security::e($prodUrl) ?>" class="block bg-[#F8F9FA] border-b border-gray-100 p-4 h-44 sm:h-48 flex items-center justify-center">
      <img
        src="<?= Security::e($imgSrc) ?>"
        alt="<?= Security::e($product['name']) ?>"
        loading="lazy"
        onerror="this.src='https://placehold.co/400x300/F8F9FA/111827?text=<?= rawurlencode((string) ($product['code'] ?: 'ETK')) ?>'"
        class="max-h-36 sm:max-h-40 w-full object-contain transition-transform duration-300 hover:scale-105"
      />
    </a>

    <div class="p-4 space-y-1.5">
      <div class="text-[11px] font-bold uppercase tracking-wider text-[#E30613] truncate">
        <?= Security::e($categoryName) ?>
      </div>
      <h3 class="text-sm sm:text-base font-extrabold text-[#111827] leading-snug line-clamp-2">
        <a href="<?= Security::e($prodUrl) ?>" class="hover:text-[#E30613] transition-colors">
          <?= Security::e($product['name']) ?>
        </a>
      </h3>
      <div class="text-xs font-semibold text-gray-500">
        Cód.: <span class="font-bold text-[#111827]"><?= Security::e($product['code']) ?></span>
      </div>
    </div>
  </div>

  <div class="px-4 pb-4 pt-1">
    <a
      href="<?= Security::e($prodUrl) ?>"
      class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#E30613] hover:bg-gray-200 text-white hover:text-[#111827] font-bold text-xs sm:text-sm py-2.5 px-3 transition-colors"
    >
      <span>Ver mais</span>
      <span aria-hidden="true">→</span>
    </a>
  </div>
</article>

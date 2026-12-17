<?php
/**
 * View: 404 — Não encontrado
 */
?>
<section class="etk-container py-16 px-4 text-center space-y-4">
  <span class="inline-block rounded-full bg-[#FFF1F2] text-[#E30613] text-xs font-bold px-3 py-1">404</span>
  <h1 class="text-2xl sm:text-3xl font-black text-[#111827]"><?= Security::e($message ?? 'Página não encontrada') ?></h1>
  <p class="text-sm text-[#4B5563]">O item ou página solicitada não está disponível no momento.</p>
  <a href="/" class="inline-block rounded-xl bg-[#E30613] text-white font-bold px-6 py-3 text-sm">
    Voltar para o Catálogo
  </a>
</section>

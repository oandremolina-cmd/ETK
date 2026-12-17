<?php
/**
 * View: Painel Administrativo (/admin)
 * Renderiza o container do painel e injeta apenas o estado permitido ao papel autenticado.
 */
?>
<section class="py-8 sm:py-12 px-4 sm:px-6 bg-[#F8F9FA] min-h-[75vh] etk-fade-in">
  <div id="admin-root" class="etk-container">
    <div class="rounded-3xl bg-white border border-gray-200 p-8 text-center text-sm text-gray-500">
      Carregando painel administrativo...
    </div>
  </div>
</section>
<script id="etk-admin-bootstrap" type="application/json"><?= json_encode($adminBootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<?php
/**
 * View: Assistência Técnica — SSR
 */
$c = $data['contactInfo'];
$waSupportUrl = PublicController::buildWhatsAppUrl(
    $c['whatsappNumber'],
    'Olá, Assistência Técnica da ' . $c['companyName'] . '! Preciso de suporte para um equipamento ETK.'
);
?>
<section class="py-10 sm:py-14 px-4 sm:px-6 etk-fade-in">
  <div class="etk-container max-w-4xl">
    <a href="/" class="mb-5 inline-flex items-center gap-1.5 text-xs font-bold text-gray-500 hover:text-[#E30613]">
      <span>← Voltar para a Home</span>
    </a>

    <div class="rounded-3xl bg-white border border-gray-200 shadow-card p-6 sm:p-10 space-y-6">
      <div class="space-y-2">
        <span class="inline-block rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1">
          Suporte &amp; Manutenção
        </span>
        <h1 class="text-2xl sm:text-3xl font-black text-[#111827]">
          Assistência Técnica ETK Equipamentos
        </h1>
        <p class="text-sm sm:text-base text-[#4B5563]">
          Canais dedicados para orientações técnicas, instalação, manutenção preventiva e atendimento especializado.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/80 p-5 space-y-1.5">
          <div class="text-xs font-bold uppercase tracking-wider text-gray-400">WhatsApp Técnico</div>
          <div class="text-base font-extrabold text-[#111827]"><?= Security::e($c['whatsappDisplay']) ?></div>
          <p class="text-xs text-gray-500">Agilidade no diagnóstico inicial do equipamento.</p>
        </div>

        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/80 p-5 space-y-1.5">
          <div class="text-xs font-bold uppercase tracking-wider text-gray-400">E-mail de Suporte</div>
          <div class="text-sm font-extrabold text-[#111827] break-all"><?= Security::e($c['supportEmail'] ?: $c['email']) ?></div>
          <p class="text-xs text-gray-500">Envio de modelos, séries e fotos do equipamento.</p>
        </div>

        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200/80 p-5 space-y-1.5">
          <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Horário de Atendimento</div>
          <div class="text-sm font-extrabold text-[#111827]"><?= Security::e($c['supportHours']) ?></div>
          <p class="text-xs text-gray-500"><?= Security::e($c['regionText']) ?></p>
        </div>
      </div>

      <div class="flex flex-wrap gap-3 pt-2">
        <a href="<?= Security::e($waSupportUrl) ?>" target="_blank" rel="noopener noreferrer"
          class="inline-flex items-center gap-2 rounded-2xl bg-[#E30613] hover:bg-[#B8040F] text-white font-extrabold text-sm px-6 py-4 shadow-md transition">
          <span>Chamar Assistência Técnica no WhatsApp</span>
          <span>→</span>
        </a>
        <a href="/pecas"
          class="inline-flex items-center gap-2 rounded-2xl border border-gray-200 hover:border-[#E30613] text-[#111827] font-bold text-sm px-5 py-4 transition">
          <span>Solicitar Peça de Reposição</span>
        </a>
      </div>
    </div>
  </div>
</section>

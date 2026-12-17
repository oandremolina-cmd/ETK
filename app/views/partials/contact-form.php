<?php
/**
 * Partial: Formulário Fale Conosco (reutilizado na Home e em /contato)
 */
$c = $data['contactInfo'];
?>
<div class="rounded-3xl bg-white border border-gray-200 shadow-card p-6 sm:p-10 space-y-6">
  <div class="space-y-2">
    <span class="inline-block rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1">
      Contato • Fale Conosco
    </span>
    <h2 class="text-2xl sm:text-3xl font-black text-[#111827]">
      Fale Conosco — <?= Security::e($c['companyName']) ?>
    </h2>
    <p class="text-sm sm:text-base text-[#4B5563]">
      Preencha o formulário abaixo para enviar sua mensagem diretamente ao WhatsApp da ETK com todos os detalhes.
    </p>
  </div>

  <form id="fale-conosco-form" class="space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="fc-name" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
          Nome Completo *
        </label>
        <input id="fc-name" type="text" required placeholder="Seu nome"
          class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
      </div>
      <div>
        <label for="fc-phone" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
          WhatsApp / Telefone *
        </label>
        <input id="fc-phone" type="tel" required placeholder="(11) 99999-9999"
          class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="fc-company" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
          Empresa
        </label>
        <input id="fc-company" type="text" placeholder="Nome da empresa"
          class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
      </div>
      <div>
        <label for="fc-email" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
          E-mail
        </label>
        <input id="fc-email" type="email" placeholder="seu@email.com.br"
          class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
      </div>
    </div>

    <div>
      <label for="fc-message" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
        Mensagem *
      </label>
      <textarea id="fc-message" rows="4" required placeholder="Conte qual equipamento ou informação você precisa..."
        class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none"></textarea>
    </div>

    <button type="submit"
      class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#E30613] hover:bg-[#B8040F] text-white font-extrabold text-sm px-7 py-4 shadow-lg shadow-[#E30613]/20 transition">
      <span>Enviar Mensagem para o WhatsApp</span>
      <span>→</span>
    </button>
  </form>
</div>

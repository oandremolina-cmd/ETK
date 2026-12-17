<?php
/**
 * View: Representantes ETK Equipamentos — SSR
 */
$ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
$regions = ['Norte', 'Nordeste', 'Centro-Oeste', 'Sudeste', 'Sul'];
?>
<section class="py-10 sm:py-14 px-4 sm:px-6 etk-fade-in">
  <div class="etk-container space-y-12">
    <div>
      <a href="/" class="mb-5 inline-flex items-center gap-1.5 text-xs font-bold text-gray-500 hover:text-[#E30613]">
        <span>← Voltar para a Home</span>
      </a>

      <div class="rounded-3xl bg-[#F8F9FA] border border-gray-200/80 p-6 sm:p-8 space-y-2">
        <span class="inline-block rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1">
          Rede Comercial ETK
        </span>
        <h1 class="text-2xl sm:text-4xl font-black text-[#111827] tracking-tight">
          Representantes ETK Equipamentos
        </h1>
        <p class="text-sm sm:text-base text-[#4B5563] max-w-2xl">
          Encontre um representante autorizado na sua região ou envie sua candidatura para representar os equipamentos ETK.
        </p>
      </div>
    </div>

    <!-- LISTA DE REPRESENTANTES ATIVOS -->
    <div class="space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
        <h2 class="text-xl sm:text-2xl font-black text-[#111827]">Representantes por Região</h2>
        <span id="rep-count-label" class="text-xs font-bold text-gray-500"><?= count($representatives) ?> ativo(s)</span>
      </div>

      <?php if (count($representatives) > 0):
        $availableUfs = array_values(array_unique(array_filter(array_map(fn($r) => strtoupper((string) ($r['state_uf'] ?? '')), $representatives))));
        sort($availableUfs);
      ?>
      <!-- FILTROS DE REGIÃO E ESTADO -->
      <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200 p-4 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-56">
          <label for="rep-filter-region" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1">Filtrar por Região</label>
          <select id="rep-filter-region" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#E30613]">
            <option value="">Todas as regiões</option>
            <?php foreach ($regions as $reg): ?>
            <option value="<?= Security::e($reg) ?>"><?= Security::e($reg) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="w-full sm:w-44">
          <label for="rep-filter-uf" class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1">Filtrar por Estado</label>
          <select id="rep-filter-uf" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#E30613]">
            <option value="">Todos os estados</option>
            <?php foreach ($availableUfs as $ufOpt): ?>
            <option value="<?= Security::e($ufOpt) ?>"><?= Security::e($ufOpt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="button" id="rep-filter-reset" class="hidden rounded-xl border border-gray-300 bg-white hover:border-[#E30613] px-4 py-2 text-xs font-bold text-[#111827] transition">
          Limpar filtros
        </button>
      </div>

      <div id="rep-cards-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
        <?php foreach ($representatives as $rep):
          $digits = preg_replace('/\D+/', '', (string) $rep['phone']);
          if (strlen($digits) >= 10 && strlen($digits) <= 11) {
              $digits = '55' . $digits;
          }
          $repWa = 'https://wa.me/' . $digits . '?text=' . rawurlencode('Olá, ' . $rep['name'] . '! Encontrei seu contato na página de Representantes da ETK Equipamentos.');
        ?>
        <article data-rep-card
                 data-region="<?= Security::e($rep['region']) ?>"
                 data-uf="<?= Security::e(strtoupper((string) ($rep['state_uf'] ?? ''))) ?>"
                 class="rounded-2xl bg-white border border-gray-200/90 shadow-card p-5 space-y-3 flex flex-col justify-between">
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span class="inline-block rounded-full bg-[#FFF1F2] text-[#E30613] text-[11px] font-bold uppercase tracking-wider px-3 py-1">
                <?= Security::e($rep['region']) ?>
              </span>
              <?php if (!empty($rep['city']) || !empty($rep['state_uf'])): ?>
              <span class="text-xs font-semibold text-gray-500">
                <?= Security::e(trim(($rep['city'] ?? '') . (!empty($rep['state_uf']) ? ' / ' . $rep['state_uf'] : ''), ' /')) ?>
              </span>
              <?php endif; ?>
            </div>
            <h3 class="text-base sm:text-lg font-extrabold text-[#111827]">
              <?= Security::e($rep['name']) ?>
            </h3>
            <div class="text-sm text-[#4B5563]">
              <span class="text-xs font-bold uppercase tracking-wider text-gray-400 block">Contato</span>
              <span class="font-semibold text-[#111827]"><?= Security::e($rep['phone']) ?></span>
            </div>
          </div>

          <a href="<?= Security::e($repWa) ?>" target="_blank" rel="noopener noreferrer"
            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-xs sm:text-sm py-2.5 px-4 transition">
            <span>Falar no WhatsApp</span>
            <span>→</span>
          </a>
        </article>
        <?php endforeach; ?>
      </div>
      <div id="rep-filter-empty" class="hidden rounded-2xl border border-dashed border-gray-300 bg-[#F8F9FA] p-8 text-center text-sm text-gray-500">
        Nenhum representante encontrado para a região e estado selecionados.
      </div>
      <?php else: ?>
      <div class="rounded-2xl border border-dashed border-gray-300 bg-[#F8F9FA] p-8 text-center space-y-2">
        <p class="text-sm sm:text-base font-bold text-[#111827]">Ainda não há representantes cadastrados para exibição pública.</p>
        <p class="text-xs sm:text-sm text-[#4B5563]">Quer representar a ETK Equipamentos na sua região? Preencha o formulário abaixo.</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- FORMULÁRIO DE CANDIDATURA A REPRESENTANTE -->
    <div class="rounded-3xl bg-white border border-gray-200 shadow-card p-6 sm:p-10 space-y-6 max-w-4xl mx-auto">
      <div class="space-y-2">
        <span class="inline-block rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1">
          Cadastro de Candidato
        </span>
        <h2 class="text-2xl sm:text-3xl font-black text-[#111827]">
          Quero ser um Representante ETK
        </h2>
        <p class="text-sm sm:text-base text-[#4B5563]">
          Envie seus dados e experiência comercial. Nossa equipe analisará sua solicitação e entrará em contato.
        </p>
      </div>

      <form id="rep-apply-form" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="rep-name" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Nome Completo *</label>
            <input id="rep-name" name="name" type="text" required placeholder="Seu nome completo"
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
          </div>
          <div>
            <label for="rep-phone" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">WhatsApp / Telefone *</label>
            <input id="rep-phone" name="phone" type="tel" required placeholder="(11) 99999-9999"
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="rep-email" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">E-mail</label>
            <input id="rep-email" name="email" type="email" placeholder="seu@email.com.br"
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
          </div>
          <div>
            <label for="rep-gender" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Gênero *</label>
            <select id="rep-gender" name="gender" required
              class="w-full rounded-xl border border-gray-300 bg-white focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none">
              <option value="masculino">Masculino</option>
              <option value="feminino">Feminino</option>
              <option value="outro">Outro / Prefiro não informar</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label for="rep-region" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Região *</label>
            <select id="rep-region" name="region" required
              class="w-full rounded-xl border border-gray-300 bg-white focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none">
              <option value="">Selecione...</option>
              <?php foreach ($regions as $reg): ?>
              <option value="<?= Security::e($reg) ?>"><?= Security::e($reg) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="rep-uf" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Estado (UF) *</label>
            <select id="rep-uf" name="state_uf" required
              class="w-full rounded-xl border border-gray-300 bg-white focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none">
              <option value="">UF...</option>
              <?php foreach ($ufs as $uf): ?>
              <option value="<?= $uf ?>"><?= $uf ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="rep-city" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Cidade onde reside *</label>
            <input id="rep-city" name="city" type="text" required placeholder="Sua cidade"
              class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
          </div>
        </div>

        <div class="rounded-2xl bg-[#F8F9FA] border border-gray-200 p-4 sm:p-5 space-y-4">
          <div>
            <label for="rep-has-exp" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
              Possui experiência na área comercial? *
            </label>
            <select id="rep-has-exp" name="has_commercial_exp" required
              class="w-full sm:w-64 rounded-xl border border-gray-300 bg-white focus:border-[#E30613] px-4 py-2.5 text-sm outline-none">
              <option value="0">Não</option>
              <option value="1">Sim</option>
            </select>
          </div>

          <div id="rep-exp-details" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-200">
            <div>
              <label for="rep-exp-period" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                Período que atua na área comercial *
              </label>
              <input id="rep-exp-period" name="exp_period" type="text" placeholder="Ex.: 3 anos, Mais de 5 anos"
                class="w-full rounded-xl border border-gray-300 bg-white focus:border-[#E30613] px-4 py-2.5 text-sm outline-none" />
            </div>
            <div>
              <label for="rep-food-exp" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                Já atuou com equipamentos para comércios de alimentos? *
              </label>
              <select id="rep-food-exp" name="food_equipment_exp"
                class="w-full rounded-xl border border-gray-300 bg-white focus:border-[#E30613] px-4 py-2.5 text-sm outline-none">
                <option value="0">Não</option>
                <option value="1">Sim</option>
              </select>
            </div>
          </div>
        </div>

        <p id="rep-apply-feedback" class="hidden text-sm font-semibold"></p>

        <button type="submit"
          class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#E30613] hover:bg-[#B8040F] text-white font-extrabold text-sm px-7 py-4 shadow-lg shadow-[#E30613]/20 transition">
          <span>Enviar Candidatura de Representação</span>
          <span>→</span>
        </button>
      </form>
    </div>
  </div>
</section>

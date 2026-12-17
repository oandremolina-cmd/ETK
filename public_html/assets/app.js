(function () {
  'use strict';

  const DEFAULT_CATEGORY_TECH_FIELDS = [
    'Modelo/Referência',
    'Parágrafo sobre o produto',
    'Peso',
    'Peso embalado',
    'Dimensões',
    'Dimensões embalado'
  ];

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showToast(message, type = 'success') {
    const toast = document.getElementById('etk-toast');
    const textEl = document.getElementById('etk-toast-text');
    const badgeEl = document.getElementById('etk-toast-badge');
    if (!toast || !textEl || !badgeEl) return;

    textEl.textContent = message;
    badgeEl.className =
      'mt-0.5 inline-flex h-2.5 w-2.5 shrink-0 rounded-full ' +
      (type === 'error' ? 'bg-red-500' : type === 'info' ? 'bg-amber-400' : 'bg-emerald-400');

    toast.classList.remove('hidden');
    clearTimeout(window.__etkToastTimer);
    window.__etkToastTimer = setTimeout(() => {
      toast.classList.add('hidden');
    }, 3800);
  }

  function getSiteWhatsApp() {
    return document.body.dataset.whatsapp || '5511999999999';
  }

  function getSiteCompany() {
    return document.body.dataset.company || 'ETK Equipamentos';
  }

  function buildWhatsAppUrl(message) {
    return 'https://wa.me/' + encodeURIComponent(getSiteWhatsApp()) + '?text=' + encodeURIComponent(message);
  }

  // =========================================================
  // 1. HEADER: DROPDOWNS, MOBILE MENU & LIVE SEARCH
  // =========================================================
  function initHeader() {
    const prodDd = document.getElementById('nav-dropdown-produtos');
    const contDd = document.getElementById('nav-dropdown-contato');

    document.querySelectorAll('[data-nav-toggle]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const name = btn.getAttribute('data-nav-toggle');
        if (name === 'produtos') {
          if (contDd) contDd.classList.add('hidden');
          if (prodDd) prodDd.classList.toggle('hidden');
        } else if (name === 'contato') {
          if (prodDd) prodDd.classList.add('hidden');
          if (contDd) contDd.classList.toggle('hidden');
        }
      });
    });

    const mobileBtn = document.getElementById('mobile-menu-btn');
    const mobilePanel = document.getElementById('mobile-menu-panel');
    if (mobileBtn && mobilePanel) {
      mobileBtn.addEventListener('click', () => {
        const isHidden = mobilePanel.classList.toggle('hidden');
        mobileBtn.textContent = isHidden ? '☰' : '✕';
      });
    }

    const searchInput = document.getElementById('header-search-input');
    const searchClear = document.getElementById('header-search-clear');
    const searchContainer = document.getElementById('header-search-dropdown-container');

    const mobileOverlay = document.getElementById('mobile-search-overlay');
    const mobileSearchInput = document.getElementById('mobile-search-input');
    const mobileSearchClear = document.getElementById('mobile-search-clear');
    const mobileSearchClose = document.getElementById('mobile-search-close');
    const mobileSearchContainer = document.getElementById('mobile-search-dropdown-container');

    let searchTimer = null;

    function buildSearchDropdownHtml(categories, products, query, isMobileOverlay) {
      if (!query) return '';

      const catHtml = categories.length
        ? `<div class="px-3.5 py-2 bg-[#F8F9FA] border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-500">Categorias encontradas</div>
           <div class="divide-y divide-gray-100">
             ${categories
               .map(
                 (c) => `<a href="/categorias/${encodeURIComponent(c.slug)}" class="w-full text-left px-4 py-2.5 hover:bg-[#FFF1F2] flex items-center justify-between gap-2 transition">
                   <span class="text-sm font-bold text-[#111827]">${escapeHtml(c.name)}</span>
                   <span class="text-xs font-semibold text-[#E30613]">Ver categoria →</span>
                 </a>`
               )
               .join('')}
           </div>`
        : '';

      const prodHtml = products.length
        ? `<div class="divide-y divide-gray-100">
             ${products
               .map(
                 (p) => `<a href="/produtos/${encodeURIComponent(p.slug)}" class="w-full text-left px-4 py-2.5 hover:bg-gray-50 flex items-center gap-3 transition">
                   <img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}" class="h-11 w-11 rounded-xl object-contain bg-[#F8F9FA] border border-gray-100 p-1 shrink-0" />
                   <div class="min-w-0 flex-1">
                     <div class="text-sm font-bold text-[#111827] truncate">${escapeHtml(p.name)}</div>
                     <div class="text-xs text-gray-500 flex items-center gap-2">
                       <span class="font-semibold text-[#E30613]">${escapeHtml(p.code)}</span>
                       <span>•</span>
                       <span class="truncate">${escapeHtml(p.category_name || '')}</span>
                     </div>
                   </div>
                 </a>`
               )
               .join('')}
           </div>`
        : !categories.length
        ? `<div class="px-4 py-6 text-center text-sm text-gray-500">Nenhum equipamento encontrado para "<strong>${escapeHtml(query)}</strong>".</div>`
        : '';

      const wrapperClass = isMobileOverlay
        ? 'rounded-2xl bg-white border border-gray-200 shadow-dropdown overflow-hidden etk-fade-in'
        : 'absolute left-0 right-0 mt-2 rounded-2xl bg-white border border-gray-200 shadow-dropdown overflow-hidden z-[70] max-h-96 overflow-y-auto etk-scroll etk-fade-in';

      return `
        <div class="${wrapperClass}">
          ${catHtml}
          <div class="px-3.5 py-2 bg-[#F8F9FA] border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-500">
            Produtos (${products.length})
          </div>
          ${prodHtml}
        </div>`;
    }

    async function performSearch(query, targetContainer, isMobileOverlay) {
      if (!targetContainer) return;
      if (!query) {
        targetContainer.innerHTML = '';
        return;
      }
      try {
        const resp = await fetch('/api/search?q=' + encodeURIComponent(query));
        const json = await resp.json();
        if (json && json.ok) {
          targetContainer.innerHTML = buildSearchDropdownHtml(
            json.categories || [],
            json.products || [],
            query,
            isMobileOverlay
          );
        }
      } catch (_) {}
    }

    function openMobileSearchOverlay() {
      if (!mobileOverlay || !mobileSearchInput) return;
      if (!mobileOverlay.classList.contains('hidden')) return;
      mobileOverlay.classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
      mobileSearchInput.value = searchInput ? searchInput.value : '';
      const q = mobileSearchInput.value.trim();
      if (mobileSearchClear) mobileSearchClear.classList.toggle('hidden', q.length === 0);
      mobileSearchInput.focus();
      if (q) {
        performSearch(q, mobileSearchContainer, true);
      } else if (mobileSearchContainer) {
        mobileSearchContainer.innerHTML = '';
      }
    }

    function closeMobileSearchOverlay() {
      if (!mobileOverlay) return;
      mobileOverlay.classList.add('hidden');
      document.body.classList.remove('overflow-hidden');
    }

    if (searchInput) {
      searchInput.addEventListener('focus', () => {
        if (window.innerWidth < 768 && mobileOverlay) {
          searchInput.blur();
          openMobileSearchOverlay();
        }
      });

      searchInput.addEventListener('click', () => {
        if (window.innerWidth < 768 && mobileOverlay) {
          searchInput.blur();
          openMobileSearchOverlay();
        }
      });

      searchInput.addEventListener('input', () => {
        const q = searchInput.value.trim();
        if (searchClear) searchClear.classList.toggle('hidden', q.length === 0);
        clearTimeout(searchTimer);
        if (!q) {
          if (searchContainer) searchContainer.innerHTML = '';
          return;
        }
        searchTimer = setTimeout(() => performSearch(q, searchContainer, false), 200);
      });
    }

    if (searchClear && searchInput) {
      searchClear.addEventListener('click', () => {
        searchInput.value = '';
        searchClear.classList.add('hidden');
        if (searchContainer) searchContainer.innerHTML = '';
        searchInput.focus();
      });
    }

    if (mobileSearchInput) {
      mobileSearchInput.addEventListener('input', () => {
        const q = mobileSearchInput.value.trim();
        if (searchInput) searchInput.value = mobileSearchInput.value;
        if (mobileSearchClear) mobileSearchClear.classList.toggle('hidden', q.length === 0);
        clearTimeout(searchTimer);
        if (!q) {
          if (mobileSearchContainer) mobileSearchContainer.innerHTML = '';
          return;
        }
        searchTimer = setTimeout(() => performSearch(q, mobileSearchContainer, true), 200);
      });
    }

    if (mobileSearchClear && mobileSearchInput) {
      mobileSearchClear.addEventListener('click', () => {
        mobileSearchInput.value = '';
        if (searchInput) searchInput.value = '';
        mobileSearchClear.classList.add('hidden');
        if (mobileSearchContainer) mobileSearchContainer.innerHTML = '';
        mobileSearchInput.focus();
      });
    }

    if (mobileSearchClose) {
      mobileSearchClose.addEventListener('click', closeMobileSearchOverlay);
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeMobileSearchOverlay();
      }
    });

    document.addEventListener('click', (event) => {
      if (!event.target.closest('header')) {
        if (prodDd) prodDd.classList.add('hidden');
        if (contDd) contDd.classList.add('hidden');
        if (searchContainer) searchContainer.innerHTML = '';
      }
    });
  }

  // =========================================================
  // 2. CARROSSEL HOME & FAQ ACCORDION
  // =========================================================
  function initHomeInteractive() {
    const carouselEl = document.getElementById('etk-carousel');
    if (carouselEl) {
      const slides = Array.from(carouselEl.querySelectorAll('[data-carousel-slide]'));
      const dots = Array.from(carouselEl.querySelectorAll('[data-carousel-dot]'));
      let currentIdx = 0;
      let paused = false;

      function showSlide(nextIdx) {
        if (!slides.length) return;
        currentIdx = (nextIdx + slides.length) % slides.length;
        slides.forEach((el, idx) => {
          el.classList.toggle('hidden', idx !== currentIdx);
          el.classList.toggle('block', idx === currentIdx);
        });
        dots.forEach((dot, idx) => {
          dot.className = 'h-2.5 rounded-full transition-all ' +
            (idx === currentIdx ? 'w-8 bg-[#E30613]' : 'w-2.5 bg-white/75 hover:bg-white');
        });
      }

      const prevBtn = document.getElementById('carousel-prev');
      const nextBtn = document.getElementById('carousel-next');
      if (prevBtn) prevBtn.addEventListener('click', () => showSlide(currentIdx - 1));
      if (nextBtn) nextBtn.addEventListener('click', () => showSlide(currentIdx + 1));
      dots.forEach((dot) => {
        dot.addEventListener('click', () => {
          const idx = Number(dot.getAttribute('data-carousel-dot') || '0');
          showSlide(idx);
        });
      });

      carouselEl.addEventListener('mouseenter', () => { paused = true; });
      carouselEl.addEventListener('mouseleave', () => { paused = false; });

      if (slides.length > 1) {
        setInterval(() => {
          if (!paused) showSlide(currentIdx + 1);
        }, 3500);
      }
    }

    const homePopupEl = document.getElementById('etk-home-popup');
    const homePopupClose = document.getElementById('etk-home-popup-close');
    if (homePopupEl) {
      const popupKey = 'etk_home_popup_seen_v1';
      if (sessionStorage.getItem(popupKey) !== '1') {
        homePopupEl.classList.remove('hidden');
        homePopupEl.classList.add('flex');
        sessionStorage.setItem(popupKey, '1');
      }
      const closePopup = () => {
        homePopupEl.classList.add('hidden');
        homePopupEl.classList.remove('flex');
      };
      if (homePopupClose) homePopupClose.addEventListener('click', closePopup);
      homePopupEl.addEventListener('click', (e) => {
        if (e.target === homePopupEl) closePopup();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !homePopupEl.classList.contains('hidden')) closePopup();
      });
    }

    const faqList = document.getElementById('etk-faq-list');
    if (faqList) {
      const cards = Array.from(faqList.querySelectorAll('[data-faq-card]'));
      faqList.querySelectorAll('[data-faq-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const targetId = btn.getAttribute('data-faq-toggle');
          cards.forEach((card) => {
            const id = card.getAttribute('data-faq-card');
            const ans = card.querySelector('[data-faq-answer]');
            const icon = card.querySelector('[data-faq-icon]');
            const isTarget = id === targetId;
            const currentlyOpen = ans && !ans.classList.contains('hidden');
            const shouldOpen = isTarget && !currentlyOpen;

            card.className = 'rounded-2xl border ' +
              (shouldOpen ? 'border-[#E30613]/40 bg-[#FFF1F2]/30' : 'border-gray-200 bg-white') +
              ' overflow-hidden transition';
            if (ans) ans.classList.toggle('hidden', !shouldOpen);
            if (icon) icon.textContent = shouldOpen ? '−' : '+';
          });
        });
      });
    }
  }

  // =========================================================
  // 3. PEÇAS & FALE CONOSCO
  // =========================================================
  function initForms() {
    const piecesForm = document.getElementById('pieces-request-form');
    const partsDataEl = document.getElementById('etk-parts-data');
    if (piecesForm && partsDataEl) {
      let partsList = [];
      try {
        partsList = JSON.parse(partsDataEl.textContent || '[]');
      } catch (_) {}

      const prodSelect = document.getElementById('piece-product-select');
      const partSelect = document.getElementById('piece-item-select');
      const previewBox = document.getElementById('piece-preview-box');
      const previewImg = document.getElementById('piece-preview-img');
      const previewLbl = document.getElementById('piece-preview-label');

      function updatePartPreview() {
        if (!partSelect || !previewBox || !previewImg || !previewLbl) return;
        const selectedPart = partsList.find((pt) => pt.id === partSelect.value);
        if (selectedPart && selectedPart.imageUrl) {
          previewImg.src = selectedPart.imageUrl;
          previewLbl.textContent = `${selectedPart.code} — ${selectedPart.name}`;
          previewBox.classList.remove('hidden');
        } else {
          previewBox.classList.add('hidden');
        }
      }

      if (prodSelect && partSelect) {
        prodSelect.addEventListener('change', () => {
          const related = partsList.filter((pt) => pt.productId === prodSelect.value);
          partSelect.innerHTML = related.length
            ? related.map((pt) => `<option value="${escapeHtml(pt.id)}">${escapeHtml(pt.code)} — ${escapeHtml(pt.name)}</option>`).join('')
            : '<option value="CUSTOM">Peça avulsa / informar no WhatsApp</option>';
          updatePartPreview();
        });
        partSelect.addEventListener('change', updatePartPreview);
        updatePartPreview();
      }

      piecesForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const prodText = prodSelect?.options[prodSelect.selectedIndex]?.text || 'Não informado';
        const partText = partSelect?.options[partSelect.selectedIndex]?.text || 'Peça a especificar';
        const name = document.getElementById('piece-contact-name')?.value.trim() || '';
        const phone = document.getElementById('piece-contact-phone')?.value.trim() || '';
        const company = document.getElementById('piece-contact-company')?.value.trim() || '';

        const msg = [
          `Olá, equipe da ${getSiteCompany()}!`,
          `Gostaria de solicitar uma peça de reposição:`,
          `• Equipamento: ${prodText}`,
          `• Peça: ${partText}`,
          `• Nome: ${name}`,
          `• WhatsApp: ${phone}`,
          company ? `• Empresa: ${company}` : null
        ].filter(Boolean).join('\n');

        window.open(buildWhatsAppUrl(msg), '_blank', 'noopener,noreferrer');
        showToast('Solicitação de peça preparada para envio no WhatsApp.');
      });
    }

    const fcForm = document.getElementById('fale-conosco-form');
    if (fcForm) {
      fcForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const name = document.getElementById('fc-name')?.value.trim() || '';
        const phone = document.getElementById('fc-phone')?.value.trim() || '';
        const company = document.getElementById('fc-company')?.value.trim() || '';
        const email = document.getElementById('fc-email')?.value.trim() || '';
        const message = document.getElementById('fc-message')?.value.trim() || '';

        const msg = [
          `Olá, equipe da ${getSiteCompany()}!`,
          `Mensagem enviada pelo Fale Conosco do Site Catálogo:`,
          `• Nome: ${name}`,
          `• WhatsApp: ${phone}`,
          company ? `• Empresa: ${company}` : null,
          email ? `• E-mail: ${email}` : null,
          `• Mensagem: ${message}`
        ].filter(Boolean).join('\n');

        window.open(buildWhatsAppUrl(msg), '_blank', 'noopener,noreferrer');
        showToast('Mensagem pronta para envio no WhatsApp da ETK.');
      });
    }

    const repFilterRegion = document.getElementById('rep-filter-region');
    const repFilterUf = document.getElementById('rep-filter-uf');
    const repFilterReset = document.getElementById('rep-filter-reset');
    const repCountLabel = document.getElementById('rep-count-label');
    const repFilterEmpty = document.getElementById('rep-filter-empty');
    const repCards = Array.from(document.querySelectorAll('[data-rep-card]'));

    if (repFilterRegion && repFilterUf && repCards.length > 0) {
      const applyRepFilters = () => {
        const regVal = repFilterRegion.value.trim();
        const ufVal = repFilterUf.value.trim().toUpperCase();
        let visibleCount = 0;

        repCards.forEach((card) => {
          const cardReg = card.getAttribute('data-region') || '';
          const cardUf = (card.getAttribute('data-uf') || '').toUpperCase();
          const matchesReg = !regVal || cardReg === regVal;
          const matchesUf = !ufVal || cardUf === ufVal;
          const show = matchesReg && matchesUf;
          card.classList.toggle('hidden', !show);
          if (show) visibleCount++;
        });

        if (repCountLabel) repCountLabel.textContent = `${visibleCount} ativo(s)`;
        if (repFilterEmpty) repFilterEmpty.classList.toggle('hidden', visibleCount > 0);
        if (repFilterReset) repFilterReset.classList.toggle('hidden', !regVal && !ufVal);
      };

      repFilterRegion.addEventListener('change', applyRepFilters);
      repFilterUf.addEventListener('change', applyRepFilters);
      if (repFilterReset) {
        repFilterReset.addEventListener('click', () => {
          repFilterRegion.value = '';
          repFilterUf.value = '';
          applyRepFilters();
        });
      }
    }

    const repApplyForm = document.getElementById('rep-apply-form');
    const repHasExp = document.getElementById('rep-has-exp');
    const repExpDetails = document.getElementById('rep-exp-details');
    const repExpPeriod = document.getElementById('rep-exp-period');
    const repFeedback = document.getElementById('rep-apply-feedback');

    if (repHasExp && repExpDetails) {
      const syncExpVisibility = () => {
        const hasExp = repHasExp.value === '1';
        repExpDetails.classList.toggle('hidden', !hasExp);
        if (repExpPeriod) {
          repExpPeriod.required = hasExp;
        }
      };
      repHasExp.addEventListener('change', syncExpVisibility);
      syncExpVisibility();
    }

    if (repApplyForm) {
      repApplyForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (repFeedback) repFeedback.classList.add('hidden');
        const fd = new FormData(repApplyForm);
        const payload = {
          name: String(fd.get('name') || '').trim(),
          phone: String(fd.get('phone') || '').trim(),
          email: String(fd.get('email') || '').trim(),
          gender: String(fd.get('gender') || 'outro'),
          region: String(fd.get('region') || '').trim(),
          state_uf: String(fd.get('state_uf') || '').trim(),
          city: String(fd.get('city') || '').trim(),
          has_commercial_exp: fd.get('has_commercial_exp') === '1',
          exp_period: String(fd.get('exp_period') || '').trim(),
          food_equipment_exp: fd.get('food_equipment_exp') === '1'
        };

        try {
          const resp = await fetch('/api/representatives/apply', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
          });
          const json = await resp.json();
          if (!resp.ok || !json.ok) {
            throw new Error(json.error || 'Erro ao enviar candidatura.');
          }
          repApplyForm.reset();
          if (repExpDetails) repExpDetails.classList.add('hidden');
          if (repFeedback) {
            repFeedback.textContent = 'Candidatura enviada com sucesso! Nossa equipe analisará seus dados e entrará em contato.';
            repFeedback.className = 'text-sm font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl p-3';
          }
          showToast('Candidatura enviada com sucesso!');
        } catch (err) {
          if (repFeedback) {
            repFeedback.textContent = err.message;
            repFeedback.className = 'text-sm font-semibold text-[#E30613] bg-[#FFF1F2] border border-red-200 rounded-xl p-3';
          }
          showToast(err.message, 'error');
        }
      });
    }
  }

  // =========================================================
  // 4. PAINEL ADMINISTRATIVO SERVER-SIDE (/admin)
  // =========================================================
  function initAdminApp() {
    const root = document.getElementById('admin-root');
    const bootstrapEl = document.getElementById('etk-admin-bootstrap');
    if (!root || !bootstrapEl) return;

    let boot = {};
    try {
      boot = JSON.parse(bootstrapEl.textContent || '{}');
    } catch (_) {}

    const adminState = {
      hasAnyAdmin: Boolean(boot.hasAnyAdmin),
      authenticated: Boolean(boot.authenticated),
      user: boot.user || null,
      csrfToken: boot.csrfToken || '',
      hasPreviousSnapshot: Boolean(boot.hasPreviousSnapshot),
      catalog: boot.catalog || null,
      representatives: boot.representatives || [],
      users: boot.users || [],
      auditLogs: boot.auditLogs || [],
      activeTab: boot.user?.role === 'admin' ? 'home' : (boot.user?.role === 'operador' ? 'products' : 'categories'),
      editingCategoryId: null,
      editingProductId: null,
      editingRepId: null
    };

    async function apiPost(url, payload) {
      const resp = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': adminState.csrfToken || ''
        },
        body: JSON.stringify(payload || {})
      });
      const json = await resp.json();
      if (!resp.ok || !json.ok) {
        throw new Error(json.error || 'Erro ao processar requisição.');
      }
      if (json.catalog) adminState.catalog = json.catalog;
      if (Array.isArray(json.representatives)) adminState.representatives = json.representatives;
      if (typeof json.hasPreviousSnapshot === 'boolean') adminState.hasPreviousSnapshot = json.hasPreviousSnapshot;
      if (Array.isArray(json.users)) adminState.users = json.users;
      if (Array.isArray(json.auditLogs)) adminState.auditLogs = json.auditLogs;
      return json;
    }

    async function uploadImageFile(file) {
      const fd = new FormData();
      fd.append('image', file);
      const resp = await fetch('/api/admin/upload-image', {
        method: 'POST',
        headers: {
          'X-CSRF-Token': adminState.csrfToken || ''
        },
        body: fd
      });
      const json = await resp.json();
      if (!resp.ok || !json.ok) {
        throw new Error(json.error || 'Falha no upload da imagem.');
      }
      return json.url;
    }

    function bindUploadButton(buttonEl, targetInputEl, appendLine = false) {
      if (!buttonEl || !targetInputEl) return;
      buttonEl.addEventListener('click', () => {
        const picker = document.createElement('input');
        picker.type = 'file';
        picker.accept = 'image/png,image/jpeg,image/webp';
        picker.addEventListener('change', async () => {
          const file = picker.files && picker.files[0];
          if (!file) return;
          const prevText = buttonEl.textContent;
          buttonEl.disabled = true;
          buttonEl.textContent = 'Enviando...';
          try {
            const url = await uploadImageFile(file);
            if (appendLine) {
              const cur = targetInputEl.value.trim();
              targetInputEl.value = cur ? cur + '\n' + url : url;
            } else {
              targetInputEl.value = url;
            }
            showToast('Imagem enviada com sucesso!');
          } catch (err) {
            showToast(err.message, 'error');
          } finally {
            buttonEl.disabled = false;
            buttonEl.textContent = prevText;
          }
        });
        picker.click();
      });
    }

    function renderBootstrapScreen() {
      root.innerHTML = `
        <div class="max-w-lg mx-auto rounded-3xl bg-white border border-gray-200 p-6 sm:p-8 shadow-sm space-y-5">
          <div>
            <span class="inline-block rounded-full bg-[#FFF1F2] text-[#E30613] text-xs font-bold px-3 py-1">
              Configuração Inicial Única
            </span>
            <h1 class="text-2xl font-black text-[#111827] mt-2">Criar Primeiro Administrador</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] mt-1">
              Informe o <code>bootstrap_token</code> definido em <code>config/config.php</code> e escolha uma senha forte (mín. 12 caracteres, maiúscula, minúscula, número e símbolo).
            </p>
          </div>
          <form id="admin-bootstrap-form" class="space-y-3.5">
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Token de Configuração (config.php) *</label>
              <input type="password" name="bootstrapToken" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Usuário *</label>
                <input type="text" name="username" required placeholder="admin.etk" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">E-mail *</label>
                <input type="email" name="email" required placeholder="admin@etkequipamentos.com.br" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
              </div>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Nome Completo</label>
              <input type="text" name="fullName" placeholder="Administrador ETK" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Senha Forte *</label>
              <input type="password" name="password" required minlength="12" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <p id="admin-bootstrap-err" class="hidden text-xs font-semibold text-[#E30613]"></p>
            <button type="submit" class="w-full rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm py-3 transition">
              Criar Administrador Inicial
            </button>
          </form>
        </div>
      `;

      const form = document.getElementById('admin-bootstrap-form');
      const errEl = document.getElementById('admin-bootstrap-err');
      form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (errEl) errEl.classList.add('hidden');
        const fd = new FormData(form);
        try {
          await apiPost('/api/admin/bootstrap', Object.fromEntries(fd.entries()));
          adminState.hasAnyAdmin = true;
          showToast('Administrador inicial criado! Faça login.');
          renderAdmin();
        } catch (err) {
          if (errEl) {
            errEl.textContent = err.message;
            errEl.classList.remove('hidden');
          }
        }
      });
    }

    function renderLoginScreen() {
      root.innerHTML = `
        <div class="max-w-md mx-auto rounded-3xl bg-white border border-gray-200 p-6 sm:p-8 shadow-sm space-y-5">
          <div>
            <span class="inline-block rounded-full bg-[#E30613]/10 text-[#E30613] text-xs font-bold px-3 py-1">
              Área Restrita ETK
            </span>
            <h1 class="text-2xl font-black text-[#111827] mt-2">Acesso ao Painel Administrativo</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] mt-1">
              Autenticação protegida no servidor (MySQL + Sessão HttpOnly).
            </p>
          </div>
          <form id="admin-login-form" class="space-y-4">
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Usuário ou E-mail *</label>
              <input type="text" name="identifier" required autocomplete="username" placeholder="usuario ou email"
                class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
            </div>
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Senha *</label>
              <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••••••"
                class="w-full rounded-xl border border-gray-300 focus:border-[#E30613] focus:ring-2 focus:ring-[#E30613]/20 px-4 py-3 text-sm outline-none" />
            </div>
            <p id="admin-login-err" class="hidden text-xs font-semibold text-[#E30613]"></p>
            <button type="submit" class="w-full rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm py-3.5 shadow-sm transition">
              Entrar no Painel
            </button>
          </form>
        </div>
      `;

      const form = document.getElementById('admin-login-form');
      const errEl = document.getElementById('admin-login-err');
      form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (errEl) errEl.classList.add('hidden');
        const fd = new FormData(form);
        try {
          const loginRes = await apiPost('/api/admin/login', Object.fromEntries(fd.entries()));
          adminState.authenticated = true;
          adminState.user = loginRes.user;
          adminState.csrfToken = loginRes.csrf_token;
          adminState.activeTab = loginRes.user.role === 'admin' ? 'home' : (loginRes.user.role === 'operador' ? 'products' : 'categories');

          const stateResp = await fetch('/api/admin/state');
          const stateJson = await stateResp.json();
          if (stateJson.ok) {
            adminState.catalog = stateJson.catalog;
            adminState.representatives = stateJson.representatives || [];
            adminState.hasPreviousSnapshot = Boolean(stateJson.hasPreviousSnapshot);
            adminState.users = stateJson.users || [];
            adminState.auditLogs = stateJson.auditLogs || [];
          }
          showToast('Sessão iniciada com segurança.');
          renderAdmin();
        } catch (err) {
          if (errEl) {
            errEl.textContent = err.message;
            errEl.classList.remove('hidden');
          }
        }
      });
    }

    function getTabsForRole(role) {
      if (role === 'admin') {
        return [
          { id: 'home', label: 'Home' },
          { id: 'categories', label: 'Categorias' },
          { id: 'products', label: 'Produtos' },
          { id: 'pieces', label: 'Peças' },
          { id: 'representatives', label: 'Representantes' },
          { id: 'about', label: 'Sobre ETK' },
          { id: 'users', label: 'Usuários' },
          { id: 'audit', label: 'Auditoria' },
          { id: 'password', label: 'Minha Senha' }
        ];
      }
      if (role === 'operador') {
        return [
          { id: 'products', label: 'Produtos' },
          { id: 'pieces', label: 'Peças' },
          { id: 'representatives', label: 'Representantes' },
          { id: 'password', label: 'Minha Senha' }
        ];
      }
      return [
        { id: 'categories', label: 'Categorias' },
        { id: 'products', label: 'Produtos' },
        { id: 'pieces', label: 'Peças' },
        { id: 'password', label: 'Minha Senha' }
      ];
    }

    function renderHomeTab() {
      const cat = adminState.catalog;
      const slides = [0, 1, 2].map((i) => cat.slides[i] || {
        id: `slide-${i + 1}`,
        active: false,
        title: `Slide ${i + 1}`,
        subtitle: '',
        ctaLabel: '',
        linkUrl: '',
        desktopImageUrl: '',
        mobileImageUrl: ''
      });
      const activeProducts = cat.products.filter((p) => p.active);
      const activeCats = cat.categories.filter((c) => c.active);

      return `
        <form id="admin-home-form" class="space-y-8">
          <div>
            <h2 class="text-lg sm:text-xl font-black text-[#111827]">Configurações da Página Inicial (Home)</h2>
            <p class="text-xs sm:text-sm text-[#4B5563] mt-0.5">
              Carrossel (Desktop + Mobile + Link do Slide), Destaque Mais Buscado, Categorias da Home e Logos PNG de Clientes.
            </p>
          </div>

          <div class="space-y-4">
            <h3 class="text-base sm:text-lg font-black text-[#111827]">Carrossel Principal (Até 3 Slides)</h3>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
              ${slides.map((s, idx) => `
                <div class="rounded-2xl border border-gray-200 bg-[#F8F9FA] p-4 space-y-3">
                  <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#E30613]">Slide ${idx + 1}</span>
                    <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#111827] cursor-pointer">
                      <input type="checkbox" name="slide_active_${idx}" ${s.active ? 'checked' : ''} class="rounded accent-[#E30613]" />
                      <span>Ativo</span>
                    </label>
                  </div>

                  <div>
                    <div class="flex items-center justify-between mb-1">
                      <label class="text-[11px] font-bold text-gray-600">Imagem Desktop (ideal 1600×470px)</label>
                      <button type="button" data-upload-target="slide_desktop_${idx}" class="text-[11px] font-bold text-[#E30613] hover:underline">Upload</button>
                    </div>
                    <input type="text" id="slide_desktop_${idx}" name="slide_desktop_${idx}" value="${escapeHtml(s.desktopImageUrl || '')}"
                      placeholder="https://... ou /uploads/..."
                      class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#E30613]" />
                  </div>

                  <div>
                    <div class="flex items-center justify-between mb-1">
                      <label class="text-[11px] font-bold text-gray-600">Imagem Mobile (ideal 800×900px)</label>
                      <button type="button" data-upload-target="slide_mobile_${idx}" class="text-[11px] font-bold text-[#E30613] hover:underline">Upload</button>
                    </div>
                    <input type="text" id="slide_mobile_${idx}" name="slide_mobile_${idx}" value="${escapeHtml(s.mobileImageUrl || '')}"
                      placeholder="https://... ou /uploads/..."
                      class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#E30613]" />
                  </div>

                  <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Link do Slide (destino ao clicar)</label>
                    <input type="text" name="slide_link_${idx}" value="${escapeHtml(s.linkUrl || '')}"
                      placeholder="/produtos/fritadeira-aberta-etkf21 ou https://..."
                      class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#E30613]" />
                  </div>

                  <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Título (alt/acessibilidade)</label>
                    <input type="text" name="slide_title_${idx}" value="${escapeHtml(s.title || '')}"
                      class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#E30613]" />
                  </div>
                </div>
              `).join('')}
            </div>
          </div>

          <div class="border-t border-gray-200 pt-6 space-y-3 max-w-xl">
            <h3 class="text-base sm:text-lg font-black text-[#111827]">Destaque — Mais Buscado</h3>
            <select name="featured_product_id"
              class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm font-semibold outline-none focus:border-[#E30613]">
              ${activeProducts.map((p) => `<option value="${escapeHtml(p.id)}" ${p.id === cat.featuredProductId ? 'selected' : ''}>${escapeHtml(p.code)} — ${escapeHtml(p.name)}</option>`).join('')}
            </select>
          </div>

          <div class="border-t border-gray-200 pt-6 rounded-2xl bg-[#F8F9FA] border border-gray-200 p-5 space-y-4">
            <div>
              <h3 class="text-base sm:text-lg font-black text-[#111827]">Categorias Exibidas na Página Inicial</h3>
              <p class="text-xs text-[#4B5563]">Categorias sem produtos ativos ficam automaticamente ocultas na Home.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">1ª Área de Categoria</label>
                <select name="home_first_cat" class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold outline-none">
                  ${activeCats.map((c) => `<option value="${escapeHtml(c.id)}" ${c.id === cat.homeFirstCategoryId ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
                </select>
              </div>
              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">2ª Área de Categoria</label>
                <select name="home_second_cat" class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold outline-none">
                  ${activeCats.map((c) => `<option value="${escapeHtml(c.id)}" ${c.id === cat.homeSecondCategoryId ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
                </select>
              </div>
            </div>
          </div>

          <div class="border-t border-gray-200 pt-6 space-y-2">
            <div class="flex items-center justify-between gap-3">
              <h3 class="text-base sm:text-lg font-black text-[#111827]">Logos PNG dos Clientes (1 URL por linha)</h3>
              <button type="button" id="btn-upload-client-logo" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-bold text-[#E30613] hover:border-[#E30613]">
                + Enviar Logo (PNG/WEBP)
              </button>
            </div>
            <textarea id="clients_raw" name="clients_raw" rows="5"
              class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-xs font-mono outline-none focus:border-[#E30613]">${escapeHtml((cat.clients || []).map((cl) => cl.logoUrl || '').filter(Boolean).join('\n'))}</textarea>
          </div>

          <div class="border-t border-gray-200 pt-6 rounded-2xl bg-[#F8F9FA] border border-gray-200 p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
              <div>
                <h3 class="text-base sm:text-lg font-black text-[#111827]">Pop-up da Página Inicial (Home)</h3>
                <p class="text-xs text-[#4B5563]">Quando ativo, exibe uma imagem clicável ao abrir a Home (1 vez por sessão).</p>
              </div>
              <label class="inline-flex items-center gap-2 text-xs font-bold text-[#111827] cursor-pointer">
                <input type="checkbox" name="popup_active" ${cat.homePopup?.active ? 'checked' : ''} class="rounded accent-[#E30613]" />
                <span>Ativar Pop-up</span>
              </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="text-xs font-bold text-gray-600">Imagem do Pop-up (URL ou Upload)</label>
                  <button type="button" data-upload-target="popup_image_input" class="text-xs font-bold text-[#E30613] hover:underline">Upload</button>
                </div>
                <input type="text" id="popup_image_input" name="popup_image_url" value="${escapeHtml(cat.homePopup?.imageUrl || '')}"
                  placeholder="https://... ou /uploads/..."
                  class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Link ao clicar no Pop-up (opcional)</label>
                <input type="text" name="popup_link_url" value="${escapeHtml(cat.homePopup?.linkUrl || '')}"
                  placeholder="/produtos/... ou https://..."
                  class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-xs outline-none focus:border-[#E30613]" />
              </div>
            </div>
          </div>

          <button type="submit" class="rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm px-6 py-3 shadow-sm transition">
            Salvar Configurações da Home
          </button>
        </form>
      `;
    }

    function renderCategoriesTab() {
      const catData = adminState.catalog;
      const editingCat = adminState.editingCategoryId
        ? catData.categories.find((c) => c.id === adminState.editingCategoryId)
        : null;
      const extraFields = editingCat
        ? (editingCat.techFields || []).slice(DEFAULT_CATEGORY_TECH_FIELDS.length)
        : [];

      return `
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <form id="admin-category-form" class="lg:col-span-5 rounded-2xl border border-gray-200 p-5 space-y-3.5 h-fit">
            <h2 class="text-base font-black text-[#111827]">${editingCat ? 'Editar Categoria' : 'Nova Categoria'}</h2>
            <input type="hidden" name="id" value="${escapeHtml(editingCat?.id || '')}" />

            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Nome da Categoria *</label>
              <input type="text" name="name" required value="${escapeHtml(editingCat?.name || '')}"
                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Descrição</label>
              <textarea name="description" rows="2"
                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]">${escapeHtml(editingCat?.description || '')}</textarea>
            </div>

            <div class="rounded-xl bg-[#F8F9FA] border border-gray-200 p-3.5 space-y-2.5">
              <div class="text-xs font-extrabold text-[#111827]">Campos Técnicos Padrão</div>
              <div class="flex flex-wrap gap-1.5">
                ${DEFAULT_CATEGORY_TECH_FIELDS.map((f) => `<span class="rounded-lg bg-white border border-gray-200 px-2.5 py-1 text-[11px] font-bold text-[#111827]">${escapeHtml(f)}</span>`).join('')}
              </div>
              <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Campos adicionais (1 por linha)</label>
                <textarea name="extraTechFields" rows="3"
                  class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#E30613]">${escapeHtml(extraFields.join('\n'))}</textarea>
              </div>
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-bold text-[#111827] cursor-pointer">
              <input type="checkbox" name="active" ${editingCat ? (editingCat.active ? 'checked' : '') : 'checked'} class="accent-[#E30613]" />
              <span>Categoria Ativa</span>
            </label>

            <div class="flex items-center gap-2 pt-1">
              <button type="submit" class="rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-xs sm:text-sm px-4 py-2.5 transition">
                ${editingCat ? 'Atualizar Categoria' : 'Adicionar Categoria'}
              </button>
              ${editingCat ? `<button type="button" id="btn-cancel-cat" class="rounded-xl border border-gray-200 px-3.5 py-2.5 text-xs font-semibold text-gray-600">Cancelar</button>` : ''}
            </div>
          </form>

          <div class="lg:col-span-7 space-y-2.5">
            <h2 class="text-base font-black text-[#111827]">Categorias (${catData.categories.length})</h2>
            <div class="divide-y divide-gray-100 rounded-2xl border border-gray-200 overflow-hidden">
              ${catData.categories.map((c) => `
                <div class="p-4 bg-white flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="font-bold text-sm text-[#111827]">${escapeHtml(c.name)}</span>
                      <span class="text-[11px] font-bold px-2 py-0.5 rounded-full ${c.active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'}">
                        ${c.active ? 'Ativa' : 'Inativa'}
                      </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5 line-clamp-1">${escapeHtml(c.description || '')}</p>
                  </div>
                  <div class="flex items-center gap-2">
                    <button type="button" data-edit-cat="${escapeHtml(c.id)}" class="rounded-lg border border-gray-200 hover:border-[#E30613] px-3 py-1.5 text-xs font-bold text-[#111827]">Editar</button>
                    <button type="button" data-toggle-cat="${escapeHtml(c.id)}" class="rounded-lg border border-gray-200 hover:bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-600">${c.active ? 'Desativar' : 'Ativar'}</button>
                  </div>
                </div>
              `).join('')}
            </div>
          </div>
        </div>
      `;
    }

    function renderProductsTab() {
      const catData = adminState.catalog;
      const isOperador = adminState.user.role === 'operador';
      const editingProd = adminState.editingProductId
        ? catData.products.find((p) => p.id === adminState.editingProductId)
        : null;
      const sheet = editingProd?.technicalSheet || {};

      return `
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          ${!isOperador ? `
          <form id="admin-product-form" class="lg:col-span-6 rounded-2xl border border-gray-200 p-5 space-y-3.5 h-fit">
            <h2 class="text-base font-black text-[#111827]">${editingProd ? `Editar Produto (${escapeHtml(editingProd.code)})` : 'Cadastrar Novo Produto'}</h2>
            <input type="hidden" name="id" value="${escapeHtml(editingProd?.id || '')}" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Código / Modelo *</label>
                <input type="text" name="code" required value="${escapeHtml(editingProd?.code || '')}"
                  class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Categoria *</label>
                <select name="categoryId" required class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#E30613]">
                  ${catData.categories.map((c) => `<option value="${escapeHtml(c.id)}" ${editingProd?.categoryId === c.id ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Nome do Produto *</label>
              <input type="text" name="name" required value="${escapeHtml(editingProd?.name || '')}"
                class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
            </div>

            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-bold text-gray-600">Imagem do Produto (URL ou Upload) *</label>
                <button type="button" data-upload-target="prod_img_input" class="text-xs font-bold text-[#E30613] hover:underline">Enviar arquivo</button>
              </div>
              <input type="text" id="prod_img_input" name="imageUrl" required value="${escapeHtml(editingProd?.imageUrl || '')}"
                placeholder="https://... ou /uploads/..."
                class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Descrição Curta *</label>
              <textarea name="shortDescription" rows="2" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]">${escapeHtml(editingProd?.shortDescription || '')}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Rótulo Destaque 1</label>
                <input type="text" name="highlightStat1Label" value="${escapeHtml(editingProd?.highlightStat1Label || 'Capacidade')}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs outline-none" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Valor Destaque 1</label>
                <input type="text" name="highlightStat1Value" value="${escapeHtml(editingProd?.highlightStat1Value || '')}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs outline-none" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Rótulo Destaque 2</label>
                <input type="text" name="highlightStat2Label" value="${escapeHtml(editingProd?.highlightStat2Label || 'Construção')}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs outline-none" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Valor Destaque 2</label>
                <input type="text" name="highlightStat2Value" value="${escapeHtml(editingProd?.highlightStat2Value || 'Aço Inoxidável')}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs outline-none" />
              </div>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Diferenciais (1 por linha)</label>
              <textarea name="specs" rows="3" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-xs outline-none focus:border-[#E30613]">${escapeHtml((editingProd?.specs || []).join('\n'))}</textarea>
            </div>

            <details class="rounded-xl border border-gray-200 bg-[#F8F9FA] p-3">
              <summary class="text-xs font-extrabold text-[#111827] cursor-pointer">Spec Sheet (Dados Técnicos e Certificações)</summary>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-3">
                <input type="text" name="ts_modelo" value="${escapeHtml(sheet.modelo || '')}" placeholder="Modelo / Referência" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                <input type="text" name="ts_capacidade" value="${escapeHtml(sheet.capacidade || '')}" placeholder="Capacidade / Produção" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                <input type="text" name="ts_dimensoes" value="${escapeHtml(sheet.dimensoes || '')}" placeholder="Dimensões (LxPxH)" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                <input type="text" name="ts_pesoBruto" value="${escapeHtml(sheet.pesoBruto || '')}" placeholder="Peso Bruto" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                <input type="text" name="ts_potenciaConexao" value="${escapeHtml(sheet.potenciaConexao || '')}" placeholder="Potência / Conexão" class="sm:col-span-2 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                <input type="text" name="ts_dimensoesEmbalada" value="${escapeHtml(sheet.dimensoesEmbalada || '')}" placeholder="Embalagem e Volume" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                <input type="text" name="ts_espacamentos" value="${escapeHtml(sheet.espacamentos || '')}" placeholder="Espaçamentos e Instalação" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                <input type="text" name="ts_certificacoes" value="${escapeHtml(sheet.certificacoes || '')}" placeholder="Certificações e Conformidade" class="sm:col-span-2 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
              </div>
            </details>

            <label class="inline-flex items-center gap-2 text-xs font-bold text-[#111827] cursor-pointer">
              <input type="checkbox" name="active" ${editingProd ? (editingProd.active ? 'checked' : '') : 'checked'} class="accent-[#E30613]" />
              <span>Produto Ativo no Catálogo</span>
            </label>

            <div class="flex items-center gap-2 pt-1">
              <button type="submit" class="rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-xs sm:text-sm px-5 py-2.5 transition">
                ${editingProd ? 'Salvar Alterações' : 'Cadastrar Produto'}
              </button>
              ${editingProd ? `<button type="button" id="btn-cancel-prod" class="rounded-xl border border-gray-200 px-3.5 py-2.5 text-xs font-semibold text-gray-600">Cancelar</button>` : ''}
            </div>
          </form>
          ` : ''}

          <div class="${isOperador ? 'lg:col-span-12' : 'lg:col-span-6'} space-y-2.5 max-h-[820px] overflow-y-auto pr-1 etk-scroll">
            <h2 class="text-base font-black text-[#111827]">Produtos no Catálogo (${catData.products.length})</h2>
            ${isOperador ? '<p class="text-xs text-[#4B5563]">Ao desativar todos os produtos de uma categoria, a categoria também é desativada automaticamente.</p>' : ''}
            <div class="space-y-2.5">
              ${catData.products.map((p) => {
                const catObj = catData.categories.find((c) => c.id === p.categoryId);
                return `
                  <div class="p-3.5 rounded-2xl border border-gray-200 bg-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                      <img src="${escapeHtml(p.imageUrl)}" alt="${escapeHtml(p.name)}" class="h-12 w-12 rounded-xl object-contain bg-[#F8F9FA] border border-gray-100 p-1 shrink-0" />
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                          <span class="text-xs font-extrabold text-[#E30613]">${escapeHtml(p.code)}</span>
                          <span class="text-xs text-gray-400">•</span>
                          <span class="text-xs font-semibold text-gray-500">${escapeHtml(catObj?.name || '')}</span>
                          <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${p.active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'}">${p.active ? 'Ativo' : 'Inativo'}</span>
                        </div>
                        <div class="text-sm font-bold text-[#111827] truncate">${escapeHtml(p.name)}</div>
                      </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                      ${!isOperador ? `<button type="button" data-edit-prod="${escapeHtml(p.id)}" class="rounded-lg border border-gray-200 hover:border-[#E30613] px-2.5 py-1.5 text-xs font-bold text-[#111827]">Editar</button>` : ''}
                      <button type="button" data-toggle-prod="${escapeHtml(p.id)}" class="rounded-lg border border-gray-200 hover:bg-gray-50 px-2.5 py-1.5 text-xs font-semibold text-gray-600">${p.active ? 'Ocultar' : 'Ativar'}</button>
                    </div>
                  </div>`;
              }).join('')}
            </div>
          </div>
        </div>
      `;
    }

    function renderPiecesTab() {
      const catData = adminState.catalog;
      const isOperador = adminState.user.role === 'operador';
      return `
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          ${!isOperador ? `
          <form id="admin-part-form" class="lg:col-span-5 rounded-2xl border border-gray-200 p-5 space-y-3.5 h-fit">
            <h2 class="text-base font-black text-[#111827]">Nova Peça por Produto</h2>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Produto Vinculado *</label>
              <select name="productId" required class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]">
                ${catData.products.map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.code)} — ${escapeHtml(p.name)}</option>`).join('')}
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Código da Peça *</label>
              <input type="text" name="code" required placeholder="Ex.: PC-F21-05" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Nome / Descrição da Peça *</label>
              <input type="text" name="name" required placeholder="Ex.: Resistência Elétrica 220V" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-bold text-gray-600">Imagem da Peça (Opcional)</label>
                <button type="button" data-upload-target="part_img_input" class="text-xs font-bold text-[#E30613] hover:underline">Enviar arquivo</button>
              </div>
              <input type="text" id="part_img_input" name="imageUrl" placeholder="https://... ou /uploads/... (opcional)" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <button type="submit" class="rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm px-5 py-2.5 transition">Adicionar Peça</button>
          </form>
          ` : ''}

          <div class="${isOperador ? 'lg:col-span-12' : 'lg:col-span-7'} space-y-2.5">
            <h2 class="text-base font-black text-[#111827]">Peças Cadastradas (${catData.parts.length})</h2>
            <div class="divide-y divide-gray-100 rounded-2xl border border-gray-200 overflow-hidden">
              ${catData.parts.map((pt) => {
                const prod = catData.products.find((p) => p.id === pt.productId);
                return `
                  <div class="p-3.5 bg-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                      ${pt.imageUrl ? `<img src="${escapeHtml(pt.imageUrl)}" alt="${escapeHtml(pt.name)}" class="h-11 w-11 rounded-xl object-contain bg-[#F8F9FA] border border-gray-100 p-1 shrink-0" />` : ''}
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap text-xs font-bold text-[#E30613]">
                          <span>${escapeHtml(pt.code)}</span>
                          <span class="text-gray-400">•</span>
                          <span class="text-gray-500">${escapeHtml(prod ? `${prod.code} - ${prod.name}` : 'Produto')}</span>
                          <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${pt.active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'}">${pt.active ? 'Ativa' : 'Inativa'}</span>
                        </div>
                        <div class="text-sm font-bold text-[#111827] truncate">${escapeHtml(pt.name)}</div>
                      </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                      <button type="button" data-toggle-part="${escapeHtml(pt.id)}" class="rounded-lg border border-gray-200 hover:bg-gray-50 px-2.5 py-1.5 text-xs font-semibold text-gray-600">${pt.active ? 'Desativar' : 'Ativar'}</button>
                      ${!isOperador ? `<button type="button" data-delete-part="${escapeHtml(pt.id)}" class="rounded-lg border border-gray-200 hover:border-red-300 hover:text-[#E30613] px-3 py-1.5 text-xs font-semibold text-gray-500">Remover</button>` : ''}
                    </div>
                  </div>`;
              }).join('')}
            </div>
          </div>
        </div>
      `;
    }

    function renderRepresentativesTab() {
      const isAdmin = adminState.user.role === 'admin';
      const reps = adminState.representatives || [];
      const pendingReps = reps.filter((r) => r.status === 'pending');
      const approvedReps = reps.filter((r) => r.status === 'approved');
      const editingRep = adminState.editingRepId
        ? approvedReps.find((r) => r.id === adminState.editingRepId)
        : null;

      return `
        <div class="space-y-8">
          ${isAdmin ? `
          <div class="space-y-3">
            <h2 class="text-lg font-black text-[#111827]">Solicitações Pendentes de Representação (${pendingReps.length})</h2>
            ${pendingReps.length ? `
              <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                ${pendingReps.map((r) => `
                  <div class="rounded-2xl border border-amber-200 bg-amber-50/40 p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                      <div>
                        <div class="text-base font-extrabold text-[#111827]">${escapeHtml(r.name)}</div>
                        <div class="text-xs font-semibold text-[#E30613]">${escapeHtml(r.region)} • ${escapeHtml(r.city)}/${escapeHtml(r.state_uf)}</div>
                      </div>
                      <span class="rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase px-2.5 py-1">Pendente</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs text-gray-700 bg-white rounded-xl p-3 border border-amber-100">
                      <div><strong>Contato:</strong> ${escapeHtml(r.phone)}</div>
                      <div><strong>Gênero:</strong> ${escapeHtml(r.gender)}</div>
                      <div><strong>Exp. Comercial:</strong> ${Number(r.has_commercial_exp) === 1 ? 'Sim' : 'Não'}</div>
                      <div><strong>Período:</strong> ${escapeHtml(r.exp_period || 'N/A')}</div>
                      <div class="col-span-2"><strong>Equip. Alimentos:</strong> ${Number(r.has_commercial_exp) === 1 ? (Number(r.food_equipment_exp) === 1 ? 'Sim' : 'Não') : 'N/A'}</div>
                    </div>
                    <div class="flex items-center gap-2">
                      <button type="button" data-approve-rep="${escapeHtml(r.id)}" class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs py-2.5 px-3 transition">
                        Aprovar e Enviar WhatsApp
                      </button>
                      <button type="button" data-delete-rep="${escapeHtml(r.id)}" class="rounded-xl border border-gray-300 bg-white hover:border-red-300 hover:text-[#E30613] font-semibold text-xs py-2.5 px-3 text-gray-600 transition">
                        Recusar
                      </button>
                    </div>
                  </div>
                `).join('')}
              </div>
            ` : `<p class="text-sm text-gray-500">Nenhuma solicitação pendente no momento.</p>`}
          </div>
          ` : ''}

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 border-t border-gray-200 pt-6">
            ${editingRep ? `
            <form id="admin-rep-edit-form" class="lg:col-span-5 rounded-2xl border border-[#E30613]/40 bg-[#FFF1F2]/20 p-5 space-y-3 h-fit">
              <div class="flex items-center justify-between">
                <h3 class="text-base font-black text-[#111827]">Editar Representante</h3>
                <button type="button" id="btn-cancel-edit-rep" class="text-xs font-semibold text-gray-600 hover:text-[#111827]">Cancelar</button>
              </div>
              <input type="hidden" name="id" value="${escapeHtml(editingRep.id)}" />
              <input type="text" name="name" required value="${escapeHtml(editingRep.name || '')}" placeholder="Nome do representante *" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              <input type="text" name="phone" required value="${escapeHtml(editingRep.phone || '')}" placeholder="WhatsApp / Contato *" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              <input type="email" name="email" value="${escapeHtml(editingRep.email || '')}" placeholder="E-mail" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              <div class="grid grid-cols-2 gap-2.5">
                <select name="region" required class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm">
                  <option value="">Região *</option>
                  ${['Norte', 'Nordeste', 'Centro-Oeste', 'Sudeste', 'Sul'].map((reg) => `<option value="${reg}" ${editingRep.region === reg ? 'selected' : ''}>${reg}</option>`).join('')}
                </select>
                <select name="gender" class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm">
                  <option value="masculino" ${editingRep.gender === 'masculino' ? 'selected' : ''}>Masculino</option>
                  <option value="feminino" ${editingRep.gender === 'feminino' ? 'selected' : ''}>Feminino</option>
                  <option value="outro" ${editingRep.gender === 'outro' ? 'selected' : ''}>Outro</option>
                </select>
              </div>
              <div class="grid grid-cols-3 gap-2.5">
                <input type="text" name="state_uf" maxlength="2" value="${escapeHtml(editingRep.state_uf || '')}" placeholder="UF" class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm uppercase" />
                <input type="text" name="city" value="${escapeHtml(editingRep.city || '')}" placeholder="Cidade" class="col-span-2 rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm" />
              </div>
              <label class="inline-flex items-center gap-2 text-xs font-bold text-[#111827] cursor-pointer">
                <input type="checkbox" name="active" ${Number(editingRep.active) === 1 ? 'checked' : ''} class="accent-[#E30613]" />
                <span>Ativo na página pública</span>
              </label>
              <button type="submit" class="w-full rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm py-2.5 transition">Salvar Alterações</button>
            </form>
            ` : (isAdmin ? `
            <form id="admin-rep-create-form" class="lg:col-span-5 rounded-2xl border border-gray-200 p-5 space-y-3 h-fit">
              <h3 class="text-base font-black text-[#111827]">Cadastrar Representante Direto</h3>
              <input type="text" name="name" required placeholder="Nome do representante *" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              <input type="text" name="phone" required placeholder="WhatsApp / Contato *" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              <div class="grid grid-cols-2 gap-2.5">
                <select name="region" required class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm">
                  <option value="">Região *</option>
                  <option value="Norte">Norte</option>
                  <option value="Nordeste">Nordeste</option>
                  <option value="Centro-Oeste">Centro-Oeste</option>
                  <option value="Sudeste">Sudeste</option>
                  <option value="Sul">Sul</option>
                </select>
                <select name="gender" class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm">
                  <option value="masculino">Masculino</option>
                  <option value="feminino">Feminino</option>
                  <option value="outro">Outro</option>
                </select>
              </div>
              <div class="grid grid-cols-3 gap-2.5">
                <input type="text" name="state_uf" maxlength="2" placeholder="UF" class="rounded-xl border border-gray-300 px-3 py-2 text-sm uppercase" />
                <input type="text" name="city" placeholder="Cidade" class="col-span-2 rounded-xl border border-gray-300 px-3 py-2 text-sm" />
              </div>
              <label class="inline-flex items-center gap-2 text-xs font-bold text-[#111827] cursor-pointer">
                <input type="checkbox" name="active" checked class="accent-[#E30613]" />
                <span>Ativo na página pública</span>
              </label>
              <button type="submit" class="w-full rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm py-2.5 transition">Adicionar Representante</button>
            </form>
            ` : '')}

            <div class="${(isAdmin || editingRep) ? 'lg:col-span-7' : 'lg:col-span-12'} space-y-3">
              <h3 class="text-base font-black text-[#111827]">Representantes Aprovados (${approvedReps.length})</h3>
              <div class="divide-y divide-gray-100 rounded-2xl border border-gray-200 overflow-hidden">
                ${approvedReps.length ? approvedReps.map((r) => `
                  <div class="p-4 bg-white flex flex-wrap items-center justify-between gap-3">
                    <div>
                      <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-sm text-[#111827]">${escapeHtml(r.name)}</span>
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-[#FFF1F2] text-[#E30613]">${escapeHtml(r.region)}</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${Number(r.active) === 1 ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'}">
                          ${Number(r.active) === 1 ? 'Ativo' : 'Inativo'}
                        </span>
                      </div>
                      <div class="text-xs text-gray-500 mt-0.5">${escapeHtml(r.phone)} ${r.city ? `• ${escapeHtml(r.city)}/${escapeHtml(r.state_uf)}` : ''}</div>
                    </div>
                    <div class="flex items-center gap-2">
                      <button type="button" data-edit-rep="${escapeHtml(r.id)}" class="rounded-lg border border-gray-200 hover:border-[#E30613] px-3 py-1.5 text-xs font-bold text-[#111827]">Editar</button>
                      <button type="button" data-toggle-rep="${escapeHtml(r.id)}" class="rounded-lg border border-gray-200 hover:bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-600">
                        ${Number(r.active) === 1 ? 'Desativar' : 'Ativar'}
                      </button>
                      ${isAdmin ? `<button type="button" data-delete-rep="${escapeHtml(r.id)}" class="rounded-lg border border-gray-200 hover:border-red-300 hover:text-[#E30613] px-3 py-1.5 text-xs font-semibold text-gray-500">Remover</button>` : ''}
                    </div>
                  </div>
                `).join('') : '<div class="p-6 text-center text-sm text-gray-500 bg-white">Nenhum representante aprovado ainda.</div>'}
              </div>
            </div>
          </div>
        </div>
      `;
    }

    function renderAboutTab() {
      const c = adminState.catalog.contactInfo;
      const trust = adminState.catalog.trustSection;
      const faqs = adminState.catalog.faqs.slice(0, 5);

      return `
        <form id="admin-about-form" class="space-y-8">
          <div class="space-y-4">
            <h2 class="text-lg font-black text-[#111827]">Contatos, WhatsApp e Assistência Técnica</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">WhatsApp (somente DDI+DDD+Número)</label>
                <input type="text" name="whatsappNumber" value="${escapeHtml(c.whatsappNumber)}" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">WhatsApp Exibição</label>
                <input type="text" name="whatsappDisplay" value="${escapeHtml(c.whatsappDisplay)}" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Telefone Comercial</label>
                <input type="text" name="phoneDisplay" value="${escapeHtml(c.phoneDisplay)}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">E-mail Principal</label>
                <input type="email" name="email" value="${escapeHtml(c.email)}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">E-mail Assistência Técnica</label>
                <input type="email" name="supportEmail" value="${escapeHtml(c.supportEmail)}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Horário de Suporte</label>
                <input type="text" name="supportHours" value="${escapeHtml(c.supportHours)}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
            </div>
            <div class="max-w-2xl">
              <label class="block text-xs font-bold text-gray-600 mb-1">Frase sobre a ETK (exibida embaixo da logo no rodapé)</label>
              <input type="text" name="tagline" value="${escapeHtml(c.tagline || '')}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
            </div>
          </div>

          <div class="border-t border-gray-200 pt-6 space-y-4">
            <h2 class="text-lg font-black text-[#111827]">Bloco "Por que confiar na ETK"</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Título</label>
                <input type="text" name="trust_title" value="${escapeHtml(trust.title)}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
              </div>
              <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Texto de Posicionamento</label>
                <textarea name="trust_description" rows="2" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]">${escapeHtml(trust.description)}</textarea>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
              ${(trust.metrics || []).slice(0, 4).map((m, i) => `
                <div class="rounded-xl bg-[#F8F9FA] border border-gray-200 p-3 space-y-2">
                  <div class="text-[11px] font-bold text-[#E30613]">Indicador ${i + 1}</div>
                  <input type="text" name="m_val_${i}" value="${escapeHtml(m.value)}" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-bold" />
                  <input type="text" name="m_lbl_${i}" value="${escapeHtml(m.label)}" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs" />
                </div>
              `).join('')}
            </div>
          </div>

          <div class="border-t border-gray-200 pt-6 space-y-4 max-w-4xl">
            <h2 class="text-lg font-black text-[#111827]">Perguntas Frequentes (5)</h2>
            <div class="space-y-4">
              ${faqs.map((fq, idx) => `
                <div class="rounded-2xl border border-gray-200 bg-[#F8F9FA] p-4 space-y-2.5">
                  <div class="text-xs font-extrabold uppercase text-[#E30613]">Pergunta Frequente ${idx + 1} de 5</div>
                  <input type="text" name="faq_q_${idx}" required value="${escapeHtml(fq.question)}" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold" />
                  <textarea name="faq_a_${idx}" rows="3" required class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-xs sm:text-sm text-[#4B5563]">${escapeHtml(fq.answer)}</textarea>
                </div>
              `).join('')}
            </div>
          </div>

          <button type="submit" class="rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm px-6 py-3 shadow-sm transition">
            Salvar Sobre ETK
          </button>
        </form>
      `;
    }

    function renderUsersTab() {
      return `
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <form id="admin-user-create-form" class="lg:col-span-5 rounded-2xl border border-gray-200 p-5 space-y-3.5 h-fit">
            <h2 class="text-base font-black text-[#111827]">Novo Usuário do Painel</h2>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Usuário *</label>
              <input type="text" name="username" required placeholder="editor.etk" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">E-mail *</label>
              <input type="email" name="email" required placeholder="editor@etkequipamentos.com.br" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Nome Completo</label>
              <input type="text" name="fullName" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Papel *</label>
              <select name="role" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none">
                <option value="editor">Editor (Categorias, Produtos e Peças)</option>
                <option value="operador">Operador (Ativar/Desativar Produtos, Peças e Representantes)</option>
                <option value="admin">Admin (Acesso Completo)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">Senha Forte (mín. 12 chars, maiúsc., minúsc., nº e símbolo) *</label>
              <input type="password" name="password" required minlength="12" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm outline-none focus:border-[#E30613]" />
            </div>
            <button type="submit" class="rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm px-5 py-2.5 transition">Criar Usuário</button>
          </form>

          <div class="lg:col-span-7 space-y-3">
            <h2 class="text-base font-black text-[#111827]">Usuários Cadastrados (${adminState.users.length})</h2>
            <div class="divide-y divide-gray-100 rounded-2xl border border-gray-200 overflow-hidden">
              ${adminState.users.map((u) => `
                <div class="p-4 bg-white flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="font-bold text-sm text-[#111827]">${escapeHtml(u.username)}</span>
                      <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full ${u.role === 'admin' ? 'bg-[#FFF1F2] text-[#E30613]' : 'bg-blue-50 text-blue-700'}">${escapeHtml(u.role)}</span>
                      <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${Number(u.is_active) === 1 ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'}">${Number(u.is_active) === 1 ? 'Ativo' : 'Inativo'}</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-0.5">${escapeHtml(u.full_name || '')} • ${escapeHtml(u.email)}</div>
                  </div>
                  <div class="flex items-center gap-2">
                    <button type="button" data-reset-user="${u.id}" class="rounded-lg border border-gray-200 hover:border-[#E30613] px-3 py-1.5 text-xs font-bold text-[#111827]">Redefinir Senha</button>
                    ${Number(u.id) !== Number(adminState.user.id)
                      ? `<button type="button" data-toggle-user="${u.id}" class="rounded-lg border border-gray-200 hover:bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-600">${Number(u.is_active) === 1 ? 'Desativar' : 'Ativar'}</button>`
                      : ''}
                  </div>
                </div>
              `).join('')}
            </div>
          </div>
        </div>
      `;
    }

    function renderAuditTab() {
      return `
        <div class="space-y-4">
          <h2 class="text-lg font-black text-[#111827]">Registro de Auditoria e Segurança (Últimos 50 eventos)</h2>
          <div class="overflow-x-auto rounded-2xl border border-gray-200">
            <table class="w-full text-left text-xs">
              <thead class="bg-[#F8F9FA] text-gray-600 uppercase border-b border-gray-200">
                <tr>
                  <th class="px-4 py-3">Data/Hora</th>
                  <th class="px-4 py-3">Usuário</th>
                  <th class="px-4 py-3">Ação</th>
                  <th class="px-4 py-3">Entidade</th>
                  <th class="px-4 py-3">IP</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 bg-white">
                ${adminState.auditLogs.map((log) => `
                  <tr>
                    <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap">${escapeHtml(log.created_at)}</td>
                    <td class="px-4 py-2.5 font-bold text-[#111827]">${escapeHtml(log.actor_username)}</td>
                    <td class="px-4 py-2.5 font-semibold text-[#E30613]">${escapeHtml(log.action)}</td>
                    <td class="px-4 py-2.5 text-gray-600">${escapeHtml(log.entity_type)} ${log.entity_id ? `(${escapeHtml(log.entity_id)})` : ''}</td>
                    <td class="px-4 py-2.5 text-gray-500">${escapeHtml(log.ip_address)}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        </div>
      `;
    }

    function renderPasswordTab() {
      return `
        <form id="admin-change-pass-form" class="max-w-md space-y-4">
          <h2 class="text-lg font-black text-[#111827]">Alterar Minha Senha</h2>
          <p class="text-xs text-[#4B5563]">Ao alterar a senha, todas as outras sessões ativas da sua conta serão revogadas automaticamente.</p>
          <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Senha Atual *</label>
            <input type="password" name="currentPassword" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
          </div>
          <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Nova Senha Forte (mín. 12 caracteres) *</label>
            <input type="password" name="newPassword" required minlength="12" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-[#E30613]" />
          </div>
          <button type="submit" class="rounded-xl bg-[#E30613] hover:bg-[#B8040F] text-white font-bold text-sm px-5 py-2.5 transition">Atualizar Senha</button>
        </form>
      `;
    }

    function bindAdminEvents() {
      document.querySelectorAll('[data-admin-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
          adminState.activeTab = btn.getAttribute('data-admin-tab');
          adminState.editingCategoryId = null;
          adminState.editingProductId = null;
          renderAdmin();
        });
      });

      document.getElementById('btn-admin-logout')?.addEventListener('click', async () => {
        try {
          await apiPost('/api/admin/logout', {});
        } catch (_) {}
        adminState.authenticated = false;
        adminState.user = null;
        adminState.csrfToken = '';
        adminState.catalog = null;
        showToast('Sessão encerrada.');
        renderAdmin();
      });

      document.getElementById('btn-restore-previous')?.addEventListener('click', async () => {
        if (!confirm('Deseja restaurar a atualização anterior do catálogo?')) return;
        try {
          await apiPost('/api/admin/restore-previous', {});
          showToast('Atualização anterior restaurada com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.querySelectorAll('[data-upload-target]').forEach((btn) => {
        const targetId = btn.getAttribute('data-upload-target');
        const targetEl = document.getElementById(targetId);
        bindUploadButton(btn, targetEl, false);
      });

      const clientUploadBtn = document.getElementById('btn-upload-client-logo');
      const clientsRaw = document.getElementById('clients_raw');
      bindUploadButton(clientUploadBtn, clientsRaw, true);

      document.getElementById('admin-home-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const slides = [0, 1, 2].map((idx) => ({
          active: Boolean(fd.get(`slide_active_${idx}`)),
          desktopImageUrl: String(fd.get(`slide_desktop_${idx}`) || '').trim(),
          mobileImageUrl: String(fd.get(`slide_mobile_${idx}`) || '').trim(),
          linkUrl: String(fd.get(`slide_link_${idx}`) || '').trim(),
          title: String(fd.get(`slide_title_${idx}`) || '').trim()
        }));
        const clients = String(fd.get('clients_raw') || '').split('\n').map((s) => s.trim()).filter(Boolean);
        try {
          await apiPost('/api/admin/home', {
            slides,
            featuredProductId: String(fd.get('featured_product_id') || ''),
            homeFirstCategoryId: String(fd.get('home_first_cat') || ''),
            homeSecondCategoryId: String(fd.get('home_second_cat') || ''),
            clients,
            homePopup: {
              active: Boolean(fd.get('popup_active')),
              imageUrl: String(fd.get('popup_image_url') || '').trim(),
              linkUrl: String(fd.get('popup_link_url') || '').trim()
            }
          });
          showToast('Home salva no MySQL com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.getElementById('admin-category-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const extraTechFields = String(fd.get('extraTechFields') || '').split('\n').map((s) => s.trim()).filter(Boolean);
        try {
          await apiPost('/api/admin/categories', {
            id: String(fd.get('id') || ''),
            name: String(fd.get('name') || ''),
            description: String(fd.get('description') || ''),
            extraTechFields,
            active: Boolean(fd.get('active'))
          });
          adminState.editingCategoryId = null;
          showToast('Categoria salva com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.getElementById('btn-cancel-cat')?.addEventListener('click', () => {
        adminState.editingCategoryId = null;
        renderAdmin();
      });
      document.querySelectorAll('[data-edit-cat]').forEach((btn) => {
        btn.addEventListener('click', () => {
          adminState.editingCategoryId = btn.getAttribute('data-edit-cat');
          renderAdmin();
        });
      });
      document.querySelectorAll('[data-toggle-cat]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await apiPost('/api/admin/categories/toggle', { id: btn.getAttribute('data-toggle-cat') });
            showToast('Status da categoria atualizado.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.getElementById('admin-product-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const specs = String(fd.get('specs') || '').split('\n').map((s) => s.trim()).filter(Boolean);
        try {
          await apiPost('/api/admin/products', {
            id: String(fd.get('id') || ''),
            code: String(fd.get('code') || ''),
            categoryId: String(fd.get('categoryId') || ''),
            name: String(fd.get('name') || ''),
            imageUrl: String(fd.get('imageUrl') || ''),
            shortDescription: String(fd.get('shortDescription') || ''),
            highlightStat1Label: String(fd.get('highlightStat1Label') || ''),
            highlightStat1Value: String(fd.get('highlightStat1Value') || ''),
            highlightStat2Label: String(fd.get('highlightStat2Label') || ''),
            highlightStat2Value: String(fd.get('highlightStat2Value') || ''),
            specs,
            active: Boolean(fd.get('active')),
            technicalSheet: {
              modelo: String(fd.get('ts_modelo') || ''),
              capacidade: String(fd.get('ts_capacidade') || ''),
              dimensoes: String(fd.get('ts_dimensoes') || ''),
              pesoBruto: String(fd.get('ts_pesoBruto') || ''),
              potenciaConexao: String(fd.get('ts_potenciaConexao') || ''),
              dimensoesEmbalada: String(fd.get('ts_dimensoesEmbalada') || ''),
              espacamentos: String(fd.get('ts_espacamentos') || ''),
              certificacoes: String(fd.get('ts_certificacoes') || '')
            }
          });
          adminState.editingProductId = null;
          showToast('Produto salvo com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.getElementById('btn-cancel-prod')?.addEventListener('click', () => {
        adminState.editingProductId = null;
        renderAdmin();
      });
      document.querySelectorAll('[data-edit-prod]').forEach((btn) => {
        btn.addEventListener('click', () => {
          adminState.editingProductId = btn.getAttribute('data-edit-prod');
          renderAdmin();
        });
      });
      document.querySelectorAll('[data-toggle-prod]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await apiPost('/api/admin/products/toggle', { id: btn.getAttribute('data-toggle-prod') });
            showToast('Status do produto atualizado.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.getElementById('admin-part-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
          await apiPost('/api/admin/parts', Object.fromEntries(fd.entries()));
          showToast('Peça adicionada com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });
      document.querySelectorAll('[data-toggle-part]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await apiPost('/api/admin/parts/toggle', { id: btn.getAttribute('data-toggle-part') });
            showToast('Status da peça atualizado.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.querySelectorAll('[data-delete-part]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          if (!confirm('Remover esta peça?')) return;
          try {
            await apiPost('/api/admin/parts/delete', { id: btn.getAttribute('data-delete-part') });
            showToast('Peça removida.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.getElementById('admin-rep-create-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
          await apiPost('/api/admin/representatives/create', {
            name: String(fd.get('name') || ''),
            phone: String(fd.get('phone') || ''),
            region: String(fd.get('region') || ''),
            gender: String(fd.get('gender') || 'outro'),
            state_uf: String(fd.get('state_uf') || ''),
            city: String(fd.get('city') || ''),
            active: Boolean(fd.get('active'))
          });
          showToast('Representante cadastrado com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.querySelectorAll('[data-approve-rep]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            const res = await apiPost('/api/admin/representatives/approve', { id: btn.getAttribute('data-approve-rep') });
            const rep = res.representative;
            if (rep) {
              let digits = String(rep.phone || '').replace(/\D+/g, '');
              if (digits.length >= 10 && digits.length <= 11) digits = '55' + digits;
              let greeting = 'Damos as boas-vindas à nossa equipe';
              if (rep.gender === 'masculino') greeting = 'Seja muito bem-vindo';
              else if (rep.gender === 'feminino') greeting = 'Seja muito bem-vinda';

              const msg = `Olá, ${rep.name}! Tudo bem? Sua solicitação para atuar como representante da ETK Equipamentos foi aprovada! ${greeting}. Em breve, um membro da equipe ETK entrará em contato para passar mais informações.`;
              const waUrl = 'https://wa.me/' + encodeURIComponent(digits) + '?text=' + encodeURIComponent(msg);
              window.open(waUrl, '_blank', 'noopener,noreferrer');
            }
            showToast('Representante aprovado! Abrindo WhatsApp com mensagem personalizada.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.querySelectorAll('[data-edit-rep]').forEach((btn) => {
        btn.addEventListener('click', () => {
          adminState.editingRepId = btn.getAttribute('data-edit-rep');
          renderAdmin();
        });
      });

      document.getElementById('btn-cancel-edit-rep')?.addEventListener('click', () => {
        adminState.editingRepId = null;
        renderAdmin();
      });

      document.getElementById('admin-rep-edit-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
          await apiPost('/api/admin/representatives/update', {
            id: String(fd.get('id') || ''),
            name: String(fd.get('name') || ''),
            phone: String(fd.get('phone') || ''),
            email: String(fd.get('email') || ''),
            region: String(fd.get('region') || ''),
            gender: String(fd.get('gender') || 'outro'),
            state_uf: String(fd.get('state_uf') || ''),
            city: String(fd.get('city') || ''),
            active: Boolean(fd.get('active'))
          });
          adminState.editingRepId = null;
          showToast('Dados do representante atualizados!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.querySelectorAll('[data-toggle-rep]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await apiPost('/api/admin/representatives/toggle', { id: btn.getAttribute('data-toggle-rep') });
            showToast('Status do representante atualizado.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.querySelectorAll('[data-delete-rep]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          if (!confirm('Remover este representante?')) return;
          try {
            await apiPost('/api/admin/representatives/delete', { id: btn.getAttribute('data-delete-rep') });
            showToast('Representante removido.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.getElementById('admin-about-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const metrics = [0, 1, 2, 3].map((i) => ({
          value: String(fd.get(`m_val_${i}`) || ''),
          label: String(fd.get(`m_lbl_${i}`) || '')
        }));
        const faqs = [0, 1, 2, 3, 4].map((i) => ({
          question: String(fd.get(`faq_q_${i}`) || ''),
          answer: String(fd.get(`faq_a_${i}`) || '')
        }));
        try {
          await apiPost('/api/admin/about', {
            contactInfo: {
              whatsappNumber: String(fd.get('whatsappNumber') || ''),
              whatsappDisplay: String(fd.get('whatsappDisplay') || ''),
              phoneDisplay: String(fd.get('phoneDisplay') || ''),
              email: String(fd.get('email') || ''),
              supportEmail: String(fd.get('supportEmail') || ''),
              supportHours: String(fd.get('supportHours') || ''),
              tagline: String(fd.get('tagline') || '')
            },
            trustSection: {
              title: String(fd.get('trust_title') || ''),
              description: String(fd.get('trust_description') || ''),
              metrics
            },
            faqs
          });
          showToast('Informações Sobre ETK salvas com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.getElementById('admin-user-create-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
          await apiPost('/api/admin/users/create', Object.fromEntries(fd.entries()));
          showToast('Usuário criado com sucesso!');
          renderAdmin();
        } catch (err) {
          showToast(err.message, 'error');
        }
      });

      document.querySelectorAll('[data-toggle-user]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await apiPost('/api/admin/users/toggle', { userId: Number(btn.getAttribute('data-toggle-user')) });
            showToast('Status do usuário atualizado.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.querySelectorAll('[data-reset-user]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const newPassword = prompt('Informe a nova senha forte (mín. 12 chars, maiúscula, minúscula, número e símbolo):');
          if (!newPassword) return;
          try {
            await apiPost('/api/admin/users/reset-password', {
              userId: Number(btn.getAttribute('data-reset-user')),
              newPassword
            });
            showToast('Senha redefinida e sessões antigas revogadas.');
            renderAdmin();
          } catch (err) {
            showToast(err.message, 'error');
          }
        });
      });

      document.getElementById('admin-change-pass-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
          const res = await apiPost('/api/admin/change-password', Object.fromEntries(fd.entries()));
          e.target.reset();
          showToast(res.message || 'Senha atualizada!');
        } catch (err) {
          showToast(err.message, 'error');
        }
      });
    }

    function renderAdmin() {
      if (!adminState.hasAnyAdmin) {
        renderBootstrapScreen();
        return;
      }
      if (!adminState.authenticated || !adminState.catalog) {
        renderLoginScreen();
        return;
      }

      const role = adminState.user.role;
      const tabs = getTabsForRole(role);
      if (!tabs.some((t) => t.id === adminState.activeTab)) {
        adminState.activeTab = tabs[0].id;
      }

      let tabContent = '';
      switch (adminState.activeTab) {
        case 'home': tabContent = renderHomeTab(); break;
        case 'categories': tabContent = renderCategoriesTab(); break;
        case 'products': tabContent = renderProductsTab(); break;
        case 'pieces': tabContent = renderPiecesTab(); break;
        case 'representatives': tabContent = renderRepresentativesTab(); break;
        case 'about': tabContent = renderAboutTab(); break;
        case 'users': tabContent = renderUsersTab(); break;
        case 'audit': tabContent = renderAuditTab(); break;
        case 'password': tabContent = renderPasswordTab(); break;
      }

      const roleLabel = role === 'admin' ? 'Administrador' : (role === 'operador' ? 'Operador' : 'Editor');

      root.innerHTML = `
        <div class="rounded-3xl bg-white border border-gray-200 p-5 sm:p-7 mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-sm">
          <div>
            <span class="inline-flex items-center gap-2 rounded-full bg-[#FFF1F2] text-[#E30613] text-xs font-bold px-3 py-1">
              ${escapeHtml(adminState.user.username)} • ${roleLabel}
            </span>
            <h1 class="text-2xl sm:text-3xl font-black text-[#111827] mt-1.5">Gerenciamento do Site Catálogo</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] mt-0.5">Persistência centralizada em MySQL com autenticação server-side.</p>
          </div>
          <div class="flex flex-wrap items-center gap-2.5">
            ${role === 'admin' ? `
              <button type="button" id="btn-restore-previous" ${adminState.hasPreviousSnapshot ? '' : 'disabled'}
                class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 disabled:opacity-40 text-[#111827] font-bold text-xs sm:text-sm px-4 py-2.5 transition">
                Restaurar Atualização Anterior
              </button>
            ` : ''}
            <button type="button" id="btn-admin-logout"
              class="rounded-xl bg-[#111827] hover:bg-gray-800 text-white font-bold text-xs sm:text-sm px-4 py-2.5 transition">
              Sair
            </button>
          </div>
        </div>

        <div class="flex gap-2 overflow-x-auto pb-2 mb-6 etk-scroll">
          ${tabs.map((t) => `
            <button type="button" data-admin-tab="${t.id}"
              class="shrink-0 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-bold border transition ${
                adminState.activeTab === t.id
                  ? 'bg-[#E30613] border-[#E30613] text-white shadow-sm'
                  : 'bg-white border-gray-200 text-[#111827] hover:border-[#E30613]'
              }">
              ${escapeHtml(t.label)}
            </button>
          `).join('')}
        </div>

        <div class="rounded-3xl bg-white border border-gray-200 p-5 sm:p-8 shadow-sm">
          ${tabContent}
        </div>
      `;

      bindAdminEvents();
    }

    renderAdmin();
  }

  document.addEventListener('DOMContentLoaded', () => {
    initHeader();
    initHomeInteractive();
    initForms();
    initAdminApp();
  });
})();

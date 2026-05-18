'use strict';
// loja.js — comportamentos específicos da página /loja
// carregado só nesta página via $extraJs[] no LojaController
// complementa o main.js sem duplicar nada

// sidebar de filtros mobile — toggle ao clicar no botão "Filtros"
// o botão usa onclick="...classList.toggle('d-none')" inline
// aqui só tratamos do close ao aplicar os filtros em mobile
(function initMobileFilters() {
  const form = document.getElementById('filter-form');
  if (!form) return;

  // ao submeter o form em mobile fecha a sidebar para dar espaço ao grid
  form.addEventListener('submit', () => {
    const sidebar = document.getElementById('mobile-filters');
    sidebar?.classList.add('d-none');
  });
})();

// filtros que submetem o form automaticamente ao mudar valor
// categoria, promo e destaque mudam a listagem sem precisar de clicar "Aplicar"
(function initAutoSubmitFilters() {
  const form = document.getElementById('filter-form');
  if (!form) return;

  // checkboxes de promoção e destaque submetem logo ao clicar
  form.querySelectorAll('input[type="checkbox"]').forEach(cb => {
    cb.addEventListener('change', () => form.submit());
  });

  // ordenação também submete imediatamente ao seleccionar
  const sortSelect = form.querySelector('select[name="sort"]');
  sortSelect?.addEventListener('change', () => form.submit());
})();

// contagem de resultados activos no botão de filtros mobile
// ex: "Filtros (2)" quando há 2 filtros activos
(function updateFilterBadge() {
  const params    = new URLSearchParams(window.location.search);
  const active    = ['cat', 'pmin', 'pmax', 'promo', 'destaque'].filter(k => params.has(k) && params.get(k));
  const filterBtn = document.querySelector('.btn-hex[onclick*="mobile-filters"]');
  if (!filterBtn) return;

  if (active.length) {
    filterBtn.innerHTML = `<i class="bi bi-funnel-fill"></i> Filtros (${active.length})`;
    filterBtn.style.color = 'var(--accent)';
  }
})();

// lazy load progressivo das imagens do grid de produtos
// IntersectionObserver — troca data-src por src quando o card entra no viewport
(function initLazyImages() {
  const imgs = document.querySelectorAll('#products-grid img[data-src]');
  if (!imgs.length) return;

  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (!e.isIntersecting) return;
      const img = e.target;
      img.src = img.dataset.src;
      img.removeAttribute('data-src');
      obs.unobserve(img);
    });
  }, { rootMargin: '100px' }); // começa a carregar 100px antes de ser visível

  imgs.forEach(img => obs.observe(img));
})();

// URL live update — actualiza o URL sem recarregar ao mudar o preço
// assim o utilizador pode copiar o link com o filtro de preço já activo
(function initPriceInputs() {
  const form  = document.getElementById('filter-form');
  const pmin  = form?.querySelector('input[name="pmin"]');
  const pmax  = form?.querySelector('input[name="pmax"]');
  if (!pmin || !pmax) return;

  // debounce para não submeter a cada tecla
  let timer;
  const debounced = () => {
    clearTimeout(timer);
    timer = setTimeout(() => form.submit(), 600); // espera 600ms depois da última tecla
  };

  pmin.addEventListener('input', debounced);
  pmax.addEventListener('input', debounced);
})();

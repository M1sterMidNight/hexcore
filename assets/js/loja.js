'use strict';

// Accordion de filtros — abre/fecha cada secção
(function initFilterAccordion() {
  document.querySelectorAll('.hx-filter-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const id    = btn.dataset.target;
      const panel = document.getElementById(id);
      const icon  = document.getElementById('icon-' + id);
      if (!panel) return;
      const open = panel.style.display !== 'none';
      panel.style.display = open ? 'none' : 'block';
      if (icon) icon.className = open ? 'bi bi-chevron-down' : 'bi bi-chevron-up';
    });
  });
})();

// Mobile: fecha a sidebar ao aplicar filtros
(function initMobileFilters() {
  document.getElementById('filter-form')?.addEventListener('submit', () => {
    document.getElementById('mobile-filters')?.classList.add('d-none');
  });
})();

// Badge no botão de filtros mobile — mostra quantos filtros estão ativos
(function updateFilterBadge() {
  const params  = new URLSearchParams(window.location.search);
  const marcas  = params.getAll('marca[]').length  || params.getAll('marca%5B%5D').length;
  const disps   = params.getAll('disp[]').length   || params.getAll('disp%5B%5D').length;
  const outros  = ['pmin','pmax','promo','destaque'].filter(k => params.has(k) && params.get(k)).length;
  const total   = (marcas > 0 ? 1 : 0) + (disps > 0 ? 1 : 0) + outros;

  const btn = document.querySelector('.btn-hex[onclick*="mobile-filters"]');
  if (!btn || !total) return;
  btn.innerHTML = `<i class="bi bi-funnel-fill"></i> Filtros (${total})`;
  btn.style.color = 'var(--accent)';
})();

// Lazy load de imagens do grid de produtos
(function initLazyImages() {
  const imgs = document.querySelectorAll('#products-grid img[data-src]');
  if (!imgs.length) return;
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (!e.isIntersecting) return;
      e.target.src = e.target.dataset.src;
      e.target.removeAttribute('data-src');
      obs.unobserve(e.target);
    });
  }, { rootMargin: '100px' });
  imgs.forEach(img => obs.observe(img));
})();

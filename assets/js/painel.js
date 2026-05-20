(function () {
  'use strict';
  /* painel.js — JS específico do painel interno
     carregado após o bootstrap.bundle no footer do painel
     complementa o main.js com comportamentos exclusivos do backoffice */

  /* mobile sidebar */
  // em desktop a sidebar está sempre visível; em mobile (< 992px) é um drawer
  // o overlay criado aqui aparece por cima do conteúdo quando a sidebar está aberta
  const sidebar = document.getElementById('pnlSidebar');
  const toggle  = document.getElementById('sidebarToggle');
  const close   = document.getElementById('sidebarClose');

  if (sidebar && toggle) {
    // overlay criado dinamicamente — não precisa estar no HTML
    const overlay = document.createElement('div');
    overlay.className = 'pnl-overlay';
    document.body.appendChild(overlay);

    const openSidebar = () => {
      sidebar.classList.add('open');
      overlay.classList.add('show');
      document.body.style.overflow = 'hidden';
    };

    const closeSidebar = () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('show');
      document.body.style.overflow = '';
    };

    toggle.addEventListener('click', openSidebar);
    if (close) close.addEventListener('click', closeSidebar);
    // clicar no overlay escuro também fecha a sidebar
    overlay.addEventListener('click', closeSidebar);
  }

  /* confirm delete/destructive buttons */
  // qualquer elemento com data-confirm="mensagem" mostra um confirm() antes de agir
  // usado nos botões de eliminar para evitar apagar por acidente
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm || 'Tens a certeza?')) e.preventDefault();
    });
  });

  /* auto-hide alerts */
  // alertas hx-alert desaparecem sozinhos após 5s com fade out
  // cobre os redirects com ?saved=1 e mensagens de erro dos controllers
  document.querySelectorAll('.hx-alert').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, 5000);
  });

  /* bell notification dropdown + auto-refresh a cada 60s */
  const bellBtn      = document.getElementById('pnlBellBtn');
  const bellDropdown = document.getElementById('pnlBellDropdown');
  if (bellBtn && bellDropdown) {
    bellBtn.addEventListener('click', e => {
      e.stopPropagation();
      const open = bellDropdown.style.display === 'block';
      bellDropdown.style.display = open ? 'none' : 'block';
    });
    document.addEventListener('click', () => {
      bellDropdown.style.display = 'none';
    });
    bellDropdown.addEventListener('click', e => e.stopPropagation());

    // actualiza o badge do bell sem recarregar a página
    const refreshBell = async () => {
      try {
        const r = await fetch(window.BASE_URL + '/painel/alertas', { credentials: 'same-origin' });
        if (!r.ok) return;
        const d = await r.json();
        const badge = bellBtn.querySelector('span');
        const icon  = bellBtn.querySelector('i');
        if (d.total > 0) {
          if (badge) { badge.textContent = d.total; badge.style.display = 'flex'; }
          else {
            const s = document.createElement('span');
            s.textContent = d.total;
            s.style.cssText = 'position:absolute;top:-4px;right:-4px;background:var(--danger);color:#fff;border-radius:50%;font-size:.65rem;width:16px;height:16px;display:flex;align-items:center;justify-content:center;font-weight:700;';
            bellBtn.appendChild(s);
          }
          if (icon) icon.className = 'bi bi-bell-fill';
          if (icon) icon.style.color = 'var(--warning)';
        } else {
          if (badge) badge.style.display = 'none';
          if (icon) icon.className = 'bi bi-bell';
          if (icon) icon.style.color = 'var(--text-muted)';
        }
      } catch {}
    };
    setInterval(refreshBell, 60000);
  }

})();

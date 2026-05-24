// duplo aviso genérico para todas as eliminações no painel
window.confirmarEliminar = function (nome, aviso) {
  var msg = '⚠️  ATENÇÃO — AÇÃO DESTRUTIVA\n' +
            '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
            'Está prestes a eliminar permanentemente:\n' +
            '  → ' + nome + '\n\n';
  if (aviso) msg += aviso + '\n\n';
  msg += 'Esta ação é IRREVERSÍVEL. Deseja mesmo continuar?';
  if (!confirm(msg)) return false;
  return confirm(
    '🔴  CONFIRMAÇÃO FINAL\n' +
    '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
    'Tem a certeza ABSOLUTA que quer eliminar\n' +
    'permanentemente "' + nome + '"?\n\n' +
    'Clique OK para confirmar a eliminação definitiva.'
  );
};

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
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirmarEliminar(el.dataset.confirm)) e.preventDefault();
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

  /* bell notification dropdown */
  const bellBtn      = document.getElementById('pnlBellBtn');
  const bellDropdown = document.getElementById('pnlBellDropdown');
  if (bellBtn && bellDropdown) {

    // reconstrói o HTML do dropdown a partir do JSON (chamado ao abrir e no timer)
    const buildBellHtml = d => {
      const base = window.BASE_URL;
      if (!d.total) return '<div style="padding:1.2rem;text-align:center;color:var(--text-muted);font-size:.88rem;"><i class="bi bi-check-circle" style="color:var(--success);"></i> Sem alertas pendentes</div>';
      let h = '';
      if (d.stock && d.stock.length) {
        h += '<div style="padding:.55rem 1rem;background:rgba(255,152,0,.08);border-bottom:1px solid var(--border);"><span style="font-size:.72rem;font-weight:700;color:var(--warning);text-transform:uppercase;letter-spacing:.06em;">Stock Baixo</span></div>';
        d.stock.forEach(s => {
          h += `<a href="${base}/painel/stock?filtro=baixo" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);" onmouseover="this.style.background='rgba(255,152,0,.07)'" onmouseout="this.style.background=''"><i class="bi bi-exclamation-triangle-fill" style="color:var(--warning);flex-shrink:0;"></i><div style="flex:1;min-width:0;"><div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${s.titulo}</div><div style="font-size:.75rem;color:var(--text-muted);">Stock: <strong style="color:var(--danger);">${s.stock}</strong> / mín. ${s.stock_minimo}</div></div></a>`;
        });
      }
      if (d.tickets && d.tickets.length) {
        h += '<div style="padding:.55rem 1rem;background:rgba(0,229,255,.06);border-bottom:1px solid var(--border);"><span style="font-size:.72rem;font-weight:700;color:var(--accent);text-transform:uppercase;letter-spacing:.06em;">Tickets Abertos</span></div>';
        d.tickets.forEach(t => {
          h += `<a href="${base}/painel/ticket/${t.id}" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);" onmouseover="this.style.background='rgba(0,229,255,.06)'" onmouseout="this.style.background=''"><i class="bi bi-headset" style="color:var(--accent);flex-shrink:0;"></i><div style="flex:1;min-width:0;"><div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${t.assunto}</div><div style="font-size:.75rem;color:var(--text-muted);">#${t.id} — ${t.nome}</div></div></a>`;
        });
      }
      return h;
    };

    // actualiza o badge + conteúdo a partir do JSON
    const refreshBell = async (rebuildContent = false) => {
      try {
        const r = await fetch(window.BASE_URL + '/painel/alertas', { credentials: 'same-origin' });
        if (!r.ok) return;
        const d = await r.json();
        const badge = bellBtn.querySelector('span');
        const icon  = bellBtn.querySelector('i');
        if (d.total > 0) {
          if (badge) { badge.textContent = d.total; badge.style.display = 'flex'; }
          if (icon) { icon.className = 'bi bi-bell-fill'; icon.style.color = 'var(--warning)'; }
        } else {
          if (badge) badge.style.display = 'none';
          if (icon) { icon.className = 'bi bi-bell'; icon.style.color = 'var(--text-muted)'; }
        }
        if (rebuildContent) bellDropdown.innerHTML = buildBellHtml(d);
      } catch {}
    };

    // ao clicar: abre dropdown E actualiza o conteúdo em tempo real
    bellBtn.addEventListener('click', async e => {
      e.stopPropagation();
      const open = bellDropdown.style.display === 'block';
      if (open) { bellDropdown.style.display = 'none'; return; }
      bellDropdown.style.display = 'block';
      await refreshBell(true); // true = reconstrói o conteúdo do dropdown
    });

    document.addEventListener('click', () => { bellDropdown.style.display = 'none'; });
    bellDropdown.addEventListener('click', e => e.stopPropagation());

    // timer de 60s actualiza só o badge (não o dropdown que está escondido)
    setInterval(() => refreshBell(false), 60000);
  }

})();

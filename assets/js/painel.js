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

    // constrói uma secção accordion do sino
    const bellSection = (icon, color, textOnColor, bg, title, count, itemsHtml) => `
      <div class="bell-acc" style="border-bottom:1px solid var(--border);">
        <div data-bell-toggle style="display:flex;align-items:center;gap:.65rem;padding:.55rem 1rem;cursor:pointer;background:${bg};user-select:none;">
          <i class="bi ${icon}" style="color:${color};font-size:.88rem;flex-shrink:0;"></i>
          <span style="font-size:.72rem;font-weight:700;color:${color};text-transform:uppercase;letter-spacing:.07em;flex:1;">${title}</span>
          <span style="font-size:.68rem;font-weight:700;color:${textOnColor};background:${color};border-radius:10px;padding:.1rem .5rem;min-width:20px;text-align:center;line-height:1.6;">${count}</span>
          <i class="bi bi-chevron-down b-arrow" style="color:${color};font-size:.75rem;flex-shrink:0;transition:transform .25s ease;transform:rotate(-90deg);"></i>
        </div>
        <div class="bell-acc-bd" style="overflow:hidden;max-height:0px;opacity:0;transition:max-height .3s ease,opacity .2s ease;">${itemsHtml}</div>
      </div>`;

    const esc = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

    // reconstrói o HTML do dropdown a partir do JSON (chamado ao abrir e no timer)
    const buildBellHtml = d => {
      const base = window.BASE_URL;
      if (!d.total) return `<div style="padding:1.5rem;text-align:center;color:var(--text-muted);font-size:.88rem;"><i class="bi bi-check-circle" style="color:var(--success);font-size:1.3rem;display:block;margin-bottom:.4rem;"></i>Sem alertas pendentes</div>`;
      let h = '';

      if (d.stock && d.stock.length) {
        const items = d.stock.map(s => `
          <a href="${base}/painel/stock?filtro=baixo" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(255,152,0,.08)'" onmouseout="this.style.background=''">
            <i class="bi bi-box-seam" style="color:var(--warning);flex-shrink:0;"></i>
            <div style="flex:1;min-width:0;">
              <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(s.titulo)}</div>
              <div style="font-size:.75rem;color:var(--text-muted);">Stock: <strong style="color:var(--danger);">${esc(s.stock)}</strong> / mín. ${esc(s.stock_minimo)}</div>
            </div>
            <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
          </a>`).join('');
        h += bellSection('bi-exclamation-triangle-fill', 'var(--warning)', '#fff', 'rgba(255,152,0,.08)', 'Stock Baixo', d.stock.length, items);
      }
      if (d.tickets && d.tickets.length) {
        const label = d.ticketsLabel || 'Tickets Abertos';
        const items = d.tickets.map(t => `
          <a href="${base}/painel/ticket/${t.id}" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(0,229,255,.06)'" onmouseout="this.style.background=''">
            <i class="bi bi-headset" style="color:var(--accent);flex-shrink:0;"></i>
            <div style="flex:1;min-width:0;">
              <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(t.assunto)}</div>
              <div style="font-size:.75rem;color:var(--text-muted);">#${esc(t.id)} — ${esc(t.nome)}</div>
            </div>
            <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
          </a>`).join('');
        h += bellSection('bi-headset', 'var(--accent)', '#0a0a0f', 'rgba(0,229,255,.06)', label, d.tickets.length, items);
      }
      if (d.restock && d.restock.length) {
        const items = d.restock.map(r => `
          <a href="${base}/painel/restock/${r.id}/rever" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(167,139,250,.07)'" onmouseout="this.style.background=''">
            <i class="bi bi-arrow-repeat" style="color:#a78bfa;flex-shrink:0;"></i>
            <div style="flex:1;min-width:0;">
              <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(r.titulo)}</div>
              <div style="font-size:.75rem;color:var(--text-muted);">Pedido: ${esc(r.qt_pedida)} unid. — aguarda aprovação</div>
            </div>
            <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
          </a>`).join('');
        h += bellSection('bi-arrow-repeat', '#a78bfa', '#fff', 'rgba(167,139,250,.08)', 'Restock Pendente', d.restock.length, items);
      }
      if (d.mensagens && d.mensagens.length) {
        const items = d.mensagens.map(m => `
          <a href="${base}/painel/mensagens/${m.id}" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(34,197,94,.07)'" onmouseout="this.style.background=''">
            <i class="bi bi-envelope" style="color:#22c55e;flex-shrink:0;"></i>
            <div style="flex:1;min-width:0;">
              <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(m.assunto)}</div>
              <div style="font-size:.75rem;color:var(--text-muted);">${esc(m.nome)}</div>
            </div>
            <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
          </a>`).join('');
        h += bellSection('bi-envelope-fill', '#22c55e', '#fff', 'rgba(34,197,94,.07)', 'Mensagens Novas', d.mensagens.length, items);
      }
      if (d.reparacoes && d.reparacoes.length) {
        const sLabel = {recebido:'Recebido',aguarda_aprovacao:'Aguarda Aprovação',aguarda_pecas:'Aguarda Peças'};
        const items = d.reparacoes.map(r => `
          <a href="${base}/painel/reparacao/${r.id}" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(251,191,36,.07)'" onmouseout="this.style.background=''">
            <i class="bi bi-tools" style="color:#fbbf24;flex-shrink:0;"></i>
            <div style="flex:1;min-width:0;">
              <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(r.marca)} ${esc(r.modelo)}</div>
              <div style="font-size:.75rem;color:var(--text-muted);">${esc(r.tipo_dispositivo)} — <span style="color:#fbbf24;">${esc(sLabel[r.status] || r.status)}</span></div>
            </div>
            <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
          </a>`).join('');
        h += bellSection('bi-tools', '#fbbf24', '#000', 'rgba(251,191,36,.07)', 'Reparações', d.reparacoes.length, items);
      }
      return h;
    };

    // actualiza o badge + conteúdo a partir do JSON
    const refreshBell = async (rebuildContent = false) => {
      try {
        const r = await fetch(window.BASE_URL + '/painel/alertas', { credentials: 'same-origin' });
        if (!r.ok) return;
        const d = await r.json();
        const badge = document.getElementById('pnlBellBadge');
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
    bellDropdown.addEventListener('click', e => {
      e.stopPropagation();
      const hd = e.target.closest('[data-bell-toggle]');
      if (!hd) return;
      const body  = hd.nextElementSibling;
      const arrow = hd.querySelector('.b-arrow');
      const isOpen = body.style.maxHeight !== '0px';
      body.style.maxHeight = isOpen ? '0px' : body.scrollHeight + 'px';
      body.style.opacity   = isOpen ? '0' : '1';
      if (arrow) arrow.style.transform = isOpen ? 'rotate(-90deg)' : 'rotate(0deg)';
    });

    // timer de 60s actualiza só o badge (não o dropdown que está escondido)
    setInterval(() => refreshBell(false), 60000);
  }

})();

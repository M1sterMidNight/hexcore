/* HEXCORE — main.js
   JS público do site — carregado em todas as páginas pelo layouts/footer.php
   trata do tema, toasts, carrinho AJAX, wishlist, slider, modais e formulários */
'use strict';

// dark/light mode
// lê o tema guardado no localStorage; se não existir começa em dark
const themeToggle = document.getElementById('theme-toggle');
const savedTheme  = localStorage.getItem('hx_theme') || 'dark';
document.documentElement.setAttribute('data-theme', savedTheme);
updateThemeIcon(savedTheme);

// troca o ícone do botão conforme o tema activo
function updateThemeIcon(theme) {
  if (!themeToggle) return;
  themeToggle.innerHTML = theme === 'dark'
    ? '<i class="bi bi-sun"></i>'
    : '<i class="bi bi-moon-stars"></i>';
}

themeToggle?.addEventListener('click', () => {
  const current = document.documentElement.getAttribute('data-theme');
  const next    = current === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('hx_theme', next);
  updateThemeIcon(next);
});

// toasts
// showToast é global para poder ser chamado a partir dos inline scripts injectados pelo painel
function showToast(msg, type = 'info', duration = 4000) {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill',
                  info: 'bi-info-circle-fill', warning: 'bi-exclamation-triangle-fill' };

  const toast = document.createElement('div');
  toast.className = `hx-toast toast-${type}`;
  const icon = document.createElement('i');
  icon.className = `bi ${icons[type] || icons.info}`;
  icon.style.flexShrink = '0';
  const msgEl = document.createElement('span');
  msgEl.textContent = msg; // textContent — nunca innerHTML com dados do servidor
  toast.appendChild(icon);
  toast.appendChild(msgEl);
  container.appendChild(toast);

  // após o timeout adiciona a classe 'removing' que dispara a animação de saída no CSS
  setTimeout(() => {
    toast.classList.add('removing');
    toast.addEventListener('animationend', () => toast.remove());
  }, duration);
}
window.showToast = showToast;

// cart count
// actualiza o badge do carrinho no navbar; chamada após cada add-to-cart
function updateCartCount() {
  fetch((window.BASE_URL||'') + '/carrinho/count')
    .then(r => r.json())
    .then(data => {
      const badge = document.getElementById('cart-badge');
      if (!badge) return;
      badge.textContent = data.count || 0;
      // esconde o badge quando está a 0 para não mostrar "0"
      badge.style.display = data.count > 0 ? 'flex' : 'none';
    })
    .catch(() => {});
}
updateCartCount(); // carrega o count logo ao iniciar a página
window.updateCartCount = updateCartCount;

// add to cart (AJAX)
// event delegation — apanha todos os cliques em elementos com data-add-cart
// incluindo os que são adicionados ao DOM depois do load (ex: produto com variantes)
document.addEventListener('click', e => {
  const btn = e.target.closest('[data-add-cart]');
  if (!btn) return;

  const prodId   = btn.dataset.addCart;
  const varId    = btn.dataset.varianteId || '';
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

  // desabilita o botão e mostra spinner enquanto espera pela resposta
  btn.disabled = true;
  const orig = btn.innerHTML;
  btn.innerHTML = '<span class="hx-spinner"></span>';

  fetch((window.BASE_URL||'') + '/carrinho/adicionar', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ produto_id: prodId, variante_id: varId, qt: 1 })
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        // actualiza o meta token — o servidor rota o CSRF após cada uso
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && data.csrf) meta.content = data.csrf;
        showToast('Adicionado ao carrinho!', 'success');
        updateCartCount();
      } else {
        showToast(data.error || 'Erro ao adicionar.', 'error');
      }
    })
    .catch(() => showToast('Erro de rede.', 'error'))
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = orig;
    });
});

// wishlist toggle (AJAX)
// toggle: se está na wishlist, remove; se não está, adiciona
// data.redirect vem quando o utilizador não está autenticado — redireciona para login
document.addEventListener('click', e => {
  const btn = e.target.closest('[data-wishlist]');
  if (!btn) return;

  const prodId    = btn.dataset.wishlist;
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

  fetch((window.BASE_URL||'') + '/conta/wishlist/toggle', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ produto_id: prodId })
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        // classe 'active' no CSS faz o coração ficar vermelho
        btn.classList.toggle('active', data.in_wishlist);
        const icon = btn.querySelector('i');
        if (icon) icon.className = data.in_wishlist ? 'bi bi-heart-fill' : 'bi bi-heart';
        btn.title = data.in_wishlist ? 'Remover da wishlist' : 'Adicionar à wishlist';
        showToast(data.in_wishlist ? 'Adicionado à wishlist!' : 'Removido da wishlist.', 'info');
      } else if (data.redirect) {
        window.location.href = data.redirect;
      }
    })
    .catch(() => {});
});

// hero slider
(function initSlider() {
  const slides = document.querySelectorAll('.hx-slide');
  const dots   = document.querySelectorAll('.hx-slider-dot');
  if (!slides.length) return;

  let cur = 0, timer;

  function goTo(idx) {
    slides[cur].classList.remove('active');
    dots[cur]?.classList.remove('active');
    cur = (idx + slides.length) % slides.length;
    slides[cur].classList.add('active');
    dots[cur]?.classList.add('active');
  }

  function next() { goTo(cur + 1); }
  function prev() { goTo(cur - 1); }
  function start() { clearInterval(timer); timer = setInterval(next, 6000); }
  function stop()  { clearInterval(timer); }

  start();
  dots.forEach((d, i) => d.addEventListener('click', () => { stop(); goTo(i); start(); }));

  document.querySelector('.hx-slider-prev')?.addEventListener('click', () => { stop(); prev(); start(); });
  document.querySelector('.hx-slider-next')?.addEventListener('click', () => { stop(); next(); start(); });

  const slider = document.querySelector('.hx-slider');
  slider?.addEventListener('mouseenter', stop);
  slider?.addEventListener('mouseleave', start);

  // drag/swipe para mudar de slide (mouse + touch)
  if (slider) {
    let dragX = null;
    let wasDrag = false;
    const THRESHOLD = 50;

    function dragStart(e) {
      dragX = e.touches ? e.touches[0].clientX : e.clientX;
      wasDrag = false;
      slider.classList.add('dragging');
    }
    function dragEnd(e) {
      if (dragX === null) return;
      const endX = e.changedTouches ? e.changedTouches[0].clientX : e.clientX;
      const diff = dragX - endX;
      if (Math.abs(diff) >= THRESHOLD) {
        wasDrag = true;
        stop(); diff > 0 ? next() : prev(); start();
      }
      dragX = null;
      slider.classList.remove('dragging');
    }
    function dragCancel() { dragX = null; slider.classList.remove('dragging'); }

    // impede o click depois de um drag (os slides têm <a href>)
    slider.addEventListener('click', e => { if (wasDrag) { e.preventDefault(); e.stopPropagation(); wasDrag = false; } });

    slider.addEventListener('mousedown',  dragStart);
    slider.addEventListener('mouseup',    dragEnd);
    slider.addEventListener('mouseleave', dragCancel);
    slider.addEventListener('touchstart', dragStart, { passive: true });
    slider.addEventListener('touchend',   dragEnd,   { passive: true });
    slider.addEventListener('dragstart',  e => e.preventDefault());
  }

  // pausa quando o utilizador muda de tab — evita que o timer fique em dívida
  // e dispare vários slides seguidos ao voltar
  document.addEventListener('visibilitychange', () => {
    document.hidden ? stop() : start();
  });
})();

// product card image hover cycling
(function initCardHover() {
  document.addEventListener('mouseenter', e => {
    if (!(e.target instanceof Element)) return;
    const card = e.target.closest('.product-card[data-images]');
    if (!card || card._hoverTimer) return;
    const imgs = JSON.parse(card.dataset.images || '[]');
    if (imgs.length < 2) return;
    const imgEl = card.querySelector('.product-main-img');
    if (!imgEl) return;
    let idx = 0;
    card._hoverTimer = setInterval(() => {
      idx = (idx + 1) % imgs.length;
      imgEl.src = imgs[idx];
    }, 900);
  }, true);

  document.addEventListener('mouseleave', e => {
    if (!(e.target instanceof Element)) return;
    const card = e.target.closest('.product-card[data-images]');
    if (!card || !card._hoverTimer) return;
    if (card.contains(e.relatedTarget)) return;
    clearInterval(card._hoverTimer);
    card._hoverTimer = null;
    const imgs  = JSON.parse(card.dataset.images || '[]');
    const imgEl = card.querySelector('.product-main-img');
    if (imgEl && imgs[0]) imgEl.src = imgs[0];
  }, true);
})();

// scroll reveal
// usa IntersectionObserver para animar elementos .reveal quando entram no viewport
// threshold 0.12 = animação começa quando 12% do elemento está visível
(function initReveal() {
  const els = document.querySelectorAll('.reveal');
  if (!els.length) return;
  const obs = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
  }, { threshold: 0.12 });
  els.forEach(el => obs.observe(el));
})();

// dropdowns
// fecha outros dropdowns abertos antes de abrir o novo (só um de cada vez)
document.addEventListener('click', e => {
  // open
  const toggle = e.target.closest('[data-dropdown]');
  if (toggle) {
    e.stopPropagation();
    const dd = toggle.closest('.hx-dropdown');
    const isOpen = dd.classList.contains('open');
    document.querySelectorAll('.hx-dropdown.open').forEach(d => d.classList.remove('open'));
    if (!isOpen) dd.classList.add('open');
    return;
  }
  // close on outside click
  document.querySelectorAll('.hx-dropdown.open').forEach(d => d.classList.remove('open'));
});

// modals
// openModal/closeModal são globais para poder ser chamadas nos inline scripts das views
function openModal(id) {
  const m = document.getElementById(id);
  if (!m) return;
  m.classList.add('open');
  // bloqueia scroll do body quando o modal está aberto
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  const m = document.getElementById(id);
  if (!m) return;
  m.classList.remove('open');
  document.body.style.overflow = '';
}
window.openModal  = openModal;
window.closeModal = closeModal;

// fechar modal ao clicar no backdrop ou num elemento com data-close-modal
document.addEventListener('click', e => {
  if (e.target.classList.contains('hx-modal-backdrop')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
  const closeBtn = e.target.closest('[data-close-modal]');
  if (closeBtn) closeModal(closeBtn.dataset.closeModal);
});

// CSRF helper for forms
// injecta o token CSRF automaticamente em qualquer form POST que não o tenha já
// garante que formulários criados dinamicamente (ex: no carrinho) também estão protegidos
document.addEventListener('submit', e => {
  const form = e.target;
  if (form.method?.toLowerCase() !== 'post') return;
  const meta = document.querySelector('meta[name="csrf-token"]');
  if (!meta) return;
  if (!form.querySelector('[name="csrf_token"]')) {
    const input = document.createElement('input');
    input.type  = 'hidden';
    input.name  = 'csrf_token';
    input.value = meta.content;
    form.appendChild(input);
  }
});

// search autocomplete
(function initSearchAutocomplete() {
  const inputs = [
    { input: document.getElementById('search-desktop'), dropdown: document.getElementById('search-dropdown-desktop') },
    { input: document.getElementById('search-mobile'),  dropdown: document.getElementById('search-dropdown-mobile') },
  ].filter(s => s.input && s.dropdown);

  if (!inputs.length) return;

  const baseUrl = inputs[0].input.dataset.baseUrl || '';
  let timer;

  // esc() — escapa HTML para evitar XSS ao injetar dados do servidor em innerHTML
  function esc(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  function renderDropdown(dropdown, results) {
    if (!results.length) { dropdown.innerHTML = ''; dropdown.classList.remove('open'); return; }
    dropdown.innerHTML = results.map(r => `
      <a href="${baseUrl}/produto/${esc(r.slug)}" class="hx-search-item">
        <div class="hx-search-item-img">
          ${r.imagem
            ? `<img src="${esc(r.imagem)}" alt="" loading="lazy">`
            : `<i class="bi bi-image text-muted"></i>`}
        </div>
        <div class="hx-search-item-info">
          <span class="hx-search-item-title">${esc(r.titulo)}</span>
          <span class="hx-search-item-meta">${esc(r.categoria)} &middot; ${esc(r.preco)}€</span>
        </div>
      </a>`).join('');
    dropdown.classList.add('open');
  }

  function closeAll() {
    inputs.forEach(s => { s.dropdown.innerHTML = ''; s.dropdown.classList.remove('open'); });
  }

  inputs.forEach(({ input, dropdown }) => {
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { dropdown.innerHTML = ''; dropdown.classList.remove('open'); return; }
      timer = setTimeout(() => {
        fetch(`${baseUrl}/loja/sugestoes?q=${encodeURIComponent(q)}`)
          .then(r => r.json())
          .then(data => renderDropdown(dropdown, data))
          .catch(() => {});
      }, 280);
    });

    input.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(); });
  });

  document.addEventListener('click', e => {
    if (!e.target.closest('#search-wrap-desktop') && !e.target.closest('#search-wrap-mobile')) closeAll();
  });
})();

// aviso de cookies
// a escolha fica no cookie hx_cookies ("todos" ou "essenciais") durante 180 dias; o PHP também o lê
// (footer.php esconde o aviso, blog/post.php só mete o vídeo do YouTube/Vimeo com "todos")
(function () {
  const banner = document.getElementById('hx-cookies');
  let escolha  = (document.cookie.match(/(?:^|;\s*)hx_cookies=(todos|essenciais)(?:;|$)/) || [])[1] || null;

  // troca os avisos "este vídeo usa cookies de terceiros" pelos vídeos verdadeiros
  function carregarEmbeds() {
    document.querySelectorAll('[data-embed-src]').forEach(el => {
      const src = el.dataset.embedSrc;
      // só endereços do YouTube e do Vimeo — o PHP já os monta assim, isto é só uma segunda verificação
      if (!/^https:\/\/(www\.youtube\.com\/embed\/|player\.vimeo\.com\/video\/)[\w-]+$/.test(src)) return;
      const f = document.createElement('iframe');
      f.src   = src;
      f.title = el.dataset.embedTitulo || 'Vídeo';
      f.allowFullscreen = true;
      f.style.cssText   = 'position:absolute;top:0;left:0;width:100%;height:100%;border:0;';
      el.replaceChildren(f);
      el.removeAttribute('data-embed-src');
    });
  }

  function guardar(valor) {
    if (valor !== 'todos' && valor !== 'essenciais') return;
    const anterior = escolha;
    escolha = valor;
    document.cookie = 'hx_cookies=' + valor + '; Max-Age=15552000; Path=/; SameSite=Lax'
                    + (location.protocol === 'https:' ? '; Secure' : '');
    if (banner) banner.hidden = true;
    if (valor === 'todos') carregarEmbeds();
    else if (anterior === 'todos') location.reload(); // vídeos já carregados só desaparecem a recarregar a página
  }

  document.addEventListener('click', e => {
    const opcao = e.target.closest('[data-cookies]');
    if (opcao) { guardar(opcao.dataset.cookies); return; }
    if (e.target.closest('[data-cookies-aceitar-video]')) { guardar('todos'); return; }
    const abrir = e.target.closest('[data-cookies-abrir]');
    if (abrir && banner) {
      e.preventDefault();
      banner.hidden = false;
      banner.querySelector('[data-cookies]')?.focus();
    }
  });

  if (banner && !escolha) banner.hidden = false;
})();

// quantity input
// botões +/- que controlam um <input type="number">
// data-qty="CSS selector" aponta para o input; data-dir="+" ou "-"
document.addEventListener('click', e => {
  const btn = e.target.closest('[data-qty]');
  if (!btn) return;
  const input = document.querySelector(btn.dataset.qty);
  if (!input) return;
  const min = parseInt(input.min) || 1;
  const max = parseInt(input.max) || 9999;
  const cur = parseInt(input.value) || 1;
  const next = btn.dataset.dir === '+' ? Math.min(cur + 1, max) : Math.max(cur - 1, min);
  if (next === cur) {
    input.classList.remove('qty-limit');
    void input.offsetWidth; // força reflow para reiniciar a animação
    input.classList.add('qty-limit');
    input.addEventListener('animationend', () => input.classList.remove('qty-limit'), { once: true });
    return;
  }
  input.value = next;
  input.dispatchEvent(new Event('change'));
});

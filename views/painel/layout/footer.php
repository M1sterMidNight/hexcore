<?php
// ============================================================
// painel/layout/footer.php — fecha o shell do painel
// fecha os divs abertos no header.php e carrega os scripts
// ============================================================
?>
    </div><!-- /pnl-content -->
  </div><!-- /pnl-main -->
</div><!-- /pnl-wrapper -->

<!-- container de toasts para feedback das acções AJAX -->
<div id="toast-container" class="position-fixed bottom-0 end-0 p-3" style="z-index:9999;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/painel.js"></script>
<script src="<?= BASE_URL ?>/assets/js/validation.js"></script>
<?php if (!empty($extraJs)): foreach ($extraJs as $js): ?>
<!-- script inline injectado pelo controller — ex: dados do gráfico de vendas -->
<script><?= $js ?></script>
<?php endforeach; endif; ?>

<script>
// guarda e restaura a posição de scroll da sidebar entre navegações
(function(){
  const sidebar = document.querySelector('.pnl-sidebar');
  if (!sidebar) return;
  const saved = sessionStorage.getItem('sidebarScroll');
  if (saved) sidebar.scrollTop = parseInt(saved, 10);
  sidebar.addEventListener('click', function(e){
    if (e.target.closest('a[href]')) {
      sessionStorage.setItem('sidebarScroll', sidebar.scrollTop);
    }
  });
})();
</script>

<script>
// polling do badge de chat — actualiza a cada 12s em todas as páginas do painel
(function(){
  const badge = document.getElementById('chatNavBadge');
  if (!badge) return;
  // não faz polling se já estamos na página do chat (o SSE trata de tudo lá)
  if (window.location.pathname.includes('/painel/chat')) return;
  function update(){
    fetch(window.BASE_URL + '/painel/chat/nao-lidas', {credentials:'same-origin'})
      .then(r => r.ok ? r.json() : null)
      .then(data => {
        if (!data) return;
        const total = Object.values(data).reduce((s,n)=>s+(n|0), 0);
        if (total > 0){
          badge.textContent = Math.min(total, 99);
          badge.style.display = 'inline-flex';
        } else {
          badge.style.display = 'none';
        }
      })
      .catch(()=>{});
  }
  setInterval(update, 12000);
})();
</script>
</body>
</html>

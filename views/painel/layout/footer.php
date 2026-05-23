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
</body>
</html>

<?php
// ============================================================
// errors/manutencao.php — o que o público vê com o "Modo manutenção" ligado
// incluído pelo index.php com resposta 503; quem tem acesso ao painel não a vê
// ============================================================
$pageTitle = 'Em manutenção';
require BASE_PATH . '/views/layouts/header.php';
?>
<div class="container d-flex flex-column align-items-center justify-content-center text-center" style="min-height:60vh;gap:1.5rem;">
  <i class="bi bi-tools" style="font-size:4.5rem;color:var(--warning);line-height:1;"></i>
  <h2>Estamos em manutenção</h2>
  <p class="text-muted" style="max-width:460px;">A loja está temporariamente indisponível enquanto fazemos melhorias. Volta daqui a pouco.</p>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>

<?php
// ============================================================
// painel/reparacoes/detalhe.php — detalhe de uma reparação
// técnico preenche diagnóstico, orçamento, tracking e muda o estado
// variáveis: $reparacao (row com dados do cliente via JOIN)
// ============================================================
$pageTitle = 'Reparação #'.$reparacao['id']; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/reparacoes" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title">Reparação #<?= $reparacao['id'] ?></h1>
</div>

<div class="row g-3">
  <!-- coluna principal — dados do pedido + formulário de actualização -->
  <div class="col-12 col-lg-8">
    <!-- informações submetidas pelo cliente no formulário público de reparações -->
    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Informações do pedido</h5></div>
      <div class="p-4 row g-3">
        <div class="col-6 col-md-3"><p class="hx-label">Dispositivo</p><p><?= htmlspecialchars($reparacao['tipo_dispositivo']) ?></p></div>
        <div class="col-6 col-md-3"><p class="hx-label">Marca</p><p><?= htmlspecialchars($reparacao['marca']) ?></p></div>
        <div class="col-6 col-md-3"><p class="hx-label">Modelo</p><p><?= htmlspecialchars($reparacao['modelo'] ?? '—') ?></p></div>
        <div class="col-12"><p class="hx-label">Problema descrito</p><p class="text-muted"><?= nl2br(htmlspecialchars($reparacao['problema_descrito'])) ?></p></div>
      </div>
    </div>

    <!-- formulário que o técnico preenche ao longo do processo de reparação -->
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Atualizar reparação</h5></div>
      <form method="POST" action="<?= BASE_URL ?>/painel/reparacao/<?= $reparacao['id'] ?>/atualizar" class="p-3">
        <?= csrfInput() ?>
        <div class="row g-2">
          <div class="col-12 col-md-4">
            <label class="hx-label" for="status">Estado</label>
            <!-- estado actual já pré-seleccionado -->
            <select id="status" name="status" class="hx-input">
              <?php foreach ([
                'aguarda_equipamento' => 'A aguardar equipamento',
                'recebido'            => 'Recebido',
                'em_diagnostico'      => 'Em diagnóstico',
                'aguarda_aprovacao'   => 'Aguarda aprovação',
                'em_reparacao'        => 'Em reparação',
                'aguarda_pecas'       => 'Aguarda peças',
                'concluido'           => 'Concluído',
                'entregue'            => 'Entregue',
                'cancelado'           => 'Cancelado',
              ] as $val => $label): ?>
              <option value="<?= $val ?>" <?= $reparacao['status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-4">
            <label class="hx-label" for="orcamento">Orçamento (€)</label>
            <!-- o orçamento é definido aqui pelo técnico; o cliente vê-o na sua conta/reparacao_detalhe.php -->
            <input type="number" id="orcamento" name="orcamento" class="hx-input" step="0.01" min="0" autocomplete="off" value="<?= htmlspecialchars($reparacao['orcamento'] ?? '') ?>">
          </div>
          <div class="col-12 col-md-4">
            <label class="hx-label" for="tracking_devolucao">Tracking devolução</label>
            <!-- código de rastreamento da transportadora ao devolver o dispositivo reparado -->
            <input type="text" id="tracking_devolucao" name="tracking_devolucao" class="hx-input" maxlength="100" autocomplete="off" value="<?= htmlspecialchars($reparacao['tracking_devolucao'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="hx-label" for="diagnostico">Diagnóstico técnico</label>
            <!-- texto interno do técnico — visível ao cliente na sua conta -->
            <textarea id="diagnostico" name="diagnostico" class="hx-input" rows="4" maxlength="2000" data-counter style="resize:vertical;"><?= htmlspecialchars($reparacao['diagnostico'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-floppy"></i> Guardar</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- coluna lateral — info do cliente -->
  <div class="col-12 col-lg-4">
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Cliente</h5></div>
      <div class="p-3">
        <!-- cliente pode ser anónimo (pedido público sem conta) -->
        <p class="hx-label mb-0">Nome</p><p><?= htmlspecialchars($reparacao['cliente'] ?? 'Anónimo') ?></p>
        <?php if ($reparacao['email']): ?><p class="hx-label mb-0">Email</p><p><a href="mailto:<?= htmlspecialchars($reparacao['email']) ?>"><?= htmlspecialchars($reparacao['email']) ?></a></p><?php endif; ?>
        <p class="hx-label mb-0">Data entrada</p><p class="text-muted"><?= date('d/m/Y',strtotime($reparacao['data_entrada'])) ?></p>
      </div>
    </div>
  </div>
</div>

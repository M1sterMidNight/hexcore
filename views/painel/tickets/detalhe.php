<?php
// ============================================================
// painel/tickets/detalhe.php — detalhe de um ticket de suporte
// o admin/suporte lê a mensagem do cliente e responde aqui
// variáveis: $ticket (row com dados do utilizador via JOIN)
// ============================================================
$pageTitle = 'Ticket #'.$ticket['id']; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/tickets" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title">Ticket #<?= $ticket['id'] ?></h1>
  <?php
  // badge de estado no cabeçalho — mapa local repetido do index.php para não depender de variável global
  $sc=['aberto'=>'hx-badge-warning','em_analise'=>'hx-badge-accent','resolvido'=>'hx-badge-success','fechado'=>'hx-badge-success'];
  ?>
  <!-- ms-auto empurra o badge para a direita da topbar de página -->
  <span class="hx-badge ms-auto <?=$sc[$ticket['status']]??'hx-badge-muted'?>"><?= str_replace('_',' ',ucfirst($ticket['status'])) ?></span>
</div>

<div class="row g-3">
  <!-- coluna principal — mensagem do cliente + formulário de resposta -->
  <div class="col-12 col-lg-8">
    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Mensagem do cliente</h5></div>
      <div class="p-4">
        <p class="hx-label">Assunto</p><h5><?= htmlspecialchars($ticket['assunto']) ?></h5>
        <p class="hx-label mt-3">Descrição</p>
        <!-- nl2br para respeitar quebras de linha que o cliente escreveu no textarea -->
        <p class="text-muted"><?= nl2br(htmlspecialchars($ticket['descricao'])) ?></p>
      </div>
    </div>

    <!-- formulário de resposta — POST para PainelController::responderTicket() -->
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Responder</h5></div>
      <form method="POST" action="<?= BASE_URL ?>/painel/ticket/<?= $ticket['id'] ?>/responder" class="p-3">
        <?= csrfInput() ?>
        <div class="row g-2">
          <div class="col-12 col-md-4">
            <label class="hx-label" for="ticket-status">Estado</label>
            <select id="ticket-status" name="status" class="hx-input">
              <?php foreach (['aberto','em_analise','resolvido','fechado'] as $s): ?>
              <option value="<?=$s?>" <?=$ticket['status']===$s?'selected':''?>><?= str_replace('_',' ',ucfirst($s)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="hx-label" for="resposta">Resposta</label>
            <!-- pré-preenchida com a resposta anterior se já existir — permite editar sem perder o texto -->
            <textarea id="resposta" name="resposta" class="hx-input" rows="5" style="resize:vertical;"><?= htmlspecialchars($ticket['resposta'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-send"></i> Enviar resposta</button>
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
        <p class="hx-label mb-0">Nome</p><p><?= htmlspecialchars($ticket['cliente']) ?></p>
        <p class="hx-label mb-0">Email</p><p><a href="mailto:<?= htmlspecialchars($ticket['email']) ?>"><?= htmlspecialchars($ticket['email']) ?></a></p>
        <p class="hx-label mb-0">Aberto em</p><p class="text-muted"><?= date('d/m/Y H:i',strtotime($ticket['created_at'])) ?></p>
        <!-- última actualização só aparece se o ticket já tiver sido respondido/tratado -->
        <?php if ($ticket['resposta']): ?><p class="hx-label mb-0">Última atualização</p><p class="text-muted"><?= date('d/m/Y H:i',strtotime($ticket['updated_at'])) ?></p><?php endif; ?>
      </div>
    </div>
  </div>
</div>

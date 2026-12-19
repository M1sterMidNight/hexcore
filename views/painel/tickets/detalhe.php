<?php
// ============================================================
// painel/tickets/detalhe.php — detalhe de um ticket de suporte
// o admin/suporte lê a mensagem do cliente e responde aqui
// variáveis: $ticket (row com dados do utilizador via JOIN), $respostas (histórico, com notas internas)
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

    <!-- respostas já enviadas -->
    <?php foreach ($respostas as $resp): ?>
    <div class="pnl-card p-4 mb-3" style="border-left:3px solid var(<?= $resp['interna'] ? '--warning' : '--accent' ?>);">
      <p class="hx-label"><?= htmlspecialchars($resp['autor']) ?> · <?= date('d/m/Y H:i', strtotime($resp['created_at'])) ?><?= $resp['interna'] ? ' · nota interna' : '' ?></p>
      <div style="font-size:.9rem;line-height:1.7;"><?= $resp['mensagem'] ?></div>
    </div>
    <?php endforeach; ?>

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
            <label class="hx-label">Resposta</label>
            <!-- o Quill põe a barra de ferramentas antes do #ticket-quill-editor, por isso o estilo vai no invólucro -->
            <div class="ticket-editor">
              <div id="ticket-quill-editor"></div>
            </div>
            <input type="hidden" id="resposta" name="resposta">
            <small class="text-muted">Deixa em branco para mudar só o estado.</small>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-send"></i> Guardar</button>
          </div>
        </div>
      </form>
    </div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" integrity="sha384-cPa8kzsYWhqpAfWOLWYIw3V0BhPi/m3lrd8tBTPxr2NrYCHRVZ7xy1cEoRGOM/03" crossorigin="anonymous">
<style>
/* o Quill dá height:100% à caixa do texto; dentro de uma coluna do Bootstrap ela crescia por cima do botão Guardar */
.ticket-editor .ql-toolbar{border-color:var(--border)!important;background:var(--surface);border-radius:var(--radius) var(--radius) 0 0;}
.ticket-editor .ql-container{height:auto;background:var(--surface2);border-color:var(--border)!important;border-radius:0 0 var(--radius) var(--radius);font-size:.88rem;}
.ticket-editor .ql-editor{color:var(--text);min-height:120px;}
.ticket-editor .ql-stroke{stroke:var(--text-muted)!important;}
.ticket-editor .ql-fill{fill:var(--text-muted)!important;}
.ticket-editor .ql-picker-label{color:var(--text-muted)!important;}
</style>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js" integrity="sha384-QUJ+ckWz1M+a7w0UfG1sEn4pPrbQwSxGm/1TIPyioqXBrwuT9l4f9gdHWLDLbVWI" crossorigin="anonymous"></script>
<script>
(function(){
  var q = new Quill('#ticket-quill-editor',{theme:'snow',modules:{toolbar:[['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['clean']]}});

  document.getElementById('resposta').closest('form').addEventListener('submit',function(){
    document.getElementById('resposta').value = q.root.innerHTML;
  });
  var MAX_T = 5000;
  var cntT = document.createElement('small');
  cntT.className = 'hx-char-counter'; cntT.style.display = 'none';
  document.getElementById('ticket-quill-editor').insertAdjacentElement('afterend', cntT);
  function updT() { var l=Math.max(0,q.getLength()-1); cntT.textContent=l+' / '+MAX_T; cntT.className='hx-char-counter'+(l>=MAX_T?' hx-counter-danger':l>=MAX_T*.8?' hx-counter-warn':''); cntT.style.display=l>0?'block':'none'; }
  q.on('text-change', updT);
  q.root.addEventListener('focus', updT);
  q.root.addEventListener('blur', function(){ cntT.style.display='none'; });
})();
</script>
  </div>

  <!-- coluna lateral — info do cliente -->
  <div class="col-12 col-lg-4">
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Cliente</h5></div>
      <div class="p-3">
        <p class="hx-label mb-0">Nome</p><p><?= htmlspecialchars($ticket['cliente']) ?></p>
        <p class="hx-label mb-0">Email</p><p><a href="mailto:<?= htmlspecialchars($ticket['email']) ?>"><?= htmlspecialchars($ticket['email']) ?></a></p>
        <p class="hx-label mb-0">Tipo</p><p><?= htmlspecialchars(Ticket::TIPOS[$ticket['tipo']] ?? $ticket['tipo']) ?></p>
        <?php if ($ticket['encomenda_id']): ?>
        <!-- o link só aparece a quem pode abrir encomendas no painel -->
        <p class="hx-label mb-0">Encomenda</p>
        <p><?php if (temPermissao('encomendas.gerir')): ?><a href="<?= BASE_URL ?>/painel/encomenda/<?= (int)$ticket['encomenda_id'] ?>">#<?= (int)$ticket['encomenda_id'] ?></a><?php else: ?>#<?= (int)$ticket['encomenda_id'] ?><?php endif; ?></p>
        <?php endif; ?>
        <p class="hx-label mb-0">Aberto em</p><p class="text-muted"><?= date('d/m/Y H:i',strtotime($ticket['created_at'])) ?></p>
        <!-- última actualização só aparece se o ticket já tiver sido respondido/tratado -->
        <?php if ($respostas): ?><p class="hx-label mb-0">Última atualização</p><p class="text-muted"><?= date('d/m/Y H:i',strtotime($ticket['updated_at'])) ?></p><?php endif; ?>
      </div>
    </div>
  </div>
</div>

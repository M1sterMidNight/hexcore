<?php
$pageTitle = 'Mensagem #' . $mensagem['id'];
require BASE_PATH . '/views/painel/layout/header.php'; ?>

<div class="pnl-page-header d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/mensagens" class="btn-hex btn-hex-ghost" style="padding:.35rem .8rem;font-size:.82rem;">
    <i class="bi bi-arrow-left"></i> Mensagens
  </a>
  <div>
    <h1 class="pnl-page-title" style="margin:0;">Mensagem #<?= $mensagem['id'] ?></h1>
  </div>
  <span class="hx-badge <?= $mensagem['status'] === 'nova' ? 'hx-badge-accent' : 'hx-badge-success' ?> ms-auto">
    <?= $mensagem['status'] === 'nova' ? 'Nova' : 'Respondida' ?>
  </span>
</div>

<?php foreach (getFlash() as $f): ?>
  <div class="hx-alert hx-alert-<?= $f['type'] ?> mb-3"><?= $f['msg'] ?></div>
<?php endforeach; ?>

<!-- Dados do remetente -->
<div class="hx-card p-4 mb-4">
  <div class="row g-3" style="font-size:.88rem;">
    <div class="col-6 col-md-3">
      <p class="hx-label mb-1">Nome</p>
      <p style="margin:0;font-weight:600;"><?= htmlspecialchars($mensagem['nome']) ?></p>
    </div>
    <div class="col-6 col-md-3">
      <p class="hx-label mb-1">Email</p>
      <a href="mailto:<?= htmlspecialchars($mensagem['email']) ?>" style="font-size:.88rem;"><?= htmlspecialchars($mensagem['email']) ?></a>
    </div>
    <div class="col-6 col-md-3">
      <p class="hx-label mb-1">Assunto</p>
      <p style="margin:0;"><?= htmlspecialchars($mensagem['assunto']) ?></p>
    </div>
    <div class="col-6 col-md-3">
      <p class="hx-label mb-1">Recebida em</p>
      <p style="margin:0;"><?= date('d/m/Y \à\s H:i', strtotime($mensagem['created_at'])) ?></p>
    </div>
    <?php if ($mensagem['user_id']): ?>
    <div class="col-12">
      <p class="hx-label mb-1">Utilizador</p>
      <a href="<?= BASE_URL ?>/painel/utilizadores/<?= $mensagem['user_id'] ?>" style="font-size:.88rem;">
        <i class="bi bi-person-fill"></i> <?= htmlspecialchars($mensagem['user_nome'] ?? '') ?> — ver perfil
      </a>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Mensagem original -->
<div class="hx-card p-4 mb-4">
  <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Mensagem</h6>
  <p style="white-space:pre-wrap;font-size:.9rem;line-height:1.7;margin:0;"><?= htmlspecialchars($mensagem['mensagem']) ?></p>
</div>

<!-- Resposta já enviada -->
<?php if ($mensagem['status'] === 'respondida'): ?>
<div class="hx-card p-4 mb-4" style="border-left:3px solid var(--success);">
  <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:.5rem;color:var(--success);">
    <i class="bi bi-check-circle-fill"></i> Resposta enviada em <?= date('d/m/Y \à\s H:i', strtotime($mensagem['respondido_em'])) ?>
  </h6>
  <div style="font-size:.9rem;line-height:1.7;"><?= $mensagem['resposta'] ?></div>
</div>
<?php endif; ?>

<!-- Formulário de resposta -->
<?php if ($mensagem['status'] === 'nova'): ?>
<div class="hx-card p-4">
  <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Responder</h6>
  <form method="POST" action="<?= BASE_URL ?>/painel/mensagens/<?= $mensagem['id'] ?>/responder">
    <?= csrfInput() ?>
    <div class="hx-alert mb-3" style="background:rgba(0,229,255,.07);border:1px solid var(--accent-dim);border-radius:8px;padding:.7rem 1rem;font-size:.82rem;color:var(--text-dim);">
      <i class="bi bi-info-circle" style="color:var(--accent);"></i>
      O email começa automaticamente com <strong style="color:var(--text);">"Olá <?= htmlspecialchars($mensagem['nome']) ?>,"</strong> — começa a tua mensagem a seguir a isso, sem repetires a saudação.
    </div>
    <div class="hx-form-group mb-3">
      <label class="hx-label">Resposta para <strong><?= htmlspecialchars($mensagem['nome']) ?></strong> (<?= htmlspecialchars($mensagem['email']) ?>)</label>
      <!-- o Quill põe a barra de ferramentas antes do #msg-quill-editor, por isso o estilo vai no invólucro -->
      <div class="msg-editor">
        <div id="msg-quill-editor"></div>
      </div>
      <input type="hidden" id="resposta" name="resposta" required>
    </div>
    <div class="d-flex gap-2 align-items-center">
      <button type="submit" class="btn-hex btn-hex-primary">
        <i class="bi bi-send-fill"></i> Enviar resposta por email
      </button>
      <span style="font-size:.78rem;color:var(--text-muted);">A resposta será enviada para <?= htmlspecialchars($mensagem['email']) ?></span>
    </div>
  </form>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" integrity="sha384-cPa8kzsYWhqpAfWOLWYIw3V0BhPi/m3lrd8tBTPxr2NrYCHRVZ7xy1cEoRGOM/03" crossorigin="anonymous">
<style>
.msg-editor .ql-toolbar{border-color:var(--border)!important;background:var(--surface);border-radius:var(--radius) var(--radius) 0 0;}
.msg-editor .ql-container{height:auto;background:var(--surface2);border-color:var(--border)!important;border-radius:0 0 var(--radius) var(--radius);font-size:.88rem;}
.msg-editor .ql-editor{color:var(--text);min-height:140px;}
.msg-editor .ql-editor.ql-blank::before{color:var(--text-dim);}
.msg-editor .ql-stroke{stroke:var(--text-muted)!important;}
.msg-editor .ql-fill{fill:var(--text-muted)!important;}
.msg-editor .ql-picker-label{color:var(--text-muted)!important;}
</style>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js" integrity="sha384-QUJ+ckWz1M+a7w0UfG1sEn4pPrbQwSxGm/1TIPyioqXBrwuT9l4f9gdHWLDLbVWI" crossorigin="anonymous"></script>
<script>
(function(){
  var q = new Quill('#msg-quill-editor',{
    theme:'snow',
    placeholder:'Escreve a tua resposta aqui...',
    modules:{toolbar:[['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['clean']]}
  });
  document.getElementById('resposta').closest('form').addEventListener('submit',function(e){
    var html = q.root.innerHTML;
    if(q.getText().trim()===''){e.preventDefault();return;}
    document.getElementById('resposta').value = html;
  });
  var MAX_M = 5000;
  var cntM = document.createElement('small');
  cntM.className = 'hx-char-counter'; cntM.style.display = 'none';
  document.getElementById('msg-quill-editor').insertAdjacentElement('afterend', cntM);
  function updM() { var l=Math.max(0,q.getLength()-1); cntM.textContent=l+' / '+MAX_M; cntM.className='hx-char-counter'+(l>=MAX_M?' hx-counter-danger':l>=MAX_M*.8?' hx-counter-warn':''); cntM.style.display=l>0?'block':'none'; }
  q.on('text-change', updM);
  q.root.addEventListener('focus', updM);
  q.root.addEventListener('blur', function(){ cntM.style.display='none'; });
})();
</script>
<?php endif; ?>

<?php require BASE_PATH . '/views/painel/layout/footer.php'; ?>

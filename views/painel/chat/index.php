<?php
// ============================================================
// painel/chat/index.php — chat interno entre departamentos
// variáveis: $canal, $canais, $mensagens, $unread,
//            $departamentos, $deptMap
// ============================================================
$pageTitle = 'Chat Interno';

$deptNomes = [DEPT_MARKETING=>'Marketing', DEPT_VENDAS=>'Vendas', DEPT_ARMAZEM=>'Armazém', DEPT_TECNICO=>'Técnico'];
$canalNome = $canal === 'geral' ? 'Canal Geral' : ($deptNomes[(int)substr($canal, 5)] ?? $canal);

// canais para os quais o utilizador pode enviar (todos os canais existentes)
$todosCanaisEnvio = ['geral' => 'Canal Geral'];
foreach ($deptNomes as $did => $dn) $todosCanaisEnvio['dept_'.$did] = $dn;
?>
<style>
.chat-wrap{display:flex;height:calc(100vh - 178px);min-height:420px}
.chat-sidebar{width:210px;flex-shrink:0;border-right:1px solid var(--border);display:flex;flex-direction:column;overflow:hidden}
.chat-sidebar-inner{overflow-y:auto;flex:1;padding:.4rem}
.chat-label{font-size:.68rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;padding:.5rem .4rem .2rem}
.chat-canal-link{display:flex;align-items:center;gap:.55rem;padding:.48rem .65rem;cursor:pointer;border-radius:6px;margin:.1rem 0;text-decoration:none;color:var(--text);font-size:.86rem;transition:background .13s}
.chat-canal-link:hover{background:rgba(255,255,255,.05);color:var(--text)}
.chat-canal-link.active{background:rgba(0,229,255,.12);color:var(--accent);font-weight:600}
.chat-badge{background:var(--accent);color:#000;border-radius:50%;min-width:18px;height:18px;font-size:.63rem;font-weight:700;display:flex;align-items:center;justify-content:center;margin-left:auto;flex-shrink:0;padding:0 3px}
.chat-main{flex:1;display:flex;flex-direction:column;overflow:hidden;min-width:0}
.chat-topbar{padding:.6rem 1rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.65rem;flex-shrink:0}
.chat-topbar-name{font-weight:600;font-size:.95rem}
.chat-msgs{flex:1;overflow-y:auto;padding:.75rem 1rem;display:flex;flex-direction:column;gap:.05rem}
.chat-day-sep{text-align:center;position:relative;margin:.65rem 0;flex-shrink:0}
.chat-day-sep span{font-size:.7rem;color:var(--text-dim,#555);background:var(--bg,#0d0d0d);padding:0 .6rem;position:relative;z-index:1}
.chat-day-sep::before{content:'';position:absolute;top:50%;left:0;right:0;height:1px;background:var(--border)}
.chat-msg{display:flex;gap:.6rem;padding:.15rem 0;align-items:flex-start}
.chat-msg.mine{flex-direction:row-reverse}
.chat-msg-av{width:32px;height:32px;border-radius:50%;object-fit:cover;flex-shrink:0;font-size:.68rem;font-weight:700;display:flex;align-items:center;justify-content:center}
.chat-msg-body{max-width:72%;min-width:0}
.chat-msg.mine .chat-msg-body{align-items:flex-end;display:flex;flex-direction:column}
.chat-msg-meta{display:flex;align-items:baseline;gap:.45rem;margin-bottom:.1rem;flex-wrap:wrap}
.chat-msg.mine .chat-msg-meta{flex-direction:row-reverse}
.chat-msg-nome{font-size:.78rem;font-weight:600}
.chat-msg-dept{font-size:.7rem;color:var(--text-muted)}
.chat-msg-time{font-size:.68rem;color:var(--text-dim,#555)}
.chat-msg-bubble{background:var(--surface2);border-radius:12px 12px 12px 3px;padding:.45rem .75rem;font-size:.875rem;word-break:break-word;white-space:pre-wrap;line-height:1.55;display:inline-block;max-width:100%;border:1px solid var(--border)}
.chat-msg.mine .chat-msg-bubble{background:rgba(0,229,255,.13);border-radius:12px 12px 3px 12px}
.chat-msg-crossdept{font-size:.68rem;color:var(--warning);margin-bottom:.15rem}
.chat-load-more{text-align:center;padding:.3rem 0;flex-shrink:0}
.chat-load-more button{font-size:.73rem;background:none;border:1px solid var(--border);border-radius:6px;color:var(--text-muted);padding:.2rem .8rem;cursor:pointer;transition:color .15s}
.chat-load-more button:hover{color:var(--text)}
.chat-input-wrap{border-top:1px solid var(--border);padding:.65rem 1rem;flex-shrink:0}
.chat-destino-row{display:flex;align-items:center;gap:.5rem;margin-bottom:.45rem;flex-wrap:wrap}
.chat-destino-btn{font-size:.72rem;padding:.18rem .55rem;border-radius:20px;border:1px solid var(--border);background:none;color:var(--text-muted);cursor:pointer;transition:all .15s;white-space:nowrap}
.chat-destino-btn:hover{color:var(--text);border-color:var(--text-muted)}
.chat-destino-btn.active{background:rgba(0,229,255,.15);border-color:var(--accent);color:var(--accent);font-weight:600}
.chat-input-row{display:flex;gap:.5rem;align-items:flex-end}
.chat-textarea{flex:1;background:var(--surface);border:1px solid var(--border);color:var(--text);border-radius:8px;padding:.5rem .75rem;font-size:.875rem;resize:none;min-height:38px;max-height:120px;font-family:inherit;transition:border-color .15s}
.chat-textarea:focus{outline:none;border-color:var(--accent)}
.chat-hint{font-size:.68rem;color:var(--text-dim,#555);margin-top:.3rem}
</style>

<div class="pnl-card" style="padding:0;overflow:hidden;">
  <div class="chat-wrap">

    <!-- sidebar: lista de canais -->
    <div class="chat-sidebar">
      <div class="chat-sidebar-inner">
        <div class="chat-label">Os meus canais</div>
        <?php foreach ($canais as $c):
          $cn   = $c === 'geral' ? 'Canal Geral' : ($deptNomes[(int)substr($c,5)] ?? $c);
          $icon = $c === 'geral' ? 'hash' : 'people';
          $nr   = $unread[$c] ?? 0;
        ?>
        <a href="<?= BASE_URL ?>/painel/chat?canal=<?= urlencode($c) ?>" class="chat-canal-link <?= $canal===$c?'active':'' ?>">
          <i class="bi bi-<?= $icon ?>"></i>
          <?= htmlspecialchars($cn) ?>
          <?php if ($nr > 0): ?>
          <span class="chat-badge"><?= min($nr,99) ?></span>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>

        <?php
        // departamentos para os quais NÃO tenho canal visível (apenas destino de envio)
        // usam JS para pré-selecionar o destino no input sem navegar para outro URL
        $deptsExtras = [];
        foreach ($deptNomes as $did => $dn) {
            if (!in_array('dept_'.$did, $canais, true)) $deptsExtras[$did] = $dn;
        }
        if ($deptsExtras): ?>
        <div class="chat-label" style="margin-top:.4rem;">Enviar para</div>
        <?php foreach ($deptsExtras as $did => $dn):
          $dc = 'dept_'.$did;
        ?>
        <a href="javascript:void(0)" onclick="setCanalDestino('<?= htmlspecialchars($dc) ?>')"
           class="chat-canal-link" style="color:var(--text-muted);" id="sidebar-<?= htmlspecialchars($dc) ?>">
          <i class="bi bi-arrow-right-circle"></i>
          <?= htmlspecialchars($dn) ?>
        </a>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- área principal do chat -->
    <div class="chat-main">
      <div class="chat-topbar">
        <i class="bi bi-<?= $canal==='geral'?'hash':'people' ?>" style="color:var(--accent);"></i>
        <span class="chat-topbar-name"><?= htmlspecialchars($canalNome) ?></span>
        <?php if ($canal !== 'geral' && !in_array($canal, $canais, true)): ?>
        <span style="font-size:.72rem;background:rgba(255,152,0,.15);color:var(--warning);border-radius:20px;padding:.15rem .6rem;"><i class="bi bi-arrow-up-right"></i> Envio externo</span>
        <?php endif; ?>
      </div>

      <div class="chat-msgs" id="chatMsgs">
        <div class="chat-load-more" id="chatLoadMore" style="display:none">
          <button onclick="loadMore()">Carregar mensagens anteriores</button>
        </div>
        <div id="chatEmpty" style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;color:var(--text-muted);padding:2rem;text-align:center;">
          <i class="bi bi-chat-dots" style="font-size:2.5rem;opacity:.3;margin-bottom:.6rem;"></i>
          <p style="font-size:.88rem;">Sem mensagens ainda.<br>Começa a conversa!</p>
        </div>
      </div>

      <div class="chat-input-wrap">
        <!-- botões de destino -->
        <div class="chat-destino-row" id="chatDestinoRow">
          <span style="font-size:.72rem;color:var(--text-muted);">Para:</span>
          <?php foreach ($todosCanaisEnvio as $dc => $dn): ?>
          <button class="chat-destino-btn <?= $dc===$canal?'active':'' ?>"
                  data-canal="<?= htmlspecialchars($dc) ?>"
                  onclick="setDestino(this)">
            <?= htmlspecialchars($dc==='geral'?'Geral':$dn) ?>
          </button>
          <?php endforeach; ?>
        </div>
        <div class="chat-input-row">
          <textarea id="chatInput" class="chat-textarea" placeholder="Escreve uma mensagem…" rows="1"
            onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMsg();}"></textarea>
          <button class="btn-hex btn-hex-primary" style="padding:.45rem 1rem;flex-shrink:0;" onclick="sendMsg()">
            <i class="bi bi-send"></i>
          </button>
        </div>
        <div class="chat-hint">Enter para enviar &nbsp;·&nbsp; Shift+Enter para nova linha</div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
const CANAL   = <?= json_encode($canal) ?>;
const CANAIS  = <?= json_encode($canais) ?>;
const ME_ID   = <?= (int)currentUserId() ?>;
const DEPT_MAP= <?= json_encode((object)$deptMap, JSON_UNESCAPED_UNICODE) ?>;
const DEPT_NOMES = <?= json_encode((object)$deptNomes, JSON_UNESCAPED_UNICODE) ?>;
const MSGS_INIT  = <?= json_encode($mensagens, JSON_UNESCAPED_UNICODE) ?>;
const CSRF    = document.querySelector('meta[name="csrf-token"]').content;

let lastId    = 0;
let oldestId  = Infinity;
let destino   = CANAL;
let sending   = false;
let es;

// ---- helpers ----

function escHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function fmtTime(ts){
  const d   = new Date(ts.replace(' ','T'));
  const now = new Date();
  const h   = String(d.getHours()).padStart(2,'0');
  const m   = String(d.getMinutes()).padStart(2,'0');
  const sameDay = d.toDateString() === now.toDateString();
  if (sameDay) return h+':'+m;
  const diff = Math.floor((now - d) / 86400000);
  const days = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
  if (diff < 7) return days[d.getDay()]+' '+h+':'+m;
  return String(d.getDate()).padStart(2,'0')+'/'+String(d.getMonth()+1).padStart(2,'0')+' '+h+':'+m;
}

function roleLabel(role, deptId){
  if (role==='admin')         return 'Admin';
  if (role==='gerente_geral') return 'Gerente Geral';
  const dn = DEPT_MAP[deptId] || '';
  if (role==='gerente')       return dn ? 'Gerente · '+dn : 'Gerente';
  return dn;
}

function buildMsg(m){
  const isMe    = m.uid == ME_ID;
  // cross-dept: mensagem vinda de um dept diferente do canal onde está publicada
  const chanDept = CANAL.startsWith('dept_') ? parseInt(CANAL.replace('dept_','')) : 0;
  const isCross = chanDept > 0 && m.dept_origem && m.dept_origem != chanDept;
  const crossHtml = isCross
    ? '<div class="chat-msg-crossdept"><i class="bi bi-arrow-up-right"></i> de '+escHtml(DEPT_MAP[m.dept_origem]||'outro dept.')+'</div>'
    : '';
  const initials = m.nome.substring(0,2).toUpperCase();
  const bgColor  = isMe ? 'var(--accent)' : 'rgba(255,255,255,.12)';
  const fgColor  = isMe ? '#000' : 'var(--text)';
  const avHtml   = m.imagem
    ? '<img src="'+window.BASE_URL+'/uploads/'+escHtml(m.imagem)+'" class="chat-msg-av">'
    : '<div class="chat-msg-av" style="background:'+bgColor+';color:'+fgColor+';">'+initials+'</div>';
  const rl = roleLabel(m.role, m.departamento_id);
  const content = escHtml(m.conteudo).replace(/\n/g,'<br>');
  return '<div class="chat-msg'+(isMe?' mine':'')+'" data-id="'+m.id+'">'
    + avHtml
    + '<div class="chat-msg-body">'
    + crossHtml
    + '<div class="chat-msg-meta">'
    + '<span class="chat-msg-nome">'+escHtml(m.nome)+'</span>'
    + (rl?'<span class="chat-msg-dept">'+escHtml(rl)+'</span>':'')
    + '<span class="chat-msg-time">'+fmtTime(m.created_at)+'</span>'
    + '</div>'
    + '<div class="chat-msg-bubble">'+content+'</div>'
    + '</div></div>';
}

function appendMsg(m, prepend){
  const el = document.getElementById('chatMsgs');
  document.getElementById('chatEmpty').style.display = 'none';
  const html = buildMsg(m);
  if (prepend){
    const ref = document.getElementById('chatLoadMore');
    ref.insertAdjacentHTML('afterend', html);
  } else {
    el.insertAdjacentHTML('beforeend', html);
  }
}

function scrollBottom(){ const el=document.getElementById('chatMsgs'); el.scrollTop=el.scrollHeight; }

function markRead(id){
  const fd=new FormData(); fd.append('csrf_token',CSRF); fd.append('canal',CANAL); fd.append('last_id',id);
  fetch(window.BASE_URL+'/painel/chat/marcar-lida',{method:'POST',body:fd});
}

// ---- destino ----
window.setDestino = function(btn){
  document.querySelectorAll('.chat-destino-btn').forEach(b=>b.classList.remove('active'));
  btn.classList.add('active');
  destino = btn.dataset.canal;
};

// chamado pelos links "Enviar para" da sidebar — pré-seleciona o destino e foca o input
window.setCanalDestino = function(canal){
  const btn = document.querySelector('.chat-destino-btn[data-canal="'+canal+'"]');
  if (btn){ setDestino(btn); }
  document.getElementById('chatInput').focus();
  // destaca visualmente o link da sidebar
  document.querySelectorAll('[id^="sidebar-"]').forEach(el=>el.style.color='');
  const sideEl = document.getElementById('sidebar-'+canal);
  if (sideEl) sideEl.style.color = 'var(--accent)';
};

// ---- enviar ----
window.sendMsg = async function(){
  if (sending) return;
  const input = document.getElementById('chatInput');
  const txt   = input.value.trim();
  if (!txt) return;
  sending = true;
  input.disabled = true;
  const fd = new FormData();
  fd.append('csrf_token', CSRF); fd.append('canal', destino); fd.append('conteudo', txt);
  try {
    const r = await fetch(window.BASE_URL+'/painel/chat/enviar',{method:'POST',body:fd});
    const d = await r.json();
    if (d.ok){
      input.value=''; input.style.height='auto';
      if (destino === CANAL){
        // mesmo canal: mostra imediatamente sem esperar pelo SSE
        lastId = d.msg.id;
        appendMsg(d.msg, false);
        scrollBottom();
      } else {
        // cross-dept: mostra a mensagem enviada no canal atual com label de destino
        const dname = DEPT_NOMES[destino.replace('dept_','')] || destino;
        lastId = d.msg.id;
        // injeta label de destino temporariamente no objeto da mensagem para o buildMsg mostrar
        const msgComLabel = Object.assign({}, d.msg, {_crossDestino: dname});
        const el = document.getElementById('chatMsgs');
        document.getElementById('chatEmpty').style.display = 'none';
        const wrapper = document.createElement('div');
        wrapper.innerHTML = buildMsg(d.msg);
        // adiciona label "enviado para X" por baixo da bolha
        const label = document.createElement('div');
        label.style.cssText = 'font-size:.68rem;color:var(--accent);text-align:right;margin-top:.1rem;padding-right:.2rem;';
        label.innerHTML = '<i class="bi bi-arrow-up-right"></i> enviado para ' + escHtml(dname);
        const body = wrapper.querySelector('.chat-msg-body');
        if (body) body.appendChild(label);
        el.appendChild(wrapper.firstChild);
        scrollBottom();
        // volta a selecionar o canal actual como destino
        const btnAtual = document.querySelector('.chat-destino-btn[data-canal="'+CANAL+'"]');
        if (btnAtual) setDestino(btnAtual);
      }
    } else {
      alert('Erro: '+(d.err||'Tenta novamente.'));
    }
  } finally {
    sending=false; input.disabled=false; input.focus();
  }
};

// ---- load more (histórico) ----
window.loadMore = async function(){
  const btn = document.querySelector('#chatLoadMore button');
  btn.disabled=true; btn.textContent='A carregar…';
  const r = await fetch(window.BASE_URL+'/painel/chat/historico?canal='+encodeURIComponent(CANAL)+'&before='+oldestId);
  const d = await r.json();
  if (d.ok && d.msgs.length>0){
    const el = document.getElementById('chatMsgs');
    const sh = el.scrollHeight;
    d.msgs.forEach(m=>appendMsg(m,true));
    oldestId = d.msgs[0].id;
    el.scrollTop += el.scrollHeight - sh;
    if (d.msgs.length<30) document.getElementById('chatLoadMore').style.display='none';
  } else {
    document.getElementById('chatLoadMore').style.display='none';
  }
  btn.disabled=false; btn.textContent='Carregar mensagens anteriores';
};

// ---- SSE ----
function startSSE(){
  es = new EventSource(window.BASE_URL+'/painel/chat/sse?canal='+encodeURIComponent(CANAL)+'&since='+lastId);
  es.onmessage = function(e){
    const m = JSON.parse(e.data);
    if (m.id > lastId){
      lastId = m.id;
      const el = document.getElementById('chatMsgs');
      const atBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 60;
      appendMsg(m, false);
      if (atBottom || m.uid == ME_ID) scrollBottom();
      if (document.hasFocus()) markRead(m.id);
    }
  };
  es.onerror = function(){ es.close(); setTimeout(startSSE, 5000); };
}

// ---- auto-resize textarea ----
document.getElementById('chatInput').addEventListener('input', function(){
  this.style.height='auto';
  this.style.height=Math.min(this.scrollHeight,120)+'px';
});

// ---- init ----
if (MSGS_INIT.length > 0){
  document.getElementById('chatEmpty').style.display='none';
  MSGS_INIT.forEach(m=>appendMsg(m,false));
  lastId   = MSGS_INIT[MSGS_INIT.length-1].id;
  oldestId = MSGS_INIT[0].id;
  if (MSGS_INIT.length >= 50) document.getElementById('chatLoadMore').style.display='block';
  scrollBottom();
  markRead(lastId);
}

startSSE();

document.addEventListener('visibilitychange', function(){
  if (!document.hidden && lastId>0) markRead(lastId);
});
})();
</script>
<style>
@keyframes fadeOut{0%{opacity:1}70%{opacity:1}100%{opacity:0}}
</style>

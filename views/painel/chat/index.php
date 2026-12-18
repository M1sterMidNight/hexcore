<?php
// ============================================================
// painel/chat/index.php — chat interno entre departamentos
// variáveis: $canal (o canal aberto), $canais (codigo => canal, ver models/ChatCanal.php),
//            $mensagens, $unread (codigo => por ler), $departamentos, $deptMap
// ============================================================
$pageTitle = 'Chat Interno';

$canalIsCross = $canal['tipo'] === 'partilhado';
$canalDept    = $canal['tipo'] === 'departamento' ? array_key_first($canal['departamentos']) : 0;

// separa os canais por tipo para a sidebar
$canaisCross    = array_filter($canais, fn($c) => $c['tipo'] === 'partilhado');
$canaisProprios = array_diff_key($canais, $canaisCross);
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
.chat-typing{font-size:.72rem;color:var(--text-muted);height:1.1rem;padding:.1rem 0 0;font-style:italic}
.chat-msg.grouped .chat-msg-av{visibility:hidden}
.chat-msg.grouped .chat-msg-meta{display:none}
.chat-msg.grouped{padding:.04rem 0}
</style>

<div class="pnl-card" style="padding:0;overflow:hidden;">
  <div class="chat-wrap">

    <!-- sidebar: lista de canais -->
    <div class="chat-sidebar">
      <div class="chat-sidebar-inner">

        <div class="chat-label">Os meus canais</div>
        <?php
        foreach ($canaisProprios as $cod => $c):
          $icon = $c['tipo'] === 'geral' ? 'hash' : 'people-fill';
          $nr   = $unread[$cod] ?? 0;
        ?>
        <a href="<?= BASE_URL ?>/painel/chat?canal=<?= urlencode($cod) ?>" class="chat-canal-link <?= $canal['codigo']===$cod?'active':'' ?>">
          <i class="bi bi-<?= $icon ?>"></i>
          <?= htmlspecialchars($c['nome']) ?>
          <?php if ($nr > 0): ?><span class="chat-badge"><?= min($nr,99) ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>

        <?php if ($canaisCross): ?>
        <div class="chat-label" style="margin-top:.5rem;">Entre departamentos</div>
        <?php foreach ($canaisCross as $cod => $c):
          $nr = $unread[$cod] ?? 0;
        ?>
        <a href="<?= BASE_URL ?>/painel/chat?canal=<?= urlencode($cod) ?>" class="chat-canal-link <?= $canal['codigo']===$cod?'active':'' ?>">
          <i class="bi bi-arrow-left-right"></i>
          <?= htmlspecialchars($c['nome']) ?>
          <?php if ($nr > 0): ?><span class="chat-badge"><?= min($nr,99) ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

      </div>
    </div>

    <!-- área principal do chat -->
    <div class="chat-main">
      <div class="chat-topbar">
        <?php
        $topIcon = $canal['tipo'] === 'geral' ? 'hash' : ($canalIsCross ? 'arrow-left-right' : 'people-fill');
        ?>
        <i class="bi bi-<?= $topIcon ?>" style="color:var(--accent);"></i>
        <span class="chat-topbar-name"><?= htmlspecialchars($canal['nome']) ?></span>
        <?php if ($canalIsCross): ?>
        <span style="font-size:.72rem;background:rgba(0,229,255,.08);color:var(--accent);border-radius:20px;padding:.15rem .65rem;">canal partilhado</span>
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

      <div class="chat-typing" id="chatTyping" style="padding:.2rem 1rem 0;"></div>
      <div class="chat-input-wrap">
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
const CANAL      = <?= json_encode($canal['codigo']) ?>;
const CANAL_DEPT = <?= (int)$canalDept ?>; // departamento dono do canal; 0 no geral e nos partilhados
const ME_ID      = <?= (int)currentUserId() ?>;
const DEPT_MAP   = <?= json_encode((object)$deptMap, JSON_UNESCAPED_UNICODE) ?>;
const MSGS_INIT  = <?= json_encode($mensagens, JSON_UNESCAPED_UNICODE) ?>;
const CSRF       = document.querySelector('meta[name="csrf-token"]').content;

let lastId   = 0;
let oldestId = Infinity;
let sending  = false;
let lastRenderedMsg = null; // para agrupamento

// ---- helpers ----

function escHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function fmtTime(ts){
  const d   = new Date(ts.replace(' ','T'));
  const now = new Date();
  const h   = String(d.getHours()).padStart(2,'0');
  const m   = String(d.getMinutes()).padStart(2,'0');
  if (d.toDateString() === now.toDateString()) return h+':'+m;
  const diff = Math.floor((now - d) / 86400000);
  const days = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
  if (diff < 7) return days[d.getDay()]+' '+h+':'+m;
  return String(d.getDate()).padStart(2,'0')+'/'+String(d.getMonth()+1).padStart(2,'0')+' '+h+':'+m;
}

// num canal de departamento, assinala quem escreve a partir de outro departamento
function deOutroDept(m){
  return CANAL_DEPT > 0 && m.departamento_id > 0 && m.departamento_id != CANAL_DEPT;
}

function roleLabel(roleNome, deptId){
  return [roleNome, DEPT_MAP[deptId]].filter(Boolean).join(' · ');
}

// agrupamento: mesma pessoa dentro de 5 minutos e sem cross-dept
function isGrouped(m, prev){
  if (!prev) return false;
  if (m.uid != prev.uid) return false;
  if (deOutroDept(m)) return false;
  const diff = new Date(m.created_at.replace(' ','T')) - new Date(prev.created_at.replace(' ','T'));
  return diff < 5 * 60 * 1000;
}

function buildMsg(m, grouped){
  const isMe     = m.uid == ME_ID;
  const crossHtml = deOutroDept(m)
    ? '<div class="chat-msg-crossdept"><i class="bi bi-arrow-up-right"></i> de '+escHtml(DEPT_MAP[m.departamento_id]||'outro dept.')+'</div>'
    : '';
  const initials = m.nome.substring(0,2).toUpperCase();
  const bgColor  = isMe ? 'var(--accent)' : 'rgba(255,255,255,.12)';
  const fgColor  = isMe ? '#000' : 'var(--text)';
  const avHtml   = m.imagem
    ? '<img src="'+window.BASE_URL+'/uploads/'+escHtml(m.imagem)+'" class="chat-msg-av" title="'+escHtml(m.nome)+'">'
    : '<div class="chat-msg-av" style="background:'+bgColor+';color:'+fgColor+';" title="'+escHtml(m.nome)+'">'+initials+'</div>';
  const rl      = roleLabel(m.role_nome, m.departamento_id);
  const content = escHtml(m.conteudo).replace(/\n/g,'<br>');
  const metaHtml = '<div class="chat-msg-meta">'
    + '<span class="chat-msg-nome">'+escHtml(m.nome)+'</span>'
    + (rl?'<span class="chat-msg-dept">'+escHtml(rl)+'</span>':'')
    + '<span class="chat-msg-time">'+fmtTime(m.created_at)+'</span>'
    + '</div>';
  return '<div class="chat-msg'+(isMe?' mine':'')+(grouped?' grouped':'')+'" data-id="'+m.id+'" data-uid="'+m.uid+'" data-ts="'+escHtml(m.created_at)+'" data-dept="'+(m.departamento_id||0)+'">'
    + avHtml
    + '<div class="chat-msg-body">'
    + crossHtml
    + (grouped ? '' : metaHtml)
    + '<div class="chat-msg-bubble" title="'+fmtTime(m.created_at)+'">'+content+'</div>'
    + '</div></div>';
}

function scrollBottom(){ const el=document.getElementById('chatMsgs'); el.scrollTop=el.scrollHeight; }

function markRead(id){
  const fd=new FormData(); fd.append('csrf_token',CSRF); fd.append('canal',CANAL); fd.append('last_id',id);
  fetch(window.BASE_URL+'/painel/chat/marcar-lida',{method:'POST',body:fd});
}

// ---- typing indicator ----
let ultimoTyping = 0;
function sendTyping(){
  // no máximo um aviso de 3 em 3 segundos — antes ia um pedido por cada tecla
  const agora = Date.now();
  if (agora - ultimoTyping < 3000) return;
  ultimoTyping = agora;
  const fd=new FormData(); fd.append('csrf_token',CSRF); fd.append('canal',CANAL);
  fetch(window.BASE_URL+'/painel/chat/a-escrever',{method:'POST',body:fd});
}

function showTyping(names){
  const el = document.getElementById('chatTyping');
  if (!names || names.length===0){ el.textContent=''; return; }
  const joined = names.length===1 ? names[0]
    : names.slice(0,-1).join(', ') + ' e ' + names[names.length-1];
  el.textContent = joined + (names.length===1 ? ' está a escrever…' : ' estão a escrever…');
}

// ---- append (suporta agrupamento) ----
function appendMsg(m, prepend){
  const el = document.getElementById('chatMsgs');
  document.getElementById('chatEmpty').style.display = 'none';

  if (prepend){
    // ao carregar histórico: o mais antigo fica antes do segundo mais antigo visível
    const ref   = document.getElementById('chatLoadMore');
    const first = ref.nextElementSibling; // primeira msg actualmente visível
    const firstData = first ? {uid: first.dataset.uid, created_at: first.dataset.ts} : null;
    const html  = buildMsg(m, false); // ao pré-inserir não temos contexto fácil — sem agrupar
    ref.insertAdjacentHTML('afterend', html);
    // corrige agrupamento do elemento que agora vem a seguir
    if (first) {
      const grouped = isGrouped(
        {uid: first.dataset.uid, created_at: first.dataset.ts, departamento_id: parseInt(first.dataset.dept||0)},
        m
      );
      if (grouped) first.classList.add('grouped');
      else         first.classList.remove('grouped');
    }
  } else {
    const grouped = isGrouped(m, lastRenderedMsg);
    el.insertAdjacentHTML('beforeend', buildMsg(m, grouped));
    lastRenderedMsg = m;
  }
}

// ---- enviar ----
window.sendMsg = async function(){
  if (sending) return;
  const input = document.getElementById('chatInput');
  const txt   = input.value.trim();
  if (!txt) return;
  sending = true;
  input.disabled = true;
  const fd = new FormData();
  fd.append('csrf_token',CSRF); fd.append('canal',CANAL); fd.append('conteudo',txt);
  try {
    const r = await fetch(window.BASE_URL+'/painel/chat/enviar',{method:'POST',body:fd});
    const d = await r.json();
    if (d.ok){
      input.value=''; input.style.height='auto';
      ultimoTyping = 0;
      // a mensagem aparece pela pergunta seguinte, que vem já a seguir
      // (se a juntasse aqui e avançasse o lastId, perdia mensagens de outros enviadas no mesmo segundo)
      poll();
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

// ---- mensagens novas: pergunta ao servidor de 3 em 3 segundos ----
// cada pergunta é um pedido curto que termina logo; com o separador escondido pergunta de 15 em 15
let pollTimer = null;
let polling   = false; // já há uma pergunta a caminho
let pollOutra = false; // pediram outra enquanto essa ainda não tinha voltado

function agendarPoll(ms){
  clearTimeout(pollTimer);
  pollTimer = setTimeout(poll, ms);
}

async function poll(){
  clearTimeout(pollTimer);
  if (polling){ pollOutra = true; return; }
  polling = true;
  let falhou = false, haMais = false;
  try {
    const r = await fetch(window.BASE_URL+'/painel/chat/novas?canal='+encodeURIComponent(CANAL)+'&since='+lastId, {credentials:'same-origin'});
    const d = await r.json();
    if (d.ok){
      const el = document.getElementById('chatMsgs');
      const atBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 60;
      let novas = false, minha = false;
      d.msgs.forEach(function(m){
        if (m.id <= lastId) return;
        lastId = m.id;
        appendMsg(m, false);
        novas = true;
        if (m.uid == ME_ID) minha = true;
      });
      if (novas){
        if (atBottom || minha) scrollBottom();
        if (document.hasFocus()) markRead(lastId);
      }
      showTyping(d.typing);
      haMais = d.msgs.length >= 50; // chegaram 50 de uma vez: pode haver mais à espera
    } else {
      falhou = true;
    }
  } catch(e){
    falhou = true; // sem ligação, sessão expirada ou servidor ocupado
  }
  polling = false;
  if (pollOutra || haMais){ pollOutra = false; agendarPoll(0); return; }
  // se falhou espera mais tempo, para não carregar um servidor que já está com problemas
  agendarPoll(falhou ? 10000 : (document.hidden ? 15000 : 3000));
}

// ---- auto-resize textarea + typing ----
document.getElementById('chatInput').addEventListener('input', function(){
  this.style.height='auto';
  this.style.height=Math.min(this.scrollHeight,120)+'px';
  sendTyping();
});

// ---- init ----
if (MSGS_INIT.length > 0){
  document.getElementById('chatEmpty').style.display='none';
  MSGS_INIT.forEach((m,i)=>appendMsg(m,false));
  lastId   = MSGS_INIT[MSGS_INIT.length-1].id;
  oldestId = MSGS_INIT[0].id;
  if (MSGS_INIT.length >= 50) document.getElementById('chatLoadMore').style.display='block';
  scrollBottom();
  markRead(lastId);
}

agendarPoll(3000);

document.addEventListener('visibilitychange', function(){
  if (document.hidden) return;
  if (lastId>0) markRead(lastId);
  poll(); // voltou ao separador: vê logo se há mensagens novas
});
})();
</script>

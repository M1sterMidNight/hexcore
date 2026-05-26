<?php
// ============================================================
// header.php — o topo de TODAS as páginas públicas
// incluído no início de cada view, antes do conteúdo
// define o <head>, a navbar e abre o <main>
// o footer.php fecha o </main> e trata do rodapé
// ============================================================

$csrf   = generateCsrfToken(); // gerado aqui para estar disponível na meta tag (usado pelo JS)
$user   = currentUser();
$isAuth = isLoggedIn();

// se o controller definiu $pageTitle usa isso, senão fica só "HEXCORE"
$pageTitle = isset($pageTitle) ? $pageTitle . ' — HEXCORE' : 'HEXCORE';

// URI sem o prefixo /hexcore — para saber qual link fica "active" na navbar
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/hexcore', '', $uri);
?>
<!DOCTYPE html>
<html lang="pt" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- o CSRF token na meta tag é lido pelo main.js para pedidos AJAX -->
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf) ?>">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDesc ?? 'HEXCORE — Loja Gaming & Tech | Blog | Reparações') ?>">
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/favicon.svg">
  <!-- Open Graph — o que aparece quando alguém partilha o link nas redes sociais -->
  <meta property="og:site_name" content="HEXCORE">
  <meta property="og:title"       content="<?= htmlspecialchars($pageTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDesc ?? 'HEXCORE — Loja Gaming & Tech | Blog | Reparações') ?>">
  <meta property="og:type"        content="<?= isset($ogType) ? htmlspecialchars($ogType) : 'website' ?>">
  <meta property="og:url"         content="https://hexcore.pt<?= htmlspecialchars(strtok($_SERVER['REQUEST_URI'], '?')) ?>">
  <?php if (isset($ogImage)): ?>
  <meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
  <?php endif; ?>

  <!-- Bootstrap 5 via CDN -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- CSS principal do HEXCORE -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <script>window.BASE_URL = '<?= BASE_URL ?>';</script>
  <?php if (isset($extraCss)): ?>
    <?php foreach ((array)$extraCss as $css): ?>
      <!-- CSS extra injectado pelo controller — ex: $extraCss = ['painel.css'] -->
      <link rel="stylesheet" href="<?= BASE_URL . '/assets/css/' . htmlspecialchars($css) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
</head>
<!-- adiçao do hx-intro-overlay para mostrar a intro na homepage uma vez por sessao (dia) -->
<?php if ($uri === '/'): ?>
<div id="hx-intro-overlay">
  <!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>HEXCORE Intro</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            width: 1920px;
            height: 1080px;
            background: #000;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: #000;
            z-index: 100;
            pointer-events: none;
            opacity: 1;
            transition: opacity 0s;
        }

        #circuitCanvas {
            position: fixed;
            top: 0; left: 0;
            z-index: 1;
        }

        .scanline {
            position: fixed;
            top: -2px; left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(transparent, rgba(0,212,255,0.07), transparent);
            z-index: 5;
            pointer-events: none;
            opacity: 0;
            animation: scanline 5s linear infinite;
        }

        @keyframes scanline {
            0%   { top: -3px; }
            100% { top: 1083px; }
        }

        .main {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 40px;
        }

        .hex-container {
            position: relative;
            width: 320px;
            height: 320px;
            opacity: 0;
        }

        .hex-svg {
            width: 100%; height: 100%;
        }

        .brand {
            text-align: center;
            opacity: 0;
        }

        .brand-name {
            font-family: 'Arial Black', 'Arial Bold', Impact, sans-serif;
            font-size: 100px;
            font-weight: 900;
            letter-spacing: 12px;
            line-height: 1;
            text-transform: uppercase;
        }

        .hex-t  { color: #00d4ff; }
        .core-t { color: #cccccc; }

        .brand-url {
            font-family: 'Courier New', monospace;
            font-size: 18px;
            color: #00d4ff;
            letter-spacing: 6px;
            opacity: 0.6;
            margin-top: 8px;
        }

        .slogan {
            font-family: 'Courier New', monospace;
            font-size: 22px;
            color: #6ab0c4;
            letter-spacing: 8px;
            font-style: italic;
            opacity: 0;
            text-align: center;
            transition: opacity 0s, letter-spacing 0s;
        }

        @keyframes textReveal {
            0%   { opacity: 0; filter: brightness(3) blur(6px); }
            25%  { opacity: 0.3; filter: brightness(2) blur(2px); }
            45%  { opacity: 0.9; filter: brightness(1.5) blur(0px); }
            55%  { opacity: 0.2; }
            65%  { opacity: 1; filter: brightness(1.3); }
            100% { opacity: 1; filter: brightness(1); }
        }

        @keyframes pulseGlow {
            0%, 100% {
                filter: drop-shadow(0 0 8px #00d4ff) drop-shadow(0 0 20px rgba(0,212,255,0.35));
            }
            50% {
                filter: drop-shadow(0 0 18px #00d4ff) drop-shadow(0 0 45px rgba(0,212,255,0.6)) drop-shadow(0 0 80px rgba(0,212,255,0.2));
            }
        }

        .hex-svg.pulsing {
            animation: pulseGlow 2.5s ease-in-out infinite;
        }
    </style>
</head>
<body>
    <div id="overlay"></div>
    <div class="scanline"></div>
    <canvas id="circuitCanvas"></canvas>

    <div class="main" id="main">

        <div class="hex-container" id="hexContainer">
            <svg class="hex-svg" id="hexSvg" viewBox="0 0 220 220">
                <!-- Outer hexagon -->
                <polygon id="outerHex"
                    points="110,10 202,57.5 202,162.5 110,210 18,162.5 18,57.5"
                    fill="none"
                    stroke="#00d4ff"
                    stroke-width="1.5"
                    stroke-dasharray="600"
                    stroke-dashoffset="600"
                    opacity="0.55"/>

                <!-- Corner ticks -->
                <g id="ticks" stroke="#00d4ff" stroke-width="2" opacity="0">
                    <line x1="110" y1="10"  x2="110" y2="26"/>
                    <line x1="202" y1="57.5" x2="188" y2="65.5"/>
                    <line x1="202" y1="162.5" x2="188" y2="154.5"/>
                    <line x1="110" y1="210" x2="110" y2="194"/>
                    <line x1="18"  y1="162.5" x2="32" y2="154.5"/>
                    <line x1="18"  y1="57.5"  x2="32" y2="65.5"/>
                </g>

                <!-- Inner hexagon -->
                <polygon id="innerHex"
                    points="110,36 178,75 178,145 110,184 42,145 42,75"
                    fill="rgba(0,212,255,0.04)"
                    stroke="#00d4ff"
                    stroke-width="1.5"
                    stroke-dasharray="450"
                    stroke-dashoffset="450"
                    opacity="0"/>

                <!-- Center crosshair -->
                <g id="crosshair" opacity="0" stroke="#00d4ff">
                    <line x1="100" y1="110" x2="120" y2="110" stroke-width="1" opacity="0.4"/>
                    <line x1="110" y1="100" x2="110" y2="120" stroke-width="1" opacity="0.4"/>
                    <circle cx="110" cy="110" r="5" fill="none" stroke-width="1" opacity="0.5"/>
                    <circle cx="110" cy="110" r="2" fill="#00d4ff"/>
                </g>
            </svg>
        </div>

        <div class="brand" id="brandDiv">
            <div class="brand-name">
                <span class="hex-t">HEX</span><span class="core-t">CORE</span>
            </div>
            <div class="brand-url" id="urlEl">hexcore.pt</div>
        </div>

        <div class="slogan" id="sloganDiv">
            where technology meets passion
        </div>
    </div>

    <script>
    // =============================================
    //  HEXCORE INTRO — 15 seconds
    // =============================================

    // Canvas setup
    const canvas = document.getElementById('circuitCanvas');
    const ctx    = canvas.getContext('2d');
    canvas.width  = 1920;
    canvas.height = 1080;
    const W = canvas.width, H = canvas.height;

    // ---- Circuit Lines ----
    function buildCircuits() {
        const lines = [];
        for (let i = 0; i < 40; i++) {
            const side = Math.floor(Math.random() * 4);
            let sx, sy, dx, dy;
            switch(side) {
                case 0: sx = Math.random()*W; sy = 0;  dx = 0;  dy = 1;  break;
                case 1: sx = W; sy = Math.random()*H;  dx = -1; dy = 0;  break;
                case 2: sx = Math.random()*W; sy = H;  dx = 0;  dy = -1; break;
                default:sx = 0; sy = Math.random()*H;  dx = 1;  dy = 0;
            }

            const segs = [];
            let x = sx, y = sy;

            for (let j = 0; j < 5; j++) {
                const len = 60 + Math.random() * 250;
                const nx = x + dx * len;
                const ny = y + dy * len;
                segs.push({ x1:x, y1:y, x2:nx, y2:ny, isDot:false });
                segs.push({ x:nx, y:ny, isDot:true });
                x = nx; y = ny;
                const right = Math.random() > 0.5;
                [dx, dy] = right ? [-dy, dx] : [dy, -dx];
            }

            lines.push({
                segs,
                progress: 0,
                delay:    Math.random() * 2.5,
                speed:    0.35 + Math.random() * 0.5,
                alpha:    0.10 + Math.random() * 0.18,
                visible:  true,
            });
        }
        return lines;
    }

    const circuits   = buildCircuits();
    let   circuitsOn = false;
    let   noiseLevel = 0;

    function drawCircuits(dt) {
        ctx.clearRect(0, 0, W, H);
        if (!circuitsOn) return;

        circuits.forEach(c => {
            if (c.delay > 0) { c.delay -= dt; return; }
            c.progress = Math.min(1, c.progress + dt * c.speed * 0.10);

            let alpha = c.alpha;
            if (noiseLevel > 0 && Math.random() < 0.6) alpha *= Math.random() < 0.5 ? 0.05 : 1.2;

            ctx.save();
            ctx.strokeStyle = `rgba(0,212,255,${alpha})`;
            ctx.shadowColor  = '#00d4ff';
            ctx.shadowBlur   = 5;
            ctx.lineWidth    = 1;

            const lineSegs   = c.segs.filter(s => !s.isDot);
            const drawUpTo   = c.progress * lineSegs.length;
            let   lineIdx    = 0;
            let   lineDrawn  = 0;

            c.segs.forEach(seg => {
                if (seg.isDot) {
                    if (lineDrawn > 0 && lineIdx <= drawUpTo + 1) {
                        ctx.beginPath();
                        ctx.arc(seg.x, seg.y, 2.5, 0, Math.PI*2);
                        ctx.fillStyle = `rgba(0,212,255,${alpha*1.6})`;
                        ctx.fill();
                    }
                    return;
                }
                if (lineIdx >= drawUpTo) { lineIdx++; return; }
                const frac = Math.min(1, drawUpTo - lineIdx);
                const ex   = seg.x1 + (seg.x2 - seg.x1) * frac;
                const ey   = seg.y1 + (seg.y2 - seg.y1) * frac;
                ctx.beginPath();
                ctx.moveTo(seg.x1, seg.y1);
                ctx.lineTo(ex, ey);
                ctx.stroke();
                lineIdx++;
                lineDrawn++;
            });
            ctx.restore();
        });
    }

    // ---- Overlay flicker helper ----
    const overlay = document.getElementById('overlay');
    function flicker(seq) {
        seq.forEach(([t, op]) => {
            setTimeout(() => { overlay.style.opacity = op; }, t);
        });
    }

    // ---- Hex elements ----
    const outerHex    = document.getElementById('outerHex');
    const innerHex    = document.getElementById('innerHex');
    const ticks       = document.getElementById('ticks');
    const crosshair   = document.getElementById('crosshair');
    const hexSvg      = document.getElementById('hexSvg');
    const hexContainer= document.getElementById('hexContainer');

    function animHex() {
        // Draw outer ring
        outerHex.style.transition = 'stroke-dashoffset 2s ease-out, opacity 0.5s';
        outerHex.style.strokeDashoffset = '0';
        outerHex.style.opacity = '0.6';

        // Ticks fade in
        setTimeout(() => {
            ticks.style.transition = 'opacity 1s';
            ticks.style.opacity = '0.5';
        }, 1200);

        // ----- Fail 1 -----
        setTimeout(() => {
            noiseLevel = 1;
            innerHex.style.transition = 'stroke-dashoffset 0.2s, opacity 0.05s';
            innerHex.style.strokeDashoffset = '200';
            innerHex.style.opacity = '0.9';
            hexContainer.style.filter = 'brightness(2.5)';
            setTimeout(() => {
                innerHex.style.opacity = '0';
                innerHex.style.strokeDashoffset = '450';
                hexContainer.style.filter = '';
                setTimeout(() => noiseLevel = 0, 350);
            }, 160);
        }, 1700);

        // ----- Fail 2 (skew glitch) -----
        setTimeout(() => {
            noiseLevel = 1;
            hexContainer.style.transition = 'transform 0.04s, filter 0.04s';
            hexContainer.style.transform = 'skewX(-6deg) translateX(-8px)';
            hexContainer.style.filter = 'brightness(3) hue-rotate(40deg)';
            innerHex.style.strokeDashoffset = '130';
            innerHex.style.opacity = '0.7';
            setTimeout(() => {
                hexContainer.style.transform = 'skewX(0deg) translateX(0px)';
                hexContainer.style.filter = '';
                innerHex.style.opacity = '0';
                innerHex.style.strokeDashoffset = '450';
                setTimeout(() => noiseLevel = 0, 450);
            }, 200);
        }, 2700);

        // ----- Fail 3 (biggest glitch) -----
        setTimeout(() => {
            noiseLevel = 1;
            hexContainer.style.transform = 'skewX(9deg) translateX(12px) scaleY(1.04)';
            hexContainer.style.filter = 'brightness(4) hue-rotate(-25deg)';
            innerHex.style.strokeDashoffset = '60';
            innerHex.style.opacity = '0.6';
            setTimeout(() => {
                hexContainer.style.transform = 'skewX(0deg) translateX(0px) scaleY(1)';
                hexContainer.style.filter = '';
                innerHex.style.opacity = '0';
                innerHex.style.strokeDashoffset = '450';
                setTimeout(() => noiseLevel = 0, 500);
            }, 240);
        }, 3700);

        // ----- SUCCESS -----
        setTimeout(() => {
            hexContainer.style.filter = 'brightness(1.8)';
            innerHex.style.transition = 'stroke-dashoffset 1.4s ease-out, opacity 0.3s';
            innerHex.style.strokeDashoffset = '0';
            innerHex.style.opacity = '0.85';

            setTimeout(() => {
                crosshair.style.transition = 'opacity 0.8s';
                crosshair.style.opacity = '1';
                hexContainer.style.filter = '';
                hexSvg.classList.add('pulsing');
            }, 1000);
        }, 4800);
    }

    // ---- Text scramble ----
    function scramble(el, target, duration) {
        const pool = '!@#$%^*ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        const t0   = Date.now();
        const iv   = setInterval(() => {
            const p = Math.min(1, (Date.now() - t0) / duration);
            let   r = '';
            for (let i = 0; i < target.length; i++) {
                if (target[i] === ' ') { r += ' '; continue; }
                r += i / target.length < p
                    ? target[i]
                    : pool[Math.floor(Math.random() * pool.length)];
            }
            el.textContent = r;
            if (p >= 1) clearInterval(iv);
        }, 40);
    }

    // ---- Brand reveal ----
    const brandDiv = document.getElementById('brandDiv');
    const urlEl    = document.getElementById('urlEl');

    function animBrand() {
        brandDiv.style.animation = 'textReveal 1s ease-out forwards';

        // Power-cut flashes
        setTimeout(() => {
            brandDiv.style.filter = 'brightness(4)';
            setTimeout(() => { brandDiv.style.filter = ''; }, 70);
        }, 250);
        setTimeout(() => {
            brandDiv.style.filter = 'brightness(0)';
            setTimeout(() => { brandDiv.style.filter = 'brightness(1)'; }, 60);
        }, 520);

        // Scramble URL
        scramble(urlEl, 'hexcore.pt', 1200);
    }

    // ---- Slogan ----
    const sloganDiv = document.getElementById('sloganDiv');
    function animSlogan() {
        sloganDiv.style.transition = 'opacity 2.5s ease-in, letter-spacing 2.5s ease-out';
        sloganDiv.style.letterSpacing = '4px';
        sloganDiv.style.opacity = '1';
    }

    // ---- Render loop ----
    let lastTs = null;
    function loop(ts) {
        if (!lastTs) lastTs = ts;
        drawCircuits((ts - lastTs) / 1000);
        lastTs = ts;
        requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);

    // =============================================
    //  MASTER TIMELINE
    // =============================================
    function main() {
        const scanline = document.querySelector('.scanline');

        // Phase 1 — Power on flickers (0–2s)
        flicker([
            [200,  0.8], [310,  0.1], [400,  0.9], [470,  0.0],
            [620,  0.7], [680,  0.0], [820,  0.6], [880,  0.0],
            [1050, 0.8], [1110, 0.1], [1170, 0.65],[1230, 0.0],
            [1450, 0.45],[1510, 0.0], [1750, 0.25],[1810, 0.0],
        ]);

        // Scanline appears
        setTimeout(() => { scanline.style.opacity = '1'; }, 1900);

        // Phase 2 — Circuits + hex start (2s)
        setTimeout(() => {
            circuitsOn = true;
            hexContainer.style.transition = 'opacity 0.15s';
            hexContainer.style.opacity = '1';
            animHex();
        }, 2000);

        // Mid glitch during hex fail attempts
        flicker([
            [4200, 0.5], [4270, 0.0],
            [4350, 0.3], [4410, 0.0],
            [5100, 0.4], [5160, 0.0],
        ]);

        // Phase 3 — Brand (8s)
        setTimeout(() => { animBrand(); }, 8000);

        // Phase 4 — Slogan (11s)
        setTimeout(() => { animSlogan(); }, 11000);

        // Phase 5 — Fade out (13.5s → 15s)
        setTimeout(() => {
            document.getElementById('main').style.transition = 'opacity 1.5s ease-in';
            document.getElementById('main').style.opacity = '0';
            overlay.style.transition = 'opacity 1.5s ease-in';
            overlay.style.opacity = '1';
            scanline.style.opacity = '0';
        }, 13500);
    }

    setTimeout(main, 400);
    </script>
</body>
</html>
  </div>
<?php endif; ?>


<!-- navbar principal -->
<nav class="hx-nav">
  <div class="container-fluid px-3 px-lg-4 d-flex align-items-center gap-3">

    <!-- Logo — clica e vai para a homepage -->
    <a href="<?= BASE_URL ?>/" class="hx-logo me-3">HEX<span>CORE</span></a>

    <!-- Links de navegação — só visíveis em desktop (d-none d-lg-flex) -->
    <div class="d-none d-lg-flex align-items-center gap-1 flex-grow-1">
      <a href="<?= BASE_URL ?>/" class="nav-link<?= $uri === '/' ? ' active' : '' ?>">Início</a>
      <a href="<?= BASE_URL ?>/loja" class="nav-link<?= str_starts_with($uri, '/loja') ? ' active' : '' ?>">Loja</a>
      <a href="<?= BASE_URL ?>/blog" class="nav-link<?= str_starts_with($uri, '/blog') ? ' active' : '' ?>">Blog</a>
      <a href="<?= BASE_URL ?>/reparacoes" class="nav-link<?= str_starts_with($uri, '/reparacoes') ? ' active' : '' ?>">Reparações</a>
      <a href="<?= BASE_URL ?>/contactos" class="nav-link<?= $uri === '/contactos' ? ' active' : '' ?>">Contactos</a>
    </div>

    <!-- Barra de pesquisa rápida — submete para /loja?q=... -->
    <form action="<?= BASE_URL ?>/loja" method="GET" class="d-none d-lg-flex align-items-center" style="max-width:260px;">
      <div class="position-relative w-100" id="search-wrap-desktop">
        <input type="search" name="q" id="search-desktop" class="hx-input" placeholder="Pesquisar produtos..."
               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" autocomplete="off"
               style="padding-right:2.5rem;height:36px;font-size:.85rem;" data-base-url="<?= BASE_URL ?>">
        <button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y pe-2 text-muted border-0 bg-transparent">
          <i class="bi bi-search"></i>
        </button>
        <div id="search-dropdown-desktop" class="hx-search-dropdown"></div>
      </div>
    </form>

    <div class="d-flex align-items-center gap-2 ms-auto ms-lg-2">

      <!-- Botão de tema claro/escuro — o JS em main.js trata do toggle -->
      <button class="theme-toggle" id="theme-toggle" title="Mudar tema" aria-label="Toggle dark/light mode">
        <i class="bi bi-sun"></i>
      </button>

      <!-- Ícone do carrinho — o badge é actualizado via JS com o count real -->
      <a href="<?= BASE_URL ?>/carrinho" class="btn-hex btn-hex-ghost cart-btn py-1 px-2" style="font-size:.85rem;">
        <i class="bi bi-bag"></i>
        <span id="cart-badge" class="cart-badge" style="display:none">0</span>
      </a>

      <?php if ($isAuth): ?>
        <!-- Dropdown do utilizador — mostra avatar se tiver, senão mostra ícone genérico -->
        <div class="hx-dropdown">
          <button class="btn-hex btn-hex-ghost py-1 px-2" data-dropdown style="font-size:.85rem;gap:.4rem;">
            <?php if ($user['imagem']): ?>
              <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($user['imagem']) ?>"
                   alt="" style="width:22px;height:22px;border-radius:50%;object-fit:cover;">
            <?php else: ?>
              <i class="bi bi-person-circle"></i>
            <?php endif; ?>
            <!-- só mostra o primeiro nome para não ficar demasiado comprido -->
            <span class="d-none d-md-inline"><?= htmlspecialchars(explode(' ', $user['nome'])[0]) ?></span>
            <i class="bi bi-chevron-down" style="font-size:.7rem;"></i>
          </button>
          <div class="hx-dropdown-menu">
            <a href="<?= BASE_URL ?>/conta" class="hx-dropdown-item">
              <i class="bi bi-person"></i> A minha conta
            </a>
            <a href="<?= BASE_URL ?>/conta/encomendas" class="hx-dropdown-item">
              <i class="bi bi-box-seam"></i> Encomendas
            </a>
            <a href="<?= BASE_URL ?>/conta/wishlist" class="hx-dropdown-item">
              <i class="bi bi-heart"></i> Wishlist
            </a>
            <?php if (hasRole(ROLE_TRABALHADOR, ROLE_GERENTE, ROLE_ADMIN)): ?>
              <!-- só aparece o link do painel se for funcionário/gerente/admin -->
              <div class="hx-dropdown-divider"></div>
              <a href="<?= BASE_URL ?>/painel" class="hx-dropdown-item">
                <i class="bi bi-grid"></i> Painel
              </a>
            <?php endif; ?>
            <div class="hx-dropdown-divider"></div>
            <a href="<?= BASE_URL ?>/logout" class="hx-dropdown-item" style="color:var(--danger)">
              <i class="bi bi-box-arrow-right"></i> Sair
            </a>
          </div>
        </div>
      <?php else: ?>
        <!-- Se não estiver logado mostra o botão de login -->
        <a href="<?= BASE_URL ?>/login" class="btn-hex btn-hex-outline py-1 px-3" style="font-size:.85rem;">
          <i class="bi bi-person"></i> <span class="d-none d-sm-inline">Entrar</span>
        </a>
      <?php endif; ?>

      <!-- Botão hamburger — só visível em mobile, abre o menu abaixo -->
      <button class="btn-hex btn-hex-ghost d-lg-none py-1 px-2" id="mobile-menu-btn" aria-label="Menu">
        <i class="bi bi-list fs-5"></i>
      </button>
    </div>
  </div>

  <!-- Menu mobile — escondido por defeito, toggle pelo botão hamburger acima -->
  <div id="mobile-menu" class="d-lg-none" style="display:none!important;background:var(--surface);border-top:1px solid var(--border);padding:.75rem 1rem;">
    <a href="<?= BASE_URL ?>/" class="hx-dropdown-item">Início</a>
    <a href="<?= BASE_URL ?>/loja" class="hx-dropdown-item">Loja</a>
    <a href="<?= BASE_URL ?>/blog" class="hx-dropdown-item">Blog</a>
    <a href="<?= BASE_URL ?>/reparacoes" class="hx-dropdown-item">Reparações</a>
    <a href="<?= BASE_URL ?>/contactos" class="hx-dropdown-item">Contactos</a>
    <div class="hx-dropdown-divider"></div>
    <form action="<?= BASE_URL ?>/loja" method="GET" class="mt-2">
      <div class="position-relative" id="search-wrap-mobile">
        <input type="search" name="q" id="search-mobile" class="hx-input" placeholder="Pesquisar..."
               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" autocomplete="off" style="height:38px;" data-base-url="<?= BASE_URL ?>">
        <button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y pe-2 text-muted border-0 bg-transparent">
          <i class="bi bi-search"></i>
        </button>
        <div id="search-dropdown-mobile" class="hx-search-dropdown"></div>
      </div>
    </form>
  </div>
</nav>

<!-- Container para toasts/notificações — o JS em main.js mete coisas aqui -->
<div id="toast-container"></div>

<!-- O conteúdo de cada página começa aqui — o footer.php fecha o </main> -->
<main>
<?php foreach (getFlash() as $_flash): ?>
<div class="container-xxl px-3 px-lg-4 pt-3">
  <div class="hx-alert hx-alert-<?= $_flash['type'] === 'success' ? 'success' : 'danger' ?> d-flex align-items-center gap-2">
    <i class="bi bi-<?= $_flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <?= htmlspecialchars($_flash['msg']) ?>
  </div>
</div>
<?php endforeach; ?>

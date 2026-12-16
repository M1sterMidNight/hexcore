<?php
// Helpers de display reutilizáveis em views

// Devolve o HTML do badge de disponibilidade de um produto.
// Se disponibilidade != 'em_stock' mostra o label manual do admin.
// Se for 'em_stock', decide automaticamente pelo stock real:
//   stock = 0        → Sem Stock   (vermelho)
//   stock 1–10       → Poucas unidades (laranja)
//   stock > 10       → Disponível  (verde)
function stockBadgeHtml(array $p): string {
    $disp  = $p['disponibilidade'] ?? 'em_stock';
    $stock = (int)($p['stock'] ?? 0);

    if ($disp === 'por_encomenda') {
        return '<span class="hx-badge hx-badge-info"><i class="bi bi-clock"></i> Por encomenda</span>';
    }
    if ($disp === '3_5_dias') {
        return '<span class="hx-badge hx-badge-info"><i class="bi bi-truck"></i> 3-5 dias úteis</span>';
    }
    if ($disp === 'em_transito') {
        return '<span class="hx-badge hx-badge-info"><i class="bi bi-arrow-repeat"></i> Em trânsito</span>';
    }

    // em_stock ou esgotado — automático pelo stock real
    if ($stock <= 0) {
        return '<span class="hx-badge hx-badge-danger"><i class="bi bi-x-circle-fill"></i> Sem Stock</span>';
    }
    if ($stock <= 10) {
        return '<span class="hx-badge hx-badge-warning"><i class="bi bi-exclamation-triangle-fill"></i> Poucas unidades</span>';
    }
    return '<span class="hx-badge hx-badge-success"><i class="bi bi-check-circle-fill"></i> Disponível</span>';
}

// Tipos de ticket que o utilizador logado pode ver, conforme as permissões.
function tiposTicketVisiveis(): array {
    $tipos = [];
    if (temPermissao('tickets.suporte')) $tipos[] = 'suporte';
    if (temPermissao('tickets.vendas'))  array_push($tipos, 'reclamacao', 'devolucao');
    return $tipos;
}

// Título da lista de tickets no sino de notificações.
function ticketsLabel(array $tipos): string {
    if (count($tipos) === 3) return 'Tickets Abertos';
    return in_array('suporte', $tipos, true) ? 'Tickets Suporte' : 'Tickets Vendas';
}

<?php
// Helpers de display reutilizáveis em views

// Devolve o HTML do badge de disponibilidade de um produto.
// $estado vem de Produto::estadoAtual() — os textos e as cores estão em Produto::ESTADOS_STOCK
function stockBadgeHtml(string $estado): string {
    [$texto, $classe, $icone] = Produto::ESTADOS_STOCK[$estado] ?? Produto::ESTADOS_STOCK['esgotado'];
    return '<span class="hx-badge ' . $classe . '"><i class="bi bi-' . $icone . '"></i> ' . $texto . '</span>';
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

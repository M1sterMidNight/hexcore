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

// portes de envio: vêm das Definições do painel (envio_custo, envio_gratis_acima);
// os valores de config/config.php só contam se a BD não tiver nenhum
function portesValor(): float {
    $v = getSiteConfigs()['envio_custo'] ?? '';
    return is_numeric($v) ? max(0.0, (float)$v) : PORTES_VALOR;
}

function portesGratisAcima(): float {
    $v = getSiteConfigs()['envio_gratis_acima'] ?? '';
    return is_numeric($v) ? max(0.0, (float)$v) : PORTES_GRATIS_ACIMA;
}

// portes a cobrar numa encomenda deste valor (já com o desconto); levantar na loja é sempre grátis
function calcularPortes(float $valor, string $tipoEntrega = 'envio'): float {
    return ($tipoEntrega === 'envio' && $valor < portesGratisAcima()) ? portesValor() : 0.0;
}

// morada da loja (levantamentos, emails), também das Definições do painel
function lojaMorada(): string {
    $v = trim(getSiteConfigs()['morada'] ?? '');
    return $v !== '' ? $v : LOJA_MORADA;
}

// valor em euros sem casas decimais quando é redondo: 150 → "150", 49.9 → "49,90"
function valorCurto(float $v): string {
    return number_format($v, floor($v) == $v ? 0 : 2, ',', '.');
}

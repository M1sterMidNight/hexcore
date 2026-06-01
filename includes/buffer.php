<?php
// Buffer API — GraphQL helpers (servidor apenas, nunca expor ao cliente)
// Documentação: https://buffer.com/developers/api

define('BUFFER_API_URL', 'https://api.buffer.com/graphql');

// Executa um pedido GraphQL ao Buffer e devolve o array descodificado
function bufferRequest(string $query, array $variables, string $apiKey): array {
    $ch = curl_init(BUFFER_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode(['query' => $query, 'variables' => $variables]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
    ]);
    $body  = curl_exec($ch);
    $errno = curl_errno($ch);
    curl_close($ch);

    if ($errno || !$body) return ['errors' => [['message' => 'cURL error ' . $errno]]];
    return json_decode($body, true) ?: ['errors' => [['message' => 'Resposta inválida da API']]];
}

// Tipos válidos por plataforma
const BUFFER_TIPOS = [
    'instagram' => ['post', 'reel', 'story', 'carousel'],
    'facebook'  => ['post', 'story', 'reel'],
    'tiktok'    => ['video'],
    'x'         => ['post'],
];

// Cria um post no Buffer — devolve o ID Buffer ou null em caso de erro
// $publishNow=true → agenda para daqui a 2 minutos (Buffer publica quase imediatamente)
function bufferCreatePost(
    string  $channelId,
    string  $platform,
    string  $text,
    string  $scheduledAt,
    string  $tipoConteudo,
    string  $apiKey,
    ?string $imageUrl         = null,
    ?string $titulo           = null,
    bool    $publishNow       = false,
    ?string $primeiroComentario = null
): ?string {
    if ($publishNow) {
        $dueAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+2 minutes')->format(DateTimeInterface::ATOM);
    } else {
        $dueAt = (new DateTimeImmutable($scheduledAt))->format(DateTimeInterface::ATOM);
    }

    $input = [
        'channelId'      => $channelId,
        'text'           => $text,
        'schedulingType' => 'automatic',
        'mode'           => 'customScheduled',
        'dueAt'          => $dueAt,
        'assets'         => $imageUrl ? [['image' => ['url' => $imageUrl]]] : [],
    ];

    // metadata específico por plataforma
    $metadata = [];
    switch ($platform) {
        case 'instagram':
            $tipo = in_array($tipoConteudo, BUFFER_TIPOS['instagram']) ? $tipoConteudo : 'post';
            $metadata['instagram'] = [
                'type'              => $tipo,
                'shouldShareToFeed' => $tipo !== 'story',
            ];
            if ($primeiroComentario) {
                $metadata['instagram']['firstComment'] = $primeiroComentario;
            }
            break;
        case 'facebook':
            $tipo = in_array($tipoConteudo, BUFFER_TIPOS['facebook']) ? $tipoConteudo : 'post';
            $metadata['facebook'] = ['type' => $tipo];
            break;
        case 'tiktok':
            $metadata['tiktok'] = ['title' => $titulo ?: $text];
            break;
        // x/twitter não precisa de metadata especial
    }
    if ($metadata) $input['metadata'] = $metadata;

    $mutation = 'mutation CreatePost($input: CreatePostInput!) {
        createPost(input: $input) {
            __typename
            ... on PostActionSuccess {
                post { id status }
            }
            ... on InvalidInputError { message }
            ... on UnauthorizedError { message }
            ... on LimitReachedError { message }
            ... on NotFoundError     { message }
            ... on UnexpectedError   { message }
            ... on RestProxyError    { message }
        }
    }';

    $result = bufferRequest($mutation, ['input' => $input], $apiKey);

    if (!empty($result['errors'])) return null;
    $payload = $result['data']['createPost'] ?? [];
    if (($payload['__typename'] ?? '') !== 'PostActionSuccess') {
        error_log('Buffer createPost error: ' . ($payload['message'] ?? 'unknown') . ' (' . ($payload['__typename'] ?? '') . ')');
        return null;
    }
    return $payload['post']['id'] ?? null;
}

// Elimina um post no Buffer — devolve true em caso de sucesso
function bufferDeletePost(string $bufferId, string $apiKey): bool {
    $mutation = 'mutation DeletePost($input: DeletePostInput!) {
        deletePost(input: $input) {
            __typename
            ... on PostActionSuccess { post { id } }
            ... on InvalidInputError { message }
            ... on NotFoundError     { message }
            ... on UnauthorizedError { message }
            ... on UnexpectedError   { message }
        }
    }';
    $result = bufferRequest($mutation, ['input' => ['postId' => $bufferId]], $apiKey);
    if (!empty($result['errors'])) return false;
    return ($result['data']['deletePost']['__typename'] ?? '') === 'PostActionSuccess';
}

// Devolve o status actual de um post no Buffer ou null em caso de erro
function bufferGetPostStatus(string $bufferId, string $apiKey): ?string {
    $query = 'query GetPost($id: String!) {
        post(id: $id) { id status }
    }';
    $result = bufferRequest($query, ['id' => $bufferId], $apiKey);
    return $result['data']['post']['status'] ?? null;
}

// Converte status do Buffer → status HEXCORE
function bufferStatusToHexcore(string $bufferStatus): string {
    return match ($bufferStatus) {
        'sent'            => 'publicado',
        'failed', 'error' => 'erro',
        default           => 'programado',
    };
}

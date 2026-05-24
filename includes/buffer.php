<?php
// Buffer API — GraphQL helpers (servidor apenas, nunca expor ao cliente)
// Documentação: https://buffer.com/developers/api

define('BUFFER_API_URL', 'https://api.bufferapp.com/graphql');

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

// Cria um post agendado no Buffer — devolve o ID Buffer ou null em caso de erro
function bufferCreatePost(
    string  $channelId,
    string  $text,
    string  $scheduledAt,
    string  $apiKey,
    ?string $imageUrl = null
): ?string {
    $input = [
        'channelId'      => $channelId,
        'text'           => $text,
        'schedulingType' => 'scheduled',
        'dueAt'          => (new DateTimeImmutable($scheduledAt))->format(DateTimeInterface::ATOM),
    ];
    if ($imageUrl) $input['assets'] = [['type' => 'image', 'url' => $imageUrl]];

    $mutation = 'mutation CreatePost($input: CreatePostInput!) {
        createPost(input: $input) {
            post { id status }
            userErrors { message path }
        }
    }';

    $result = bufferRequest($mutation, ['input' => $input], $apiKey);

    if (!empty($result['errors']))                           return null;
    if (!empty($result['data']['createPost']['userErrors'])) return null;
    return $result['data']['createPost']['post']['id'] ?? null;
}

// Elimina um post no Buffer — devolve true em caso de sucesso
function bufferDeletePost(string $bufferId, string $apiKey): bool {
    $mutation = 'mutation DeletePost($input: DeletePostInput!) {
        deletePost(input: $input) {
            deletedPostId
            userErrors { message }
        }
    }';
    $result = bufferRequest($mutation, ['input' => ['postId' => $bufferId]], $apiKey);
    if (!empty($result['errors']))                            return false;
    if (!empty($result['data']['deletePost']['userErrors']))  return false;
    return !empty($result['data']['deletePost']['deletedPostId']);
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

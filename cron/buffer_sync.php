<?php
// buffer_sync.php — sincroniza posts programados com o Buffer
// Configurar no servidor: crontab -e
//   0 * * * * php /caminho/para/hexcore/cron/buffer_sync.php >> /var/log/buffer_sync.log 2>&1

// Protege contra execução via HTTP
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Proibido.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/buffer.php';

$db = getDB();

// Configurações do Buffer
$configs = $db->query(
    "SELECT chave, valor FROM configuracoes WHERE chave LIKE 'buffer_%'"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$apiKey = decryptVal($configs['buffer_api_key'] ?? ''); // guardada encriptada na BD
if (!$apiKey) {
    echo "[buffer_sync] Chave API do Buffer não configurada. A sair.\n";
    exit(0);
}

// Posts programados cuja data já passou e têm buffer_post_id
$posts = $db->query(
    "SELECT id, buffer_post_id
     FROM social_posts
     WHERE status = 'programado'
       AND data_publicacao <= NOW()
       AND buffer_post_id IS NOT NULL"
)->fetchAll();

if (!$posts) {
    echo "[buffer_sync] Nenhum post para sincronizar.\n";
    exit(0);
}

foreach ($posts as $post) {
    $bufferStatus = bufferGetPostStatus($post['buffer_post_id'], $apiKey);

    if (!$bufferStatus) {
        echo "[buffer_sync] Post #{$post['id']}: não foi possível obter status do Buffer.\n";
        continue;
    }

    $newStatus = bufferStatusToHexcore($bufferStatus);
    if ($newStatus === 'programado') {
        echo "[buffer_sync] Post #{$post['id']}: ainda pendente no Buffer.\n";
        continue;
    }

    $db->prepare("UPDATE social_posts SET status=? WHERE id=?")->execute([$newStatus, $post['id']]);
    echo "[buffer_sync] Post #{$post['id']}: $bufferStatus → $newStatus\n";
}

echo "[buffer_sync] Concluído em " . date('Y-m-d H:i:s') . "\n";

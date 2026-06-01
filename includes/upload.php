<?php
// ============================================================
// includes/upload.php — helper central para uploads de imagens
// centraliza a lógica que estava duplicada em guardarProduto()
// e guardarPost() do PainelController
// ============================================================

// processa o upload de um ficheiro enviado via formulário
// $fileKey    — chave em $_FILES (ex: 'imagem')
// $destSubDir — subpasta dentro de /uploads (ex: 'produtos' ou 'blog')
// &$error     — preenchida com mensagem de erro se falhar
// devolve o nome do ficheiro guardado, ou null se não houver ficheiro/erro
function handleUpload(string $fileKey, string $destSubDir, ?string &$error = null): ?string {
    if (empty($_FILES[$fileKey]['name'])) return null; // sem ficheiro não é erro — campo opcional

    $file = $_FILES[$fileKey];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Erro no upload (código ' . $file['error'] . ').';
        return null;
    }

    // verifico o tipo pelo conteúdo real do ficheiro, não pela extensão no nome
    // um atacante pode mudar a extensão — mime_content_type não se deixa enganar
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, UPLOAD_ALLOWED_TYPES, true)) {
        $error = 'Tipo de ficheiro não permitido. Aceito apenas JPG, PNG, WebP e GIF.';
        return null;
    }

    if ($file['size'] > UPLOAD_MAX_SIZE) {
        $mb    = UPLOAD_MAX_SIZE / 1024 / 1024;
        $error = "Ficheiro demasiado grande. Máximo {$mb}MB.";
        return null;
    }

    // extensão derivada do MIME validado, nunca do nome fornecido pelo utilizador
    // evita que alguém envie "shell.php" com magic bytes de imagem e obtenha um .php executável
    $mimeExt = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif'];
    $ext  = $mimeExt[$mime] ?? 'jpg';
    $nome = bin2hex(random_bytes(12)) . '.' . $ext;
    $dir  = UPLOADS_PATH . '/' . $destSubDir;

    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        $error = 'Não foi possível criar a pasta de uploads.';
        return null;
    }

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nome)) {
        $error = 'Falha ao guardar o ficheiro no disco.';
        return null;
    }

    return $destSubDir . '/' . $nome;
}

// variante para posts sociais: aceita imagens e vídeos com limite maior
function handleUploadMedia(string $fileKey, string $destSubDir, ?string &$error = null): ?string {
    if (empty($_FILES[$fileKey]['name'])) return null;

    $file = $_FILES[$fileKey];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Erro no upload (código ' . $file['error'] . ').';
        return null;
    }

    $mime = mime_content_type($file['tmp_name']);

    $imageTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif'];
    $videoTypes = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/x-msvideo' => 'avi', 'video/webm' => 'webm'];
    $allTypes   = $imageTypes + $videoTypes;

    if (!isset($allTypes[$mime])) {
        $error = 'Tipo de ficheiro não permitido. Aceite: JPG, PNG, WebP, GIF, MP4, MOV.';
        return null;
    }

    $isVideo = isset($videoTypes[$mime]);
    $maxSize = $isVideo ? UPLOAD_MAX_SIZE_VIDEO : UPLOAD_MAX_SIZE;

    if ($file['size'] > $maxSize) {
        $label = $isVideo ? round($maxSize / 1024 / 1024 / 1024) . ' GB' : round($maxSize / 1024 / 1024) . ' MB';
        $error = "Ficheiro demasiado grande. Máximo {$label} para " . ($isVideo ? 'vídeos' : 'imagens') . '.';
        return null;
    }

    $ext  = $allTypes[$mime];
    $nome = bin2hex(random_bytes(12)) . '.' . $ext;
    $dir  = UPLOADS_PATH . '/' . $destSubDir;

    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        $error = 'Não foi possível criar a pasta de uploads.';
        return null;
    }

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nome)) {
        $error = 'Falha ao guardar o ficheiro no disco.';
        return null;
    }

    return $destSubDir . '/' . $nome;
}

// apaga um ficheiro de upload pelo caminho relativo a /uploads
// ex: deleteUpload('produtos/abc123.jpg')
// silencioso se o ficheiro não existir — sem erros desnecessários
function deleteUpload(string $relPath): void {
    $full = UPLOADS_PATH . '/' . ltrim($relPath, '/');
    if (is_file($full)) unlink($full);
}

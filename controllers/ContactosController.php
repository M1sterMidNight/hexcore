<?php
// ============================================================
// ContactosController.php — página de contactos e envio de mensagem
// ============================================================

class ContactosController {

    public function index(): void {
        $pageTitle = 'Contactos';
        require BASE_PATH . '/views/contactos/index.php';
    }

    // processa o formulário de contacto
    public function enviar(): void {
        $csrf     = $_POST['csrf_token'] ?? '';
        $nome     = trim($_POST['nome']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $assunto  = trim($_POST['assunto']  ?? '');
        $mensagem = trim($_POST['mensagem'] ?? '');

        if (!verifyCsrfToken($csrf) || empty($nome) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || empty($assunto) || empty($mensagem)) {
            $errors    = ['Preenche todos os campos correctamente.'];
            $formData  = compact('nome', 'email', 'assunto', 'mensagem');
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }

        // TODO: enviar email real com PHPMailer (includes/email.php)
        // por agora só fico com o registo no log
        $db = getDB();
        $db->prepare(
            'INSERT INTO emails_log (destinatario, assunto, template, status) VALUES (?, ?, "contacto", "enviado")'
        )->execute(['contacto@hexcore.pt', $assunto]);

        $success   = true;
        $pageTitle = 'Contactos';
        require BASE_PATH . '/views/contactos/index.php';
    }
}

<?php
// ============================================================
// config/secrets.example.php — template de configuração
// Copiar para secrets.php e preencher com os valores reais
//
// Em produção (VPS/servidor Apache) pode-se usar variáveis de
// ambiente no .htaccess em vez deste ficheiro:
//   SetEnv SECRET_DB_PASS     password-da-bd
//   SetEnv APP_ENCRYPT_KEY    chave-gerada
//   etc.
// ============================================================

// URL base do site (sem barra no fim)
define('SECRET_BASE_URL', 'https://www.teudominio.com');

// Base de dados MySQL
define('SECRET_DB_HOST', 'localhost');
define('SECRET_DB_NAME', 'hexcore');
define('SECRET_DB_USER', 'utilizador-da-bd');
define('SECRET_DB_PASS', 'password-da-bd');

// Email (SMTP Gmail — usar App Password)
// Criar em: https://myaccount.google.com/apppasswords
define('SECRET_MAIL_FROM',      'teu@gmail.com');
define('SECRET_MAIL_SMTP_USER', 'teu@gmail.com');
define('SECRET_MAIL_SMTP_PASS', 'xxxx xxxx xxxx xxxx');

// PayPal (sandbox para testes, paypal.com para produção)
define('SECRET_PAYPAL_EMAIL', 'teu-email@paypal.com');
define('SECRET_PAYPAL_URL',   'https://www.sandbox.paypal.com/cgi-bin/webscr');
// credenciais REST da app em developer.paypal.com — necessárias para pagar e reembolsar
define('SECRET_PAYPAL_CLIENT_ID',     '');
define('SECRET_PAYPAL_CLIENT_SECRET', '');
// '1' simula os reembolsos sem contactar o PayPal (só para demonstrações)
define('SECRET_PAYPAL_REEMBOLSO_SIMULADO', '0');

// Google reCAPTCHA v2
// Obter em: https://www.google.com/recaptcha/admin
define('SECRET_RECAPTCHA_SITE',   'chave-publica-do-recaptcha');
define('SECRET_RECAPTCHA_SECRET', 'chave-secreta-do-recaptcha');

// Chave de encriptação AES-256 para dados sensíveis (Buffer API keys, etc.)
// Gerar com: php -r "echo base64_encode(random_bytes(32));"
// Em produção pode ser definida no .htaccess: SetEnv APP_ENCRYPT_KEY <chave>
define('SECRET_ENCRYPT_KEY', 'chave-base64-gerada-com-random-bytes-32');

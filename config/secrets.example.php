<?php
// ============================================================
// config/secrets.example.php — template para produção
// Copiar para secrets.php e preencher com os valores reais
// OU definir as variáveis de ambiente no servidor (recomendado)
//
// Variáveis de ambiente esperadas (ex: Railway, Heroku, VPS):
//   APP_BASE_URL        = https://www.teudominio.com
//   DB_HOST             = host-da-bd
//   DB_NAME             = nome-da-bd
//   DB_USER             = utilizador-da-bd
//   DB_PASS             = password-da-bd
//   MAIL_FROM           = teu@email.com
//   MAIL_SMTP_USER      = teu@email.com
//   MAIL_SMTP_PASS      = app-password-do-gmail
//   PAYPAL_EMAIL        = teu-email-paypal@exemplo.com
//   PAYPAL_URL          = https://www.paypal.com/cgi-bin/webscr
// ============================================================

define('SECRET_BASE_URL',       'https://www.teudominio.com');

define('SECRET_DB_HOST',        'localhost');
define('SECRET_DB_NAME',        'hexcore');
define('SECRET_DB_USER',        'utilizador');
define('SECRET_DB_PASS',        'password-segura');

define('SECRET_MAIL_FROM',      'teu@email.com');
define('SECRET_MAIL_SMTP_USER', 'teu@email.com');
define('SECRET_MAIL_SMTP_PASS', 'app-password-do-gmail');

define('SECRET_PAYPAL_EMAIL',   'teu-email-paypal@exemplo.com');
define('SECRET_PAYPAL_URL',     'https://www.paypal.com/cgi-bin/webscr');

define('SECRET_RECAPTCHA_SITE',   'chave-publica-do-recaptcha');
define('SECRET_RECAPTCHA_SECRET', 'chave-secreta-do-recaptcha');

define('SECRET_ENCRYPT_KEY', base64_encode(random_bytes(32))); // gerar com: php -r "echo base64_encode(random_bytes(32));"

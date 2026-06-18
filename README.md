# HEXCORE
Loja online de tecnologia e gaming desenvolvida em PHP puro com MySQL. Projeto académico desenvolvido no âmbito do CTeSP de Informática e Comunicação Organizacional.

## Funcionalidades
- Loja com catálogo de produtos, categorias, subcategorias e marcas
- Sistema de encomendas com pagamento PayPal (sandbox)
- Gestão de stock com alertas automáticos
- Serviço de reparações com tracking de estado
- Blog com posts e categorias
- Painel de administração multi-role (cliente, trabalhador, gerente, admin) ( roles hardcoded o meu objetivo era depois melhorar as roles) 
- Agendamento de posts em redes sociais via Buffer API
- Sistema de chat interno entre departamentos
- Faturação automática em PDF
- Autenticação com CSRF, rate limiting e recuperação de password por email

## Stack
- **Backend:** PHP 8 (sem framework)
- **Base de dados:** MySQL com PDO
- **Frontend:** HTML, CSS, JavaScript vanilla
- **Email:** PHPMailer + Gmail SMTP
- **PDF:** FPDF
- **Pagamentos:** PayPal REST API (sandbox)

## Instalação local
1. Clonar o repositório para `htdocs/hexcore` (XAMPP) ou `/var/www/hexcore` (Apache)
2. Importar `sql/hexcore.sql` no phpMyAdmin
3. Copiar `config/secrets.example.php` para `config/secrets.php` e preencher as credenciais
4. Aceder a `http://localhost/hexcore`
Credenciais de teste após importar o SQL:
- **Admin:** `admin@hexcore.pt` / `admin123`
- **Cliente:** `cliente@hexcore.pt` / `admin123`
> Alterar as passwords imediatamente em produção.

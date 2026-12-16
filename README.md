# HEXCORE
Loja online de tecnologia e gaming desenvolvida em PHP puro com MySQL. Projeto académico desenvolvido no âmbito do CTeSP de Informática e Comunicação Organizacional.

## Funcionalidades
- Loja com catálogo de produtos, categorias, subcategorias e marcas
- Sistema de encomendas com pagamento PayPal (sandbox)
- Gestão de stock com alertas automáticos
- Serviço de reparações com tracking de estado
- Blog com posts e categorias
- Painel de administração com roles e permissões geridos na base de dados (`/painel/roles`), por departamento
- Reembolsos totais e parciais via PayPal: pedido do cliente, aprovação no painel, reposição de stock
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
5. Criar uma subcategoria em `/painel/subcategorias` antes do primeiro produto (é obrigatória e o SQL não traz nenhuma)

Quem já tinha importado a base de dados normalizada antes de existirem reembolsos deve fazer uma cópia de segurança e importar `sql/migracoes/2026-12-16_reembolsos_e_moradas.sql`. Depois (ou se já tinha os reembolsos) deve importar também `sql/migracoes/2026-12-16_contactos_catalogo_e_chat.sql`, que acrescenta os contactos, o catálogo de reparações e os canais partilhados do chat. O esquema anterior à normalização já não é suportado.

Para demonstrar reembolsos sem o PayPal, definir `SECRET_PAYPAL_REEMBOLSO_SIMULADO` como `'1'` em `config/secrets.php`. Com `'0'` é usada a API sandbox.

Credenciais de teste após importar o SQL:
- **Admin:** `admin@hexcore.pt` / `admin123`
- **Cliente:** o SQL não traz nenhum; criar em `/registo`
> Alterar as passwords imediatamente em produção.

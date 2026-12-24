# N'teka Prime Solution — Painel administrativo

Estrutura base (PHP OO + MVC + PDO + MySQL + Bootstrap 5) e Módulo 01: Gestão de Utilizadores.

## Requisitos
- PHP 8.1 ou superior (extensões `pdo_mysql`, `mbstring`)
- MySQL 5.7.8+ ou 8.x (ou MariaDB 10.2+)
- Apache com `mod_rewrite` (ou Nginx a apontar para `public/`)

## Estrutura

nteka-prime/
├── app/
│   ├── Controllers/   AuthController, DashboardController (+ User, Role, Permission, ActivityLog)
│   ├── Core/          Database, Router, Auth, Session, Csrf, View, Controller, Model, Validator
│   ├── Models/        User, Role, Permission, ActivityLog (próxima fase)
│   ├── Views/         layouts, auth, dashboard, partials, errors, users, roles, activity
│   └── helpers.php    e(), url(), asset(), old(), error(), can(), redirect(), abort()...
├── bootstrap/app.php  autoload, helpers, configuração
├── config/            app.php, database.php
├── database/          01_gestao_utilizadores.sql, seed_admin.php
├── public/            index.php (front controller), .htaccess, assets/
├── routes/            web.php (login/painel), admin.php (Módulo 01)
└── storage/logs/


## Instalação
1. Criar a base de dados:  `CREATE DATABASE nteka_prime CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. Importar `database/01_gestao_utilizadores.sql`.
3. Ajustar `config/database.php` (ou variáveis de ambiente `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Se o projecto estiver numa subpasta (ex.: `http://localhost/nteka-prime`), definir `'base_path' => '/nteka-prime'` em `config/app.php`.
5. Criar o primeiro administrador:
   `php database/seed_admin.php "Nome Completo" admin@nteka.co.ao "PalavraPasse1"`
6. Abrir `/login`.

Em produção: `APP_DEBUG=false` e o DocumentRoot a apontar para `public/`.

## Convenções
- **Rotas:** o 3.º argumento define o acesso — `null` (pública), `'guest'`, `'auth'` ou um código de permissão (`'users.editar'`). Qualquer rota `/admin` exige sessão mesmo sem o 3.º argumento.
- **POST:** todos os formulários POST precisam de `<?= csrf_field() ?>`; o Router rejeita pedidos sem token (erro 419).
- **Models:** usar sempre parâmetros nomeados (`:email`) no PDO; `paginate()` disponível no Model base.
- **Views:** escapar sempre com `e()`; nunca fazer SQL.
- **Formulários:** após erro, usar `old('campo')`, `error('campo')` e `invalid('campo')`.
- **Confirmação:** `<form data-confirm="Desactivar esta conta?">` pede confirmação antes de submeter.
- **Sessões:** o utilizador é relido em cada pedido; contas desactivadas ou sem perfil activo perdem o acesso de imediato.

## Próximos passos
Models (User, Role, Permission, ActivityLog) → Controllers do Módulo 01 → Views → Testes.

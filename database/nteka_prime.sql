-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 11, 2026 at 03:03 PM
-- Server version: 8.0.30
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nteka_prime`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `actor_user_id` int UNSIGNED DEFAULT NULL COMMENT 'Responsável pela operação',
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Ex.: user.created, user.deactivated, role.permissions_synced',
  `entity` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Ex.: user, role, permission',
  `entity_id` int UNSIGNED DEFAULT NULL,
  `details` json DEFAULT NULL COMMENT 'Valores antes/depois (sem password)',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `actor_user_id`, `action`, `entity`, `entity_id`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, NULL, 'user.created', 'user', 1, '{\"origem\": \"seed\", \"primeiro_admin\": true}', NULL, NULL, '2026-12-10 15:13:45');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int UNSIGNED NOT NULL,
  `code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Formato: modulo.operacao',
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operation` enum('consultar','criar','editar','publicar','activar','desactivar') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `code`, `name`, `description`, `module`, `operation`, `created_at`) VALUES
(1, 'users.consultar', 'Consultar utilizadores', NULL, 'users', 'consultar', '2026-12-10 14:37:25'),
(2, 'users.criar', 'Criar utilizadores', NULL, 'users', 'criar', '2026-12-10 14:37:25'),
(3, 'users.editar', 'Editar utilizadores', NULL, 'users', 'editar', '2026-12-10 14:37:25'),
(4, 'users.activar', 'Activar utilizadores', NULL, 'users', 'activar', '2026-12-10 14:37:25'),
(5, 'users.desactivar', 'Desactivar utilizadores', NULL, 'users', 'desactivar', '2026-12-10 14:37:25'),
(6, 'roles.consultar', 'Consultar perfis', NULL, 'roles', 'consultar', '2026-12-10 14:37:25'),
(7, 'roles.criar', 'Criar perfis', NULL, 'roles', 'criar', '2026-12-10 14:37:25'),
(8, 'roles.editar', 'Editar perfis e atribuir permissões', NULL, 'roles', 'editar', '2026-12-10 14:37:25'),
(9, 'roles.activar', 'Activar perfis', NULL, 'roles', 'activar', '2026-12-10 14:37:25'),
(10, 'roles.desactivar', 'Desactivar perfis', NULL, 'roles', 'desactivar', '2026-12-10 14:37:25'),
(11, 'permissions.consultar', 'Consultar permissões', NULL, 'permissions', 'consultar', '2026-12-10 14:37:25'),
(12, 'activity.consultar', 'Consultar histórico', NULL, 'activity', 'consultar', '2026-12-10 14:37:25');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_system` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Perfil de sistema (ex.: Administrador) não pode ser desactivado',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `status`, `is_system`, `created_at`, `updated_at`) VALUES
(1, 'Administrador', 'Gerir utilizadores, perfis, permissões e funcionalidades administrativas.', 'active', 1, '2026-12-10 14:37:25', '2026-12-10 14:37:25'),
(2, 'Gestor de Conteúdo', 'Gerir conteúdos institucionais conforme as permissões atribuídas.', 'active', 0, '2026-12-10 14:37:25', '2026-12-10 14:37:25'),
(3, 'Gestor Comercial', 'Gerir contactos e solicitações comerciais conforme as permissões atribuídas.', 'active', 0, '2026-12-10 14:37:25', '2026-12-10 14:37:25');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int UNSIGNED NOT NULL,
  `permission_id` int UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`) VALUES
(1, 1, '2026-12-10 14:37:25'),
(1, 2, '2026-12-10 14:37:25'),
(1, 3, '2026-12-10 14:37:25'),
(1, 4, '2026-12-10 14:37:25'),
(1, 5, '2026-12-10 14:37:25'),
(1, 6, '2026-12-10 14:37:25'),
(1, 7, '2026-12-10 14:37:25'),
(1, 8, '2026-12-10 14:37:25'),
(1, 9, '2026-12-10 14:37:25'),
(1, 10, '2026-12-10 14:37:25'),
(1, 11, '2026-12-10 14:37:25'),
(1, 12, '2026-12-10 14:37:25');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Hash gerado com password_hash()',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_primary_admin` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'RN07: primeiro administrador',
  `primary_admin_guard` tinyint(1) GENERATED ALWAYS AS (if((`is_primary_admin` = 1),1,NULL)) STORED,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `status`, `is_primary_admin`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'Adiministrador_Nteka', 'nteka_prime@gmail.com.com', NULL, '$2y$12$yuxZDjI2Hu4HNIjlCLU5E.OinnryMB5DKjm045GLaEY.AGiaAbEKq', 'active', 1, '2026-12-11 15:56:42', '2026-12-10 15:13:45', '2026-12-11 15:56:42');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` int UNSIGNED NOT NULL,
  `role_id` int UNSIGNED NOT NULL,
  `assigned_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`user_id`, `role_id`, `assigned_by`, `created_at`) VALUES
(1, 1, NULL, '2026-12-10 15:13:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_actor` (`actor_user_id`),
  ADD KEY `idx_logs_entity` (`entity`,`entity_id`),
  ADD KEY `idx_logs_action` (`action`),
  ADD KEY `idx_logs_created_at` (`created_at`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_permissions_code` (`code`),
  ADD UNIQUE KEY `uq_permissions_module_op` (`module`,`operation`),
  ADD KEY `idx_permissions_module` (`module`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_name` (`name`),
  ADD KEY `idx_roles_status` (`status`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `idx_role_permissions_perm` (`permission_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_primary_admin` (`primary_admin_guard`),
  ADD KEY `idx_users_status` (`status`),
  ADD KEY `idx_users_name` (`name`),
  ADD KEY `idx_users_phone` (`phone`),
  ADD KEY `idx_users_created_at` (`created_at`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `idx_user_roles_role` (`role_id`),
  ADD KEY `fk_user_roles_assigner` (`assigned_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_logs_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_role_perm_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_role_perm_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_user_roles_assigner` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- ===== MÓDULO 03: GESTÃO INSTITUCIONAL =====
-- M03 - Gestão Institucional. Idempotente para instalações com/sem tabelas antigas.
CREATE TABLE IF NOT EXISTS company (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(40) NULL,
  presentation TEXT NULL,
  history TEXT NULL,
  mission TEXT NULL,
  vision TEXT NULL,
  values_text TEXT NULL,
  differentiators TEXT NULL,
  status ENUM('rascunho','ativo','inativo') NOT NULL DEFAULT 'rascunho',
  published_at DATETIME NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_company_public (status,published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE company
  ADD COLUMN IF NOT EXISTS email VARCHAR(190) NULL,
  ADD COLUMN IF NOT EXISTS phone VARCHAR(40) NULL,
  ADD COLUMN IF NOT EXISTS values_text TEXT NULL,
  ADD COLUMN IF NOT EXISTS status ENUM('rascunho','ativo','inativo') NOT NULL DEFAULT 'rascunho',
  ADD COLUMN IF NOT EXISTS published_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS updated_by INT UNSIGNED NULL;

SET @has_valores = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='company' AND COLUMN_NAME='valores');
SET @sql = IF(@has_valores>0, 'UPDATE company SET values_text=COALESCE(values_text,valores) WHERE valores IS NOT NULL', 'SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_estado_company = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='company' AND COLUMN_NAME='estado');
SET @sql = IF(@has_estado_company>0, "UPDATE company SET status=CASE WHEN estado='ativo' THEN 'ativo' ELSE 'inativo' END", 'SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
UPDATE company SET published_at = COALESCE(published_at, updated_at, NOW()) WHERE status='ativo';

CREATE TABLE IF NOT EXISTS team_members (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  company_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  position VARCHAR(255) NOT NULL,
  biography TEXT NULL,
  media_id INT UNSIGNED NULL,
  photo VARCHAR(500) NULL,
  display_order INT NOT NULL DEFAULT 0,
  status ENUM('ativo','inativo') NOT NULL DEFAULT 'inativo',
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_team_public (status,published_at,display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE team_members
  ADD COLUMN IF NOT EXISTS company_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS media_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS status ENUM('ativo','inativo') NOT NULL DEFAULT 'inativo';
ALTER TABLE team_members MODIFY COLUMN photo VARCHAR(500) NULL;
SET @has_estado_team = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='team_members' AND COLUMN_NAME='estado');
SET @sql = IF(@has_estado_team>0, "UPDATE team_members SET status=CASE WHEN estado='ativo' THEN 'ativo' ELSE 'inativo' END", 'SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
UPDATE team_members SET published_at = COALESCE(published_at, updated_at, NOW()) WHERE status='ativo';

INSERT IGNORE INTO permissions (code,name,description,module,operation,created_at) VALUES
('institutional.consultar','Consultar informações institucionais','Consultar conteúdo institucional','institutional','consultar',NOW()),
('institutional.editar','Editar informações institucionais','Criar e editar conteúdo institucional','institutional','editar',NOW()),
('institutional.publicar','Publicar informações institucionais','Publicar ou ocultar conteúdo institucional','institutional','publicar',NOW()),
('team.consultar','Consultar equipa','Listar membros da equipa','team','consultar',NOW()),
('team.criar','Criar membros da equipa','Registar membros da equipa','team','criar',NOW()),
('team.editar','Editar membros da equipa','Editar e ordenar membros da equipa','team','editar',NOW()),
('team.activar','Activar membros da equipa','Activar ou desactivar membros da equipa','team','activar',NOW());

-- Administrador recebe todas as permissões M03. Gestor de Conteúdo recebe gestão editorial.
INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.name='Administrador' AND p.module IN ('institutional','team');
INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.name='Gestor de Conteúdo' AND p.module IN ('institutional','team');

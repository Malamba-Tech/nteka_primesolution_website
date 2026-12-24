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

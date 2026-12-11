<?php
declare(strict_types=1);

/**
 * Cria o primeiro administrador (RN07). Usa as credenciais de config/database.php.
 * Uso: php database/seed_admin.php "Nome" email@dominio.com "PalavraPasse1"
 */
if (PHP_SAPI !== 'cli') {
    exit('Executar apenas pela linha de comandos.');
}

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;
use App\Core\Validator;

[, $name, $email, $password] = array_pad($argv, 4, null);
$data = ['name' => $name, 'email' => mb_strtolower((string) $email), 'password' => $password];

$errors = Validator::make($data, [
    'name'     => 'required|max:150',
    'email'    => 'required|email|max:190',
    'password' => 'required|password',
], ['name' => 'nome', 'email' => 'e-mail', 'password' => 'palavra-passe']);

if ($errors) {
    exit(implode("\n", $errors) . "\nUso: php database/seed_admin.php \"Nome\" email@dominio.com \"PalavraPasse1\"\n");
}

$pdo = Database::connection();

if ($pdo->query('SELECT COUNT(*) FROM users WHERE is_primary_admin = 1')->fetchColumn() > 0) {
    exit("O primeiro administrador já existe.\n");
}

try {
    $pdo->beginTransaction();

    $pdo->prepare('INSERT INTO users (name, email, password, status, is_primary_admin)
                   VALUES (:name, :email, :password, "active", 1)')
        ->execute([
            ':name'     => $data['name'],
            ':email'    => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
    $userId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO user_roles (user_id, role_id)
                   SELECT :uid, id FROM roles WHERE name = "Administrador"')
        ->execute([':uid' => $userId]);

    $pdo->prepare('INSERT INTO activity_logs (actor_user_id, action, entity, entity_id, details)
                   VALUES (NULL, "user.created", "user", :uid, :details)')
        ->execute([':uid' => $userId, ':details' => json_encode(['origem' => 'seed', 'primeiro_admin' => true])]);

    $pdo->commit();
    echo "Primeiro administrador criado (ID {$userId}).\n";
} catch (PDOException $e) {
    $pdo->rollBack();
    exit('Erro: ' . $e->getMessage() . "\n");
}

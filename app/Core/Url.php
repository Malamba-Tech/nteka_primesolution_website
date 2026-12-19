<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * URLs absolutos (para e-mails). A base vem SEMPRE da configuração (app.url / APP_URL):
 * nunca do cabeçalho Host do pedido, que o atacante controla (senão podia mandar a vítima
 * uma ligação de recuperação para o domínio dele). Só em modo debug há alternativa, para desenvolvimento.
 */
final class Url
{
    public static function absolute(string $path): string
    {
        $base = rtrim((string) (config('app.url') ?: getenv('APP_URL') ?: ''), '/');

        if ($base === '') {
            if (!config('app.debug')) {
                throw new RuntimeException("Defina 'url' em config/app.php (ou a variável APP_URL) com o endereço público do site.");
            }
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host   = preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', (string) ($_SERVER['HTTP_HOST'] ?? '')) ? $_SERVER['HTTP_HOST'] : 'localhost';
            $base   = $scheme . '://' . $host . rtrim((string) config('app.base_path', ''), '/');
        }

        return $base . '/' . ltrim($path, '/');
    }
}

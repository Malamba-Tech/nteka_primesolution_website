<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Renderiza Views (app/Views) dentro de um layout.
 */
final class View
{
    public static function render(
        string $view,
        array $data = [],
        ?string $layout = 'layouts/admin'
    ): void {

        $content = self::partial($view, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        echo self::partial($layout, $data + [
            'content' => $content
        ]);
    }

    /**
     * Carrega uma View ou componente parcial.
     */
    public static function partial(
        string $view,
        array $data = []
    ): string {

        $view = str_replace('\\', '/', trim($view, '/'));

        $basePath = defined('BASE_PATH')
            ? BASE_PATH
            : dirname(__DIR__, 2);

        $file = $basePath
              . DIRECTORY_SEPARATOR . 'app'
              . DIRECTORY_SEPARATOR . 'Views'
              . DIRECTORY_SEPARATOR
              . str_replace('/', DIRECTORY_SEPARATOR, $view)
              . '.php';

        if (!is_file($file)) {
            throw new RuntimeException(
                "View não encontrada: {$view}. Caminho procurado: {$file}"
            );
        }

        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}

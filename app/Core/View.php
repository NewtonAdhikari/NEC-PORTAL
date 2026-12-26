<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    /**
     * Render a view, optionally wrapped in a layout.
     * $data is extracted as variables; special keys: $title, $content.
     */
    public static function render(string $view, array $data = [], ?string $layout = null): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = BASE_PATH . '/views/' . $view . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            exit('View not found: ' . $view);
        }
        ob_start();
        include $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }
        include BASE_PATH . '/views/' . $layout;
    }
}

<?php

declare(strict_types=1);

namespace Core;

class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $basePath = __DIR__ . '/../views/';
        $templateFile = $basePath . ltrim($template, '/') . '.php';

        if (!file_exists($templateFile)) {
            http_response_code(500);
            die("View template not found: " . htmlspecialchars($templateFile));
        }

        // Extract variables to local scope
        extract($data, EXTR_SKIP);

        // Capture template content
        ob_start();
        require $templateFile;
        $content = ob_get_clean();

        if ($layout) {
            $layoutFile = $basePath . ltrim($layout, '/') . '.php';
            if (file_exists($layoutFile)) {
                require $layoutFile;
                return;
            }
        }

        echo $content;
    }
}


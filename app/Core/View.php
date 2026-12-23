<?php
namespace App\Core;

class View
{
    /** Render một view trong layout (mặc định "app"). */
    public static function render(string $view, array $data = [], ?string $layout = 'app'): void
    {
        $content = self::capture($view, $data);
        if ($layout !== null) {
            $data['content'] = $content;
            echo self::capture('layouts/' . $layout, $data);
        } else {
            echo $content;
        }
    }

    public static function capture(string $view, array $data = []): string
    {
        $file = BASE_PATH . '/resources/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string) ob_get_clean();
    }
}

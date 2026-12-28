<?php

declare(strict_types=1);

namespace App;

final class View
{
    public function __construct(
        private readonly string $dir,
        private readonly array $shared = [],
    ) {
    }

    /** Рендерит шаблон и оборачивает его в layout.php. */
    public function render(string $template, array $vars = []): string
    {
        $vars += $this->shared;
        $content = $this->partial($template, $vars);
        return $this->partial('layout', $vars + ['content' => $content, 'title' => null]);
    }

    public function partial(string $template, array $vars = []): string
    {
        $file = $this->dir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Шаблон не найден: $template");
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}

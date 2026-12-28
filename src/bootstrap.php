<?php

declare(strict_types=1);

// Простой PSR-4 автозагрузчик: App\Foo\Bar -> src/Foo/Bar.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/helpers.php';

$dataDir = dirname(__DIR__) . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}

return [
    'dsn' => getenv('BLOG_DSN') ?: 'sqlite:' . $dataDir . '/blog.sqlite',
    'per_page' => 5,
    'site_name' => getenv('BLOG_NAME') ?: 'Мини-блог',
];

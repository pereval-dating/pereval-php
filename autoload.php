<?php
declare(strict_types=1);

spl_autoload_register(static function (string $name): void {
    if (preg_match('/^Pereval\\\\([A-Za-z0-9]+)$/D', $name, $match)) {
        $file = __DIR__ . '/src/' . $match[1] . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

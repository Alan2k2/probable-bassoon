<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    if (preg_match('/^Cms\\\\([A-Za-z]+)$/D', $class, $match)) {
        require __DIR__ . '/' . $match[1] . '.php';
    }
});

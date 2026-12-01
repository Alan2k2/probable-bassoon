<?php
declare(strict_types=1);

namespace Cms;

final class Config
{
    public static function get(string $name, string $default = ''): string
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }

    public static function local(): bool
    {
        return self::get('CMS_ENV') === 'development';
    }
}

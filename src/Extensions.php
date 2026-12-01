<?php
declare(strict_types=1);

namespace Cms;

use RuntimeException;

final class Extensions
{
    private array $filters = [];
    private string $theme;

    public function __construct(string $root)
    {
        $theme = Config::get('CMS_THEME', 'classic');
        $this->theme = $root . '/themes/' . self::name($theme);
        foreach (explode(',', Config::get('CMS_PLUGINS')) as $plugin) {
            if (trim($plugin) === '') {
                continue;
            }
            $register = require $root . '/plugins/' . self::name(trim($plugin)) . '.php';
            $register($this);
        }
    }

    private static function name(string $name): string
    {
        if (!preg_match('/^[a-z][a-z0-9-]{0,62}$/D', $name)) {
            throw new RuntimeException('Invalid extension name.');
        }
        return $name;
    }

    public function on(string $hook, callable $filter): void
    {
        $this->filters[$hook][] = $filter;
    }

    public function filter(string $hook, string $value): string
    {
        foreach ($this->filters[$hook] ?? [] as $filter) {
            $value = $filter($value);
        }
        return $value;
    }

    public function render(string $view, array $data): void
    {
        require $this->theme . '/' . $view . '.php';
    }
}

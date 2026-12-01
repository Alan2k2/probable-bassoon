<?php
declare(strict_types=1);

return static function (\Cms\Extensions $extensions): void {
    $extensions->on('site.title', static fn (string $title): string => $title . ' Journal');
};

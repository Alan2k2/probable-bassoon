<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (in_array($path, ['/site.css', '/bootstrap.min.css', '/bootstrap.LICENSE.txt'], true)) {
    return false;
}
require dirname(__DIR__) . '/public/index.php';

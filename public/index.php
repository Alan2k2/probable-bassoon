<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Cms\Config;
use Cms\Http;
use Cms\Integrity;
use Cms\Kernel;

Http::headers();
try {
    if (!Config::local()) {
        Integrity::verify(dirname(__DIR__));
    }
    (new Kernel(dirname(__DIR__)))->run();
} catch (Throwable $error) {
    error_log('CMS request failed: ' . $error::class . ' at ' . $error->getFile() . ':' . $error->getLine());
    Http::error(503, 'The CMS is temporarily unavailable.');
}

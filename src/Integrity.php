<?php
declare(strict_types=1);

namespace Cms;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class Integrity
{
    public static function manifest(string $root): string
    {
        $paths = [];
        foreach (['src', 'public', 'bin', 'database', 'themes', 'plugins', 'ops'] as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
                "$root/$directory",
                RecursiveDirectoryIterator::SKIP_DOTS
            ));
            foreach ($iterator as $entry) {
                if ($entry->isLink() || !$entry->isFile()) {
                    throw new RuntimeException('Invalid core file.');
                }
                $paths[] = substr($entry->getPathname(), strlen($root) + 1);
            }
        }
        sort($paths, SORT_STRING);
        $hashes = [];
        foreach ($paths as $path) {
            $hash = hash_file('sha256', "$root/$path");
            if ($hash === false) {
                throw new RuntimeException('Cannot hash core file.');
            }
            $hashes[$path] = $hash;
        }
        return json_encode($hashes, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    public static function verify(string $root): void
    {
        $key = base64_decode(Config::get('CMS_INTEGRITY_PUBLIC_KEY'), true);
        $manifest = @file_get_contents("$root/var/core.json");
        $signatureFile = @file_get_contents("$root/var/core.sig");
        $signature = $signatureFile === false ? false : base64_decode(trim($signatureFile), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || $manifest === false || !sodium_crypto_sign_verify_detached($signature, $manifest, $key)
            || !hash_equals($manifest, self::manifest($root))) {
            throw new RuntimeException('Core integrity verification failed.');
        }
    }
}

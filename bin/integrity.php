<?php
declare(strict_types=1);

use Cms\Config;
use Cms\Integrity;

$root = dirname(__DIR__);
require "$root/src/bootstrap.php";

switch ($argv[1] ?? '') {
    case 'keygen':
        $key = sodium_crypto_sign_keypair();
        echo 'CMS_INTEGRITY_PRIVATE_KEY=' . base64_encode(sodium_crypto_sign_secretkey($key)) . PHP_EOL;
        echo 'CMS_INTEGRITY_PUBLIC_KEY=' . base64_encode(sodium_crypto_sign_publickey($key)) . PHP_EOL;
        break;
    case 'sign':
        $key = base64_decode(Config::get('CMS_INTEGRITY_PRIVATE_KEY'), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException('A valid Ed25519 private key is required.');
        }
        $manifest = Integrity::manifest($root);
        if (!is_dir("$root/var") && !mkdir("$root/var", 0755)) {
            throw new RuntimeException('Cannot create the integrity directory.');
        }
        $signature = sodium_crypto_sign_detached($manifest, $key);
        if (file_put_contents("$root/var/core.json", $manifest) === false
            || file_put_contents("$root/var/core.sig", base64_encode($signature) . PHP_EOL) === false) {
            throw new RuntimeException('Cannot write the integrity manifest.');
        }
        break;
    case 'verify':
        Integrity::verify($root);
        echo "Core integrity verified.\n";
        break;
    default:
        fwrite(STDERR, "Usage: php bin/integrity.php keygen|sign|verify\n");
        exit(1);
}

<?php
declare(strict_types=1);

use Cms\Config;
use Cms\Database;

require dirname(__DIR__) . '/src/bootstrap.php';

$email = strtolower(trim(Config::get('CMS_ADMIN_EMAIL')));
$password = rtrim((string) fgets(STDIN, 1026), "\r\n");
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
    || strlen($password) < 15 || strlen($password) > 1024) {
    fwrite(STDERR, "Set CMS_ADMIN_EMAIL and supply a 15–1024 byte password on stdin.\n");
    exit(1);
}

$db = Database::connect();
$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
foreach (explode(';', $schema) as $statement) {
    if (trim($statement) !== '') {
        $db->exec($statement);
    }
}
$query = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
try {
    $query->execute([$email, password_hash($password, PASSWORD_ARGON2ID)]);
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) !== 1062) {
        throw $error;
    }
    fwrite(STDERR, "That admin account already exists.\n");
    exit(1);
}
echo "Schema and admin account created.\n";

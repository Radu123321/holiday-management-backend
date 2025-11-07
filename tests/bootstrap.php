<?php

require __DIR__ . '/../vendor/autoload.php';

function getTestPdo(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ?: '3306';
        $dbname = getenv('DB_NAME') ?: 'holiday_management_test';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';

        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
            $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = true;
        }

        $pdo = new PDO($dsn, $user, $pass, $options);

        recreateTestDatabase($pdo, $host, $port, $dbname, $user, $pass);
        $pdo->exec("USE `{$dbname}`");
    }

    return $pdo;
}

function recreateTestDatabase(PDO $pdo, string $host, string $port, string $dbname, string $user, string $pass): void
{
    $pdo->exec("DROP DATABASE IF EXISTS `{$dbname}`");
    $pdo->exec("CREATE DATABASE `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $schemaPath = __DIR__ . '/../database_schema.sql';
    $schema = file_get_contents($schemaPath);

    if ($schema === false) {
        throw new RuntimeException('Unable to read database schema.');
    }

    importSchemaUsingCli($host, $port, $dbname, $user, $pass, $schema);
}

function importSchemaUsingCli(string $host, string $port, string $dbname, string $user, string $pass, string $schema): void
{
    $binary = getenv('MYSQL_BIN') ?: 'mysql';
    $command = [$binary, '-h', $host, '-P', $port, '-u', $user, '--default-character-set=utf8mb4'];

    if ($pass !== '') {
        $command[] = '-p' . $pass;
    }

    $command[] = $dbname;

    $descriptorSpec = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptorSpec, $pipes, null, null, ['bypass_shell' => true]);

    if (!is_resource($process)) {
        throw new RuntimeException('Unable to execute mysql client. Set MYSQL_BIN environment variable if necessary.');
    }

    fwrite($pipes[0], $schema);
    fclose($pipes[0]);

    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);

    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        throw new RuntimeException('mysql client failed: ' . $stderr ?: $stdout);
    }
}


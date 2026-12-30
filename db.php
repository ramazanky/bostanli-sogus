<?php
declare(strict_types=1);

function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'localhost';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'bostanliSogus';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '123';

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $name
    );

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    [22:44, 30.12.2026] Musa Furkan: Grup kaptanı olarak sen atıcaksın dimi ödevi
[23:27, 30.12.2026] +90 537 263 46 20: <?php
function getDbConnection(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=127.0.0.1;dbname=bostanli_sogus;charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, 'bostanli_user', getenv('DB_PASS') ?: '', $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('DB baglanti hatasi: ' . $e->getMessage());
        http_response_code(500);
        exit('Veritabani baglantisi kurulamadi.');
    }
}

    return $pdo;
}

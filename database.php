<?php
// ============================================================
// database.php — Edite usuário e senha do MySQL
// ============================================================

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'bd_urnaeletronica2');
define('DB_USER', 'root_api');       // ← seu usuário MySQL
define('DB_PASS', 'arch@02022010');  // ← sua senha MySQL

function getDB()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }
    return $pdo;
}

<?php
require __DIR__ . '/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
define('JWT_SECRET', 'dileeppatel12345');
define('JWT_ISSUER', 'http://localhost/restApi');
define('JWT_EXPIRE_TIME', 3600);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function dbConnect(): mysqli
{
    try {
        $host = "localhost";
        $user = "root";
        $pass = "";
        $db   = "rums_db";
        $conn = new mysqli($host, $user, $pass, $db);
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        http_response_code(500);
        die(json_encode([
            "status" => false,
            "message" => "Database connection failed"
        ]));
    }
}

<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
function authenticate()
{
    $headers = getallheaders();
    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(["status" => false, "message" => "Token required"]);
        exit;
    }
    $token = str_replace("Bearer ", "", $headers['Authorization']);
    try {
        $decoded = JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
        return $decoded->data;
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(["status" => false, "message" => "Invalid or expired token"]);
        exit;
    }
}
?>
<?php
require_once 'config.php';
use Firebase\JWT\JWT;
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Length: 0");
header("Content-Type: application/json");
$data = file_get_contents("php://input");
function sanitize($value)
{
    return htmlspecialchars(strip_tags(trim($value)));
}
function validateApiRequest(array $data, array $rules): array
{
    $errors = [];
    foreach ($rules as $field => $ruleSet) {
        $value = trim($data[$field] ?? '');
        foreach (explode('|', $ruleSet) as $rule) {
            if ($rule === 'required' && empty($value)) {
                $errors[$field][] = "$field is required";
            }
            if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field][] = "Invalid email format";
            }
            if (strpos($rule, 'min:') === 0) {
                $min = (int) explode(':', $rule)[1];
                if (strlen($value) < $min) {
                    $errors[$field][] = "$field must be at least $min characters";
                }
            }
            if (strpos($rule, 'max:') === 0) {
                $max = (int) explode(':', $rule)[1];
                if (strlen($value) > $max) {
                    $errors[$field][] = "$field must be at max $max characters";
                }
            }
        }
    }
    return $errors;
}

$request_method = $_SERVER['REQUEST_METHOD'];
switch ($request_method) {
    case "POST":
        $rules = [
            "email"    => "required|email",
            "password" => "required|min:6"
        ];
        if (!$data) {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "Invalid JSON payload"
            ]);
            exit;
        }
        $data = json_decode($data, true);
        $errors = validateApiRequest($data, $rules);
        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "errors" => $errors
            ]);
            exit;
        }
        $data['email']  = sanitize($data['email']);
        $data['password'] = sanitize($data['password']);
        $conn = dbConnect();
        $stmt = $conn->prepare("SELECT id, name, email, password, role_id FROM users WHERE email=? AND status=1");
        $stmt->bind_param("s", $data['email']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        if (!$user || !password_verify($data['password'], $user['password'])) {
            http_response_code(401);
            echo json_encode(["status" => false, "message" => "Invalid credentials"]);
            exit;
        }

        $payload = [
            "iss" => JWT_ISSUER,
            "iat" => time(),
            "exp" => time() + JWT_EXPIRE_TIME,
            "data" => [
                "user_id" => (int)$user['id'],
                "email"   => (string)$user['email'],
                "role_id" => (int)$user['role_id']
            ]
        ];
        $jwt = JWT::encode($payload, JWT_SECRET, 'HS256');
        #$jwt = "";
        echo json_encode([
            "status" => true,
            "token" => $jwt
        ]);
        break;
    default:
        echo json_encode([
            "status" => false,
            "message" => "Method Not Allowed"
        ]);
        http_response_code(405);
        break;
}

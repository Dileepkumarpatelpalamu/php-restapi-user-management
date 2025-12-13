<?php
include 'config.php';
include 'jwt_middleware.php';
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
            // required
            if ($rule === 'required' && empty($value)) {
                $errors[$field][] = "$field is required";
            }
            // email
            if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field][] = "Invalid email format";
            }
            // min length
            if (strpos($rule, 'min:') === 0) {
                $min = (int) explode(':', $rule)[1];
                if (strlen($value) < $min) {
                    $errors[$field][] = "$field must be at least $min characters";
                }
            }
            // max length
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


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rules = [
        "name"     => "required",
        "email"    => "required|email",
        "mobile_no" => "required|min:10|max:10",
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
    $data['name']     = sanitize($data['name']);
    $data['email']  = sanitize($data['email']);
    $data['mobile_no'] = sanitize($data['mobile_no']);
    $data['password'] = sanitize($data['password']);
    $conn = dbConnect();
    $role_id = 3;
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $data['email']);
    if ($stmt->execute()) {
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            http_response_code(409);
            echo json_encode([
                "status" => false,
                "message" => "Email already exists"
            ]);
            $stmt->close();
            $conn->close();
            exit;
        } else {
            $password_hashed = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, mobile,role_id,password) VALUES (?, ?, ?,?,?)");
            $stmt->bind_param("sssis", $data['name'], $data['email'], $data['mobile_no'], $role_id, $password_hashed);
            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode([
                    "status" => true,
                    "message" => "Data inserted successfully"
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    "status" => false,
                    "message" => "Failed to insert data"
                ]);
            }
        }
        $stmt->close();
        $conn->close();
    }
} else if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    $request = $_SERVER['REQUEST_URI'];
    $segments = explode('/', trim($request, '/'));
    if (isset($segments[2]) && isset($segments[2])) {
        $userId = (int)$segments[2];
        if ($userId <= 0) {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "Invalid user ID"
            ]);
            exit;
        }
        $rules = [
            "name"     => "required",
            "mobile_no" => "required|min:10|max:10"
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
        $data['name']     = sanitize($data['name']);
        $data['mobile_no'] = sanitize($data['mobile_no']);
        $user = authenticate();
        if ($user->role_id != 1 or $user->role_id != 2) {
            http_response_code(403);
            echo json_encode([
                "status" => false,
                "message" => "Access denied. This action is allowed only for Admin and Super Admin."
            ]);
            exit;
        }
        $conn = dbConnect();
        $stmt = $conn->prepare("UPDATE users SET name = ?, mobile = ? WHERE id = ?");
        $stmt->bind_param("ssi", $data['name'], $data['mobile_no'], $userId);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode([
                "status" => true,
                "message" => "user updated successfully"
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "User update failed",
            ]);
        }
    } else {
        echo json_encode([
            "status" => false,
            "message" => "User ID is required for update"
        ]);
    }
} else if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $request = $_SERVER['REQUEST_URI'];
    $segments = explode('/', trim($request, '/'));
    $conn = dbConnect();
    if (isset($segments[2]) && $segments[2] == "all_data") {
        $stmt = $conn->prepare("SELECT id, name, email, mobile FROM users");
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $users = $result->fetch_all(MYSQLI_ASSOC);
            http_response_code(200);
            echo json_encode([
                "status" => true,
                "data" => $users
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "Not data found"
            ]);
        }
    } else {
        $userId = (int)$segments[2];
        if ($userId <= 0) {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "Invalid user ID"
            ]);
            exit;
        }
        $stmt = $conn->prepare("SELECT id, name, email, mobile FROM users where id=?");
        $stmt->bind_param("i", $userId);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            http_response_code(200);
            echo json_encode([
                "status" => true,
                "data" => $user
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "Not data found"
            ]);
        }
    }
} else if ($_SERVER['REQUEST_METHOD'] == 'DELETE') {
    $request = $_SERVER['REQUEST_URI'];
    $segments = explode('/', trim($request, '/'));
    $user = authenticate();
    if ($user->role_id != 1 or $user->role_id != 2) {
        http_response_code(403);
        echo json_encode([
            "status" => false,
            "message" => "Access denied. This action is allowed only for Admin and Super Admin."
        ]);
        exit;
    }
    $conn = dbConnect();
    if (isset($segments[2]) && !empty($segments[2])) {
        $userId = (int)$segments[2];
        if ($userId <= 0) {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "Invalid user ID"
            ]);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM users where id=?");
        $stmt->bind_param("i", $userId);
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode([
                "status" => true,
                "message" => "user deleted successfully"
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "User deleted failed",
            ]);
        }
    }
} else {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Method Not Allowed"
    ]);
}

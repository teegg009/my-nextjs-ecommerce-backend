<?php
require_once '../../config/database.php';

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['email']) || empty($data['password'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Please enter email and password"]);
    exit();
}

$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $data['email']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($data['password'], $user['password'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Incorrect email or password"]);
    exit();
}

$payload = base64_encode(json_encode([
    "user_id" => (int)$user['id'],
    "email"   => $user['email'],
    "exp"     => time() + 86400,
]));
$signature = hash_hmac('sha256', $payload, TOKEN_SECRET);
$token = $payload . '.' . $signature;

echo json_encode([
    "success" => true,
    "message" => "Login successful",
    "token"   => $token,
    "user"    => [
        "id"    => (int)$user['id'],
        "name"  => $user['name'],
        "email" => $user['email'],
        "role"  => $user['role'],
    ],
]);
<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200); exit();
}

$host     = "localhost";
$db_name  = "ecommerce";  
$username = "root";
$password = "";

$conn = new mysqli($host, $username, $password, $db_name);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "DB Error: " . $conn->connect_error]);
    exit();
}

// ใช้เซ็นลายเซ็น (HMAC) ให้ auth token กันการปลอมแปลง payload
define('TOKEN_SECRET', 'pcshop-dev-secret-change-me');

// ตรวจสอบ Bearer token จาก Authorization header คืนค่า user_id หรือ null ถ้า token ไม่ถูกต้อง/หมดอายุ
function getAuthenticatedUserId() {
    $authHeader = '';
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strtolower($name) === 'authorization') { $authHeader = $value; break; }
        }
    } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    }

    if (!$authHeader || !preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
        return null;
    }

    $parts = explode('.', $m[1]);
    if (count($parts) !== 2) return null;

    [$payload, $signature] = $parts;
    if (!hash_equals(hash_hmac('sha256', $payload, TOKEN_SECRET), $signature)) return null;

    $claims = json_decode(base64_decode($payload), true);
    if (!$claims || !isset($claims['user_id'], $claims['exp']) || $claims['exp'] < time()) return null;

    return (int)$claims['user_id'];
}

// ตรวจสอบว่า request มาจาก user ที่ login และมี role = admin จริง (query DB ทุกครั้ง ไม่เชื่อ role จาก client)
function requireAdmin($conn) {
    $userId = getAuthenticatedUserId();
    if (!$userId) return null;

    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row || $row['role'] !== 'admin') return null;

    return $userId;
}
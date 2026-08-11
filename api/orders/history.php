<?php
require_once '../../config/database.php';

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

$userId = getAuthenticatedUserId();
if (!$userId) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Please sign in to view your orders"]);
    exit();
}

$orderStmt = $conn->prepare("SELECT id, total, shipping, tax, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orderStmt->bind_param("i", $userId);
$orderStmt->execute();
$orders = $orderStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$itemStmt = $conn->prepare(
    "SELECT oi.product_id, oi.quantity, oi.price, p.name, p.image_url
     FROM order_items oi
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?"
);

foreach ($orders as &$order) {
    $order['id']       = (int)$order['id'];
    $order['total']    = (float)$order['total'];
    $order['shipping'] = (float)$order['shipping'];
    $order['tax']      = (float)$order['tax'];

    $itemStmt->bind_param("i", $order['id']);
    $itemStmt->execute();
    $items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($items as &$item) {
        $item['product_id'] = (int)$item['product_id'];
        $item['quantity']   = (int)$item['quantity'];
        $item['price']      = (float)$item['price'];
    }
    unset($item);

    $order['items'] = $items;
}
unset($order);

echo json_encode(["success" => true, "orders" => $orders]);

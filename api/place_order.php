<?php
require_once "../config/database.php";

$userId = getAuthenticatedUserId();
if (!$userId) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Please sign in to place an order"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($data['items'])) {
    $conn->begin_transaction(); // เริ่มต้น Transaction เพื่อความปลอดภัย

    try {
        $subtotal = 0;
        $validated = [];

        foreach ($data['items'] as $item) {
            if (!isset($item['id'], $item['quantity']) || !is_numeric($item['id']) || !is_numeric($item['quantity']) || $item['quantity'] <= 0) {
                throw new Exception("ข้อมูลสินค้าไม่ถูกต้อง");
            }

            $id = (int)$item['id'];
            $qty = (int)$item['quantity'];

            //  คำสั่งลดสต็อกใน phpMyAdmin
            $sql = "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iii", $qty, $id, $qty);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("สินค้า ID $id สต็อกไม่พอ!");
            }

            // ใช้ราคาจริงจาก DB เสมอ ไม่เชื่อราคาที่ client ส่งมา
            $priceStmt = $conn->prepare("SELECT price FROM products WHERE id = ?");
            $priceStmt->bind_param("i", $id);
            $priceStmt->execute();
            $priceRow = $priceStmt->get_result()->fetch_assoc();
            $unitPrice = (float)$priceRow['price'];

            $subtotal += $unitPrice * $qty;
            $validated[] = ["id" => $id, "quantity" => $qty, "price" => $unitPrice];
        }

        $shipping = $subtotal >= 100 ? 0 : 9.99;
        $tax      = round($subtotal * 0.07, 2);
        $total    = $subtotal + $shipping + $tax;

        // บันทึกคำสั่งซื้อลงตาราง orders / order_items
        $orderStmt = $conn->prepare("INSERT INTO orders (user_id, total, shipping, tax, status) VALUES (?, ?, ?, ?, 'paid')");
        $orderStmt->bind_param("iddd", $userId, $total, $shipping, $tax);
        $orderStmt->execute();
        $orderId = $conn->insert_id;

        $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($validated as $v) {
            $itemStmt->bind_param("iiid", $orderId, $v['id'], $v['quantity'], $v['price']);
            $itemStmt->execute();
        }

        $conn->commit(); // ยืนยันการลดสต็อกและบันทึกคำสั่งซื้อทั้งหมด
        echo json_encode(["success" => true, "message" => "ตัดสต็อกเรียบร้อยแล้ว", "order_id" => $orderId]);
    } catch (Exception $e) {
        $conn->rollback(); // ถ้าพลาดแม้แต่นิดเดียว ให้ยกเลิกทั้งหมด
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "ข้อมูลไม่ถูกต้อง"]);
}
?>
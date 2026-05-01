<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../config/database.php"; 

$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($data['items'])) {
    $conn->begin_transaction(); // เริ่มต้น Transaction เพื่อความปลอดภัย

    try {
        foreach ($data['items'] as $item) {
            $id = $item['id'];
            $qty = $item['quantity'];

            //  คำสั่งลดสต็อกใน phpMyAdmin
            $sql = "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iii", $qty, $id, $qty);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("สินค้า ID $id สต็อกไม่พอ!");
            }
        }

        $conn->commit(); // ยืนยันการลดสต็อกทั้งหมด
        echo json_encode(["success" => true, "message" => "ตัดสต็อกเรียบร้อยแล้ว"]);
    } catch (Exception $e) {
        $conn->rollback(); // ถ้าพลาดแม้แต่นิดเดียว ให้ยกเลิกการลดสต็อกทั้งหมด
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "ข้อมูลไม่ถูกต้อง"]);
}
?>
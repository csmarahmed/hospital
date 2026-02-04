<?php
header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);

// التحقق من أن جميع القيم المطلوبة موجودة
if (!isset($data['originalName'], $data['name'], $data['specialty'], $data['workingHours'], $data['depID'])) {
    echo json_encode(["success" => false, "error" => "Missing required fields"]);
    exit();
}

// تنظيف وتحقق من القيم المدخلة
$originalName = trim($data['originalName']);
$name = trim($data['name']);
$specialty = trim($data['specialty']);
$workingHours = trim($data['workingHours']);
$depID = filter_var($data['depID'], FILTER_VALIDATE_INT);

// التأكد من أن القيم ليست فارغة
if (empty($originalName) || empty($name) || empty($specialty) || empty($workingHours) || $depID === false) {
    echo json_encode(["success" => false, "error" => "Invalid input values"]);
    exit();
}

// تحديد الحد الأقصى للأحرف لمنع إدخال بيانات طويلة جدًا
if (strlen($name) > 100 || strlen($specialty) > 100 || strlen($workingHours) > 50) {
    echo json_encode(["success" => false, "error" => "Input values exceed allowed length"]);
    exit();
}

// الاتصال بقاعدة البيانات
$conn = new mysqli("localhost", "root", "", "hospital");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

// تحديث بيانات الطبيب
$stmt = $conn->prepare("UPDATE doctors SET name = ?, specialty = ?, workingHours = ?, depID = ? WHERE name = ?");
$stmt->bind_param("sssis", $name, $specialty, $workingHours, $depID, $originalName);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => "Update failed: " . $stmt->error]);
}

// إغلاق الاتصال
$stmt->close();
$conn->close();
?>


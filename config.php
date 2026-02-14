<?php
$host = "localhost";
$user = "root";      // اسم مستخدم قاعدة البيانات
$pass = "";          // كلمة المرور
$db   = "shipping_db"; // اسم قاعدة البيانات

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "فشل الاتصال بقاعدة البيانات"]));
}
?>
<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include 'config.php'; // استدعاء ملف الاتصال

$action = $_GET['action'] ?? '';

// 1️⃣ تسجيل الدخول
if ($action == 'login') {
    $u = $_POST['username'];
    $p = $_POST['password'];
    $res = $conn->query("SELECT * FROM users WHERE username='$u' AND password='$p'");
    if ($row = $res->fetch_assoc()) {
        echo json_encode(["status" => "success", "data" => $row]);
    } else {
        echo json_encode(["status" => "error", "message" => "بيانات خاطئة"]);
    }
}

// 2️⃣ جلب البيانات (Dashboard)
elseif ($action == 'get_data') {
    $role = $_GET['role'];
    $uid = $_GET['user_id'];
    $response = [];

    // إعدادات الواتساب
    $settings = [];
    $s_q = $conn->query("SELECT * FROM settings");
    while($r = $s_q->fetch_assoc()) { $settings[$r['setting_key']] = $r['setting_value']; }
    $response['settings'] = $settings;

    if ($role == 'admin') {
        $response['orders'] = $conn->query("SELECT orders.*, u1.name as merchant_name, u2.name as courier_name FROM orders LEFT JOIN users u1 ON orders.merchant_id=u1.id LEFT JOIN users u2 ON orders.courier_id=u2.id ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
        $response['couriers'] = $conn->query("SELECT * FROM users WHERE role='courier'")->fetch_all(MYSQLI_ASSOC);
        // تقارير مالية
        $total_cod = $conn->query("SELECT SUM(amount) as t FROM orders WHERE status='تم التسليم'")->fetch_assoc()['t'] ?? 0;
        $total_exp = $conn->query("SELECT SUM(amount) as t FROM expenses WHERE type='expense'")->fetch_assoc()['t'] ?? 0;
        $response['finance'] = ['income' => $total_cod, 'expense' => $total_exp, 'net' => $total_cod - $total_exp];

    } elseif ($role == 'courier') {
        $response['orders'] = $conn->query("SELECT * FROM orders WHERE courier_id=$uid AND status != 'تم التسليم' ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
        // كشف حساب المندوب (عمولات)
        $rate = $conn->query("SELECT commission_rate FROM users WHERE id=$uid")->fetch_assoc()['commission_rate'];
        $delivered_count = $conn->query("SELECT COUNT(*) as c FROM orders WHERE courier_id=$uid AND status='تم التسليم'")->fetch_assoc()['c'];
        $response['commission'] = $delivered_count * $rate;
        
    } elseif ($role == 'merchant') {
        $response['orders'] = $conn->query("SELECT * FROM orders WHERE merchant_id=$uid ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
        $response['balance'] = $conn->query("SELECT balance FROM users WHERE id=$uid")->fetch_assoc()['balance'];
    }

    echo json_encode($response);
}

// 3️⃣ إضافة طلب (مع توليد كود تلقائي OD-XXXX)
elseif ($action == 'add_order') {
    $c_id = !empty($_POST['courier_id']) ? $_POST['courier_id'] : "NULL";
    $conn->query("INSERT INTO orders (client_name, client_phone, client_address, amount, merchant_id, courier_id) 
                 VALUES ('{$_POST['name']}', '{$_POST['phone']}', '{$_POST['address']}', '{$_POST['amount']}', '{$_POST['merchant_id']}', $c_id)");
    
    $last_id = $conn->insert_id;
    $code = 'OD-' . str_pad($last_id, 4, '0', STR_PAD_LEFT);
    $conn->query("UPDATE orders SET order_code='$code' WHERE id=$last_id");
    
    echo json_encode(["status" => "success"]);
}

// 4️⃣ تحديث حالة (مع الحسابات)
elseif ($action == 'update_status') {
    $id = $_POST['id'];
    $status = $_POST['status'];
    $conn->query("UPDATE orders SET status='$status' WHERE id=$id");

    if ($status == 'تم التسليم') {
        $ord = $conn->query("SELECT * FROM orders WHERE id=$id")->fetch_assoc();
        // إضافة رصيد للتاجر
        $conn->query("UPDATE users SET balance = balance + {$ord['amount']} WHERE id={$ord['merchant_id']}");
        // تسجيل عمولة المندوب كمصروف
        if($ord['courier_id']) {
            $courier = $conn->query("SELECT commission_rate FROM users WHERE id={$ord['courier_id']}")->fetch_assoc();
            if($courier['commission_rate'] > 0) {
                $conn->query("INSERT INTO expenses (type, category, amount, description) VALUES ('expense', 'عمولات مناديب', {$courier['commission_rate']}, 'عمولة طلب #{$ord['order_code']}')");
            }
        }
    }
    echo json_encode(["status" => "success"]);
}

// 5️⃣ حفظ الإعدادات
elseif ($action == 'save_settings') {
    $conn->query("UPDATE settings SET setting_value='{$_POST['msg_out']}' WHERE setting_key='wa_msg_out'");
    $conn->query("UPDATE settings SET setting_value='{$_POST['msg_courier']}' WHERE setting_key='wa_msg_courier'");
    echo json_encode(["status" => "success"]);
}

$conn->close();
?>
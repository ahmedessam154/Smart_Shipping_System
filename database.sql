-- جدول المستخدمين (شامل الكود والرصيد والعمولة)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_code VARCHAR(20) UNIQUE, -- كود المندوب/التاجر (AG-01)
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'courier', 'merchant') NOT NULL,
    phone VARCHAR(20),
    balance DECIMAL(10, 2) DEFAULT 0.00, -- محفظة التاجر
    commission_rate DECIMAL(10, 2) DEFAULT 0.00, -- عمولة المندوب (بالجنيه)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول الطلبات (شامل كود الطلب)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) UNIQUE, -- كود الطلب (OD-5001)
    client_name VARCHAR(100) NOT NULL,
    client_phone VARCHAR(20) NOT NULL,
    client_address TEXT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('جديد', 'خرج للتسليم', 'تم التسليم', 'مؤجل', 'مرفوض', 'مرتجع') DEFAULT 'جديد',
    merchant_id INT, 
    courier_id INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول المصروفات والإيرادات (الحسابات)
CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('expense', 'income') NOT NULL, -- مصروف أو إيراد
    category VARCHAR(100), -- (تغليف، نثريات، عمولات)
    amount DECIMAL(10, 2) NOT NULL,
    description TEXT,
    date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول إعدادات النظام (رسائل الواتساب)
CREATE TABLE settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT
);

-- بيانات أولية (بنفس شكل الصورة اللي بعتها)
INSERT INTO settings (setting_key, setting_value) VALUES 
('wa_msg_out', 'مرحباً {client}، طلبك رقم {code} خرج للتسليم مع المندوب. المبلغ: {amount}'),
('wa_msg_courier', 'مرحباً {client}، أنا المندوب وفي طريقي إليك لتسليم الشحنة {code}.');

INSERT INTO users (user_code, name, username, password, role, phone, commission_rate) VALUES 
('ADM-01', 'أحمد محمد (مدير)', 'admin', '123', 'admin', '0100000000', 0),
('MR-01', 'متجر الأناقة', 'merchant1', '123', 'merchant', '0111111111', 0),
('AG-01', 'علي حسن (مندوب)', 'agent1', '123', 'courier', '0122222222', 15); -- عمولة 15ج
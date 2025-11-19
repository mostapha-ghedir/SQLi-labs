-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS sqli_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE sqli_lab;

-- جدول المستخدمين
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    balance DECIMAL(10, 2) DEFAULT 0.00,
    role VARCHAR(20) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إدراج بيانات المستخدمين للاختبار
INSERT INTO users (username, password, full_name, email, balance, role) VALUES
('admin', 'admin123', 'المدير العام', 'admin@mmbank.dz', 1000000.00, 'admin'),
('manager', 'manager456', 'مدير الفرع', 'manager@mmbank.dz', 500000.00, 'manager'),
('user1', 'pass123', 'أحمد بن علي', 'ahmed@example.dz', 50000.00, 'user'),
('user2', 'pass456', 'فاطمة بن محمد', 'fatima@example.dz', 75000.00, 'user'),
('user3', 'pass789', 'محمد بن سعيد', 'mohamed@example.dz', 30000.00, 'user'),
('user4', 'user2024', 'سارة بن يوسف', 'sara@example.dz', 45000.00, 'user'),
('user5', 'secure_pass', 'خالد بن عمر', 'khaled@example.dz', 60000.00, 'user'),
('superadmin', 'root2024', 'المشرف العام', 'superadmin@mmbank.dz', 2000000.00, 'superadmin'),
('dbadmin', 'db_pass_2024', 'مسؤول قاعدة البيانات', 'dbadmin@mmbank.dz', 100000.00, 'admin'),
('security', 'sec_2024', 'مسؤول الأمن', 'security@mmbank.dz', 150000.00, 'admin');

-- جدول تسجيل محاولات الاختراق (للأغراض التعليمية)
CREATE TABLE IF NOT EXISTS attack_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lab_number INT NOT NULL,
    username_attempt TEXT,
    password_attempt TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    success TINYINT(1) DEFAULT 0,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lab (lab_number),
    INDEX idx_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول معلومات حساسة إضافية (هدف للاختراق)
CREATE TABLE IF NOT EXISTS sensitive_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ssn VARCHAR(20),
    credit_card VARCHAR(20),
    security_question VARCHAR(255),
    security_answer VARCHAR(255),
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إدراج بيانات حساسة للاختبار
INSERT INTO sensitive_data (user_id, ssn, credit_card, security_question, security_answer, notes) VALUES
(1, '123456789', '4532-1234-5678-9010', 'ما هو اسم مدينتك؟', 'الجزائر', 'حساب المدير الرئيسي'),
(2, '987654321', '5425-2345-6789-0123', 'ما هو اسم أول مدرسة؟', 'مدرسة الأمل', 'حساب مدير الفرع'),
(3, '456789123', '4916-3456-7890-1234', 'ما هو اسم حيوانك الأليف؟', 'قطة', 'حساب عادي'),
(8, '111222333', '6011-4567-8901-2345', 'ما هو اسم والدتك؟', 'عائشة', 'حساب المشرف العام - وصول كامل'),
(9, '444555666', '3782-5678-9012-345', 'ما هي وظيفتك الأولى؟', 'مبرمج', 'حساب قاعدة البيانات'),
(10, '777888999', '3714-6789-0123-456', 'أين ولدت؟', 'وهران', 'حساب المسؤول الأول');

-- جدول سجل المعاملات (بيانات إضافية للاستكشاف)
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_type VARCHAR(20),
    amount DECIMAL(10, 2),
    description VARCHAR(255),
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_date (transaction_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إدراج معاملات تجريبية
INSERT INTO transactions (user_id, transaction_type, amount, description) VALUES
(1, 'deposit', 100000.00, 'إيداع رواتب الموظفين'),
(1, 'withdrawal', 50000.00, 'سحب نقدي'),
(3, 'transfer', -5000.00, 'تحويل إلى user2'),
(4, 'deposit', 10000.00, 'راتب شهري'),
(8, 'deposit', 500000.00, 'تمويل مشروع خاص'),
(10, 'withdrawal', 25000.00, 'عملية سحب'),
(2, 'transfer', -15000.00, 'دفع فاتورة');

-- =====================================================
-- إنشاء Stored Procedure الضعيف (لـ Lab 6)
-- =====================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS transfer_money$$

CREATE PROCEDURE transfer_money(
    IN from_user VARCHAR(50),
    IN to_user VARCHAR(50),
    IN amount DECIMAL(10,2)
)
BEGIN
    DECLARE from_balance DECIMAL(10,2);
    DECLARE query_text TEXT;
    
    -- ⚠️ استعلام ضعيف باستخدام CONCAT بدلاً من prepared statement
    -- هذا يسمح بـ SQL Injection!
    SET @query = CONCAT('SELECT balance INTO @from_balance FROM users WHERE username = "', from_user, '"');
    PREPARE stmt FROM @query;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
    
    -- التحقق من الرصيد
    IF @from_balance >= amount THEN
        -- خصم المبلغ من الحساب المرسل
        SET @update1 = CONCAT('UPDATE users SET balance = balance - ', amount, ' WHERE username = "', from_user, '"');
        PREPARE stmt1 FROM @update1;
        EXECUTE stmt1;
        DEALLOCATE PREPARE stmt1;
        
        -- إضافة المبلغ للحساب المستقبل
        SET @update2 = CONCAT('UPDATE users SET balance = balance + ', amount, ' WHERE username = "', to_user, '"');
        PREPARE stmt2 FROM @update2;
        EXECUTE stmt2;
        DEALLOCATE PREPARE stmt2;
        
        -- تسجيل المعاملة
        INSERT INTO transactions (user_id, transaction_type, amount, description)
        SELECT id, 'transfer', -amount, CONCAT('تحويل إلى ', to_user)
        FROM users WHERE username = from_user;
        
        INSERT INTO transactions (user_id, transaction_type, amount, description)
        SELECT id, 'transfer', amount, CONCAT('تحويل من ', from_user)
        FROM users WHERE username = to_user;
        
        SELECT 'success' as status, 'تمت العملية بنجاح' as message;
    ELSE
        SELECT 'error' as status, 'رصيد غير كافٍ' as message;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- Stored Procedure آمن (للمقارنة - غير مستخدم في Labs)
-- =====================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS transfer_money_secure$$

CREATE PROCEDURE transfer_money_secure(
    IN from_user VARCHAR(50),
    IN to_user VARCHAR(50),
    IN amount DECIMAL(10,2)
)
BEGIN
    DECLARE from_balance DECIMAL(10,2);
    DECLARE from_id INT;
    DECLARE to_id INT;
    
    -- ✅ استخدام Prepared Statements بشكل صحيح
    PREPARE stmt FROM 'SELECT balance, id INTO @from_balance, @from_id FROM users WHERE username = ?';
    SET @username = from_user;
    EXECUTE stmt USING @username;
    DEALLOCATE PREPARE stmt;
    
    -- التحقق من الرصيد
    IF @from_balance >= amount THEN
        -- الحصول على ID المستقبل
        PREPARE stmt2 FROM 'SELECT id INTO @to_id FROM users WHERE username = ?';
        SET @username2 = to_user;
        EXECUTE stmt2 USING @username2;
        DEALLOCATE PREPARE stmt2;
        
        -- تنفيذ التحويل بشكل آمن
        UPDATE users SET balance = balance - amount WHERE id = @from_id;
        UPDATE users SET balance = balance + amount WHERE id = @to_id;
        
        SELECT 'success' as status, 'تمت العملية بنجاح' as message;
    ELSE
        SELECT 'error' as status, 'رصيد غير كافٍ' as message;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- إنشاء مستخدم قاعدة بيانات للتطبيق
-- =====================================================
-- ملاحظة: يجب تنفيذ هذا بصلاحيات root
-- 
-- CREATE USER IF NOT EXISTS 'sqli_user'@'localhost' IDENTIFIED BY 'sqli_pass_2024';
-- GRANT ALL PRIVILEGES ON sqli_lab.* TO 'sqli_user'@'localhost';
-- FLUSH PRIVILEGES;

-- عرض ملخص البيانات
SELECT '=== ملخص قاعدة البيانات ===' as info;
SELECT CONCAT('عدد المستخدمين: ', COUNT(*)) as users_count FROM users;
SELECT CONCAT('عدد البيانات الحساسة: ', COUNT(*)) as sensitive_count FROM sensitive_data;
SELECT CONCAT('عدد المعاملات: ', COUNT(*)) as transactions_count FROM transactions;
SELECT '=== تم إنشاء قاعدة البيانات بنجاح ===' as status;
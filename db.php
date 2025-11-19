<?php
// إعدادات الاتصال بقاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sqli_lab');

// إنشاء الاتصال
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

// تعيين الترميز
$conn->set_charset("utf8mb4");

// دالة لتسجيل محاولات الاختراق (للأغراض التعليمية)
function log_attempt($lab, $username, $password, $success) {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $stmt = $conn->prepare("INSERT INTO attack_logs (lab_number, username_attempt, password_attempt, ip_address, user_agent, success) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssi", $lab, $username, $password, $ip, $user_agent, $success);
    $stmt->execute();
    $stmt->close();
}

// دالة مساعدة لعرض الأخطاء (للأغراض التعليمية فقط)
function show_sql_error($error, $query = '') {
    echo '<div style="background: #fee; border: 2px solid #c00; padding: 15px; margin: 10px 0; border-radius: 5px; direction: ltr; text-align: left;">';
    echo '<h3 style="color: #c00;">⚠️ خطأ SQL (للأغراض التعليمية)</h3>';
    echo '<p><strong>الخطأ:</strong> ' . htmlspecialchars($error) . '</p>';
    if ($query) {
        echo '<p><strong>الاستعلام:</strong> <code>' . htmlspecialchars($query) . '</code></p>';
    }
    echo '</div>';
}
?>
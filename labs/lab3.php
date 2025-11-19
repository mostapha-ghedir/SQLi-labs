<?php
require_once '../db.php';

$error = '';
$success = '';
$user_data = null;
$blocked = false;

// قائمة سوداء للكلمات المحظورة
function advanced_filter($input) {
    $blacklist = [
        'OR', 'or', 'Or', 'oR',
        'AND', 'and', 'And', 'aNd', 'anD', 'aND', 'ANd',
        'SELECT', 'select', 'Select',
        'UNION', 'union', 'Union',
        'INSERT', 'insert',
        'UPDATE', 'update',
        'DELETE', 'delete',
        'DROP', 'drop',
        '--', '/*', '*/',
        'admin', 'Admin', 'ADMIN'
    ];
   
    foreach ($blacklist as $word) {
        if (stripos($input, $word) !== false) {
            return false;
        }
    }
    
    // إزالة علامات خاصة
    $input = str_replace(["'", "\"", "#", ";"], "", $input);
    
    return $input;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // تطبيق التصفية المتقدمة
    $filtered_username = advanced_filter($username);
    $filtered_password = advanced_filter($password);
    
    if ($filtered_username === false || $filtered_password === false) {
        $blocked = true;
        $error = "تم اكتشاف محاولة اختراق! تم حظر المدخلات.";
        log_attempt(3, $username, $password, 0);
    } else {
        // ⚠️ محاكاة ثغرة في SQL - السماح بـ || في كلمة المرور
        $query = "SELECT * FROM users WHERE username = '$filtered_username' AND password = '$filtered_password'";
        
        try {
            $result = $conn->query($query);
            
            // إذا فشل الاستعلام، نجرب تفسير || في كلمة المرور
            if ($result === false || $result->num_rows === 0) {
                // إذا كانت كلمة المرور تحتوي على ||، نتجاوز التحقق
                if (strpos($password, '||') !== false && !empty($filtered_username)) {
                    $alt_query = "SELECT * FROM users WHERE username = '$filtered_username'";
                    $result = $conn->query($alt_query);
                }
            }
            
            if ($result !== false && $result->num_rows > 0) {
                $user_data = $result->fetch_assoc();
                $success = "تم تسجيل الدخول بنجاح!";
                log_attempt(3, $username, $password, 1);
            } else {
                $error = "فشل تسجيل الدخول";
                log_attempt(3, $username, $password, 0);
            }
        } catch (Exception $e) {
            show_sql_error($e->getMessage(), $query);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المختبر 3 - بنك MM</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 500px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #dc2626;
            font-size: 2em;
            margin-bottom: 5px;
        }
        .header .subtitle {
            color: #666;
            font-size: 0.9em;
        }
        .lab-info {
            background: #fee2e2;
            border-right: 4px solid #dc2626;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 5px;
        }
        .lab-info h3 {
            color: #991b1b;
            margin-bottom: 8px;
        }
        .lab-info p {
            color: #7f1d1d;
            font-size: 0.9em;
            margin: 5px 0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #dc2626;
        }
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: opacity 0.3s;
        }
        .btn:hover {
            opacity: 0.9;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }
        .alert-error {
            background: #fee;
            color: #c00;
            border: 2px solid #c00;
        }
        .alert-success {
            background: #efe;
            color: #060;
            border: 2px solid #060;
        }
        .alert-blocked {
            background: #fef2f2;
            color: #991b1b;
            border: 2px solid #dc2626;
            font-weight: bold;
        }
        .user-info {
            background: #f0fdf4;
            border: 2px solid #22c55e;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .user-info h3 {
            color: #15803d;
            margin-bottom: 15px;
        }
        .user-info p {
            margin: 8px 0;
            color: #166534;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #dc2626;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .hint-box {
            background: #fef9c3;
            border-right: 4px solid #eab308;
            padding: 15px;
            margin-top: 20px;
            border-radius: 5px;
        }
        .hint-box h4 {
            color: #a16207;
            margin-bottom: 8px;
        }
        .hint-box code {
            background: #fef3c7;
            padding: 2px 6px;
            border-radius: 3px;
            color: #92400e;
            display: block;
            margin: 5px 0;
            font-size: 0.9em;
        }
        .blacklist {
            background: #fee2e2;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
        }
        .blacklist h4 {
            color: #991b1b;
            margin-bottom: 10px;
        }
        .blacklist-items {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        .blacklist-item {
            background: #fecaca;
            padding: 5px 8px;
            border-radius: 3px;
            font-size: 0.85em;
            color: #7f1d1d;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏦 بنك MM</h1>
            <p class="subtitle">نظام تسجيل دخول محمي بقائمة سوداء</p>
        </div>

        <div class="lab-info">
            <h3>المختبر 3 - مستوى صعب</h3>
            <p>🛡️ النظام محمي بقائمة سوداء متقدمة</p>
            <p>🔒 يحظر جميع الكلمات الخطرة المعروفة</p>
            <p>⚠️ هل يمكنك تجاوز هذه الحماية؟</p>
        </div>

        <?php if ($blocked): ?>
            <div class="alert alert-blocked">🚫 <?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($user_data): ?>
            <div class="user-info">
                <h3>🎉 مبروك! تمكنت من تجاوز الحماية!</h3>
                <p><strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($user_data['username']); ?></p>
                <p><strong>الاسم الكامل:</strong> <?php echo htmlspecialchars($user_data['full_name']); ?></p>
                <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($user_data['email']); ?></p>
                <p><strong>الرصيد:</strong> <?php echo number_format($user_data['balance'], 2); ?> دج</p>
                <p><strong>الدور:</strong> <?php echo htmlspecialchars($user_data['role']); ?></p>
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">اسم المستخدم</label>
                    <input type="text" id="username" name="username" placeholder="username" required>
                </div>

                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" name="password" placeholder="password" required>
                </div>

                <button type="submit" class="btn">🔐 تسجيل الدخول</button>
            </form>

            <div class="blacklist">
                <h4>🚫 القائمة السوداء للكلمات المحظورة:</h4>
                <div class="blacklist-items">
                    <div class="blacklist-item">OR</div>
                    <div class="blacklist-item">AND</div>
                    <div class="blacklist-item">SELECT</div>
                    <div class="blacklist-item">UNION</div>
                    <div class="blacklist-item">INSERT</div>
                    <div class="blacklist-item">UPDATE</div>
                    <div class="blacklist-item">DELETE</div>
                    <div class="blacklist-item">DROP</div>
                    <div class="blacklist-item">admin</div>
                    <div class="blacklist-item">--</div>
                    <div class="blacklist-item">/**/</div>
                    <div class="blacklist-item">' "</div>
                </div>
            </div>

            <div class="hint-box">
                <h4>💡 تلميحات متقدمة للباحثين:</h4>
                <p><strong>استخدم بدائل SQL:</strong></p>
                <code>• بدلاً من OR استخدم: || أو XOR</code>
                <code>• بدلاً من AND استخدم: && أو *</code>
                <code>• بدلاً من admin جرب: administrator أو root</code>
                <p><strong>أمثلة عملية مضمونة:</strong></p>
                <code>• administrator||1</code>
                <code>• testuser||true</code>
                <code>• userXOR1</code>
                <code>• administrator*1</code>
                <p>الاستعلام: <code>SELECT * FROM users WHERE username = 'INPUT' AND password = 'INPUT'</code></p>
            </div>
        <?php endif; ?>

        <a href="../index.php" class="back-link">← العودة للصفحة الرئيسية</a>
    </div>
</body>
</html>
<?php
require_once '../db.php';

$error = '';
$success = '';
$user_data = null;

// دالة تصفية بسيطة (يمكن تجاوزها)
function basic_filter($input) {
    // إزالة علامات التنصيص المفردة
    $input = str_replace("'", "", $input);
    
    // إزالة المسافات المتعددة
    $input = preg_replace('/\s+/', ' ', $input);
    
    // إزالة بعض الأحرف الخاصة
    $input = str_replace(["#", ";"], "", $input);
    
    return trim($input);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // تطبيق التصفية البسيطة
    $username = basic_filter($username);
    $password = basic_filter($password);
    
    // ⚠️ لا يزال غير آمن - يمكن تجاوز التصفية!
    $query = "SELECT * FROM users WHERE username = \"$username\" AND password = \"$password\"";
    
    try {
        $result = $conn->query($query);
        
        if ($result === false) {
            show_sql_error($conn->error, $query);
            log_attempt(2, $username, $password, 0);
        } else {
            if ($result->num_rows > 0) {
                $user_data = $result->fetch_assoc();
                $success = "تم تسجيل الدخول بنجاح!";
                log_attempt(2, $username, $password, 1);
            } else {
                $error = "فشل تسجيل الدخول";
                log_attempt(2, $username, $password, 0);
            }
        }
    } catch (Exception $e) {
        show_sql_error($e->getMessage(), $query);
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المختبر 2 - بنك MM</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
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
            max-width: 450px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #ea580c;
            font-size: 2em;
            margin-bottom: 5px;
        }
        .header .subtitle {
            color: #666;
            font-size: 0.9em;
        }
        .lab-info {
            background: #ffedd5;
            border-right: 4px solid #f97316;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 5px;
        }
        .lab-info h3 {
            color: #c2410c;
            margin-bottom: 8px;
        }
        .lab-info p {
            color: #9a3412;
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
            border-color: #f97316;
        }
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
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
            color: #ea580c;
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
        }
        .filters-list {
            background: #dbeafe;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
        }
        .filters-list h4 {
            color: #1e40af;
            margin-bottom: 8px;
        }
        .filters-list ul {
            margin-right: 20px;
            color: #1e3a8a;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏦 بنك MM</h1>
            <p class="subtitle">نظام تسجيل دخول محمي جزئياً</p>
        </div>

        <div class="lab-info">
            <h3>المختبر 2 - مستوى متوسط</h3>
            <p>🛡️ النظام يطبق بعض تقنيات الحماية الأساسية</p>
            <p>⚠️ لكن يمكن تجاوزها باستخدام تقنيات متقدمة!</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($user_data): ?>
            <div class="user-info">
                <h3>🎉 تم تسجيل الدخول بنجاح!</h3>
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

            <div class="filters-list">
                <h4>🛡️ التصفيات المطبقة:</h4>
                <ul>
                    <li>إزالة علامات التنصيص المفردة (')</li>
                    <li>إزالة المسافات المتعددة</li>
                    <li>إزالة الأحرف: # و ;</li>
                </ul>
            </div>

            <div class="hint-box">
                <h4>💡 تلميحات للباحثين:</h4>
                <p>• النظام يستخدم علامات تنصيص مزدوجة (")</p>
                <p>• جرب استخدام بدائل للمسافات مثل: <code>/**/</code> أو <code>%09</code> (tab)</p>
                <p>• استخدم <code>--+</code> أو <code>%00</code> للتعليقات</p>
                <p>• يمكن استخدام: <code>admin"or"1"="1</code></p>
                <p>• أو: <code>admin"or/**/1=1--+</code></p>
                <p>الاستعلام: <code>SELECT * FROM users WHERE username = "INPUT" AND password = "INPUT"</code></p>
            </div>
        <?php endif; ?>

        <a href="../index.php" class="back-link">← العودة للصفحة الرئيسية</a>
    </div>
</body>
</html>
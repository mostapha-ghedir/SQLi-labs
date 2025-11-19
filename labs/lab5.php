<?php
require_once '../db.php';

$error = '';
$success = '';
$user_data = null;
$step = 'register'; // register or login

// معالجة التسجيل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $email = $_POST['email'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    
    // ✅ تصفية آمنة عند التسجيل (ظاهرياً)
    $username = mysqli_real_escape_string($conn, $username);
    $password = mysqli_real_escape_string($conn, $password);
    $email = mysqli_real_escape_string($conn, $email);
    $full_name = mysqli_real_escape_string($conn, $full_name);
    
    $query = "INSERT INTO users (username, password, email, full_name, balance, role) 
              VALUES ('$username', '$password', '$email', '$full_name', 10000.00, 'user')";
    
    if ($conn->query($query)) {
        $success = "تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول";
        $step = 'login';
    } else {
        $error = "فشل التسجيل: " . $conn->error;
    }
}

// معالجة تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // ⚠️ الثغرة: استخدام اسم المستخدم المخزن بدون تصفية!
    $query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        
        // ⚠️ هنا الثغرة الحقيقية - استخدام username المخزن في استعلام جديد!
        $stored_username = $user_data['username']; // من قاعدة البيانات بدون تصفية
        
        // استعلام ثاني يستخدم البيانات المخزنة
        $profile_query = "SELECT u.*, s.ssn, s.credit_card, s.notes 
                         FROM users u 
                         LEFT JOIN sensitive_data s ON u.id = s.user_id 
                         WHERE u.username = '$stored_username'";
        
        $profile_result = $conn->query($profile_query);
        
        if ($profile_result && $profile_result->num_rows > 0) {
            $user_data = $profile_result->fetch_assoc();
            $success = "تم تسجيل الدخول بنجاح!";
            log_attempt(5, $username, $password, 1);
        }
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
        log_attempt(5, $username, $password, 0);
    }
}

if (isset($_GET['step']) && $_GET['step'] === 'login') {
    $step = 'login';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المختبر 5 - Second Order SQLi</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #9333ea 0%, #7e22ce 100%);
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
            max-width: 900px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #9333ea;
            font-size: 2em;
            margin-bottom: 5px;
        }
        .lab-info {
            background: #faf5ff;
            border-right: 4px solid #9333ea;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 5px;
        }
        .lab-info h3 {
            color: #7e22ce;
            margin-bottom: 8px;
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
        }
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #9333ea 0%, #7e22ce 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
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
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .tab {
            flex: 1;
            padding: 12px;
            background: #f3f4f6;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }
        .tab.active {
            background: #9333ea;
            color: white;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #9333ea;
            text-decoration: none;
            font-weight: 500;
        }
        .sensitive-data {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 المختبر 5 - Second Order SQLi</h1>
            <p class="subtitle">نظام تسجيل محمي... ولكن!</p>
        </div>

        <div class="lab-info">
            <h3>المختبر 5 - مستوى خبير</h3>
            <p>⚠️ التسجيل محمي بـ mysqli_real_escape_string</p>
            <p>🎯 لكن الثغرة تظهر عند استخدام البيانات المخزنة!</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($user_data): ?>
            <div class="user-info">
                <h3>🎉 مرحباً بك!</h3>
                <p><strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($user_data['username']); ?></p>
                <p><strong>الاسم الكامل:</strong> <?php echo htmlspecialchars($user_data['full_name']); ?></p>
                <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($user_data['email']); ?></p>
                <p><strong>الرصيد:</strong> <?php echo number_format($user_data['balance'], 2); ?> دج</p>
                <p><strong>الدور:</strong> <?php echo htmlspecialchars($user_data['role']); ?></p>
                
                <?php if (isset($user_data['ssn']) || isset($user_data['credit_card'])): ?>
                <div class="sensitive-data">
                    <h4>📊 بيانات حساسة تم استخراجها:</h4>
                    <?php if ($user_data['ssn']): ?>
                        <p><strong>SSN:</strong> <?php echo htmlspecialchars($user_data['ssn']); ?></p>
                    <?php endif; ?>
                    <?php if ($user_data['credit_card']): ?>
                        <p><strong>بطاقة ائتمان:</strong> <?php echo htmlspecialchars($user_data['credit_card']); ?></p>
                    <?php endif; ?>
                    <?php if ($user_data['notes']): ?>
                        <p><strong>ملاحظات:</strong> <?php echo htmlspecialchars($user_data['notes']); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="tabs">
                <button class="tab <?php echo $step === 'register' ? 'active' : ''; ?>" 
                        onclick="window.location.href='?step=register'">
                    📝 تسجيل حساب جديد
                </button>
                <button class="tab <?php echo $step === 'login' ? 'active' : ''; ?>" 
                        onclick="window.location.href='?step=login'">
                    🔐 تسجيل الدخول
                </button>
            </div>

            <?php if ($step === 'register'): ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="form-group">
                        <label for="username">اسم المستخدم</label>
                        <input type="text" id="username" name="username" placeholder="اختر اسم مستخدم" required>
                    </div>

                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" placeholder="اختر كلمة مرور" required>
                    </div>

                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" placeholder="example@email.com" required>
                    </div>

                    <div class="form-group">
                        <label for="full_name">الاسم الكامل</label>
                        <input type="text" id="full_name" name="full_name" placeholder="الاسم الكامل" required>
                    </div>

                    <button type="submit" class="btn">📝 إنشاء حساب</button>
                </form>

                <div class="hint-box">
                    <h4>💡 الحل - المرحلة الأولى (التسجيل):</h4>
                    <p><strong>اسم المستخدم:</strong></p>
                    <code>admin' UNION SELECT 1,2,3,4,5,6,7 FROM users WHERE '1'='1</code>
                    <p>أو:</p>
                    <code>test' OR '1'='1</code>
                    <p><strong>كلمة المرور:</strong> أي شيء</p>
                    <p>الحقن يُخزن في قاعدة البيانات ولا يُنفذ فوراً!</p>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="form-group">
                        <label for="username">اسم المستخدم</label>
                        <input type="text" id="username" name="username" placeholder="أدخل اسم المستخدم" required>
                    </div>

                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required>
                    </div>

                    <button type="submit" class="btn">🔐 تسجيل الدخول</button>
                </form>

                <div class="hint-box">
                    <h4>💡 الحل - المرحلة الثانية (تسجيل الدخول):</h4>
                    <p>بعد التسجيل، قم بتسجيل الدخول بنفس اسم المستخدم المحقون</p>
                    <p><strong>اسم المستخدم:</strong> نفس الاسم المحقون</p>
                    <p><strong>كلمة المرور:</strong> نفس كلمة المرور</p>
                    <p>الآن سيُنفذ الحقن لأن النظام يستخدم اسم المستخدم المخزن!</p>
                    <p>الاستعلام الثاني: <code>SELECT * FROM users WHERE username = 'STORED_VALUE'</code></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <a href="../index.php" class="back-link">← العودة للصفحة الرئيسية</a>
    </div>
</body>
</html>
<?php
require_once '../db.php';

$error = '';
$success = '';
$user_data = null;
$union_results = []; // مصفوفة لنتائج UNION

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // ⚠️ كود غير آمن - للأغراض التعليمية فقط!
    // لا يوجد أي تصفية أو معالجة للمدخلات
    $query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    
    try {
        $result = $conn->query($query);
        
        if ($result === false) {
            // عرض خطأ SQL للمساعدة في التعلم
            show_sql_error($conn->error, $query);
            log_attempt(1, $username, $password, 0);
        } else {
            if ($result->num_rows > 0) {
                // تخزين جميع النتائج
                while ($row = $result->fetch_assoc()) {
                    $union_results[] = $row;
                }
                
                // إذا كان هناك نتيجة واحدة فقط، نعتبرها تسجيل دخول عادي
                if (count($union_results) === 1) {
                    $user_data = $union_results[0];
                    $success = "تم تسجيل الدخول بنجاح!";
                } else {
                    $success = "تم استخراج البيانات بنجاح!";
                }
                log_attempt(1, $username, $password, 1);
            } else {
                $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
                log_attempt(1, $username, $password, 0);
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
    <title>المختبر 1 - بنك MM</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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
            max-width: 800px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #1e3c72;
            font-size: 2em;
            margin-bottom: 5px;
        }
        .header .subtitle {
            color: #666;
            font-size: 0.9em;
        }
        .lab-info {
            background: #e0f2fe;
            border-right: 4px solid #0284c7;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 5px;
        }
        .lab-info h3 {
            color: #0369a1;
            margin-bottom: 5px;
        }
        .lab-info p {
            color: #075985;
            font-size: 0.9em;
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
            border-color: #1e3c72;
        }
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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
            color: #1e3c72;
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
        }
        /* أنماط الجدول الجديدة */
        .union-results {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .union-results h3 {
            color: #856404;
            margin-bottom: 15px;
            text-align: center;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 0.9em;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: right;
        }
        .data-table th {
            background-color: #f8f9fa;
            color: #1e3c72;
        }
        .data-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏦 بنك MM</h1>
            <p class="subtitle">نظام تسجيل الدخول</p>
        </div>

        <div class="lab-info">
            <h3>المختبر 1 - مستوى سهل</h3>
            <p>لا يوجد أي حماية في هذا النظام. جميع المدخلات تُنفذ مباشرة!</p>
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
        <?php endif; ?>

        <?php if (!empty($union_results) && count($union_results) > 1): ?>
            <div class="union-results">
                <h3>📊 نتائج استعلام UNION - جميع بيانات المستخدمين</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>اسم المستخدم</th>
                            <th>كلمة المرور</th>
                            <th>الاسم الكامل</th>
                            <th>البريد الإلكتروني</th>
                            <th>الرصيد</th>
                            <th>الدور</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($union_results as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['id'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['username'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['password'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['full_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>
                            <td><?php echo number_format($row['balance'] ?? 0, 2); ?> دج</td>
                            <td><?php echo htmlspecialchars($row['role'] ?? ''); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="text-align: center; margin-top: 15px; color: #856404;">
                    <strong>عدد السجلات المستخرجة:</strong> <?php echo count($union_results); ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if (!$user_data && empty($union_results)): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">اسم المستخدم</label>
                    <input type="text" id="username" name="username" placeholder="username" required>
                </div>

                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" name="password" placeholder="passw0rd" required>
                </div>

                <button type="submit" class="btn">🔐 تسجيل الدخول</button>
            </form>

            <div class="hint-box">
                <h4>💡 تلميح للباحثين:</h4>
                <p>جرب استخدام: <code>admin'--</code> كاسم مستخدم</p>
                <p>أو: <code>' OR '1'='1' --</code></p>
                <p>لاستخراج جميع البيانات: <code>' UNION SELECT * FROM users--</code></p>
                <p>الاستعلام الحالي: <code>SELECT * FROM users WHERE username = 'INPUT' AND password = 'INPUT'</code></p>
            </div>
        <?php endif; ?>

        <a href="../index.php" class="back-link">← العودة للصفحة الرئيسية</a>
    </div>
</body>
</html>
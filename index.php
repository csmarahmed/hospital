<?php
// بدء الجلسة
session_start();

// إعداد مدة الجلسة ( 30)
$session_lifetime = 30;

// تحقق من النشاط الأخير وإذا انتهت الجلسة
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $session_lifetime)) {
    session_unset(); // حذف جميع متغيرات الجلسة
    session_destroy(); // إنهاء الجلسة
    header("Location: index.php");
    exit();
}


// تحديث وقت النشاط الأخير
$_SESSION['last_activity'] = time();

// إعداد اتصال قاعدة البيانات
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "hospital";

// إنشاء الاتصال
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

// معالجة بيانات النموذج بعد الإرسال
$error_message = ""; // لعرض رسالة الخطأ إذا وجدت

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $hashedPassword = md5($password); // تشفير كلمة المرور بنفس طريقة التخزين في قاعدة البيانات

    $userFound = false;
    $role = '';

    // البحث في جدول المستخدمين (تعديل اسم الحقل user_type)
    $sql = "SELECT id, user_name, user_type FROM users WHERE user_name = ? AND user_password = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $hashedPassword);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userFound = true;
        $role = $row['user_type'];  // أخذ الدور من قاعدة البيانات
    }

    $stmt->close(); // إغلاق الاستعلام

    // إذا لم يتم العثور على المستخدم في جدول `users`، البحث في `patients`
    if (!$userFound) {
        $sql = "SELECT id, name AS user_name, user_type FROM patients WHERE name = ? AND password = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $hashedPassword);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $userFound = true;
            $role = $row['user_type'];  // أخذ الدور من قاعدة البيانات
        }

        $stmt->close(); // إغلاق الاستعلام
    }

    // إذا تم العثور على المستخدم، تسجيل الجلسة وتوجيهه للوحة التحكم
    if ($userFound) {
        $_SESSION['user_id'] = $row['id'];  // تخزين ID المستخدم في الجلسة
        $_SESSION['username'] = $row['user_name'];
        $_SESSION['role'] = $role;
        

        // إضافة الجلسة إلى قاعدة البيانات
        $session_id = session_id();

        // تحقق إذا كان session_id موجود مسبقًا
        $sql = "SELECT COUNT(*) FROM sessions WHERE session_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $session_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        // إذا كانت الجلسة غير موجودة، أدخلها في قاعدة البيانات
        if ($count == 0) {
            $sql = "INSERT INTO sessions (session_id, user_id, user_type, login_time) VALUES (?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sis", $session_id, $_SESSION['user_id'], $role);
            $stmt->execute();
            $stmt->close();
        }

        // توجيه المستخدم بناءً على دوره
        if ($_SESSION['role'] === 'admin') {
            header("Location: Admin_Dashboard.php");
        } else {
            header("Location: User_Dashboard.php");
        }
        exit();
    } else {
        $error_message = "اسم المستخدم أو كلمة المرور غير صحيحة. حاول مرة أخرى.";
    }
   
   
}

// إغلاق الاتصال بقاعدة البيانات
$conn->close();
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hospital Appointment</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f3e5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .login-container {
            background-color: #ffffff;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 350px;
        }

        .login-container h1 {
            margin-bottom: 20px;
            color: #9b71b6;
        }

        .login-container p {
            margin-bottom: 20px;
            color: #757575;
            font-size: 14px;
        }

        .login-container input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #d1c4e9;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .login-container button {
            width: 100%;
            padding: 10px;
            background-color: #9b71b6;
            color: #ffffff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .login-container button:hover {
            background-color: #7b56a8;
        }

        .error {
            color: red;
            font-size: 14px;
            margin-top: 10px;
        }
        .header-buttons {
            display: flex;
            gap: 10px;
            position: absolute;
            right: 20px;
        }

    </style>
</head>
<body>
    <div class="login-container">
        <h1>Hospital Login</h1>
        <p>Please enter your credentials to access the system.</p>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button><br>
            <a href="sign_up.php" >sign up</a>
            <?php if (!empty($error_message)) { ?>
                <div class="error"><?php echo $error_message; ?></div>
            <?php } ?>
        </form>
    </div>
</body>
</html>

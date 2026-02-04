<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "hospital";

// اتصال بقاعدة البيانات
$conn = new mysqli($host, $user, $password, $database);

// تحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// تحقق من إرسال البيانات عبر النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من أن الحقول ليست فارغة
    if (empty($_POST['name']) || empty($_POST['email']) || empty($_POST['message'])) {
        echo "<script>alert('جميع الحقول مطلوبة!'); window.history.back();</script>";
        exit;
    }

    // التحقق من صحة البريد الإلكتروني
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('البريد الإلكتروني غير صالح!'); window.history.back();</script>";
        exit;
    }

    // التحقق من أن الاسم يحتوي على أحرف وصحيح
    $name = $_POST['name'];
    if (preg_match("/^[A-Za-z\u0600-\u06FF]+$/s", $name)) {  // يسمح بالحروف الإنجليزية والعربية والمسافات
        echo "<script>alert('الاسم يحتوي على أحرف غير صالحة!'); window.history.back();</script>";
        exit;
    }

    // تنظيف البيانات المدخلة
    $name = $conn->real_escape_string(strip_tags($_POST['name']));
    $email = $conn->real_escape_string(strip_tags($_POST['email']));
    $message = $conn->real_escape_string(htmlspecialchars(strip_tags($_POST['message'])));

    // إدخال البيانات في جدول messages
    $sql = "INSERT INTO messages (name, email, message) VALUES ('$name', '$email', '$message')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('تم إرسال رسالتك بنجاح!'); window.location.href='contact.php';</script>";
    } else {
        echo "<script>alert('حدث خطأ أثناء إرسال الرسالة: " . $conn->error . "');</script>";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us</title>
    <style>
        /* نفس تصميم CSS الذي كنت تستخدمه */
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            background-color: #f3e5f5;
        }

        header {
            background-color: #9e5da9;
            color: white;
            padding: 15px 20px;
            text-align: center;
        }

        .content {
            margin: 20px auto;
            max-width: 800px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #6a1b9a;
        }

        form {
            margin-top: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #d1c4e9;
            border-radius: 5px;
            font-size: 16px;
        }

        textarea {
            resize: vertical;
            height: 100px;
        }

        button {
            background-color: #9b71b6;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background-color: #7a4b8e;
        }

        .contact-info {
            margin-top: 20px;
            padding: 20px;
            background-color: #f8f0fc;
            border-left: 5px solid #9e5da9;
        }

        .contact-info p {
            margin: 5px 0;
        }

        .contact-info strong {
            display: block;
            margin-bottom: 5px;
        }
        .nav-button {
            background-color: white;
            color: #9b71b6;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }

        .nav-button:hover {
            background-color: #d1c4e9;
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
    <header>
    <div class="header-buttons">
            <a href="User_Dashboard.php" class="nav-button">Home</a>
            
        </div>
        <h1>Contact Us</h1>
        
    </header>

        <div class="content">
        
        <h2>Send Us a Message</h2>
       
        <form method="POST"  id="reg" action="contact.php">
            <label for="name">Your Name:</label>
            <input type="text" id="name" name="name" placeholder="Enter your name" required>

            <label for="email">Your Email:</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>

            <label for="message">Message:</label>
            <textarea id="message" name="message" placeholder="Write your message here" required></textarea>

            <button type="submit">Send Message</button>
        </form>

        <div class="contact-info">
            <h2>Contact Information</h2>
            <p><strong>Phone:</strong> +123-456-7890</p>
            <p><strong>Address:</strong> 123 Main Street, City, Country</p>
            <p><strong>Email:</strong> contact@hospital.com</p>
        </div>
    </div>
    <script>
    document.getElementById("reg").onsubmit = function () {
    let name = document.getElementById("name").value.trim();
    let email = document.getElementById("email").value.trim();
    let message = document.getElementById("message").value.trim();
    
    // التحقق من أن الاسم ليس فارغًا
    if (name === "") {
        alert("❌ يجب عليك إدخال الاسم.");
        return false;
    }

    // التحقق من أن الاسم يحتوي فقط على حروف عربية أو إنجليزية بدون أرقام أو رموز
    if (!/^[A-Za-z\u0600-\u06FF\s]+$/s.test(name)) {
        alert("❌ يجب إدخال الاسم بشكل صحيح بدون أرقام أو رموز.");
        return false;
    }

    // التحقق من صحة البريد الإلكتروني (يجب أن يكون Gmail أو Yahoo أو Hotmail)
    let emailRegex = /^\w+@(gmail|yahoo|hotmail)\.(com|org|info)$/i;
    if (!emailRegex.test(email)) {
        alert("❌ يرجى إدخال بريد إلكتروني صحيح (Gmail, Yahoo, Hotmail).");
        return false;
    }

    alert("✅ تم إرسال النموذج بنجاح!");
    return true; // السماح بإرسال النموذج
};
</script>


</body>
</html>

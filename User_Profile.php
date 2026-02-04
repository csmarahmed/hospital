<?php
// إعدادات الاتصال بقاعدة البيانات
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hospital";

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
$user_id = $_SESSION['user_id']; // جلب المعرف من الجلسة
// استبدل بالمعرف الصحيح للمريض

// استرجاع بيانات المريض
$sql = "SELECT user_name, user_email, phone, user_password FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $userName = $row["user_name"];
    $userEmail = $row["user_email"];
    $userPhone = $row["phone"];
    $hashedPassword = $row["user_password"]; // كلمة المرور المخزنة بـ MD5
} else {
    echo "No patient found.";
    exit;
}

// تحديث بيانات المستخدم
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['saveChanges'])) {
    $newName = trim($_POST['editName']);
    $newEmail = trim($_POST['editEmail']);
    $newPhone = trim($_POST['editPhone']);

    if (!preg_match("/^[a-zA-Z\s]+$/u", $newName)) {
        echo "⚠️ الاسم غير صالح. يجب أن يحتوي فقط على حروف ومسافات.";
    } elseif (!preg_match("/^\w+@(gmail|yahoo|hotmail)\.(com|org|info)$/i", $newEmail)) {
        echo "⚠️ البريد الإلكتروني غير صالح. يجب أن يكون Gmail أو Yahoo أو Hotmail فقط.";
    } elseif (!preg_match("/^7[0-9]{8}$/", $newPhone)) {
        echo "⚠️ رقم الهاتف غير صالح. يجب أن يكون 9 أرقام ويبدأ بـ 7.";
    } else {
        // ✅ إذا لم تكن هناك أخطاء، سيتم تحديث قاعدة البيانات
        $updateSql = "UPDATE users SET user_name=?, user_email=?, phone=? WHERE id=?";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param("sssi", $newName, $newEmail, $newPhone, $user_id);
    
        if ($stmt->execute()) {
            echo "✅ تم تحديث الملف الشخصي بنجاح!";
        } else {
            echo "❌ حدث خطأ أثناء تحديث البيانات.";
        }
    
        $stmt->close();
    }
    
}


/////////////////////////////////////////////////////////////////////////////////////////
// تحديث كلمة المرور باستخدام MD5
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['updatePassword'])) {
    $currentPassword = $_POST['currentPassword'];
    $newPassword = $_POST['newPassword'];
    $confirmPassword = $_POST['confirmPassword'];

    // تحويل كلمة المرور الحالية إلى MD5 للمقارنة مع قاعدة البيانات
    $hashedCurrentPassword = md5($currentPassword);

    // جلب كلمة المرور المخزنة من قاعدة البيانات
    $stmt = $conn->prepare("SELECT user_password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($storedHashedPassword);
    $stmt->fetch();
    $stmt->close();

    // التحقق من صحة كلمة المرور الحالية
    if ($hashedCurrentPassword !== $storedHashedPassword) {
        echo "⚠️ كلمة المرور الحالية غير صحيحة.";
    } elseif ($newPassword !== $confirmPassword) {
        echo "⚠️ كلمة المرور الجديدة غير متطابقة.";
    } elseif (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $newPassword)) {
        echo "⚠️ كلمة المرور الجديدة يجب أن تحتوي على الأقل 8 أحرف، حرف كبير، حرف صغير، رقم، ورمز خاص.";
    } else {
        // تشفير كلمة المرور الجديدة باستخدام MD5
        $newHashedPassword = md5($newPassword);

        $updatePasswordSql = "UPDATE users SET user_password=? WHERE id=?";
        $stmt = $conn->prepare($updatePasswordSql);
        $stmt->bind_param("si", $newHashedPassword, $user_id);

        if ($stmt->execute()) {
            echo "✅ تم تحديث كلمة المرور بنجاح!";
        } else {
            echo "❌ حدث خطأ أثناء تحديث كلمة المرور.";
        }

        $stmt->close();
    }
}


$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
    <style>
        /* التصميم */
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            background-color: #f3e5f5;
        }

        header h1{
            background-color: #9e5da9;
            color: white;
            padding: 15px 20px;
            text-align: center;
            
            font-size: 28px;
            margin: 0;
            text-align: center;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
        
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

        .profile-section {
            margin-bottom: 20px;
        }

        .profile-section label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .profile-section p {
            background: #f8f0fc;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #d1c4e9;
            margin-bottom: 20px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #d1c4e9;
            border-radius: 5px;
            font-size: 16px;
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

        .actions {
            display: flex;
            gap: 10px;
        }

        .actions button {
            flex: 1;
        }
        .header-buttons {
            display: flex;
            gap: 10px;
            position: absolute;
            right: 20px;
        }
        .logout-button:hover {
            background-color: #d1c4e9;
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
    </style>
</head>
<body>
    <header>
    
        <h1>User Profile</h1>
        <div class="header-buttons">
            <a href="User_Dashboard.php" class="nav-button">Home</a>
            
        </div>
        
    </header>
    

    <div class="content">
        <h2>Your Information</h2>
        <div class="profile-section">
            <label for="userName">Name:</label>
            <p id="userName"><?php echo $userName; ?></p>

            <label for="userEmail">Email:</label>
            <p id="userEmail"><?php echo $userEmail; ?></p>

            <label for="userPhone">Phone:</label>
            <p id="userPhone"><?php echo $userPhone; ?></p>
        </div>

        <div class="actions">
            <button onclick="editProfile()">Edit Personal Info</button>
            <button onclick="changePassword()">Change Password</button>
        </div>

        <form id="editForm" style="display:none; margin-top:20px;" method="POST">
            <label for="editName">Name:</label>
            <input type="text" name="editName" id="editName" placeholder="Enter new name">

            <label for="editEmail">Email:</label>
            <input type="email" name="editEmail" id="editEmail" placeholder="Enter new email">

            <label for="editPhone">Phone:</label>
            <input type="text" name="editPhone" id="editPhone" placeholder="Enter new phone">

            <button type="submit" name="saveChanges">Save Changes</button>
        </form>

        <form id="passwordForm" style="display:none; margin-top:20px;" method="POST">
            <label for="currentPassword">Current Password:</label>
            <input type="password" name="currentPassword" id="currentPassword" placeholder="Enter current password">

            <label for="newPassword">New Password:</label>
            <input type="password" name="newPassword" id="newPassword" placeholder="Enter new password">

            <label for="confirmPassword">Confirm New Password:</label>
            <input type="password" name="confirmPassword" id="confirmPassword" placeholder="Confirm new password">

            <button type="submit" name="updatePassword">Update Password</button>
        </form>
    </div>

    <script>
        function editProfile() {
            document.getElementById('editForm').style.display = 'block';
            document.getElementById('passwordForm').style.display = 'none';

            document.getElementById('editName').value = document.getElementById('userName').textContent;
            document.getElementById('editEmail').value = document.getElementById('userEmail').textContent;
            document.getElementById('editPhone').value = document.getElementById('userPhone').textContent;
        }

        function changePassword() {
            document.getElementById('editForm').style.display = 'none';
            document.getElementById('passwordForm').style.display = 'block';
        }
///////////
document.getElementById("editForm").addEventListener("submit", function(event) {
    let name = document.getElementById("editName").value.trim();
    let email = document.getElementById("editEmail").value.trim();
    let phone = document.getElementById("editPhone").value.trim();

    let errorMessage = "";

    // التحقق من الاسم (يجب أن يحتوي فقط على حروف ومسافات)
    if (!/^[a-zA-Z\s]+$/.test(name)) {
        errorMessage += "⚠️ الاسم غير صالح. يجب أن يحتوي فقط على حروف ومسافات.\n";
    }

    // التحقق من البريد الإلكتروني (يجب أن يكون من Gmail, Yahoo, Hotmail)
    if (!/^\w+@(gmail|yahoo|hotmail)\.(com|org|info)$/i.test(email)) {
        errorMessage += "⚠️ البريد الإلكتروني غير صالح. يجب أن يكون Gmail أو Yahoo أو Hotmail فقط.\n";
    }

    // التحقق من رقم الهاتف (يجب أن يكون 9 أرقام ويبدأ بالرقم 7)
    if (!/^7[0-9]{8}$/.test(phone)) {
        errorMessage += "⚠️ رقم الهاتف غير صالح. يجب أن يكون 9 أرقام ويبدأ بـ 7.\n";
    }

    // إذا كان هناك أخطاء، سيتم عرضها في alert ومنع إرسال النموذج
    if (errorMessage) {
        alert(errorMessage);
        event.preventDefault();  // منع الإرسال
    }
});

///////////////////////////////////
document.getElementById("passwordForm").addEventListener("submit", function(event) {
    let currentPassword = document.getElementById("currentPassword").value.trim();
    let newPassword = document.getElementById("newPassword").value.trim();
    let confirmPassword = document.getElementById("confirmPassword").value.trim();
    let errorMessage = "";

    // التحقق من وجود كلمة المرور الحالية
    if (currentPassword === "") {
        errorMessage += "⚠️ يرجى إدخال كلمة المرور الحالية.\n";
    }

    // التحقق من قوة كلمة المرور الجديدة
    let passwordStrength = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
   
    
    if (!passwordStrength.test(newPassword)) {
        errorMessage += "⚠️ كلمة المرور الجديدة يجب أن تحتوي على:- أحرف صغيرة وكبيرة- أرقام- رموز خاصة - طول 8 أحرف على الأقل.";
    }

    // التحقق من تطابق كلمة المرور الجديدة مع تأكيد كلمة المرور
    if (newPassword !== confirmPassword) {
        errorMessage += "⚠️ كلمة المرور الجديدة غير متطابقة مع التأكيد.\n";
    }

    // إذا كان هناك أخطاء، يتم عرضها في alert ومنع إرسال النموذج
    if (errorMessage) {
        alert(errorMessage);
        event.preventDefault();  // منع إرسال النموذج
    }
});



    </script>
</body>
</html>
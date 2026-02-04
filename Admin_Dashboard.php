<?php
// بدء الجلسة
session_start();
if(isset($_GET['sub_find'])){
    $f=$_GET['find'];
    header("location:result.php?findd=$f");
}

// تحديد وقت انتهاء الجلسة (30 )
$inactive = 30; // 30 دقيقة بالثواني
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout'] > $inactive)) {
    session_unset();     // إلغاء جميع البيانات المخزنة في الجلسة
    session_destroy();   // تدمير الجلسة
    header("Location: index.php"); // إعادة توجيه المستخدم إلى صفحة تسجيل الدخول
    exit();
}
$_SESSION['timeout'] = time(); // تحديث وقت الجلسة الحالي

// التحقق من الجلسة (إذا لم يكن هناك جلسة أو إذا لم يكن المستخدم "admin")
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

// إعداد اتصال قاعدة البيانات
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "hospital";

// إنشاء الاتصال
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// إضافة موعد جديد
if (isset($_POST['addAppointment'])) {
    // استقبال البيانات وتنظيفها لمنع SQL Injection
    $patientID = filter_var($_POST['patientID'], FILTER_VALIDATE_INT);
    $doctorID = filter_var($_POST['doctorID'], FILTER_VALIDATE_INT);
    $date = $_POST['date'];
    $errors = [];

    // التحقق من Patient ID (يجب أن يكون رقمًا صحيحًا موجبًا)
    if (!$patientID || $patientID <= 0) {
        $errors["patientID"] = "يجب إدخال معرف مريض صالح (رقم موجب).";
    }

    // التحقق من Doctor ID (يجب أن يكون رقمًا صحيحًا موجبًا)
    if (!$doctorID || $doctorID <= 0) {
        $errors["doctorID"] = "يجب إدخال معرف طبيب صالح (رقم موجب).";
    }

    // التحقق من تاريخ الموعد (يجب أن يكون في المستقبل)
    if (empty($date) || strtotime($date) <= time()) {
        $errors["date"] = "يجب اختيار موعد في المستقبل.";
    }

    // تنفيذ الإدخال فقط إذا لم تكن هناك أخطاء
    if (empty($errors)) {
        // تنظيف البيانات قبل الإدخال في قاعدة البيانات
        $patientID = mysqli_real_escape_string($conn, $patientID);
        $doctorID = mysqli_real_escape_string($conn, $doctorID);
        $date = mysqli_real_escape_string($conn, $date);

        $sql = "INSERT INTO reservations (patientID, doctorID, date) VALUES ('$patientID', '$doctorID', '$date')";
        
        if ($conn->query($sql) === TRUE) {
            echo "<p style='color: green;'>تمت إضافة الموعد بنجاح!</p>";
            header("Location: admin_dashboard.php");
            exit; // إنهاء التنفيذ بعد التوجيه
        } else {
            echo "<p style='color: red;'>خطأ في الإدخال: " . $conn->error . "</p>";
        }
    }
}

// إضافة مريض جديد
if (isset($_POST['addPatient'])) {
    $name = $_POST['name'];
    $age = $_POST['age'];
    $phone = $_POST['phone'];
   
    $errors = [];

    // التحقق من الاسم (يجب أن يكون حروف فقط)
    if (empty($name) || !preg_match("/^[a-zA-Z ]*$/", $name)) {
        $errors["name"] = "يجب إدخال الاسم بشكل صحيح (حروف فقط).";
    }

    // التحقق من العمر (يجب أن يكون رقمًا موجبًا)
    if (empty($age) || !filter_var($age, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])) {
        $errors["age"] = "يجب إدخال عمر صالح (رقم صحيح أكبر من 0).";
    }

    // التحقق من رقم الهاتف (يجب أن يكون أرقامًا فقط وبطول مناسب)
    if (empty($phone) || !ctype_digit($phone) || strlen($phone) < 9) {
        $errors["phone"] = "يجب إدخال رقم هاتف صالح مكون من أرقام فقط.";
    }

    // إذا لم تكن هناك أخطاء، يتم تنفيذ الإجراء المطلوب (مثل إدخال البيانات في قاعدة البيانات)
    if (empty($errors)) {
        $sql = "INSERT INTO patients (name, age, phone) VALUES ('$name', '$age', '$phone')";
        
        if ($conn->query($sql) === TRUE) {
            echo "<p style='color: green;'>تمت إضافة المريض بنجاح!</p>";
            header("Location: admin_dashboard.php");
            exit; // إنهاء التنفيذ بعد التوجيه
        } else {
            echo "<p style='color: red;'>خطأ في الإدخال: " . $conn->error . "</p>";
        }
    }
    
}



// جلب البيانات
$appointmentsResult = $conn->query("SELECT * FROM reservations");
$patientsResult = $conn->query("SELECT * FROM patients");


$appointments = $appointmentsResult->fetch_all(MYSQLI_ASSOC);
$patients = $patientsResult->fetch_all(MYSQLI_ASSOC);


$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        /* تصميم الصفحة */
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f3e5f5;
            margin: 0;
        }
        header {
    background-color: #9e5da9;
    color: white;
    padding: 20px 20px;  
    height: 50px;  
    display: flex;
    justify-content: space-between; 
    align-items: center;
    position: fixed;
    top: 0;
    z-index: 1000;
    width: 100%;
    transform: translateX(-40px); 
}

header h1 {
    font-size: 28px;
    margin: 0;
    text-align: center;
    position: absolute; 
    left: 50%; 
    transform: translateX(-50%); 
    width: 100%;
}

.header-buttons {
    display: flex;
    gap: 10px;
    position: absolute;
    right: 20px; 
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
        .logout-button {
            background-color: white;
            color: #9b71b6;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            margin-right: 20px;
        }
        .logout-button:hover {
            background-color: #d1c4e9;
        }
        .container {
            margin-top: 60px; 
            padding: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th, table td {
            border: 1px solid #d1c4e9;
            padding: 10px;
            text-align: left;
        }
        table th {
            background-color: #9b71b6;
            color: white;
        }
        button {
            background-color: #9b71b6;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background-color: #7a4e87;
        }
        form {
            margin-bottom: 20px;
            background-color: #ffffff;
            padding: 20px;
            border: 1px solid #d1c4e9;
            border-radius: 5px;
        }
        form input, form select {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #d1c4e9;
            border-radius: 5px;
        }
        .myform{
            margin-bottom: 20px;
            background-color: #ffffff;
            padding: 0px;
           
           
        }
    </style>
</head>
<body>
    <header>
        <h1>Admin Dashboard</h1>
        <div class="header-buttons">
            <a href="Doctors_Management.php" class="nav-button">Doctors Management</a>
            <a href="User_Appointments_Page.php" class="nav-button">User Appointments</a>
            <a href="index.php" class="logout-button">Logout</a>
        </div>
    </header>
    
    <div class="container">
       

       

        <!-- جداول البيانات -->
        <form  class="myform"action="" method="GET">
        <input type="submit" name="sub_find"  style=" float: right;  width:50px;" value="بحث">
    <input style="margin-bottom:10px;float: right;  width:600px;" name="find" placeholder="Write here to search..."  type="text">
    
      </form>
     <h2>Patients</h2>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Phone</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($patients as $patient): ?>
                    <tr>
                        <td><?= $patient['name'] ?></td>
                        <td><?= $patient['age'] ?></td>
                        <td><?= $patient['phone'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <h2>Appointments</h2>
        <table>
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><?= $appointment['patientID'] ?></td>
                        <td><?= $appointment['doctorID'] ?></td>
                        <td><?= $appointment['date'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table><br><br>

      
        
      <!-- إضافة مريض -->
      <h2>Add New Patient</h2>
        <form method="POST" onsubmit="return validatePatientForm()">
            <label>Name:</label>
            <input type="text" name="name" required>
            <label>Age:</label>
            <input type="number" name="age" required>
            <label>Phone:</label>
            <input type="text" name="phone" required>
            <button type="submit" name="addPatient">Add Patient</button>
        </form>


         <!-- إضافة موعد -->
         <h2>Add New Appointment</h2>
        <form method="POST" onsubmit="return validateAppointmentForm()">
            <label>Patient ID:</label>
            <input type="number" name="patientID" required>
            <label>Doctor ID:</label>
            <input type="number" name="doctorID" required>
            <label>Date:</label>
            <input type="datetime-local" name="date" required>
            <button type="submit" name="addAppointment">Add Appointment</button>
        </form>

       
        
    </div>
    <script>
     function validatePatientForm() {
    let name = document.querySelector("[name='name']").value.trim();
    let age = document.querySelector("[name='age']").value.trim();
    let phone = document.querySelector("[name='phone']").value.trim();
    
    // التحقق من الاسم (يجب أن يكون حروف فقط)
    if (name === "" || /^[A-Za-z\u0600-\u06FF ]+$/s.test(name) === false) {
        alert("يجب عليك إدخال الاسم بشكل صحيح (حروف فقط).");
        return false;
    }

    // التحقق من العمر (يجب أن يكون رقمًا موجبًا)
    if (age === "" || isNaN(age) || age <= 0) {
        alert("يجب إدخال عمر صالح (رقم صحيح أكبر من 0).");
        return false;
    }

    // التحقق من رقم الهاتف (يجب أن يكون أرقامًا فقط وبطول مناسب)
    if (/^7\d{8}$/.test(phone) === false) {
        alert(" يجب إدخال رقم هاتف صالح مكون من 9 أرقام على الأقل.ويبدا ب 7");
        return false;
    }

    return true; // يتم إرسال النموذج إذا كانت جميع القيم صحيحة
}


function validateAppointmentForm() {
    let patientID = document.querySelector("[name='patientID']").value.trim();
    let doctorID = document.querySelector("[name='doctorID']").value.trim();
    let date = document.querySelector("[name='date']").value.trim();

    // التحقق من ID المريض (يجب أن يكون رقمًا موجبًا)
    if (patientID === "" || isNaN(patientID) || patientID <= 0) {
        alert("يجب إدخال patienID المريض بشكل صحيح.");
        return false;
    }

    // التحقق من ID الطبيب (يجب أن يكون رقمًا موجبًا)
    if (doctorID === "" || isNaN(doctorID) || doctorID <= 0) {
        alert("يجب إدخال doctorID الطبيب بشكل صحيح.");
        return false;
    }

    // التحقق من التاريخ (يجب أن يكون تاريخًا في المستقبل)
    if (date === "") {
        alert("يجب إدخال التاريخ.");
        return false;
    }

    let appointmentDate = new Date(date);
    let currentDate = new Date();

    // التأكد أن التاريخ في المستقبل
    if (appointmentDate <= currentDate) {
        alert("يجب أن يكون التاريخ والوقت في المستقبل.");
        return false;
    }

    return true; // يتم إرسال النموذج إذا كانت جميع القيم صحيحة
}


        </script>
</body>
</html>

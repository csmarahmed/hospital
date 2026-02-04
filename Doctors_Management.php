<?php
session_start();

// توقيت انتهاء الجلسة ب30 ثانية 
$inactive = 30; // 
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout'] > $inactive)) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}
$_SESSION['timeout'] = time();

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "hospital";

$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// إضافة طبيب جديد
if (isset($_POST['addDoctor'])) {
    // استلام البيانات من النموذج
    $name = trim($_POST['name']);
    $specialty = trim($_POST['specialty']);
    $workingHours = trim($_POST['workingHours']);
    $phone = trim($_POST['phone']);
    $depID = $_POST['depID'];

    // متغير لتخزين الرسائل
    $errors = [];

    // التحقق من الاسم (يجب أن يحتوي على ثلاث كلمات فقط)
    if (empty($name) || !preg_match("/^[a-zA-Z\s]+$/", $name)) {
        $errors["name"] = "الاسم يجب أن يحتوي فقط على حروف ومسافات";
    }
    

    // التحقق من التخصص (يجب ألا يكون فارغًا)
    if (empty($specialty)) {
        $errors["specialty"] = "التخصص يجب أن يكون مذكورًا.";
    }

    // التحقق من ساعات العمل (يجب أن تكون بالصيغ الصحيحة مثل "08:00-16:00")
    if (empty($workingHours) || !preg_match("/^(0[8-9]|1[0-9]|2[0-3]):[0-5][0-9]-(0[8-9]|1[0-9]|2[0-3]):[0-5][0-9]$/", $workingHours)) {
        $errors["workingHours"] = "يجب إدخال ساعات العمل بصيغة صحيحة مثل '08:00-16:00'.";
    }

    // التحقق من رقم الهاتف (يجب أن يكون 9 أرقام ويبدأ بـ 7)
    if (empty($phone) || !preg_match("/^7\d{8}$/", $phone)) {
        $errors["phone"] = "رقم الهاتف يجب أن يتكون من 9 أرقام ويبدأ بـ 7.";
    }

    // التحقق من ID القسم (يجب أن يكون رقمًا صحيحًا)
    if (empty($depID) || !is_numeric($depID)) {
        $errors["depID"] = "ID القسم يجب أن يكون رقمًا صحيحًا.";
    }

    // إذا لم توجد أخطاء في المدخلات
    if (empty($errors)) {
        // إدخال البيانات في قاعدة البيانات
        $sql = "INSERT INTO doctors (name, specialty, workingHours, phone, depID) VALUES ('$name', '$specialty', '$workingHours', '$phone', '$depID')";
        if ($conn->query($sql) === TRUE) {
            $successMessage = "تم إضافة الطبيب بنجاح!";
        } else {
            $errorMessage = "خطأ: " . $conn->error;
        }
    } else {
        // إذا كان هناك أخطاء
        foreach ($errors as $field => $error) {
            echo "<p style='color: red;'>$error</p>";
        }
    }
}


// جلب الأطباء من قاعدة البيانات
$sql = "SELECT * FROM doctors";
$result = $conn->query($sql);
$doctors = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctors Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous">
    <!-- Bootstrap Font Icon CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css">
    <!--My Css -->
    <link rel="stylesheet" href="./css/mystyle.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            background-color: #f3e5f5;
            padding-top: 70px;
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
        .nav-button, .logout-button {
            background-color: white;
            color: #9b71b6;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }
        .nav-button:hover, .logout-button:hover {
            background-color: #d1c4e9;
        }
        .content {
            margin: 20px auto;
            max-width: 800px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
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
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background-color: #7a4b8e;
        }
        form {
            margin-top: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #d1c4e9;
            border-radius: 5px;
            font-size: 16px;
        }
        .actions button {
            margin-right: 5px;
        }
        .success-message {
            color: green;
            font-weight: bold;
            margin-top: 20px;
        }
        .error-message {
            color: red;
            font-weight: bold;
            margin-top: 20px;
        }
        .mydiv{
            float: left;
            display: flex;
        }
    </style>
</head>
<body>
    <header>
        <h1>Doctors Management</h1>
        <div class="header-buttons">
            <a href="Admin_Dashboard.php" class="nav-button">Home
            </a>
            <a href="User_Appointments_Page.php" class="nav-button">User Appointments</a>
            <a href="index.php" class="logout-button">Logout</a>
        </div>
    </header>
    <div class="mydiv">
    <ul class="list-group">
    <a href="deptname.php?id=1" style="text-decoration: none;">
        <li class="list-group-item" aria-current="true">Cardiology</li>
    </a>
    <a  href="deptname.php?id=2" style="text-decoration: none;">
        <li class="list-group-item">Pediatrics</li>
    </a>
    <a   href="deptname.php?id=3" style="text-decoration: none;">
        <li class="list-group-item">Neurology</li>
    </a>
    <a  href="deptname.php?id=4" style="text-decoration: none;">
        <li class="list-group-item">Orthopedics</li>
    </a>
  
</ul>
    </div>

    <div class="content">
        <h2>Doctors List</h2>
        <table id="doctorsTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Specialty</th>
                    <th>Working Hours</th>
                    <th>phone</th>
                    <th>Department</th> 
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($doctors as $doctor): ?>
                    <tr>
                        <td><?= $doctor['name'] ?></td>
                        <td><?= $doctor['specialty'] ?></td>
                        <td><?= $doctor['workingHours'] ?></td>
                        <td><?= $doctor['phone'] ?></td>
                        <td><?= $doctor['depID'] ?></td>
                        <td class="actions">
                            <button class="edit-btn">Edit</button>
                            <button class="delete-btn">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Add New Doctor</h2>
        <form method="POST" onsubmit="return validateDoctorForm()">
            <label for="name">Doctor Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="specialty">Specialty:</label>
            <input type="text" id="specialty" name="specialty" required>

            <label for="workingHours">Working Hours:</label>
            <input type="text" id="workingHours" name="workingHours" placeholder=" 9:00 - 5:00 " required>
            <label>Phone:</label>
            <input type="text" name="phone" required>

            <label for="depID">Department:</label>
            <select id="depID" name="depID" required>
                <option value="">Select Department</option>
                <option value="1">Cardiology</option>
                <option value="2">Neurology</option>
                <option value="3">Orthopedics</option>
            </select>

            <button type="submit" name="addDoctor">Add Doctor</button>
        </form>

        <?php if (isset($successMessage)): ?>
            <div class="success-message"><?= $successMessage ?></div>
        <?php endif; ?>

        <?php if (isset($errorMessage)): ?>
            <div class="error-message"><?= $errorMessage ?></div>
        <?php endif; ?>
    </div>

    <script>
     document.addEventListener("DOMContentLoaded", function() {
    // تعديل بيانات الطبيب
    document.querySelectorAll(".edit-btn").forEach(button => {
        button.addEventListener("click", function() {
            const row = this.closest("tr");
            const doctorData = {
                name: row.cells[0].textContent,
                specialty: row.cells[1].textContent,
                workingHours: row.cells[2].textContent,
                depID: row.cells[3].textContent
            };

            const updatedName = prompt("Edit Name:", doctorData.name);
            const updatedSpecialty = prompt("Edit Specialty:", doctorData.specialty);
            const updatedHours = prompt("Edit Working Hours:", doctorData.workingHours);
            const updatedDepID = prompt("Edit Department ID:", doctorData.depID);

            if (updatedName && updatedSpecialty && updatedHours && updatedDepID) {
                fetch("edit_doctor.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        originalName: doctorData.name,
                        name: updatedName,
                        specialty: updatedSpecialty,
                        workingHours: updatedHours,
                        depID: updatedDepID
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert("Doctor updated successfully!");
                        location.reload();  // إعادة تحميل الصفحة لتحديث البيانات
                    } else {
                        alert("Error updating doctor: " + data.error);
                    }
                })
                .catch(error => {
                    console.error('There was a problem with the fetch operation:', error);
                    alert("Error updating doctor. Please try again.");
                });
            }
        });
    });


            // حذف الطبيب
            document.querySelectorAll(".delete-btn").forEach(button => {
                button.addEventListener("click", function() {
                    const row = this.closest("tr");
                    const doctorName = row.cells[0].textContent;

                    if (confirm("Are you sure you want to delete " + doctorName + "?")) {
                        fetch("delete_doctor.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ name: doctorName })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert("Doctor deleted successfully!");
                                location.reload();
                            } else {
                                alert("Error deleting doctor: " + data.error);
                            }
                        });
                    }
                });
            });
        });

        
    function validateDoctorForm() {
        // التحقق من اسم الطبيب (يجب أن يكون اسم واحد فقط)
        let name = document.querySelector("#name").value.trim();
        let nameRegex = /^[A-Za-z\u0621-\u064A]+$/; // يسمح فقط بكلمة واحدة
        if (name === "" || !nameRegex.test(name)) {
            alert("الاسم يجب أن يحتوي على كلمة واحدة فقط.");
            return false;
        }

        // التحقق من التخصص
        let specialty = document.querySelector("#specialty").value.trim();
        if (specialty === "") {
            alert("يجب عليك إدخال التخصص.");
            return false;
        }

        // التحقق من ساعات العمل
        let workingHours = document.querySelector("#workingHours").value.trim();
        let workingHoursRegex =/^([0-9]{2}):([0-9]{2})-([0-9]{2}):([0-9]{2})$/; // صيغة 9:00 - 5:00
        if (workingHours === "" || !workingHoursRegex.test(workingHours)) {
            alert("يجب إدخال ساعات العمل بصيغة صحيحة (مثال: 9:00 - 5:00).");
            return false;
        }

        // التحقق من رقم الهاتف
        let phone = document.querySelector("[name='phone']").value.trim();
        let phoneRegex = /^7\d{8}$/; // يجب أن يبدأ بـ 7 ويتكون من 9 أرقام
        if (phone === "" || !phoneRegex.test(phone)) {
            alert("يجب إدخال رقم هاتف صالح يبدأ بـ 7 ويتكون من 9 أرقام.");
            return false;
        }

        // التحقق من اختيار القسم
        let depID = document.querySelector("#depID").value;
        if (depID === "") {
            alert("يجب عليك اختيار القسم.");
            return false;
        }

        return true; // إذا تم اجتياز كل التحقق، يتم إرسال النموذج
    }



    </script>
    
</body>
</html>

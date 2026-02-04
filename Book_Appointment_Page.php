<?php
// معلومات الاتصال بقاعدة البيانات
$servername = "localhost"; // اسم السيرفر
$username = "root"; // اسم المستخدم
$password = ""; // كلمة المرور
$dbname = "hospital"; // اسم قاعدة البيانات

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// استعلام لجلب التخصصات من قاعدة البيانات
$specialties_result = $conn->query("SELECT * FROM departments");// الادارات

// استعلام لجلب الأطباء بناءً على التخصص
$doctors = [];
if (isset($_POST['specialty'])) {
    $specialty = $_POST['specialty'];
    $doctors_result = $conn->query("SELECT * FROM doctors WHERE specialty = '$specialty'");
    while ($row = $doctors_result->fetch_assoc()) {
        $doctors[] = $row;
    }
}

// معالجة الحجز عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    // التحقق من أن الحقول ليست فارغة
    if (empty($_POST['doctor']) || empty($_POST['patient_id']) || empty($_POST['appointment_date'])) {
        $message = "⚠️ Please fill in all required fields.";
    } else {
        // التحقق من أن doctor و patient_id هما أرقام صحيحة
        $doctorID = $_POST['doctor'];
        $patientID = $_POST['patient_id'];

        if (!is_numeric($doctorID) || !is_numeric($patientID)) {
            $message = "⚠️ Invalid doctor or patient ID.";
        } else {
            // التحقق من تنسيق تاريخ الموعد (على سبيل المثال: yyyy-mm-dd)
            $appointmentDate = $_POST['appointment_date'];

            $datePattern = "/^\d{4}-\d{2}-\d{2}$/";  // تحقق من التنسيق yyyy-mm-dd
            if (!preg_match($datePattern, $appointmentDate)) {
                $message = "⚠️ Invalid date format. Please use yyyy-mm-dd.";
            } else {
                // إذا كانت جميع المدخلات صحيحة، يتم إدخال البيانات في قاعدة البيانات
                $sql = "INSERT INTO reservations (doctorID, patientID, date) VALUES ('$doctorID', '$patientID', '$appointmentDate')";
                if ($conn->query($sql) === TRUE) {
                    $message = "✅ Your appointment has been successfully booked!";
                } else {
                    $message = "❌ Error: " . $conn->error;
                }
            }
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment</title>
    <style>
        /* التصميم */
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            background-color: #f3e5f5;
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

        .content {
            margin: 100px auto;
            max-width: 600px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        select, input[type="date"], input[type="text"] {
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
            width: 100%;
            font-size: 16px;
        }

        button:hover {
            background-color: #9b71b6;
        }

        .confirmation {
            margin-top: 20px;
            padding: 10px;
            background-color: #d1c4e9;
            color: #4a148c;
            text-align: center;
            border-radius: 5px;
        }
    </style>
</head>
<body>
<header>
        <h1>Appointment</h1>
        <div class="header-buttons">
            <a href="User_Profile.php" class="nav-button">Profile</a>
            <a href="Contact_Us.php" class="nav-button">Contact Us</a>
            <a href="index.php" class="logout-button">Logout</a>
            <a href="User_Dashboard.php" class="logout-button">Home</a>
        </div>
    </header>

    <div class="content">
        <form id="appointmentForm" method="POST" onsubmit="return validateAppointmentForm()">
            <label for="specialty">Select Specialty:</label>
            <select id="specialty" name="specialty" onchange="this.form.submit()">
                <option value="">Select Specialty</option>
                <?php while ($row = $specialties_result->fetch_assoc()) { ?>
                    <option value="<?= $row['name'] ?>" <?= isset($_POST['specialty']) && $_POST['specialty'] == $row['name'] ? 'selected' : '' ?>>
                        <?= $row['name'] ?>
                    </option>
                <?php } ?>
            </select>

            <label for="doctor">Select Doctor:</label>
            <select id="doctor" name="doctor" required>
                <option value="">Select Doctor</option>
                <?php foreach ($doctors as $doctor) { ?>
                    <option value="<?= $doctor['ID'] ?>"><?= $doctor['name'] ?></option>
                <?php } ?>
            </select>

            <label for="patient_id">Patient ID (for booking):</label>
            <input type="text" id="patient_id" name="patient_id" required placeholder="Enter your Patient ID">

            <label for="appointment_date">Select Date:</label>
            <input type="date" id="appointment_date" name="appointment_date" required>

            <button type="submit" name="book_appointment">Confirm Appointment</button>
        </form>

        <?php if (isset($message)) { ?>
            <div class="confirmation"><?= $message ?></div>
        <?php } ?>
    </div>
    <script>
    function validateAppointmentForm() {
        // التحقق من اختيار التخصص
        const specialty = document.getElementById('specialty').value;
        if (specialty === '') {
            alert('⚠️ Please select a specialty.');
            return false;
        }

        // التحقق من اختيار الطبيب
        const doctor = document.getElementById('doctor').value;
        if (doctor === '') {
            alert('⚠️ Please select a doctor.');
            return false;
        }

        // التحقق من إدخال معرف المريض
        const patientId = document.getElementById('patient_id').value.trim();
        if (patientId === '') {
            alert('⚠️ Please enter your Patient ID.');
            return false;
        }

        // التحقق من أن معرف المريض هو عدد موجب
        if (!/^[1-9]\d*$/.test(patientId)) {
            alert('⚠️ Patient ID should be a positive number.');
            return false;
        }

        // التحقق من إدخال تاريخ الموعد
        const appointmentDate = document.getElementById('appointment_date').value;
        if (appointmentDate === '') {
            alert('⚠️ Please select a date.');
            return false;
        }

        // التحقق من أن التاريخ ليس في الماضي
        const today = new Date().toISOString().split('T')[0]; // الحصول على تاريخ اليوم بتنسيق yyyy-mm-dd
        if (appointmentDate < today) {
            alert('⚠️ The appointment date cannot be in the past.');
            return false;
        }

        // إذا كانت جميع الحقول صحيحة، يتم إرسال النموذج
        return true;
    }
</script>

</body>
</html>

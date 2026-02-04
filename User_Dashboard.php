<?php
// بدء الجلسة
session_start();

// إعداد مدة الجلسة (30 )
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
    die("Connection failed: " . $conn->connect_error);
}

// التحقق من أن المستخدم قد قام بتسجيل الدخول
if (!isset($_SESSION['username'])) {
    header("Location: index.php"); // إذا لم يتم تسجيل الدخول يتم إعادة توجيه المستخدم إلى صفحة الدخول
    exit();
}

// التحقق من البريد الإلكتروني للمستخدم في الجلسة
echo "Logged in as: " . htmlspecialchars($_SESSION['username']);  // لعرض البريد الإلكتروني في الصفحة

// تحديث وقت النشاط في قاعدة البيانات
if (isset($_SESSION['username'])) {
    $session_id = session_id();
    $sql = "UPDATE sessions SET last_activity = NOW() WHERE session_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
}

// جلب جميع المواعيد من قاعدة البيانات
$userAppointments = [];
$sql = "SELECT 
            reservations.ID, 
            reservations.date, 
            doctors.name AS doctor_name
            FROM reservations
            JOIN doctors ON reservations.doctorID = doctors.ID
            JOIN patients ON reservations.patientID = patients.ID"; // تم إزالة شرط البريد الإلكتروني

$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

// تحقق من النتائج
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $userAppointments[] = $row;
    }
} else {
    echo "No appointments found.";  // إذا لم توجد مواعيد
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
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

        .container {
            display: block;
            margin-top: 60px;
        }

        .content {
            padding: 20px;
            margin-top: 10px;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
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
            margin-bottom: 10px;
        }

        button:hover {
            background-color: #9b71b6;
        }

        /* تصميم رسالة التنبيه */
        .alert {
            padding: 15px;
            background-color:#9b71b6;
            color: white;
            margin-top: 20px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <header>
        <h1>Welcom To Our Hospital</h1>
        <div class="header-buttons">
            <a href="User_Profile.php" class="nav-button">Profile</a>
            <a href="contact.php" class="nav-button">Contact Us</a>
            <a href="index.php" class="logout-button">Logout</a>
        </div>
    </header>

    <div class="container">
        <main class="content" id="content">
            <!-- عرض رسالة التنبيه عند الحذف -->
            <?php
            if (isset($_GET['message'])) {
                echo '<div class="alert">' . htmlspecialchars($_GET['message']) . '</div>';
            }
            ?>

            <!-- المواعيد -->
            <section id="appointments">
                <h2>All Appointments</h2>
                <table id="appointmentsTable">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Date</th>
                            
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($userAppointments) > 0): ?>
                            <?php foreach ($userAppointments as $appointment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['date']); ?></td>
                                   
                                    <td>
                                        <button onclick="viewDetails(<?php echo $appointment['ID']; ?>)">Details</button>
                                        
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No appointments found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>

            <!-- حجز موعد جديد -->
            <section id="new-appointment">
                <h2>Book New Appointment</h2>
                <a href="Book_Appointment_Page.php">
                    <button>Book Appointment</button>
                </a>
            </section>
        </main>
    </div>

    <script>
        // عرض التفاصيل
        function viewDetails(id) {
            alert(`You are viewing the details for appointment ID: ${id}`);
        }

       
    </script>
</body>
</html>

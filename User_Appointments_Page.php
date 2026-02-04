<?php
// إعدادات قاعدة البيانات
$host = 'localhost';
$dbname = 'hospital';
$user = 'root'; // اسم المستخدم لقاعدة البيانات
$pass = ''; // كلمة المرور لقاعدة البيانات

try {
    // الاتصال بقاعدة البيانات
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // جلب جميع المواعيد من قاعدة البيانات
    $query = "
        SELECT 
            r.date,  r.status, 
            d.name AS doctor, 
            p.name AS patient
        FROM reservations r
        JOIN doctors d ON r.doctorID = d.ID
        JOIN patients p ON r.patientID = p.ID
    ";
    $stmt = $conn->prepare($query);
    $stmt->execute();

    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Appointments</title>
    <style>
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
            right: 50px;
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
            padding-top: 70px;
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

        .status {
            font-weight: bold;
        }

        .confirmed {
            color: green;
        }

        .pending {
            color: orange;
        }

        .error-message {
            color: red;
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <header>
        <h1>All Appointments</h1>
        <div class="header-buttons">
            <a href="Admin_Dashboard.php" class="nav-button">Home</a>
            <a href="Doctors_Management.php" class="nav-button">Doctors Management</a>
            <a href="index.php" class="logout-button">Logout</a>
        </div>
    </header>

    <div class="content">
        <h2>All Appointments</h2>

        <?php if (isset($errorMessage)): ?>
            <div class="error-message"><?= $errorMessage ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    
                    <th>Doctor</th>
                    <th>Patient</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!empty($appointments)) {
                    foreach ($appointments as $appointment) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($appointment['date']) . "</td>";
                       
                        echo "<td>" . htmlspecialchars($appointment['doctor']) . "</td>";
                        echo "<td>" . htmlspecialchars($appointment['patient']) . "</td>";
                        echo "<td class='status " . strtolower(htmlspecialchars($appointment['status'])) . "'>" . htmlspecialchars($appointment['status']) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5'>No appointments found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>

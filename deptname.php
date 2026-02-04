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
    $name = $_POST['name'];
    $specialty = $_POST['specialty'];
    $workingHours = $_POST['workingHours'];
    $depID = $_POST['depID'];
    $sql = "INSERT INTO doctors (name, specialty, workingHours, depID) VALUES ('$name', '$specialty', '$workingHours', '$depID')";
    if ($conn->query($sql) === TRUE) {
        $successMessage = "Doctor added successfully!";
    } else {
        $errorMessage = "Error: " . $conn->error;
    }
}

// جلب الأطباء من قاعدة البيانات
$id=$_GET['id'];
$sql = "SELECT * FROM doctors where depID=$id";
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
        <form method="POST">
            <label for="name">Doctor Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="specialty">Specialty:</label>
            <input type="text" id="specialty" name="specialty" required>

            <label for="workingHours">Working Hours:</label>
            <input type="text" id="workingHours" name="workingHours" placeholder="e.g., 9:00 AM - 5:00 PM" required>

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
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert("Doctor updated successfully!");
                                location.reload();
                            } else {
                                alert("Error updating doctor: " + data.error);
                            }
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
    </script>
    
</body>
</html>

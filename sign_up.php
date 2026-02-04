<?php
require_once('head.php');
require_once('config.php');

$errors = [
    "user_name" => "",
    "password1" => "",
    "password2" => "",
    "password_mismatch" => "",
    "email" => "",
    "phone" => "",
    "gender" => "",
    "country" => "",
];

if (isset($_POST['ok'])) {
    // استقبال البيانات من الفورم
    $name = trim($_POST['user_name']);
    $password1 = $_POST['user_password1'];
    $password2 = $_POST['user_password2'];
    $email = trim($_POST['user_email']);
    $phone = trim($_POST['user_tel']);
    $gender = isset($_POST['user_gender']) ? $_POST['user_gender'] : ''; // التحقق من وجود قيمة للجنس
    $country = $_POST['user_country'];
    $type = "User";

    // التحقق من الاسم
    if (empty($name) || !preg_match("/^[a-zA-Z ]*$/", $name)) {
        $errors["user_name"] = "يجب إدخال الاسم ويكون مكونًا من أحرف فقط.";
    }

    // التحقق من قوة كلمة المرور
    if (empty($password1) || 
        !preg_match('@[A-Z]@', $password1) || 
        !preg_match('@[a-z]@', $password1) || 
        !preg_match('@[0-9]@', $password1) || 
        !preg_match('@[^\w]@', $password1) || 
        strlen($password1) < 8) {
        
        $errors["password1"] = "يجب أن تحتوي كلمة المرور على 8 أحرف على الأقل، حرف كبير، رقم، وحرف خاص.";
    }

    // تأكيد كلمة المرور
    if (empty($password2)) {
        $errors["password2"] = "يجب إدخال تأكيد كلمة المرور.";
    } elseif ($password1 !== $password2) {
        $errors["password_mismatch"] = "كلمة المرور غير متطابقة.";
    }

    // التحقق من البريد الإلكتروني
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "يجب إدخال بريد إلكتروني صحيح.";
    }

    // التحقق من رقم الهاتف
    if (empty($phone) || !ctype_digit($phone) || strlen($phone) < 9) {
        $errors["phone"] = "يجب إدخال رقم هاتف صالح.";
    }

    // التحقق من اختيار الجنس
    if (empty($gender)) {
        $errors["gender"] = "يجب اختيار الجنس.";
    }

    // التحقق من اختيار الدولة
    if (strlen($country) < 2) {
        $errors["country"] = "يجب اختيار الدولة.";
    }

    // إذا لم تكن هناك أخطاء، نقوم بإضافة المستخدم إلى قاعدة البيانات
    if (!array_filter($errors)) {
        // تشفير كلمة المرور
        $hashed_password = md5($password2);

        // التحقق مما إذا كان هناك صورة مرفقة
        if (isset($_FILES['user_uplode']) && !empty($_FILES['user_uplode']['tmp_name'])) {
            $folder = "./Uplode/";
            $img = $_FILES['user_uplode']['name'];
            $tmp = $_FILES['user_uplode']['tmp_name'];
            $ext = strtolower(pathinfo($img, PATHINFO_EXTENSION));

            // إنشاء اسم جديد وفريد للصورة
            $new_img_name = uniqid("img_", true) . "_" . time() . "." . $ext;

            // إدخال بيانات المستخدم مع الصورة
            $sql = "INSERT INTO users(user_name, user_password, user_email, phone, user_gender, user_country, user_img, user_type)
                    VALUES ('$name', '$hashed_password', '$email', '$phone', '$gender', '$country', '$new_img_name', '$type')";
            
            if (mysqli_query($conn, $sql)) {
                move_uploaded_file($tmp, $folder . $new_img_name);
            } else {
                echo "خطأ في إدخال البيانات: " . mysqli_error($conn);
            }
        } else {
            // إدخال البيانات بدون صورة
            $sql = "INSERT INTO users(user_name, user_password, user_email, phone, user_gender, user_country, user_type)
                    VALUES ('$name', '$hashed_password', '$email', '$phone', '$gender', '$country', '$type')";

            if (!mysqli_query($conn, $sql)) {
                echo "خطأ في إدخال البيانات: " . mysqli_error($conn);
            }
        }

        // إغلاق الاتصال بقاعدة البيانات
        mysqli_close($conn);
    }
}


?>

<!-- main  -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctors Management</title>
    <style>
        .content {
           
    
           width: 80%;
            padding-top:10px;
          margin-left:130px;
            background: white;
            
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        body {
            font-family: 'Arial', sans-serif;
           
            background-color: #f3e5f5;
            
            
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
            background-color: #9b71b6;
            color: white;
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
    <div class="header-buttons">
            <a href="index.php" class="nav-button">login</a>
            
        </div>
 <div class="content">
<div style="margin-top:20px;margin-bottom:20px;" class="row">
    <div class="col-md-2"></div>
    <div class="col-md-8">
        <h3>Sign up</h3>
        <form name="Register" id="reg" action="sign_up.php" method="post" enctype="multipart/form-data">
            <table class="table">
                <tr>
                    <td><label class="form-label">	Full Name:</label></td>
                    <td><input class="form-control" id="name" type="text" name="user_name" placeholder="FristName "></td>
                    <td>
                        <pre> * </pre>
                    </td>
                    <td style="color: red;">
                        <?php echo $errors["user_name"];?>
                    </td>
                </tr>
                <tr>
                    <td><label>Password:</label></td>
                    <td><input class="form-control" id="pass" type="password" name="user_password1" placeholder="Must be at least 8 characters in uppercase, lowercase, number, symbol"></td>
                    <td>
                        <pre> * </pre>
                    </td>
                    <td style="color: red;">
                        <?php echo $errors["password1"];?>
                    </td>
                </tr>
                <tr>
                    <td><label>Confirm Password:</label></td>
                    <td><input class="form-control" id="pass1" type="password" name="user_password2"></td>
                    <td>
                        <pre> *</pre>
                    </td>
                    <td style="color: red;">
                        <?php echo $errors["password2"] . $errors["password_mismatch"];?>
                    </td>
                </tr>
                <tr>
                    <td><label>Email:</label></td>
                    <td><input class="form-control" id="email" type="email" name="user_email"></td>
                    <td>
                        <pre> *</pre>
                    </td>
                    <td style="color: red;">
                        <?php echo $errors["email"];?>
                    </td>
                </tr>
                <tr>
                    <td><label>Phone Number:</label></td>
                    <td><input class="form-control" id="tel" type="tel" name="user_tel" placeholder="Must consist of 9 numbers"></td>
                    <td>
                        <pre> *</pre>
                    </td>
                    <td style="color: red;">
                        <?php echo $errors["phone"];?>
                    </td>
                </tr>
                <tr>
                    <td><label>Gender:</label></td>
                    <td>
                        <input class="form-check-input" id="gender" type="radio" name="user_gender" value="Male">Male
                        <input class="form-check-input" id="gender" type="radio" name="user_gender" value="Female">Female
                    </td>
                    <td>
                        <pre> *</pre>
                    </td>
                    <td style="color: red;">
                        <?php echo $errors["gender"];?>
                    </td>
                </tr>
                <tr>
                    <td><label>Country:</label></td>
                    <td><select name="user_country" id="country">
                            <option value="w">Choose your country</option>
                            <option value="Yemen">Yemen</option>
                            <option value="China">China</option>
                            <option value="KSA">KSA</option>
                        </select></td>
                    <td>
                        <pre> *</pre>
                    </td>
                    <td style="color: red;">
                        <?php echo $errors["country"];?>
                    </td>
                </tr>
                <tr>
                    <td>Uplode Image:</td>
                    <td><label id="format"><input class="form-control" type="file" id="user_img" name="user_uplode" onchange="checkImg();">
                            </label></td>
                </tr>
                <tr>
                    <td><label class="form-check-label">Agree:</label> </td>
                    <td><input class="form-check-input" type="checkbox" name="agree" onclick="theChecker();">
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td>
                        <input class="btn btn-primary" style=" background-color: #9e5da9; border-color: #9e5da9;" type="submit" value="sign up" name="ok">
                    </td>
                </tr>
            </table>
        </form>
        
    </div>
    <div class="col-md-2"></div>
</div>
    </div>
    <script>
    document.getElementById("reg").onsubmit = function () {
    let emin = document.getElementById("email").value;
    let emiR = /\w+@(gmail|yahoo|hotmail)+.(com|org|info)$/is.test(emin);
    // let va = emiR.test(emin);

    if (document.querySelector("#name").value == "") {
        alert("يجب عليك إدخال الاسم");
        return false;
    }
    if (/^[A-Za-z\u0600-\u06FF]+$/s.test(document.querySelector("#name").value) == false) {
        alert("يجب عليك ادخال الاسم");
        return false;
    }
    if (/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/.test(document.querySelector("#pass").value)==false) {
        alert("يجب عليك ادخال كلمة المرور على الاقل 8 احرف كبيره وصغيره ورموز وارقام");
        return false;
    }
    if (document.querySelector("#pass1").value.length == 0) {
        alert("يجب عليك إعادة كلمة المرور");
        return false;
    }
    if (document.querySelector("#pass1").value != document.querySelector("#pass").value) {
        alert("إعادة كلمة المرور غير صحيحة");
        return false;
    }
    if (emin === "") {
        alert("يجب عليك إدخال البريد الالكتروني");
        return false;
    }
    if (emiR === false) {
        alert("يجب عليك إدخال البريد الالكتروني بشكل صحيح");
        return false;
    }
    if (/^[7][0-9]{8}$/.test(document.getElementById("tel").value)==false){
        alert("يجب عليك إدخال الرقم ويجب ان يكون بشكل صحيح");
        return false;
    }
    if (document.Register.user_gender[0].checked == false && document.Register.user_gender[1].checked == false) {
        alert("يجب عليك إختيار الجنس");
        return false;
    }
    if (document.querySelector("#country").selectedIndex == 0) {
        alert("يجب عليك إختيار الدولة");
        return false;
    }
    if (document.Register.user_comment.value.trim() === "" || document.Register.user_comment.value.length < 50) {
        alert("يجب أن يحتوي النص على 50 حرفًا على الأقل ولا يكون فارغًا.");
        return false;
    }
    if (document.Register.user_uplode.files.length === 0 ){
        alert("يرجى اختيار ملف.");
        return false;
    }
    if (/^(jpeg|jpg|bmp|gif|png|svg)$/i.test(document.Register.user_uplode.files[0].name.split('.').pop())==false) {
        alert("يرجى اختيار ملف بامتداد صحيح (JPEG, BMP, GIF, PNG, SVG).");
        return false;
    }

    //عععععععععععععععععع
    document.Register.onsubmit = function () {
    // التحقق من أن الصورة تم اختيارها
    let fileInput = document.Register.user_uplode;
    if (fileInput.files.length === 0) {
        alert("يرجى اختيار صورة للتحميل.");
        return false;
    }

    let file = fileInput.files[0],
        fileSize = file.size / 1024, // بالكيلوبايت
        fileExt = file.name.split('.').pop().toLowerCase(),
        allowedExtensions = ["jpeg", "jpg", "bmp", "gif", "png", "svg"];

    // التحقق من أن امتداد الصورة صحيح
    if (!allowedExtensions.includes(fileExt)) {
        alert("يرجى اختيار ملف بامتداد صحيح (JPEG, JPG, BMP, GIF, PNG, SVG).");
        return false;
    }

    // التأكد من أن حجم الصورة لا يتجاوز 800 كيلوبايت
    if (fileSize > 800) {  // التأكد من أن الحجم لا يتجاوز 800 كيلوبايت
        alert("حجم الصورة يجب ألا يتجاوز 800 كيلوبايت.");
        return false;
    }

    // التحقق من أن الصورة ليست فارغة أو غير صالحة
    let img = new Image();
    img.src = URL.createObjectURL(file);   
    img.onload = () => {
        if (img.width === 0 || img.height === 0) {
            alert("الملف ليس صورة حقيقية.");
            return false;
        }
    };

    img.onerror = () => {
        alert("الملف غير صالح كصورة.");
        return false;
    };

    // التحقق من أن المستخدم قد وافق على الشروط
    let agreeCheckbox = document.Register.agree;
    if (!agreeCheckbox.checked) {
        alert("يجب عليك الموافقة على الشروط للمتابعة.");
        return false;
    }

    // إذا تم اجتياز جميع الفحوصات
    return true;
};
   
    
}
function theChecker() {
    if (document.Register.agree.checked == true)
        document.Register.ok.disabled = false;
    else
        document.Register.ok.disabled = true;
}
</script>

</body>
</html>
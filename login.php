<?php
session_start();
require_once "config/database.php";

$error = "";
$user_type = isset($_POST['type']) ? $_POST['type'] : (isset($_GET['type']) ? $_GET['type'] : 'student');

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $type = $_POST['type'];
    
    if($type == 'student'){
        $sql = "SELECT student_id, name, email, password FROM students WHERE email = ?";
        $redirect = "student/dashboard.php";
    } elseif($type == 'advisor'){
        $sql = "SELECT advisor_id, name, email, password FROM advisors WHERE email = ?";
        $redirect = "advisor/dashboard.php";
    } elseif($type == 'admin'){
        $sql = "SELECT admin_id, name, email, password FROM admins WHERE email = ?";
        $redirect = "admin/dashboard.php";
    } else {
        $error = "نوع المستخدم غير صحيح";
    }
    
    if(empty($error)){
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "s", $email);
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                if(mysqli_stmt_num_rows($stmt) == 1){
                    mysqli_stmt_bind_result($stmt, $id, $name, $email, $hashed_password);
                    if(mysqli_stmt_fetch($stmt)){
                        if($password == $hashed_password){
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["name"] = $name;
                            $_SESSION["email"] = $email;
                            $_SESSION["type"] = $type;
                            header("location: " . $redirect);
                            exit;
                        } else {
                            $error = "كلمة المرور غير صحيحة";
                        }
                    }
                } else {
                    $error = "البريد الإلكتروني غير مسجل";
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - منصة وصل</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #3b5998, #0f172a, #1e3a8a);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .register-navbar {
            background: rgba(0,0,0,0.3);
            backdrop-filter: blur(12px);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .register-navbar h2 {
            color: #38bdf8;
            font-size: 20px;
        }

        .register-navbar a {
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            opacity: 0.85;
        }

        .register-navbar a:hover { opacity: 1; }

        .register-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .register-box {
            background: #ffffff;
            padding: 40px 35px;
            border-radius: 20px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
            color: #1e293b;
        }

        .register-box h2 {
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .register-box .subtitle {
            text-align: center;
            color: #64748b;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .register-box .form-group { margin-bottom: 15px; }

        .register-box .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            color: #1e293b;
            font-size: 14px;
            outline: none;
            transition: border 0.3s;
        }

        .register-box .form-group input:focus {
            border-color: #0ea5e9;
            background: #fff;
        }

        .register-box .form-group input::placeholder { color: #94a3b8; }

        .register-box .btn-primary {
            width: 100%;
            padding: 13px;
            background: #0ea5e9;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 5px;
            text-align: center;
            display: block;
            text-decoration: none;
        }

        .register-box .btn-primary:hover {
            background: #38bdf8;
            transform: translateY(-2px);
        }

        .register-box .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: right;
        }

        .register-box .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #64748b;
        }

        .login-link a {
            color: #0ea5e9;
            font-weight: 600;
            text-decoration: none;
        }

        .login-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="register-navbar">
        <h2>منصة وصل</h2>
        <a href="index.php">← الرئيسية</a>
    </div>

    <div class="register-wrapper">
        <div class="register-box">
            <h2>تسجيل الدخول</h2>
            <p class="subtitle">
                <?php
                    if($user_type == 'student') echo 'للطالبات';
                    elseif($user_type == 'advisor') echo 'للمرشدات الأكاديميات';
                    else echo 'للإدارة';
                ?>
            </p>

            <?php if(!empty($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="post" action="?type=<?php echo $user_type; ?>">
                <input type="hidden" name="type" value="<?php echo $user_type; ?>">

                <div class="form-group">
                    <input type="email" name="email" required placeholder="البريد الإلكتروني">
                </div>

                <div class="form-group">
                    <input type="password" name="password" required placeholder="كلمة المرور">
                </div>

                <button type="submit" class="btn-primary">دخول</button>
            </form>

            <?php if($user_type != 'admin'): ?>
            <div class="login-link">
                ما عندك حساب؟
                <a href="register.php?type=<?php echo $user_type; ?>">إنشاء حساب</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
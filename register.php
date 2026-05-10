<?php
session_start();
require_once "config/database.php";
require_once "config/email.php";
require_once "includes/functions.php";

$error = "";
$success = "";
$user_type = isset($_GET['type']) ? $_GET['type'] : 'student';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $type = $_POST['type'];
    
    if(empty($name) || empty($email) || empty($password)) {
        $error = "جميع الحقول مطلوبة!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "البريد الإلكتروني غير صحيح!";
    } elseif(strlen($password) < 6) {
        $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل!";
    } elseif($password !== $confirm_password) {
        $error = "كلمتا المرور غير متطابقتين!";
    } else {
        if($type == 'student') {
            $sql_check = "SELECT email FROM students WHERE email = '$email'";
        } else {
            $sql_check = "SELECT email FROM advisors WHERE email = '$email'";
        }
        
        $result_check = mysqli_query($conn, $sql_check);
        
        if(mysqli_num_rows($result_check) > 0) {
            $error = "البريد الإلكتروني مسجل مسبقاً!";
        } else {
            $token = bin2hex(random_bytes(32));
            
            if($type == 'student') {
                $year = date('Y');
                $sql_last = "SELECT student_id FROM students WHERE student_id LIKE 'S$year%' ORDER BY student_id DESC LIMIT 1";
                $result_last = mysqli_query($conn, $sql_last);
                if(mysqli_num_rows($result_last) > 0) {
                    $last_id = mysqli_fetch_assoc($result_last)['student_id'];
                    $number = intval(substr($last_id, 5)) + 1;
                } else {
                    $number = 1;
                }
                $user_id = 'S' . $year . str_pad($number, 3, '0', STR_PAD_LEFT);
                $sql_insert = "INSERT INTO students (student_id, name, email, password, verification_token, is_verified) 
                               VALUES ('$user_id', '$name', '$email', '$password', '$token', FALSE)";
            } else {
                $year = date('Y');
                $sql_last = "SELECT advisor_id FROM advisors WHERE advisor_id LIKE 'A$year%' ORDER BY advisor_id DESC LIMIT 1";
                $result_last = mysqli_query($conn, $sql_last);
                if(mysqli_num_rows($result_last) > 0) {
                    $last_id = mysqli_fetch_assoc($result_last)['advisor_id'];
                    $number = intval(substr($last_id, 5)) + 1;
                } else {
                    $number = 1;
                }
                $user_id = 'A' . $year . str_pad($number, 3, '0', STR_PAD_LEFT);
                $sql_insert = "INSERT INTO advisors (advisor_id, name, email, password, verification_token, is_verified) 
                               VALUES ('$user_id', '$name', '$email', '$password', '$token', FALSE)";
            }
            
            if(mysqli_query($conn, $sql_insert)) {
                $email_sent = send_verification_email($email, $name, $token, $type);
                if($email_sent) {
                    $success = "تم التسجيل بنجاح! <br>رقمك: <strong>$user_id</strong><br>تم إرسال رابط التفعيل إلى بريدك الإلكتروني.";
                } else {
                    $success = "تم التسجيل بنجاح! <br>رقمك: <strong>$user_id</strong><br><small>يمكنك تسجيل الدخول مباشرة.</small>";
                    if($type == 'student') {
                        $sql_update = "UPDATE students SET is_verified = TRUE, verification_token = NULL WHERE student_id = '$user_id'";
                    } else {
                        $sql_update = "UPDATE advisors SET is_verified = TRUE, verification_token = NULL WHERE advisor_id = '$user_id'";
                    }
                    mysqli_query($conn, $sql_update);
                }
            } else {
                $error = "حدث خطأ: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التسجيل - منصة وصل</title>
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

        .register-navbar a:hover {
            opacity: 1;
        }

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

        .register-box .form-group {
            margin-bottom: 15px;
        }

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

        .register-box .form-group input::placeholder {
            color: #94a3b8;
        }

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

        .register-box .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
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

        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-navbar">
        <h2>منصة وصل</h2>
        <a href="index.php">← الرئيسية</a>
    </div>

    <div class="register-wrapper">
        <div class="register-box">
            <h2>إنشاء حساب جديد</h2>
            <p class="subtitle">
                <?php echo $user_type == 'student' ? 'للطالبات' : 'للمرشدات الأكاديميات'; ?>
            </p>

            <?php if(!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <div style="text-align:center; margin-top:15px;">
                    <a href="login.php?type=<?php echo $user_type; ?>" class="btn btn-primary">
                        تسجيل الدخول الآن
                    </a>
                </div>
            <?php endif; ?>

            <?php if(!empty($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if(empty($success)): ?>
            <form method="post" action="">
                <input type="hidden" name="type" value="<?php echo $user_type; ?>">

                <div class="form-group">
                    <input type="text" name="name" required placeholder="الاسم الكامل"
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>

                <div class="form-group">
                    <input type="email" name="email" required placeholder="البريد الإلكتروني"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <input type="password" name="password" required placeholder="كلمة المرور (6 أحرف على الأقل)">
                </div>

                <div class="form-group">
                    <input type="password" name="confirm_password" required placeholder="تأكيد كلمة المرور">
                </div>

                <button type="submit" class="btn btn-primary">إنشاء حساب</button>
            </form>

            <div class="login-link">
                لديك حساب بالفعل؟
                <a href="login.php?type=<?php echo $user_type; ?>">تسجيل الدخول</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
session_start();
require_once "config/database.php";

$message = "";
$success = false;

if(isset($_GET['token']) && isset($_GET['type'])) {
    $token = mysqli_real_escape_string($conn, $_GET['token']);
    $type = mysqli_real_escape_string($conn, $_GET['type']);
    
    if($type == 'student') {
        $sql = "SELECT * FROM students WHERE verification_token = '$token' AND is_verified = FALSE";
    } elseif($type == 'advisor') {
        $sql = "SELECT * FROM advisors WHERE verification_token = '$token' AND is_verified = FALSE";
    } else {
        $message = "رابط غير صحيح!";
    }
    
    if(isset($sql)) {
        $result = mysqli_query($conn, $sql);
        
        if(mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            if($type == 'student') {
                $user_id = $user['student_id'];
                $sql_update = "UPDATE students SET is_verified = TRUE, verification_token = NULL 
                               WHERE student_id = '$user_id'";
            } else {
                $user_id = $user['advisor_id'];
                $sql_update = "UPDATE advisors SET is_verified = TRUE, verification_token = NULL 
                               WHERE advisor_id = '$user_id'";
            }
            
            if(mysqli_query($conn, $sql_update)) {
                $success = true;
                $message = "تم تفعيل حسابك بنجاح! <br>يمكنك الآن تسجيل الدخول.";
            } else {
                $message = "حدث خطأ في التفعيل. حاولي مرة أخرى.";
            }
        } else {
            $message = "رابط التفعيل غير صحيح أو تم استخدامه مسبقاً!";
        }
    }
} else {
    $message = "رابط غير صحيح!";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفعيل الحساب - منصة وصل</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
    <div class="auth-navbar">
        <h2> منصة وصل</h2>
    </div>

    <div class="auth-wrapper">
        <div class="auth-box">
            <div style="text-align: center; font-size: 5em; margin-bottom: 20px;">
                <?php echo $success ? '' : ''; ?>
            </div>
            
            <div style="text-align: center; margin-bottom: 30px;">
                <div class="<?php echo $success ? 'alert alert-success' : 'alert alert-error'; ?>" 
                     style="<?php echo $success ? 'background: #d4edda; color: #155724;' : 'background: #f8d7da; color: #721c24;'; ?>">
                    <?php echo $message; ?>
                </div>
            </div>
            
            <?php if($success): ?>
                <div style="text-align: center;">
                    <a href="login.php?type=<?php echo $type; ?>" class="btn btn-primary">
                        تسجيل الدخول الآن →
                    </a>
                </div>
            <?php else: ?>
                <div style="text-align: center;">
                    <a href="index.php" class="btn btn-primary">
                        ← العودة للرئيسية
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";
require_once "../config/email.php";

$student_id   = $_SESSION["id"];
$student_name = $_SESSION["name"];
$success = "";
$error   = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $type    = mysqli_real_escape_string($conn, $_POST['type']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);

    $sql = "INSERT INTO queries (student_id, type, content, status) 
            VALUES ('$student_id', '$type', '$content', 'pending')";

    if(mysqli_query($conn, $sql)){
        $sql_advisor = "SELECT a.advisor_id, a.name, a.email 
                        FROM students s 
                        JOIN advisors a ON s.advisor_id = a.advisor_id 
                        WHERE s.student_id = '$student_id'";
        $result_advisor = mysqli_query($conn, $sql_advisor);

        if(mysqli_num_rows($result_advisor) > 0){
            $advisor = mysqli_fetch_assoc($result_advisor);
            $notif_sql = "INSERT INTO notifications (user_type, user_id, title, content, type) 
                          VALUES ('advisor', '{$advisor['advisor_id']}', 'استفسار جديد من $student_name', 
                                  '$type: " . substr($content, 0, 100) . "', 'message')";
            mysqli_query($conn, $notif_sql);
            send_new_query_notification($advisor['email'], $advisor['name'], $student_name, $type);
        }

        $success = "تم إرسال استفسارك بنجاح! ستصلك الإجابة قريباً.";
    } else {
        $error = "حدث خطأ. حاولي مرة أخرى.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استفسار جديد - منصة وصل</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { display: flex; min-height: 100vh; flex-direction: column; }

        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: rgba(0,0,0,0.4);
            backdrop-filter: blur(12px);
            display: flex;
            flex-direction: column;
            position: fixed;
            right: 0; top: 0; bottom: 0;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 { color: #38bdf8; font-size: 18px; margin-bottom: 5px; }
        .sidebar-header p  { color: #fff; opacity: 0.7; font-size: 13px; margin-top: 4px; }

        .sidebar-menu { flex: 1; padding: 15px 10px; }

        .sidebar-menu a {
            display: block;
            padding: 12px 15px;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 5px;
            font-size: 14px;
            transition: 0.3s;
            opacity: 0.85;
        }

        .sidebar-menu a:hover  { background: rgba(255,255,255,0.1); opacity: 1; }
        .sidebar-menu a.active { background: #0ea5e9; opacity: 1; }

        .topbar {
            position: fixed;
            top: 0; left: 0; right: 260px;
            height: 70px;
            background: rgba(0,0,0,0.35);
            backdrop-filter: blur(12px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 25px;
            z-index: 100;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        .topbar .support-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 13px;
            color: #fff;
            opacity: 0.8;
        }

        .topbar .support-info span { display: flex; align-items: center; gap: 6px; }
        .topbar .support-info .label { color: #38bdf8; font-weight: 600; }

        .btn-danger {
            background: #ef4444;
            color: #fff;
            padding: 8px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
            white-space: nowrap;
        }

        .btn-danger:hover { background: #dc2626; }

        .main-content {
            margin-right: 260px;
            padding: 30px;
            padding-top: 100px;
            flex: 1;
        }

        .welcome-box {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 20px 25px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .welcome-box h2 { font-size: 22px; color: #38bdf8; margin-bottom: 5px; }
        .welcome-box p  { color: #fff; opacity: 0.7; font-size: 14px; }

        .alert-success {
            background: rgba(74,222,128,0.15);
            border: 1px solid #4ade80;
            color: #4ade80;
            padding: 12px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-error {
            background: rgba(239,68,68,0.15);
            border: 1px solid #f87171;
            color: #f87171;
            padding: 12px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .section {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .section h3 {
            font-size: 18px;
            color: #38bdf8;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            opacity: 0.9;
        }

        select, textarea {
            width: 100%;
            padding: 12px 15px;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.08);
            color: #fff;
            font-size: 14px;
            transition: 0.3s;
            box-sizing: border-box;
        }

        select { cursor: pointer; }

        select option { background: #1e293b; color: #fff; }

        textarea {
            min-height: 200px;
            resize: vertical;
        }

        select::placeholder,
        textarea::placeholder { color: rgba(255,255,255,0.4); }

        select:focus, textarea:focus {
            outline: none;
            border-color: #38bdf8;
            background: rgba(255,255,255,0.12);
        }

        .btn-submit {
            display: block;
            width: 100%;
            background: #0ea5e9;
            color: #fff;
            padding: 13px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-bottom: 10px;
        }

        .btn-submit:hover { background: #0284c7; transform: translateY(-1px); }

        .btn-cancel {
            display: block;
            width: 100%;
            background: rgba(255,255,255,0.1);
            color: #fff;
            padding: 13px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            font-size: 15px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-cancel:hover { background: rgba(255,255,255,0.18); }

        footer {
            margin-right: 260px;
            text-align: center;
            padding: 15px;
            color: #fff;
            opacity: 0.6;
            font-size: 13px;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h2>منصة وصل</h2>
            <p>لوحة الطالبة</p>
            <p><?php echo $student_name; ?></p>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php">الرئيسية</a>
            <a href="new_query.php" class="active">استفسار جديد</a>
            <a href="my_queries.php">استفساراتي</a>
            <a href="courses.php">المقررات</a>
            <a href="my_plan.php">الخطة الدراسية</a>
            <a href="my_schedule.php">جدولي</a>
            <a href="submit_request.php">طلب حذف/معادلة</a>
            <a href="notifications.php">الإشعارات</a>
            <a href="rate_advisor.php">تقييم المرشدة</a>
        </div>
    </div>

    <div class="topbar">
        <div class="support-info">
           <span class="label"></span>
           <span class="label"></span>
        </div>
        <a href="../logout.php" class="btn-danger">تسجيل خروج</a>
    </div>

    <div class="main-content">

        <div class="welcome-box">
            <h2>إرسال استفسار جديد</h2>
            <p>تواصلي مع مرشدتك الأكاديمية</p>
        </div>

        <?php if($success): ?>
            <div class="alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>بيانات الاستفسار</h3>
            <form method="post">
                <div class="form-group">
                    <label>نوع الاستفسار *</label>
                    <select name="type" required>
                        <option value="">اختاري نوع الاستفسار</option>
                        <option value="أكاديمي">أكاديمي</option>
                        <option value="إداري">إداري</option>
                        <option value="جدول دراسي">جدول دراسي</option>
                        <option value="حذف وإضافة">حذف وإضافة</option>
                        <option value="اعتذار عن مقرر">اعتذار عن مقرر</option>
                        <option value="أخرى">أخرى</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>محتوى الاستفسار *</label>
                    <textarea name="content" required placeholder="اكتبي استفسارك بالتفصيل..."></textarea>
                </div>

                <button type="submit" class="btn-submit">إرسال الاستفسار</button>
                <a href="dashboard.php" class="btn-cancel">← إلغاء</a>
            </form>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
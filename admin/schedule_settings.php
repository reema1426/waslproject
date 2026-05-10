<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "admin"){
    header("location: ../login.php?type=admin");
    exit;
}

require_once "../config/database.php";

$admin_name = $_SESSION["name"] ?? "الإدارة";
$success = "";
$error   = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $student_enabled = isset($_POST['student_enabled']) ? 1 : 0;
    $student_start   = mysqli_real_escape_string($conn, $_POST['student_start']);
    $student_end     = mysqli_real_escape_string($conn, $_POST['student_end']);

    $advisor_enabled = isset($_POST['advisor_enabled']) ? 1 : 0;
    $advisor_start   = mysqli_real_escape_string($conn, $_POST['advisor_start']);
    $advisor_end     = mysqli_real_escape_string($conn, $_POST['advisor_end']);

    $updates = [
        "UPDATE system_settings SET setting_value = '$student_enabled' WHERE setting_key = 'student_schedule_enabled'",
        "UPDATE system_settings SET setting_value = '$student_start'   WHERE setting_key = 'student_schedule_start'",
        "UPDATE system_settings SET setting_value = '$student_end'     WHERE setting_key = 'student_schedule_end'",
        "UPDATE system_settings SET setting_value = '$advisor_enabled' WHERE setting_key = 'advisor_schedule_enabled'",
        "UPDATE system_settings SET setting_value = '$advisor_start'   WHERE setting_key = 'advisor_schedule_start'",
        "UPDATE system_settings SET setting_value = '$advisor_end'     WHERE setting_key = 'advisor_schedule_end'"
    ];

    $all_success = true;
    foreach($updates as $sql){
        if(!mysqli_query($conn, $sql)) $all_success = false;
    }

    $success = $all_success ? "تم حفظ الإعدادات بنجاح!" : "";
    $error   = $all_success ? "" : "حدث خطأ في الحفظ!";
}

$result   = mysqli_query($conn, "SELECT * FROM system_settings WHERE setting_key LIKE '%schedule%'");
$settings = [];
while($row = mysqli_fetch_assoc($result)){
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات الجدول الدراسي - منصة وصل</title>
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
            display: flex; flex-direction: column;
            gap: 4px; font-size: 13px; color: #fff; opacity: 0.8;
        }
        .topbar .support-info span { display: flex; align-items: center; gap: 6px; }
        .topbar .support-info .label { color: #38bdf8; font-weight: 600; }

        .btn-danger {
            background: #ef4444; color: #fff;
            padding: 8px 18px; border-radius: 10px;
            text-decoration: none; font-size: 13px;
            font-weight: 600; transition: 0.3s; white-space: nowrap;
            border: none; cursor: pointer;
        }
        .btn-danger:hover { background: #dc2626; }

        .main-content {
            margin-right: 260px;
            padding: 30px;
            padding-top: 100px;
            flex: 1;
        }

        .section {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }
        .section h3 {
            font-size: 20px;
            color: #38bdf8;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .alert {
            padding: 14px 18px; border-radius: 10px;
            margin-bottom: 20px; font-size: 14px;
        }
        .alert-success { background: rgba(34,197,94,0.15);  border: 1px solid rgba(34,197,94,0.4);  color: #86efac; }
        .alert-error   { background: rgba(239,68,68,0.15);  border: 1px solid rgba(239,68,68,0.4);  color: #fca5a5; }

        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            color: rgba(255,255,255,0.85);
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group input[type="datetime-local"] {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            background: rgba(255,255,255,0.07);
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: 0.3s;
            font-family: inherit;
            color-scheme: dark;
        }
        .form-group input[type="datetime-local"]:focus {
            border-color: #38bdf8;
            background: rgba(255,255,255,0.1);
        }

        .toggle-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 22px;
            padding: 14px 18px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            cursor: pointer;
        }
        .toggle-wrap span {
            color: rgba(255,255,255,0.85);
            font-size: 15px;
        }

        .toggle {
            position: relative;
            width: 46px; height: 24px;
            flex-shrink: 0;
        }
        .toggle input { opacity: 0; width: 0; height: 0; }
        .toggle-slider {
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0.15);
            border-radius: 24px;
            transition: 0.3s;
            cursor: pointer;
        }
        .toggle-slider::before {
            content: '';
            position: absolute;
            width: 18px; height: 18px;
            right: 3px; top: 3px;
            background: #fff;
            border-radius: 50%;
            transition: 0.3s;
        }
        .toggle input:checked + .toggle-slider { background: #0ea5e9; }
        .toggle input:checked + .toggle-slider::before { transform: translateX(-22px); }

        .dates-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .btn-primary {
            background: #0ea5e9; color: #fff;
            padding: 13px 50px; border: none;
            border-radius: 12px; font-size: 15px;
            font-weight: 600; cursor: pointer;
            transition: 0.3s; font-family: inherit;
            display: block; margin: 0 auto;
        }
        .btn-primary:hover { background: #0284c7; transform: translateY(-1px); }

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
            <p>لوحة تحكم الإدارة</p>
            <p><?php echo $admin_name; ?></p>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php">الرئيسية</a>
            <a href="manage_users.php">إدارة المستخدمين</a>
            <a href="announcements.php">الإعلانات</a>
            <a href="schedule_settings.php" class="active">إعدادات الجدول</a>
            <a href="dates.php">المواعيد الهامة</a>
            <a href="requests.php">طلبات الطلاب</a>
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

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="post" action="">

            <div class="section">
                <h3>إعدادات جدول الطالبات</h3>

                <label class="toggle-wrap" for="student_enabled">
                    <label class="toggle">
                        <input type="checkbox" name="student_enabled" id="student_enabled"
                               <?php echo !empty($settings['student_schedule_enabled']) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <span>تفعيل تعديل الجدول للطالبات</span>
                </label>

                <div class="dates-grid">
                    <div class="form-group">
                        <label>تاريخ البداية</label>
                        <input type="datetime-local" name="student_start"
                               value="<?php echo date('Y-m-d\TH:i', strtotime($settings['student_schedule_start'] ?? '')); ?>"
                               required>
                    </div>
                    <div class="form-group">
                        <label>تاريخ النهاية</label>
                        <input type="datetime-local" name="student_end"
                               value="<?php echo date('Y-m-d\TH:i', strtotime($settings['student_schedule_end'] ?? '')); ?>"
                               required>
                    </div>
                </div>
            </div>

            <div class="section">
                <h3>إعدادات جدول المرشدات</h3>

                <label class="toggle-wrap" for="advisor_enabled">
                    <label class="toggle">
                        <input type="checkbox" name="advisor_enabled" id="advisor_enabled"
                               <?php echo !empty($settings['advisor_schedule_enabled']) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <span>تفعيل تعديل الجدول للمرشدات</span>
                </label>

                <div class="dates-grid">
                    <div class="form-group">
                        <label>تاريخ البداية</label>
                        <input type="datetime-local" name="advisor_start"
                               value="<?php echo date('Y-m-d\TH:i', strtotime($settings['advisor_schedule_start'] ?? '')); ?>"
                               required>
                    </div>
                    <div class="form-group">
                        <label>تاريخ النهاية</label>
                        <input type="datetime-local" name="advisor_end"
                               value="<?php echo date('Y-m-d\TH:i', strtotime($settings['advisor_schedule_end'] ?? '')); ?>"
                               required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-primary">حفظ الإعدادات</button>

        </form>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
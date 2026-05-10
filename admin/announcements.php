<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "admin"){
    header("location: ../login.php?type=admin");
    exit;
}

require_once "../config/database.php";
require_once "../config/email.php";

$success = "";
$error = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $title    = mysqli_real_escape_string($conn, $_POST['title']);
    $content  = mysqli_real_escape_string($conn, $_POST['content']);
    $target   = mysqli_real_escape_string($conn, $_POST['target']);
    $admin_id = $_SESSION['id'];
    
    $sql = "INSERT INTO announcements (admin_id, title, content, target) 
            VALUES ('$admin_id', '$title', '$content', '$target')";
    
    if(mysqli_query($conn, $sql)){
        if($target == 'all' || $target == 'students'){
            $students = mysqli_query($conn, "SELECT student_id, name, email FROM students WHERE is_verified = TRUE");
            while($student = mysqli_fetch_assoc($students)){
                mysqli_query($conn, "INSERT INTO notifications (user_type, user_id, title, content, type) 
                             VALUES ('student', '{$student['student_id']}', '$title', '$content', 'announcement')");
                send_announcement_email($student['email'], $student['name'], $title, $content);
            }
        }
        if($target == 'all' || $target == 'advisors'){
            $advisors = mysqli_query($conn, "SELECT advisor_id, name, email FROM advisors WHERE is_verified = TRUE");
            while($advisor = mysqli_fetch_assoc($advisors)){
                mysqli_query($conn, "INSERT INTO notifications (user_type, user_id, title, content, type) 
                             VALUES ('advisor', '{$advisor['advisor_id']}', '$title', '$content', 'announcement')");
                send_announcement_email($advisor['email'], $advisor['name'], $title, $content);
            }
        }
        $success = "تم نشر الإعلان بنجاح وإرسال الإشعارات!";
    } else {
        $error = "حدث خطأ في النشر!";
    }
}

$announcements = mysqli_query($conn, "SELECT a.*, ad.name as admin_name 
    FROM announcements a 
    JOIN admins ad ON a.admin_id = ad.admin_id 
    ORDER BY a.created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الإعلانات - منصة وصل</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, #3b5998, #0f172a, #1e3a8a);
            color: #fff;
            direction: rtl;
            font-family: 'Cairo', sans-serif;
        }

        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: rgba(0,0,0,0.4);
            backdrop-filter: blur(12px);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 { color: #38bdf8; font-size: 18px; margin-bottom: 5px; }
        .sidebar-header p  { color: #fff; opacity: 0.7; font-size: 13px; margin-top: 4px; }

        .sidebar-menu { flex: 1; padding: 15px 10px; overflow-y: auto; }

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

        .sidebar-footer {
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .btn-danger {
            background: #ef4444;
            color: #fff;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
            display: block;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .btn-danger:hover { background: #dc2626; }

        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
            min-width: 0;
        }

        .welcome-box {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .welcome-box h2 { font-size: 22px; margin-bottom: 5px; }
        .welcome-box p  { opacity: 0.75; font-size: 14px; }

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
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .form-group { margin-bottom: 18px; }

        .form-group label {
            display: block;
            color: #fff;
            font-size: 14px;
            margin-bottom: 8px;
            opacity: 0.9;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1.5px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            background: rgba(255,255,255,0.08);
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: border 0.3s;
            font-family: 'Cairo', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #0ea5e9;
            background: rgba(255,255,255,0.12);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder { color: rgba(255,255,255,0.4); }
        .form-group select option { background: #1e3a8a; color: #fff; }
        .form-group textarea { min-height: 150px; resize: vertical; }

        .btn-primary {
            background: #0ea5e9;
            color: #fff;
            padding: 13px 25px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            width: 100%;
            font-family: 'Cairo', sans-serif;
        }

        .btn-primary:hover { background: #38bdf8; transform: translateY(-2px); }

        .alert {
            padding: 12px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table thead tr { background: rgba(14,165,233,0.2); }
        table th, table td {
            padding: 12px 15px;
            text-align: right;
            color: #fff;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        table tbody tr:hover { background: rgba(255,255,255,0.05); }
        .table-responsive { overflow-x: auto; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h2>منصة وصل</h2>
            <p>لوحة تحكم الإدارة</p>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php">الرئيسية</a>
            <a href="manage_users.php">إدارة المستخدمين</a>
            <a href="announcements.php" class="active">الإعلانات</a>
            <a href="schedule_settings.php">إعدادات الجدول</a>
            <a href="dates.php">المواعيد الهامة</a>
            <a href="requests.php">طلبات الطلاب</a>
        </div>
        <div class="sidebar-footer">
            <a href="../logout.php" class="btn-danger">تسجيل خروج</a>
        </div>
    </div>

    <div class="main-content">
        <div class="welcome-box">
            <h2>إدارة الإعلانات</h2>
            <p>نشر إعلانات جديدة للطالبات والمرشدات</p>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>نشر إعلان جديد</h3>
            <form method="post" action="">
                <div class="form-group">
                    <label>عنوان الإعلان</label>
                    <input type="text" name="title" required placeholder="مثال: تحديث مواعيد الاختبارات">
                </div>
                <div class="form-group">
                    <label>محتوى الإعلان</label>
                    <textarea name="content" required placeholder="اكتبي محتوى الإعلان..."></textarea>
                </div>
                <div class="form-group">
                    <label>الفئة المستهدفة</label>
                    <select name="target" required>
                        <option value="all">الجميع (طالبات + مرشدات)</option>
                        <option value="students">الطالبات فقط</option>
                        <option value="advisors">المرشدات فقط</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary">نشر الإعلان وإرسال الإشعارات</button>
            </form>
        </div>

        <div class="section">
            <h3>الإعلانات السابقة</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>العنوان</th>
                            <th>المحتوى</th>
                            <th>الفئة المستهدفة</th>
                            <th>الناشر</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($ann = mysqli_fetch_assoc($announcements)): ?>
                        <tr>
                            <td><strong><?php echo $ann['title']; ?></strong></td>
                            <td><?php echo mb_substr($ann['content'], 0, 100) . '...'; ?></td>
                            <td>
                                <?php
                                $targets = ['all' => 'الجميع', 'students' => 'الطالبات', 'advisors' => 'المرشدات'];
                                echo $targets[$ann['target']];
                                ?>
                            </td>
                            <td><?php echo $ann['admin_name']; ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($ann['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>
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

if(isset($_GET['delete'])){
    $delete_id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM important_dates WHERE date_id = $delete_id");
    header("location: dates.php");
    exit;
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $title              = mysqli_real_escape_string($conn, $_POST['title']);
    $description        = mysqli_real_escape_string($conn, $_POST['description']);
    $date_type          = mysqli_real_escape_string($conn, $_POST['date_type']);
    $start_date         = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end_date           = mysqli_real_escape_string($conn, $_POST['end_date']);
    $notify_before_days = intval($_POST['notify_before_days']);

    $sql = "INSERT INTO important_dates (title, description, date_type, start_date, end_date, notify_before_days) 
            VALUES ('$title', '$description', '$date_type', '$start_date', '$end_date', $notify_before_days)";

    if(mysqli_query($conn, $sql)){
        $success = "تم إضافة الموعد بنجاح!";
    } else {
        $error = "حدث خطأ في الإضافة!";
    }
}

$dates = mysqli_query($conn, "SELECT * FROM important_dates ORDER BY start_date DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المواعيد الهامة - منصة وصل</title>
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
        .form-group input,
        .form-group select,
        .form-group textarea {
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
            appearance: none;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #38bdf8;
            background: rgba(255,255,255,0.1);
        }
        .form-group input::placeholder,
        .form-group textarea::placeholder { color: rgba(255,255,255,0.35); }
        .form-group select option { background: #1e3a5f; color: #fff; }
        .form-group textarea { min-height: 80px; resize: vertical; }

        .dates-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .btn-primary {
            background: #0ea5e9; color: #fff;
            padding: 12px 25px; border: none;
            border-radius: 12px; font-size: 15px;
            font-weight: 600; cursor: pointer;
            transition: 0.3s; width: 100%;
            font-family: inherit;
        }
        .btn-primary:hover { background: #0284c7; transform: translateY(-1px); }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        thead th {
            background: rgba(255,255,255,0.08);
            color: #38bdf8;
            padding: 12px 15px;
            text-align: right;
            font-weight: 600;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            white-space: nowrap;
        }
        tbody td {
            padding: 12px 15px;
            color: rgba(255,255,255,0.8);
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        tbody tr:hover { background: rgba(255,255,255,0.04); }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-add_drop  { background: rgba(14,165,233,0.2);  color: #7dd3fc; border: 1px solid rgba(14,165,233,0.4); }
        .badge-withdraw  { background: rgba(245,158,11,0.2);  color: #fcd34d; border: 1px solid rgba(245,158,11,0.4); }
        .badge-exams     { background: rgba(168,85,247,0.2);  color: #d8b4fe; border: 1px solid rgba(168,85,247,0.4); }

        .delete-btn {
            color: #fca5a5; text-decoration: none;
            font-size: 13px; font-weight: 600; transition: 0.3s;
        }
        .delete-btn:hover { color: #ef4444; }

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
            <a href="schedule_settings.php">إعدادات الجدول</a>
            <a href="dates.php" class="active">المواعيد الهامة</a>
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

        <div class="section">
            <h3>إضافة موعد جديد</h3>
            <form method="post" action="">
                <div class="form-group">
                    <label>عنوان الموعد</label>
                    <input type="text" name="title" required placeholder="مثال: فترة الحذف والإضافة">
                </div>

                <div class="form-group">
                    <label>الوصف</label>
                    <textarea name="description" placeholder="وصف الموعد..."></textarea>
                </div>

                <div class="form-group">
                    <label>نوع الموعد</label>
                    <select name="date_type" required>
                        <option value="add_drop">حذف وإضافة</option>
                        <option value="withdraw">اعتذار عن مقرر</option>
                        <option value="exams">اختبارات</option>
                    </select>
                </div>

                <div class="dates-grid">
                    <div class="form-group">
                        <label>تاريخ البداية</label>
                        <input type="date" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label>تاريخ النهاية</label>
                        <input type="date" name="end_date" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>إرسال تذكير قبل (بالأيام)</label>
                    <input type="number" name="notify_before_days" value="3" min="1" max="30">
                </div>

                <button type="submit" class="btn-primary">إضافة الموعد</button>
            </form>
        </div>

        <div class="section">
            <h3>المواعيد المسجلة</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>العنوان</th>
                            <th>النوع</th>
                            <th>من</th>
                            <th>إلى</th>
                            <th>التذكير قبل</th>
                            <th>حذف</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $types      = ['add_drop' => 'حذف وإضافة', 'withdraw' => 'اعتذار', 'exams' => 'اختبارات'];
                        $type_class = ['add_drop' => 'badge-add_drop', 'withdraw' => 'badge-withdraw', 'exams' => 'badge-exams'];
                        ?>
                        <?php if(mysqli_num_rows($dates) > 0): ?>
                            <?php while($date = mysqli_fetch_assoc($dates)): ?>
                            <tr>
                                <td><strong style="color:#fff;"><?php echo $date['title']; ?></strong></td>
                                <td>
                                    <span class="badge <?php echo $type_class[$date['date_type']] ?? ''; ?>">
                                        <?php echo $types[$date['date_type']] ?? $date['date_type']; ?>
                                    </span>
                                </td>
                                <td><?php echo $date['start_date']; ?></td>
                                <td><?php echo $date['end_date']; ?></td>
                                <td><?php echo $date['notify_before_days']; ?> يوم</td>
                                <td>
                                    <a href="?delete=<?php echo $date['date_id']; ?>"
                                       onclick="return confirm('هل أنت متأكد من الحذف؟')"
                                       class="delete-btn">حذف</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:40px; color:rgba(255,255,255,0.45);">
                                    لا توجد مواعيد مسجلة
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "admin"){
    header("location: ../login.php?type=admin");
    exit;
}

require_once "../config/database.php";

$success = "";
$error   = "";

if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign'])){
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $advisor_id = mysqli_real_escape_string($conn, $_POST['advisor_id']);

    $sql = "UPDATE students SET advisor_id = '$advisor_id' WHERE student_id = '$student_id'";
    if(mysqli_query($conn, $sql)){
        $success = "تم تعيين المرشدة بنجاح! ✅";
    } else {
        $error = "حدث خطأ. حاولي مرة أخرى.";
    }
}

$students = mysqli_query($conn,
    "SELECT s.*, a.name as advisor_name 
     FROM students s 
     LEFT JOIN advisors a ON s.advisor_id = a.advisor_id 
     ORDER BY s.student_id"
);

$advisors = mysqli_query($conn, "SELECT * FROM advisors ORDER BY name");

$advisor_stats = mysqli_query($conn,
    "SELECT a.advisor_id, a.name, COUNT(s.student_id) as student_count 
     FROM advisors a 
     LEFT JOIN students s ON a.advisor_id = s.advisor_id 
     GROUP BY a.advisor_id, a.name"
);

$advisors_list = mysqli_query($conn,
    "SELECT a.*, COUNT(s.student_id) as student_count 
     FROM advisors a 
     LEFT JOIN students s ON a.advisor_id = s.advisor_id 
     GROUP BY a.advisor_id"
);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - منصة وصل</title>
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
            right: 0;
            top: 0;
            bottom: 0;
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

        .alert {
            padding: 14px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .alert-success { background: rgba(22,163,74,0.25); color: #4ade80; border: 1px solid rgba(22,163,74,0.4); }
        .alert-error   { background: rgba(239,68,68,0.25);  color: #f87171; border: 1px solid rgba(239,68,68,0.4); }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            transition: 0.3s;
        }

        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-size: 36px; margin-bottom: 8px; color: #fff; }
        .stat-card p  { color: #fff; opacity: 0.9; font-size: 14px; }
        .stat-card.blue { background: #0ea5e9; }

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

        .table-responsive { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            color: #fff;
        }

        thead tr { background: rgba(255,255,255,0.1); }

        th, td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }

        tbody tr:hover { background: rgba(255,255,255,0.05); }

        select {
            padding: 6px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.1);
            color: #fff;
            font-size: 13px;
        }

        select option { background: #1e293b; color: #fff; }

        .btn-assign {
            background: #0ea5e9;
            color: #fff;
            padding: 6px 16px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-assign:hover { background: #0284c7; }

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
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php">الرئيسية</a>
            <a href="manage_users.php" class="active">إدارة المستخدمين</a>
            <a href="announcements.php">الإعلانات</a>
            <a href="schedule_settings.php">إعدادات الجدول</a>
            <a href="dates.php">المواعيد الهامة</a>
            <a href="requests.php">طلبات الطلاب</a>
            <a href="reports.php">التقارير</a>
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

        <?php if(!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if(!empty($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>إحصائيات المرشدات</h3>
            <div class="stats-grid">
                <?php while($stat = mysqli_fetch_assoc($advisor_stats)): ?>
                    <div class="stat-card blue">
                        <h3><?php echo $stat['student_count']; ?></h3>
                        <p><?php echo $stat['name']; ?></p>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="section">
            <h3>إدارة الطالبات والمرشدات</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رقم الطالبة</th>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>المرشدة الحالية</th>
                            <th>تعيين مرشدة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        mysqli_data_seek($students, 0);
                        while($student = mysqli_fetch_assoc($students)):
                        ?>
                            <tr>
                                <td><?php echo $student['student_id']; ?></td>
                                <td><?php echo $student['name']; ?></td>
                                <td><?php echo $student['email']; ?></td>
                                <td>
                                    <?php echo $student['advisor_name']
                                        ? $student['advisor_name']
                                        : '<span style="color:#f87171;">غير معينة</span>'; ?>
                                </td>
                                <td>
                                    <form method="post" style="display:inline-flex; gap:10px; align-items:center;">
                                        <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                                        <select name="advisor_id" required>
                                            <option value="">-- اختاري مرشدة --</option>
                                            <?php
                                            mysqli_data_seek($advisors, 0);
                                            while($advisor = mysqli_fetch_assoc($advisors)):
                                            ?>
                                                <option value="<?php echo $advisor['advisor_id']; ?>"
                                                    <?php echo ($student['advisor_id'] == $advisor['advisor_id']) ? 'selected' : ''; ?>>
                                                    <?php echo $advisor['name']; ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <button type="submit" name="assign" class="btn-assign">تعيين</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section">
            <h3>قائمة المرشدات</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رقم المرشدة</th>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>عدد الطالبات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($advisor = mysqli_fetch_assoc($advisors_list)): ?>
                            <tr>
                                <td><?php echo $advisor['advisor_id']; ?></td>
                                <td><?php echo $advisor['name']; ?></td>
                                <td><?php echo $advisor['email']; ?></td>
                                <td><strong><?php echo $advisor['student_count']; ?></strong> طالبات</td>
                            </tr>
                        <?php endwhile; ?>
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
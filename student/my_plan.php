<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id = $_SESSION["id"];
$student_name = $_SESSION["name"];

$sql_plan = "SELECT c.*, 
             CASE WHEN sc.student_id IS NOT NULL THEN 1 ELSE 0 END as is_completed,
             sc.grade
             FROM courses c 
             LEFT JOIN student_courses sc ON c.course_id = sc.course_id 
                 AND sc.student_id = '$student_id' 
                 AND sc.status = 'completed'
             ORDER BY c.semester_level, c.course_code";
$plan = mysqli_query($conn, $sql_plan);

$semesters = [];
while($course = mysqli_fetch_assoc($plan)){
    $semesters[$course['semester_level']][] = $course;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الخطة الدراسية - منصة وصل</title>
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
            margin-bottom: 18px;
        }

        .table-responsive { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            color: #fff;
        }

        thead tr { background: rgba(14,165,233,0.2); }

        th {
            padding: 14px 16px;
            text-align: right;
            font-weight: 600;
            color: #38bdf8;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        td {
            padding: 13px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            vertical-align: middle;
        }

        tbody tr:hover { background: rgba(255,255,255,0.05); }

        tbody tr.completed { background: rgba(74,222,128,0.07); }

        .grade-green { color: #4ade80; font-weight: 600; }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-done    { background: rgba(74,222,128,0.2); color: #4ade80; border: 1px solid #4ade80; }
        .badge-pending { background: rgba(251,191,36,0.2); color: #fbbf24; border: 1px solid #fbbf24; }

        .quick-actions {
            display: flex;
            gap: 14px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 11px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-primary-action {
            background: #0ea5e9;
            color: #fff;
        }

        .btn-primary-action:hover { background: #0284c7; transform: translateY(-1px); }

        .btn-secondary-action {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }

        .btn-secondary-action:hover { background: rgba(255,255,255,0.18); }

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
            <a href="new_query.php">استفسار جديد</a>
            <a href="my_queries.php">استفساراتي</a>
            <a href="courses.php">المقررات</a>
            <a href="my_plan.php" class="active">الخطة الدراسية</a>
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
            <h2>الخطة الدراسية</h2>
            <p>تتبعي تقدمك الأكاديمي والمقررات المطلوبة</p>
        </div>

        <?php foreach($semesters as $level => $courses): ?>
            <div class="section">
                <h3>المستوى <?php echo $level; ?></h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>رمز المقرر</th>
                                <th>اسم المقرر</th>
                                <th>الساعات</th>
                                <th>الحالة</th>
                                <th>الدرجة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($courses as $course): ?>
                                <tr class="<?php echo $course['is_completed'] ? 'completed' : ''; ?>">
                                    <td><?php echo $course['course_code']; ?></td>
                                    <td><?php echo $course['course_name']; ?></td>
                                    <td><?php echo $course['credit_hours']; ?></td>
                                    <td>
                                        <?php if($course['is_completed']): ?>
                                            <span class="badge badge-done">✓ مكتمل</span>
                                        <?php else: ?>
                                            <span class="badge badge-pending">معلق</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="grade-green">
                                            <?php echo $course['grade'] ?? '-'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="quick-actions">
            <a href="courses.php" class="btn-action btn-primary-action">عرض الشعب المتاحة</a>
            <a href="new_query.php" class="btn-action btn-secondary-action">استشيري المرشدة</a>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
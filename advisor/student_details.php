<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "advisor"){
    header("location: ../login.php?type=advisor");
    exit;
}

require_once "../config/database.php";

$advisor_id   = $_SESSION["id"];
$advisor_name = $_SESSION["name"];
$student_id   = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

$sql_check    = "SELECT * FROM students WHERE student_id = '$student_id' AND advisor_id = '$advisor_id'";
$result_check = mysqli_query($conn, $sql_check);

if(mysqli_num_rows($result_check) == 0){
    header("location: dashboard.php");
    exit;
}

$student = mysqli_fetch_assoc($result_check);

$sql_completed = "SELECT c.course_code, c.course_name, c.credit_hours, sc.grade, sc.semester 
                  FROM student_courses sc 
                  JOIN courses c ON sc.course_id = c.course_id 
                  WHERE sc.student_id = '$student_id' AND sc.status = 'completed' 
                  ORDER BY sc.semester DESC";
$completed_courses = mysqli_query($conn, $sql_completed);

$sql_enrolled = "SELECT c.course_code, c.course_name, s.section_number 
                 FROM student_courses sc 
                 JOIN courses c ON sc.course_id = c.course_id 
                 LEFT JOIN sections s ON sc.section_id = s.section_id 
                 WHERE sc.student_id = '$student_id' AND sc.status = 'enrolled'";
$enrolled_courses = mysqli_query($conn, $sql_enrolled);

$sql_stats = "SELECT 
              COUNT(*) as total_courses,
              SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
              SUM(CASE WHEN status = 'enrolled'  THEN 1 ELSE 0 END) as current
              FROM student_courses WHERE student_id = '$student_id'";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $sql_stats));
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الطالبة - منصة وصل</title>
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
        }
        .btn-danger:hover { background: #dc2626; }

        .main-content {
            margin-right: 260px;
            padding: 30px;
            padding-top: 100px;
            flex: 1;
        }

        .profile-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .profile-avatar {
            width: 64px; height: 64px;
            border-radius: 50%;
            background: #0ea5e9;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; font-weight: 700; color: #fff;
            flex-shrink: 0;
        }
        .profile-info h2 { color: #fff; font-size: 20px; margin-bottom: 6px; }
        .profile-info p  { color: rgba(255,255,255,0.6); font-size: 13px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 25px;
        }
        .stat-card {
            border-radius: 14px;
            padding: 20px;
            text-align: center;
        }
        .stat-card h3 { font-size: 32px; font-weight: 700; margin-bottom: 6px; }
        .stat-card p  { font-size: 13px; opacity: 0.85; }
        .stat-card.blue   { background: rgba(14,165,233,0.15); border: 1px solid rgba(14,165,233,0.3); color: #7dd3fc; }
        .stat-card.green  { background: rgba(34,197,94,0.15);  border: 1px solid rgba(34,197,94,0.3);  color: #86efac; }
        .stat-card.orange { background: rgba(245,158,11,0.15); border: 1px solid rgba(245,158,11,0.3); color: #fcd34d; }

        .section {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }
        .section h3 { font-size: 20px; color: #38bdf8; margin-bottom: 20px; }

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

        .grade {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }
        .grade-a { background: rgba(34,197,94,0.2);  color: #86efac; border: 1px solid rgba(34,197,94,0.4); }
        .grade-b { background: rgba(14,165,233,0.2); color: #7dd3fc; border: 1px solid rgba(14,165,233,0.4); }
        .grade-c { background: rgba(245,158,11,0.2); color: #fcd34d; border: 1px solid rgba(245,158,11,0.4); }
        .grade-d { background: rgba(239,68,68,0.2);  color: #fca5a5; border: 1px solid rgba(239,68,68,0.4); }

        .btn-secondary {
            background: rgba(255,255,255,0.1); color: #fff;
            padding: 10px 24px; border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.2);
            text-decoration: none; font-size: 14px;
            transition: 0.3s; display: inline-block;
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.18); }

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
            <p>لوحة المرشدة</p>
            <p><?php echo $advisor_name; ?></p>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php">الرئيسية</a>
            <a href="all_queries.php">الاستفسارات</a>
            <a href="my_students.php" class="active">طالباتي</a>
            <a href="sections.php">الشعب المفتوحة</a>
            <a href="notifications.php">الإشعارات</a>
            <a href="send_notification.php">إرسال إشعار</a>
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

        <div class="profile-card">
            <div class="profile-avatar">
                <?php echo mb_substr($student['name'], 0, 2); ?>
            </div>
            <div class="profile-info">
                <h2><?php echo $student['name']; ?></h2>
                <p><?php echo $student['email']; ?>  <?php echo $student['student_id']; ?></p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card blue">
                <h3><?php echo $stats['total_courses']; ?></h3>
                <p>إجمالي المقررات</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $stats['completed']; ?></h3>
                <p>مكتملة</p>
            </div>
            <div class="stat-card orange">
                <h3><?php echo $stats['current']; ?></h3>
                <p>مسجلة حالياً</p>
            </div>
        </div>

        <div class="section">
            <h3>المقررات المكتملة (المجتازة)</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رمز المقرر</th>
                            <th>اسم المقرر</th>
                            <th>الساعات</th>
                            <th>الدرجة</th>
                            <th>الفصل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($completed_courses) > 0): ?>
                            <?php while($course = mysqli_fetch_assoc($completed_courses)): ?>
                                <?php
                                $g = strtoupper($course['grade']);
                                $grade_class = str_starts_with($g,'A') ? 'grade-a' :
                                              (str_starts_with($g,'B') ? 'grade-b' :
                                              (str_starts_with($g,'C') ? 'grade-c' : 'grade-d'));
                                ?>
                                <tr>
                                    <td><?php echo $course['course_code']; ?></td>
                                    <td><?php echo $course['course_name']; ?></td>
                                    <td style="text-align:center;"><?php echo $course['credit_hours']; ?></td>
                                    <td>
                                        <span class="grade <?php echo $grade_class; ?>">
                                            <?php echo $course['grade']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $course['semester']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align:center; padding:40px; color:rgba(255,255,255,0.45);">
                                    لا توجد مقررات متاحة
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section">
            <h3>المقررات المسجلة حالياً</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رمز المقرر</th>
                            <th>اسم المقرر</th>
                            <th>الشعبة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($enrolled_courses) > 0): ?>
                            <?php while($course = mysqli_fetch_assoc($enrolled_courses)): ?>
                                <tr>
                                    <td><?php echo $course['course_code']; ?></td>
                                    <td><?php echo $course['course_name']; ?></td>
                                    <td><?php echo $course['section_number'] ?? '-'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align:center; padding:40px; color:rgba(255,255,255,0.45);">
                                    لا توجد مقررات مسجلة حالياً
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="text-align:center; margin-bottom:30px;">
            <a href="my_students.php" class="btn-secondary">← العودة لقائمة الطالبات</a>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
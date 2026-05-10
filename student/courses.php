<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id = $_SESSION["id"];
$student_name = $_SESSION["name"];

$sql_completed = "SELECT c.course_code, c.course_name, c.credit_hours, sc.grade, sc.semester 
                  FROM student_courses sc 
                  JOIN courses c ON sc.course_id = c.course_id 
                  WHERE sc.student_id = '$student_id' AND sc.status = 'completed' 
                  ORDER BY sc.semester DESC";
$completed_courses = mysqli_query($conn, $sql_completed);

$sql_enrolled = "SELECT c.course_code, c.course_name, c.credit_hours, s.section_number, s.instructor_name, s.schedule 
                 FROM student_courses sc 
                 JOIN courses c ON sc.course_id = c.course_id 
                 LEFT JOIN sections s ON sc.section_id = s.section_id 
                 WHERE sc.student_id = '$student_id' AND sc.status = 'enrolled'";
$enrolled_courses = mysqli_query($conn, $sql_enrolled);

$sql_sections = "SELECT c.course_code, c.course_name, c.credit_hours, s.section_number, s.instructor_name, 
                 s.schedule, s.max_capacity, s.current_enrolled, s.status 
                 FROM sections s 
                 JOIN courses c ON s.course_id = c.course_id 
                 WHERE s.status != 'closed' 
                 ORDER BY c.course_code, s.section_number";
$available_sections = mysqli_query($conn, $sql_sections);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المقررات - منصة وصل</title>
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

        .section > p {
            color: rgba(255,255,255,0.7);
            font-size: 14px;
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

        .grade-green { color: #4ade80; font-weight: 600; }

        .empty-row td {
            text-align: center;
            padding: 40px;
            opacity: 0.55;
            font-size: 14px;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-open   { background: rgba(74,222,128,0.2); color: #4ade80; border: 1px solid #4ade80; }
        .badge-full   { background: rgba(239,68,68,0.2);  color: #f87171; border: 1px solid #f87171; }

        .btn-cta {
            display: inline-block;
            background: #0ea5e9;
            color: #fff;
            padding: 12px 32px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 15px;
            font-weight: 600;
            transition: 0.3s;
            margin-top: 10px;
        }

        .btn-cta:hover { background: #0284c7; transform: translateY(-2px); }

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
            <a href="courses.php" class="active">المقررات</a>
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
            <h2>المقررات والشعب</h2>
            <p>متابعة مقرراتك الدراسية</p>
        </div>

        <div class="section">
            <h3>المقررات المسجلة حالياً</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رمز المقرر</th>
                            <th>اسم المقرر</th>
                            <th>الساعات</th>
                            <th>الشعبة</th>
                            <th>المدرسة</th>
                            <th>الجدول</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($enrolled_courses) > 0): ?>
                            <?php while($course = mysqli_fetch_assoc($enrolled_courses)): ?>
                                <tr>
                                    <td><?php echo $course['course_code']; ?></td>
                                    <td><?php echo $course['course_name']; ?></td>
                                    <td><?php echo $course['credit_hours']; ?></td>
                                    <td><?php echo $course['section_number'] ?? '-'; ?></td>
                                    <td><?php echo $course['instructor_name'] ?? '-'; ?></td>
                                    <td><?php echo $course['schedule'] ?? '-'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row"><td colspan="6">لا توجد مقررات مسجلة حالياً</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section">
            <h3>المقررات المتاحة</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رمز المقرر</th>
                            <th>اسم المقرر</th>
                            <th>الساعات</th>
                            <th>الدرجة</th>
                            <th>الفصل الدراسي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($completed_courses) > 0): ?>
                            <?php while($course = mysqli_fetch_assoc($completed_courses)): ?>
                                <tr>
                                    <td><?php echo $course['course_code']; ?></td>
                                    <td><?php echo $course['course_name']; ?></td>
                                    <td><?php echo $course['credit_hours']; ?></td>
                                    <td><span class="grade-green"><?php echo $course['grade']; ?></span></td>
                                    <td><?php echo $course['semester']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row"><td colspan="5">لا توجد مقررات مكتملة</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section">
            <h3>الشعب المتاحة للتسجيل</h3>
            <p>للتسجيل في أي شعبة، يرجى التواصل مع مرشدتك الأكاديمية</p>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رمز المقرر</th>
                            <th>اسم المقرر</th>
                            <th>الشعبة</th>
                            <th>المدرسة</th>
                            <th>الجدول</th>
                            <th>المقاعد</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($available_sections) > 0): ?>
                            <?php while($section = mysqli_fetch_assoc($available_sections)): ?>
                                <tr>
                                    <td><?php echo $section['course_code']; ?></td>
                                    <td><?php echo $section['course_name']; ?></td>
                                    <td><?php echo $section['section_number']; ?></td>
                                    <td><?php echo $section['instructor_name']; ?></td>
                                    <td><?php echo $section['schedule']; ?></td>
                                    <td><strong><?php echo $section['current_enrolled']; ?></strong> / <?php echo $section['max_capacity']; ?></td>
                                    <td>
                                        <?php if($section['status'] == 'open'): ?>
                                            <span class="badge badge-open">متاحة ✓</span>
                                        <?php else: ?>
                                            <span class="badge badge-full">ممتلئة</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row"><td colspan="7">لا توجد شعب متاحة حالياً</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="text-align: center; margin-bottom: 30px;">
            <a href="new_query.php" class="btn-cta">تواصلي مع المرشدة للتسجيل</a>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
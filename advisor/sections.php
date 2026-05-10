<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "advisor"){
    header("location: ../login.php?type=advisor");
    exit;
}

require_once "../config/database.php";

$advisor_name = $_SESSION["name"];

$sql = "SELECT c.course_code, c.course_name, s.section_number, s.instructor_name, 
        s.schedule, s.max_capacity, s.current_enrolled, s.status, s.section_id
        FROM sections s 
        JOIN courses c ON s.course_id = c.course_id 
        ORDER BY c.course_code, s.section_number";
$sections = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الشعب المتاحة - منصة وصل</title>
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
            white-space: nowrap;
        }
        tbody tr:hover { background: rgba(255,255,255,0.04); }

        .capacity-bar {
            width: 80px;
            height: 6px;
            background: rgba(255,255,255,0.12);
            border-radius: 10px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-left: 6px;
        }
        .capacity-fill {
            height: 100%;
            border-radius: 10px;
            transition: 0.3s;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-open   { background: rgba(34,197,94,0.2);  color: #86efac; border: 1px solid rgba(34,197,94,0.4); }
        .badge-closed { background: rgba(239,68,68,0.2);  color: #fca5a5; border: 1px solid rgba(239,68,68,0.4); }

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
            <a href="sections.php" class="active">الشعب المتاحة</a>
            <a href="notifications.php">الإشعارات</a>
            <a href="my_students.php">طالباتي</a>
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

        <div class="section">
            <h3>الشعب المتاحة وعدد المسجلات</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رمز المقرر</th>
                            <th>اسم المقرر</th>
                            <th>الشعبة</th>
                            <th>المدرسة</th>
                            <th>الجدول</th>
                            <th>المسجلات</th>
                            <th>السعة</th>
                            <th>المتبقي</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($sections) > 0): ?>
                            <?php while($section = mysqli_fetch_assoc($sections)): ?>
                                <?php
                                $remaining  = $section['max_capacity'] - $section['current_enrolled'];
                                $percentage = ($section['current_enrolled'] / $section['max_capacity']) * 100;
                                $bar_color  = $percentage >= 90 ? '#ef4444' : ($percentage >= 70 ? '#f59e0b' : '#22c55e');
                                ?>
                                <tr>
                                    <td><?php echo $section['course_code']; ?></td>
                                    <td><?php echo $section['course_name']; ?></td>
                                    <td><strong style="color:#fff;"><?php echo $section['section_number']; ?></strong></td>
                                    <td><?php echo $section['instructor_name']; ?></td>
                                    <td><?php echo $section['schedule']; ?></td>
                                    <td>
                                        <strong style="color:#38bdf8;"><?php echo $section['current_enrolled']; ?></strong>
                                        <span class="capacity-bar">
                                            <span class="capacity-fill" style="width:<?php echo round($percentage); ?>%; background:<?php echo $bar_color; ?>;"></span>
                                        </span>
                                    </td>
                                    <td style="color:rgba(255,255,255,0.6);"><?php echo $section['max_capacity']; ?></td>
                                    <td>
                                        <strong style="color:<?php echo $remaining > 5 ? '#22c55e' : '#ef4444'; ?>;">
                                            <?php echo $remaining; ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <?php if($section['status'] == 'open'): ?>
                                            <span class="badge badge-open">
                                                متاحة (<?php echo round($percentage); ?>%)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-closed">ممتلئة</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center; padding:40px; color:rgba(255,255,255,0.45);">
                                    لا توجد شعب متاحة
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
<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "advisor"){
    header("location: ../login.php?type=advisor");
    exit;
}

require_once "../config/database.php";

$advisor_id = $_SESSION["id"];
$advisor_name = $_SESSION["name"];

$sql = "SELECT s.student_id, s.name, s.email, 
        COUNT(DISTINCT sc.course_id) as total_courses,
        SUM(CASE WHEN sc.status = 'completed' THEN 1 ELSE 0 END) as completed_courses
        FROM students s 
        LEFT JOIN student_courses sc ON s.student_id = sc.student_id 
        WHERE s.advisor_id = '$advisor_id' 
        GROUP BY s.student_id, s.name, s.email
        ORDER BY s.name";
$students = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طالباتي - منصة وصل</title>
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
        }

        .table-responsive { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            color: #fff;
        }

        thead tr {
            background: rgba(14,165,233,0.2);
        }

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

        .completed-count { color: #4ade80; font-weight: 600; }

        .btn-details {
            background: #0ea5e9;
            color: #fff;
            padding: 7px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
            white-space: nowrap;
        }

        .btn-details:hover { background: #0284c7; transform: translateY(-1px); }

        .empty-row td {
            text-align: center;
            padding: 50px;
            opacity: 0.6;
            font-size: 15px;
        }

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
            <p>لوحة تحكم المرشدة</p>
            <p><?php echo $advisor_name; ?></p>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php">الرئيسية</a>
            <a href="all_queries.php">الاستفسارات</a>
            <a href="my_students.php" class="active">طالباتي</a>
            <a href="sections.php">الشعب</a>
            <a href="notifications.php">إشعارات</a>
            <a href="my_ratings.php">تقييماتي</a>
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
            <h3>قائمة طالباتي (<?php echo mysqli_num_rows($students); ?>)</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>رقم الطالبة</th>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>إجمالي المقررات</th>
                            <th>المكتملة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($students) > 0): ?>
                            <?php while($student = mysqli_fetch_assoc($students)): ?>
                                <tr>
                                    <td><?php echo $student['student_id']; ?></td>
                                    <td><strong><?php echo $student['name']; ?></strong></td>
                                    <td><?php echo $student['email']; ?></td>
                                    <td><?php echo $student['total_courses']; ?></td>
                                    <td><span class="completed-count"><?php echo $student['completed_courses']; ?></span></td>
                                    <td>
                                        <a href="student_details.php?id=<?php echo $student['student_id']; ?>" class="btn-details">
                                            عرض التفاصيل
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row">
                                <td colspan="6">لا توجد طالبات مسجلات معك</td>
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
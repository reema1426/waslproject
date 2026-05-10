<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "admin"){
    header("location: ../login.php?type=admin");
    exit;
}

require_once "../config/database.php";

if(isset($_GET['approve'])){
    $request_id = intval($_GET['approve']);
    mysqli_query($conn, "UPDATE student_requests SET status = 'approved', processed_at = NOW() WHERE request_id = $request_id");
    header("location: requests.php");
    exit;
}

if(isset($_GET['reject'])){
    $request_id = intval($_GET['reject']);
    mysqli_query($conn, "UPDATE student_requests SET status = 'rejected', processed_at = NOW() WHERE request_id = $request_id");
    header("location: requests.php");
    exit;
}

$requests = mysqli_query($conn,
    "SELECT sr.*, s.name as student_name, c.course_name, c.course_code 
     FROM student_requests sr 
     JOIN students s ON sr.student_id = s.student_id 
     LEFT JOIN courses c ON sr.course_id = c.course_id 
     ORDER BY sr.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلبات الطلاب - منصة وصل</title>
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
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .welcome-box h2 { font-size: 22px; color: #fff; margin-bottom: 5px; }
        .welcome-box p  { color: #fff; opacity: 0.75; font-size: 14px; }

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

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-pending  { background: #f59e0b; color: #000; }
        .badge-answered { background: #16a34a; color: #fff; }
        .badge-closed   { background: #6b7280; color: #fff; }

        .btn-approve {
            background: #16a34a;
            color: #fff;
            padding: 5px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: 0.3s;
            margin-left: 5px;
        }

        .btn-approve:hover { background: #15803d; }

        .btn-reject {
            background: #ef4444;
            color: #fff;
            padding: 5px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-reject:hover { background: #dc2626; }

        .processed { color: #fff; opacity: 0.4; font-size: 13px; }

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
            <a href="manage_users.php">إدارة المستخدمين</a>
            <a href="announcements.php">الإعلانات</a>
            <a href="schedule_settings.php">إعدادات الجدول</a>
            <a href="dates.php">المواعيد الهامة</a>
            <a href="requests.php" class="active">طلبات الطلاب</a>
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

        <div class="welcome-box">
            <h2>طلبات الطلاب</h2>
            <p>إدارة طلبات الحذف والمعادلة</p>
        </div>

        <div class="section">
            <h3>جميع الطلبات</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>الطالبة</th>
                            <th>النوع</th>
                            <th>المقرر</th>
                            <th>السبب</th>
                            <th>التاريخ</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($requests) > 0): ?>
                            <?php while($req = mysqli_fetch_assoc($requests)): ?>
                                <tr>
                                    <td><?php echo $req['request_id']; ?></td>
                                    <td><?php echo $req['student_name']; ?></td>
                                    <td>
                                        <?php
                                        $types = [
                                            'drop'       => 'حذف مقرر',
                                            'equivalent' => 'معادلة مقرر'
                                        ];
                                        echo $types[$req['request_type']] ?? $req['request_type'];
                                        ?>
                                    </td>
                                    <td>
                                        <?php echo $req['course_code']
                                            ? $req['course_code'] . ' - ' . $req['course_name']
                                            : '-'; ?>
                                    </td>
                                    <td><?php echo mb_substr($req['reason'], 0, 50) . '...'; ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($req['created_at'])); ?></td>
                                    <td>
                                        <?php
                                        $statuses = [
                                            'pending'  => '<span class="badge badge-pending">معلق</span>',
                                            'approved' => '<span class="badge badge-answered">موافق</span>',
                                            'rejected' => '<span class="badge badge-closed">مرفوض</span>'
                                        ];
                                        echo $statuses[$req['status']] ?? $req['status'];
                                        ?>
                                    </td>
                                    <td>
                                        <?php if($req['status'] == 'pending'): ?>
                                            <a href="?approve=<?php echo $req['request_id']; ?>"
                                               class="btn-approve"
                                               onclick="return confirm('الموافقة على الطلب؟')">✓ موافقة</a>
                                            <a href="?reject=<?php echo $req['request_id']; ?>"
                                               class="btn-reject"
                                               onclick="return confirm('رفض الطلب؟')">✗ رفض</a>
                                        <?php else: ?>
                                            <span class="processed">تم المعالجة</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:40px; opacity:0.6;">
                                    لا توجد طلبات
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
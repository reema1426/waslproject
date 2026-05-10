<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id = $_SESSION["id"];
$student_name = $_SESSION["name"];

$sql = "SELECT * FROM queries WHERE student_id = '$student_id' ORDER BY created_at DESC";
$queries = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استفساراتي - منصة وصل</title>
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

        .empty-row td {
            text-align: center;
            padding: 50px;
            opacity: 0.6;
            font-size: 14px;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-pending     { background: rgba(251,191,36,0.2);  color: #fbbf24; border: 1px solid #fbbf24; }
        .badge-in_progress { background: rgba(14,165,233,0.2);  color: #38bdf8; border: 1px solid #38bdf8; }
        .badge-answered    { background: rgba(74,222,128,0.2);  color: #4ade80; border: 1px solid #4ade80; }
        .badge-closed      { background: rgba(239,68,68,0.2);   color: #f87171; border: 1px solid #f87171; }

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

        .btn-new {
            display: inline-block;
            margin-top: 15px;
            background: #0ea5e9;
            color: #fff;
            padding: 10px 26px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-new:hover { background: #0284c7; }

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
            <a href="my_queries.php" class="active">استفساراتي</a>
            <a href="courses.php">المقررات</a>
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
            <h2>جميع استفساراتي</h2>
            <p>تابعي حالة استفساراتك</p>
        </div>

        <div class="section">
            <h3>الاستفسارات (<?php echo mysqli_num_rows($queries); ?>)</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>النوع</th>
                            <th>المحتوى</th>
                            <th>الحالة</th>
                            <th>التاريخ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($queries) > 0): ?>
                            <?php while($query = mysqli_fetch_assoc($queries)): ?>
                                <tr>
                                    <td><?php echo $query['query_id']; ?></td>
                                    <td><?php echo $query['type']; ?></td>
                                    <td><?php echo mb_substr($query['content'], 0, 60) . '...'; ?></td>
                                    <td>
                                        <?php
                                        $status_map = [
                                            'pending'     => '<span class="badge badge-pending">معلق</span>',
                                            'in_progress' => '<span class="badge badge-in_progress">قيد المعالجة</span>',
                                            'answered'    => '<span class="badge badge-answered">تم الرد</span>',
                                            'closed'      => '<span class="badge badge-closed">مغلق</span>'
                                        ];
                                        echo $status_map[$query['status']] ?? '-';
                                        ?>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($query['created_at'])); ?></td>
                                    <td>
                                        <a href="query_details.php?id=<?php echo $query['query_id']; ?>" class="btn-details">
                                            عرض التفاصيل
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row">
                                <td colspan="6">
                                    لا توجد استفسارات بعد
                                    <br>
                                    <a href="new_query.php" class="btn-new">إرسال استفسار جديد</a>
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
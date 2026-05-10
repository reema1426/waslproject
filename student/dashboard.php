<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id   = $_SESSION["id"];
$student_name = $_SESSION["name"];

$total_queries   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM queries WHERE student_id = '$student_id'"))['total'];
$pending_queries = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as pending FROM queries WHERE student_id = '$student_id' AND status = 'pending'"))['pending'];
$answered_queries= mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as answered FROM queries WHERE student_id = '$student_id' AND status = 'answered'"))['answered'];

$recent_queries = mysqli_query($conn,
    "SELECT * FROM queries WHERE student_id = '$student_id' ORDER BY created_at DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - طالبة | منصة وصل</title>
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

        .sidebar-menu {
            flex: 1;
            padding: 15px 10px;
        }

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
            top: 0;
            left: 0;
            right: 260px;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

        .stat-card.blue   { background: #0ea5e9; }
        .stat-card.green  { background: #16a34a; }
        .stat-card.orange { background: #2563eb; }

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

        .badge-pending     { background: #f59e0b; color: #000; }
        .badge-in_progress { background: #3b82f6; color: #fff; }
        .badge-answered    { background: #16a34a; color: #fff; }
        .badge-closed      { background: #6b7280; color: #fff; }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .quick-actions a {
            padding: 14px;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
            color: #fff;
        }

        .quick-actions a:hover { transform: translateY(-2px); opacity: 0.9; }

        .btn-primary   { background: #0ea5e9; }
        .btn-secondary { background: #1e3a8a; }
        .btn-view      { color: #38bdf8; text-decoration: underline; font-size: 13px; }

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
            <p>لوحة تحكم الطالبة</p>
            <p><?php echo $student_name; ?></p>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php" class="active">الرئيسية</a>
            <a href="new_query.php">استفسار جديد</a>
            <a href="my_queries.php">استفساراتي</a>
            <a href="courses.php">المقررات</a>
            <a href="my_plan.php">الخطة</a>
            <a href="notifications.php">إشعارات</a>
            <a href="rate_advisor.php">تقييم المرشدة</a>
        </div>
    </div>

    <div class="topbar">
        <div class="support-info">
            <span><span class="label"></span> 
            <span><span class="label"></span> 
        </div>
        <a href="../logout.php" class="btn-danger">تسجيل خروج</a>
    </div>

    <div class="main-content">

        <div class="welcome-box">
            <h2>مرحباً، <?php echo $student_name; ?></h2>
            <p>هنا يمكنك إدارة استفساراتك الأكاديمية والتواصل مع مرشدتك</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card blue">
                <h3><?php echo $total_queries; ?></h3>
                <p>إجمالي الاستفسارات</p>
            </div>
            <div class="stat-card orange">
                <h3><?php echo $pending_queries; ?></h3>
                <p>قيد الانتظار</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $answered_queries; ?></h3>
                <p>تم الرد عليها</p>
            </div>
        </div>

        <div class="section">
            <h3>آخر الاستفسارات</h3>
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
                        <?php if(mysqli_num_rows($recent_queries) > 0): ?>
                            <?php while($query = mysqli_fetch_assoc($recent_queries)): ?>
                                <tr>
                                    <td><?php echo $query['query_id']; ?></td>
                                    <td><?php echo $query['type']; ?></td>
                                    <td><?php echo mb_substr($query['content'], 0, 50) . '...'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $query['status']; ?>">
                                            <?php
                                            $status_ar = [
                                                'pending'     => 'معلق',
                                                'in_progress' => 'قيد المعالجة',
                                                'answered'    => 'تم الرد',
                                                'closed'      => 'مغلق'
                                            ];
                                            echo $status_ar[$query['status']];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($query['created_at'])); ?></td>
                                    <td>
                                        <a href="query_details.php?id=<?php echo $query['query_id']; ?>" class="btn-view">عرض</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding: 40px; opacity: 0.6;">
                                    لا توجد استفسارات
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section">
            <h3>إجراءات سريعة</h3>
            <div class="quick-actions">
                <a href="new_query.php"   class="btn-primary">استفسار جديد</a>
                <a href="my_queries.php"  class="btn-secondary">جميع الاستفسارات</a>
            </div>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>
<div class="support-info">
            <span><span class="label">دعم:</span> Waslsport@outlook.com</span>
            <span><span class="label">هاتف:</span> 920012345</span>
        </div>
</body>
</html>
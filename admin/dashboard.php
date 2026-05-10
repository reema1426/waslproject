<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "admin"){
    header("location: ../login.php?type=admin");
    exit;
}

require_once "../config/database.php";

$admin_name      = $_SESSION["name"];
$total_students  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM students"))['total'];
$total_advisors  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM advisors"))['total'];
$total_queries   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM queries"))['total'];
$pending_queries = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as pending FROM queries WHERE status = 'pending'"))['pending'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الإدارة - منصة وصل</title>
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
        .stat-card.red    { background: #ef4444; }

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
        .btn-success   { background: #16a34a; }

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
            <h2> وصل</h2>
            <p>لوحة تحكم الإدارة</p>
            <p><?php echo $admin_name; ?></p>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php" class="active">الرئيسية</a>
            <a href="manage_users.php">إدارة المستخدمين</a>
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
            <span><span class="label"></span> 
        </div>
        <a href="../logout.php" class="btn-danger">تسجيل خروج</a>
    </div>

    <div class="main-content">
        <div class="welcome-box">
            <h2>مرحباً، <?php echo $admin_name; ?></h2>
            <p>لوحة التحكم الرئيسية - إدارة منصة وصل</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card blue">
                <h3><?php echo $total_students; ?></h3>
                <p>إجمالي الطالبات</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $total_advisors; ?></h3>
                <p>إجمالي المرشدات</p>
            </div>
            <div class="stat-card orange">
                <h3><?php echo $total_queries; ?></h3>
                <p>إجمالي الاستفسارات</p>
            </div>
            <div class="stat-card red">
                <h3><?php echo $pending_queries; ?></h3>
                <p>استفسارات معلقة</p>
            </div>
        </div>

        <div class="section">
            <h3>إجراءات سريعة</h3>
            <div class="quick-actions">
                <a href="announcements.php" class="btn-primary">نشر إعلان جديد</a>
                <a href="schedule_settings.php" class="btn-secondary">إعدادات الجدول</a>
                <a href="dates.php" class="btn-success">إضافة موعد هام</a>
                <a href="requests.php" class="btn-primary">عرض الطلبات</a>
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
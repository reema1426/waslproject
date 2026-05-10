<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id   = $_SESSION["id"];
$student_name = $_SESSION["name"];

if(isset($_GET['mark_read'])){
    $notif_id = intval($_GET['mark_read']);
    mysqli_query($conn, "UPDATE notifications SET is_read = TRUE WHERE notification_id = $notif_id AND user_id = '$student_id'");
    header("location: notifications.php");
    exit;
}

$sql = "SELECT * FROM notifications WHERE user_type = 'student' AND user_id = '$student_id' ORDER BY created_at DESC";
$notifications = mysqli_query($conn, $sql);

$sql_unread = "SELECT COUNT(*) as unread FROM notifications WHERE user_type = 'student' AND user_id = '$student_id' AND is_read = FALSE";
$result_unread = mysqli_query($conn, $sql_unread);
$unread_count = mysqli_fetch_assoc($result_unread)['unread'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإشعارات - منصة وصل</title>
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

        .notif-card {
            background: rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 14px;
            border-right: 3px solid rgba(255,255,255,0.15);
            transition: 0.3s;
        }

        .notif-card.unread {
            border-right-color: #f59e0b;
            background: rgba(245,158,11,0.08);
        }

        .notif-card.read { opacity: 0.65; }

        .notif-card:hover { background: rgba(255,255,255,0.1); }

        .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .notif-header strong {
            color: #fff;
            font-size: 15px;
        }

        .notif-header .notif-date {
            color: rgba(255,255,255,0.5);
            font-size: 12px;
        }

        .badge-new {
            display: inline-block;
            background: #f59e0b;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
            margin-right: 10px;
            vertical-align: middle;
        }

        .notif-body {
            color: rgba(255,255,255,0.75);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 12px;
        }

        .btn-mark-read {
            display: inline-block;
            background: #0ea5e9;
            color: #fff;
            padding: 7px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-mark-read:hover { background: #0284c7; transform: translateY(-1px); }

        .empty-box {
            text-align: center;
            padding: 50px;
            color: rgba(255,255,255,0.5);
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
            <p>لوحة الطالبة</p>
            <p><?php echo $student_name; ?></p>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php">الرئيسية</a>
            <a href="new_query.php">استفسار جديد</a>
            <a href="my_queries.php">استفساراتي</a>
            <a href="courses.php">المقررات</a>
            <a href="my_plan.php">الخطة الدراسية</a>
            <a href="my_schedule.php">جدولي</a>
            <a href="submit_request.php">طلب حذف/معادلة</a>
            <a href="notifications.php" class="active">الإشعارات
                <?php if($unread_count > 0): ?>
                    <span style="background:#f59e0b; color:#fff; border-radius:20px; padding:1px 8px; font-size:11px; margin-right:6px;"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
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

        <div class="section">
            <h3>الإشعارات (<?php echo mysqli_num_rows($notifications); ?>)</h3>

            <?php if(mysqli_num_rows($notifications) > 0): ?>
                <?php
                $icons = [
                    'announcement' => '📢',
                    'deadline'     => '⏰',
                    'new_section'  => '📋',
                    'message'      => '💬',
                    'response'     => '✉️'
                ];
                ?>
                <?php while($notif = mysqli_fetch_assoc($notifications)): ?>
                    <div class="notif-card <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>">
                        <div class="notif-header">
                            <span>
                                <strong>
                                    <?php echo ($icons[$notif['type']] ?? '🔔') . ' ' . $notif['title']; ?>
                                </strong>
                                <?php if(!$notif['is_read']): ?>
                                    <span class="badge-new">جديد</span>
                                <?php endif; ?>
                            </span>
                            <span class="notif-date"><?php echo date('Y-m-d H:i', strtotime($notif['created_at'])); ?></span>
                        </div>
                        <div class="notif-body">
                            <?php echo nl2br(htmlspecialchars($notif['content'])); ?>
                        </div>
                        <?php if(!$notif['is_read']): ?>
                            <a href="notifications.php?mark_read=<?php echo $notif['notification_id']; ?>" class="btn-mark-read">
                                تحديد كمقروء
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-box">لا توجد إشعارات</div>
            <?php endif; ?>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
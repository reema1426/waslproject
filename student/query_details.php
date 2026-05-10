<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id   = $_SESSION["id"];
$student_name = $_SESSION["name"];
$query_id     = isset($_GET['id']) ? intval($_GET['id']) : 0;

$sql = "SELECT * FROM queries WHERE query_id = $query_id AND student_id = '$student_id'";
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) == 0){
    header("location: my_queries.php");
    exit;
}

$query = mysqli_fetch_assoc($result);

$sql_responses = "SELECT r.*, a.name as advisor_name 
                  FROM responses r 
                  JOIN advisors a ON r.advisor_id = a.advisor_id 
                  WHERE r.query_id = $query_id 
                  ORDER BY r.created_at ASC";
$responses = mysqli_query($conn, $sql_responses);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الاستفسار - منصة وصل</title>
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

        .query-header-card {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 22px 25px;
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .query-header-card h3 {
            font-size: 20px;
            color: #38bdf8;
            margin-bottom: 12px;
        }

        .query-meta {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            font-size: 13px;
            color: rgba(255,255,255,0.7);
        }

        .badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-pending     { background: rgba(251,191,36,0.2);  color: #fbbf24; border: 1px solid #fbbf24; }
        .badge-in_progress { background: rgba(14,165,233,0.2);  color: #38bdf8; border: 1px solid #38bdf8; }
        .badge-answered    { background: rgba(74,222,128,0.2);  color: #4ade80; border: 1px solid #4ade80; }
        .badge-closed      { background: rgba(239,68,68,0.2);   color: #f87171; border: 1px solid #f87171; }

        .section {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 22px 25px;
            border-radius: 15px;
            margin-bottom: 20px;
            color: #fff;
            font-size: 14px;
            line-height: 1.7;
        }

        .section h4 {
            font-size: 16px;
            color: #38bdf8;
            margin-bottom: 12px;
        }

        .query-type {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            color: #fff;
            font-size: 14px;
        }

        .query-type strong { color: #38bdf8; margin-left: 6px; }

        .responses-box {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 22px 25px;
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .responses-box h4 {
            font-size: 16px;
            color: #38bdf8;
            margin-bottom: 18px;
        }

        .response-card {
            background: rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 16px 18px;
            margin-bottom: 14px;
            border-right: 3px solid #0ea5e9;
        }

        .response-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .response-card-header strong { color: #fff; font-size: 14px; }
        .response-card-header span   { color: rgba(255,255,255,0.5); }

        .response-card-body {
            color: rgba(255,255,255,0.8);
            font-size: 14px;
            line-height: 1.7;
        }

        .no-responses {
            text-align: center;
            padding: 35px;
            color: rgba(255,255,255,0.45);
            font-size: 14px;
        }

        .action-buttons {
            display: flex;
            gap: 14px;
            justify-content: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .btn-primary-action {
            background: #0ea5e9;
            color: #fff;
            padding: 11px 30px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-primary-action:hover { background: #0284c7; transform: translateY(-1px); }

        .btn-secondary-action {
            background: rgba(255,255,255,0.1);
            color: #fff;
            padding: 11px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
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

        <div class="query-header-card">
            <h3>تفاصيل الاستفسار #<?php echo $query_id; ?></h3>
            <div class="query-meta">
                <?php
                $status_map = [
                    'pending'     => 'معلق',
                    'in_progress' => 'قيد المعالجة',
                    'answered'    => 'تم الرد',
                    'closed'      => 'مغلق'
                ];
                ?>
                <span class="badge badge-<?php echo $query['status']; ?>">
                    <?php echo $status_map[$query['status']] ?? $query['status']; ?>
                </span>
                <span><?php echo date('Y-m-d H:i', strtotime($query['created_at'])); ?></span>
            </div>
        </div>

        <div class="query-type">
            <strong>النوع:</strong> <?php echo $query['type']; ?>
        </div>

        <div class="section">
            <h4>المحتوى</h4>
            <?php echo nl2br(htmlspecialchars($query['content'])); ?>
        </div>

        <div class="responses-box">
            <h4>الردود (<?php echo mysqli_num_rows($responses); ?>)</h4>

            <?php if(mysqli_num_rows($responses) > 0): ?>
                <?php while($response = mysqli_fetch_assoc($responses)): ?>
                    <div class="response-card">
                        <div class="response-card-header">
                            <strong> <?php echo $response['advisor_name']; ?></strong>
                            <span><?php echo date('Y-m-d H:i', strtotime($response['created_at'])); ?></span>
                        </div>
                        <div class="response-card-body">
                            <?php echo nl2br(htmlspecialchars($response['content'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-responses">لم يتم الرد بعد. يرجى الانتظار.</div>
            <?php endif; ?>
        </div>

        <div class="action-buttons">
            <a href="messages.php?query_id=<?php echo $query_id; ?>" class="btn-primary-action">
                 المحادثة المباشرة
            </a>
            <a href="my_queries.php" class="btn-secondary-action">← العودة</a>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
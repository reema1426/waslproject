<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "advisor"){
    header("location: ../login.php?type=advisor");
    exit;
}

require_once "../config/database.php";

$advisor_id   = $_SESSION["id"];
$advisor_name = $_SESSION["name"];
$query_id     = isset($_GET['id']) ? intval($_GET['id']) : 0;
$success = "";
$error   = "";

$sql = "SELECT q.*, s.name as student_name, s.email as student_email 
        FROM queries q 
        JOIN students s ON q.student_id = s.student_id 
        WHERE q.query_id = $query_id";
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) == 0){
    header("location: all_queries.php");
    exit;
}

$query = mysqli_fetch_assoc($result);

$sql_responses = "SELECT r.*, a.name as advisor_name 
                  FROM responses r 
                  JOIN advisors a ON r.advisor_id = a.advisor_id 
                  WHERE r.query_id = $query_id 
                  ORDER BY r.created_at ASC";
$responses = mysqli_query($conn, $sql_responses);

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $response_content = mysqli_real_escape_string($conn, $_POST['response']);
    $new_status       = mysqli_real_escape_string($conn, $_POST['status']);

    if(!empty($response_content)){
        $sql_insert = "INSERT INTO responses (query_id, advisor_id, content) 
                       VALUES ($query_id, '$advisor_id', '$response_content')";

        if(mysqli_query($conn, $sql_insert)){
            $sql_update = "UPDATE queries SET status = '$new_status' WHERE query_id = $query_id";
            mysqli_query($conn, $sql_update);
            $success = "تم إرسال الرد بنجاح!";
            $responses       = mysqli_query($conn, $sql_responses);
            $query['status'] = $new_status;
        } else {
            $error = "حدث خطأ.";
        }
    } else {
        $error = "الرجاء كتابة الرد.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الرد على الاستفسار - منصة وصل</title>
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
        .section h4 { font-size: 16px; color: #38bdf8; margin-bottom: 14px; }

        .alert {
            padding: 14px 18px; border-radius: 10px;
            margin-bottom: 20px; font-size: 14px;
        }
        .alert-success { background: rgba(34,197,94,0.15);  border: 1px solid rgba(34,197,94,0.4);  color: #86efac; }
        .alert-error   { background: rgba(239,68,68,0.15);  border: 1px solid rgba(239,68,68,0.4);  color: #fca5a5; }

        .query-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 14px;
        }
        .query-meta span {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 8px;
            padding: 7px 14px;
            font-size: 13px;
            color: rgba(255,255,255,0.8);
        }
        .query-meta span strong { color: #fff; }

        .query-content-box {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 18px 20px;
            color: rgba(255,255,255,0.85);
            font-size: 14px;
            line-height: 1.8;
            margin-top: 16px;
        }

        .response-item {
            background: rgba(255,255,255,0.06);
            border-right: 3px solid #0ea5e9;
            border-radius: 10px;
            padding: 16px 18px;
            margin-bottom: 14px;
        }
        .response-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .response-header strong { color: #38bdf8; font-size: 14px; }
        .response-header .date  { color: rgba(255,255,255,0.45); font-size: 12px; }
        .response-body {
            color: rgba(255,255,255,0.8);
            font-size: 14px;
            line-height: 1.7;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-pending     { background: rgba(245,158,11,0.2); color: #fcd34d; border: 1px solid rgba(245,158,11,0.4); }
        .badge-in_progress { background: rgba(14,165,233,0.2); color: #7dd3fc; border: 1px solid rgba(14,165,233,0.4); }
        .badge-answered    { background: rgba(34,197,94,0.2);  color: #86efac; border: 1px solid rgba(34,197,94,0.4); }
        .badge-closed      { background: rgba(239,68,68,0.2);  color: #fca5a5; border: 1px solid rgba(239,68,68,0.4); }

        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            color: rgba(255,255,255,0.85);
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group select,
        .form-group textarea {
            width: 100%;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            padding: 11px 14px;
            color: #fff;
            font-size: 14px;
            font-family: inherit;
            transition: 0.3s;
            appearance: none;
        }
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #38bdf8;
            background: rgba(255,255,255,0.1);
        }
        .form-group select option { background: #1e3a5f; color: #fff; }
        .form-group textarea { min-height: 150px; resize: vertical; }

        .btn-success {
            background: #22c55e; color: #fff;
            padding: 10px 24px; border-radius: 10px;
            border: none; cursor: pointer;
            font-size: 14px; font-weight: 600;
            text-decoration: none; transition: 0.3s;
            display: inline-block;
        }
        .btn-success:hover { background: #16a34a; transform: translateY(-1px); }

        .btn-secondary {
            background: rgba(255,255,255,0.1); color: #fff;
            padding: 10px 24px; border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.2);
            cursor: pointer; font-size: 14px;
            text-decoration: none; transition: 0.3s;
            display: inline-block;
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.18); }

        .btn-chat {
            background: #0ea5e9; color: #fff;
            padding: 12px 30px; border-radius: 10px;
            text-decoration: none; font-size: 14px;
            font-weight: 600; transition: 0.3s;
            display: inline-block;
        }
        .btn-chat:hover { background: #0284c7; transform: translateY(-1px); }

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
            <a href="all_queries.php" class="active">جميع الاستفسارات</a>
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
            <h3>الاستفسار #<?php echo $query['query_id']; ?></h3>

            <div class="query-meta">
                <span>الطالبة: <strong><?php echo $query['student_name']; ?></strong></span>
                <span>البريد: <strong><?php echo $query['student_email']; ?></strong></span>
                <span>النوع: <strong><?php echo $query['type']; ?></strong></span>
                <span>التاريخ: <strong><?php echo date('Y-m-d H:i', strtotime($query['created_at'])); ?></strong></span>
                <span>
                    الحالة:
                    <?php
                    $status_ar = [
                        'pending'     => 'معلق',
                        'in_progress' => 'قيد المعالجة',
                        'answered'    => 'تم الرد',
                        'closed'      => 'مغلق'
                    ];
                    ?>
                    <span class="badge badge-<?php echo $query['status']; ?>">
                        <?php echo $status_ar[$query['status']] ?? $query['status']; ?>
                    </span>
                </span>
            </div>

            <h4 style="margin-top:22px;">محتوى الاستفسار:</h4>
            <div class="query-content-box">
                <?php echo nl2br(htmlspecialchars($query['content'])); ?>
            </div>
        </div>

        <div class="section">
            <h3>الردود السابقة (<?php echo mysqli_num_rows($responses); ?>)</h3>

            <?php if(mysqli_num_rows($responses) > 0): ?>
                <?php while($response = mysqli_fetch_assoc($responses)): ?>
                    <div class="response-item">
                        <div class="response-header">
                            <strong><?php echo $response['advisor_name']; ?></strong>
                            <span class="date"><?php echo date('Y-m-d H:i', strtotime($response['created_at'])); ?></span>
                        </div>
                        <div class="response-body">
                            <?php echo nl2br(htmlspecialchars($response['content'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center; padding:40px; color:rgba(255,255,255,0.45); font-size:15px;">
                    لا توجد ردود سابقة
                </div>
            <?php endif; ?>
        </div>

        <div class="section">
            <h3>إضافة رد جديد</h3>

            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="form-group">
                    <label>الرد *</label>
                    <textarea name="response" required placeholder="اكتب ردك هنا..."></textarea>
                </div>

                <div class="form-group">
                    <label>تحديث حالة الاستفسار *</label>
                    <select name="status" required>
                        <option value="in_progress" <?php echo $query['status'] == 'in_progress' ? 'selected' : ''; ?>>قيد المعالجة</option>
                        <option value="answered"    <?php echo $query['status'] == 'answered'    ? 'selected' : ''; ?>>تم الرد</option>
                        <option value="closed"      <?php echo $query['status'] == 'closed'      ? 'selected' : ''; ?>>مغلق</option>
                    </select>
                </div>

                <div style="display:flex; gap:14px; margin-top:24px; flex-wrap:wrap;">
                    <button type="submit" class="btn-success">إرسال الرد</button>
                    <a href="all_queries.php" class="btn-secondary">إلغاء</a>
                </div>
            </form>
        </div>

        <div style="text-align:center; margin-bottom:30px;">
            <a href="messages.php?query_id=<?php echo $query_id; ?>" class="btn-chat">
                المحادثة المباشرة مع الطالبة
            </a>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
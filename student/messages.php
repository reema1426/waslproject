<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id = $_SESSION["id"];
$student_name = $_SESSION["name"];
$query_id = isset($_GET['query_id']) ? intval($_GET['query_id']) : 0;

$sql_check = "SELECT * FROM queries WHERE query_id = $query_id AND student_id = '$student_id'";
$result_check = mysqli_query($conn, $sql_check);

if(mysqli_num_rows($result_check) == 0){
    header("location: my_queries.php");
    exit;
}

$query = mysqli_fetch_assoc($result_check);

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    
    $sql = "INSERT INTO messages (query_id, sender_type, sender_id, content) 
            VALUES ($query_id, 'student', '$student_id', '$content')";
    
    if(mysqli_query($conn, $sql)){
        $sql_advisor = "SELECT s.advisor_id FROM students s WHERE s.student_id = '$student_id'";
        $result_advisor = mysqli_query($conn, $sql_advisor);
        $advisor = mysqli_fetch_assoc($result_advisor);
        
        if($advisor && $advisor['advisor_id']){
            $advisor_id = $advisor['advisor_id'];
            $notif_title = "رسالة جديدة من $student_name";
            $notif_content = substr($content, 0, 100);
            $sql_notif = "INSERT INTO notifications (user_type, user_id, title, content, type) 
                          VALUES ('advisor', '$advisor_id', '$notif_title', '$notif_content', 'message')";
            mysqli_query($conn, $sql_notif);
        }
        
        header("location: messages.php?query_id=$query_id");
        exit;
    }
}

$sql_messages = "SELECT m.*, 
                 CASE 
                     WHEN m.sender_type = 'student' THEN s.name
                     ELSE a.name
                 END as sender_name
                 FROM messages m
                 LEFT JOIN students s ON m.sender_type = 'student' AND m.sender_id = s.student_id
                 LEFT JOIN advisors a ON m.sender_type = 'advisor' AND m.sender_id = a.advisor_id
                 WHERE m.query_id = $query_id
                 ORDER BY m.created_at ASC";
$messages = mysqli_query($conn, $sql_messages);

mysqli_query($conn, "UPDATE messages SET is_read = TRUE 
                     WHERE query_id = $query_id AND sender_type = 'advisor'");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الرسائل - منصة وصل</title>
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

        .query-header {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 20px 25px;
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .query-header h3 { font-size: 20px; color: #38bdf8; margin-bottom: 6px; }
        .query-header p  { color: #fff; opacity: 0.7; font-size: 14px; }

        .messages-box {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            border-radius: 15px;
            padding: 20px 25px;
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-height: 480px;
            overflow-y: auto;
        }

        .msg-bubble {
            padding: 14px 18px;
            border-radius: 12px;
            max-width: 75%;
            font-size: 14px;
            line-height: 1.6;
            color: #fff;
        }

        .msg-bubble.student {
            background: rgba(14,165,233,0.25);
            border-right: 3px solid #0ea5e9;
            align-self: flex-end;
        }

        .msg-bubble.advisor {
            background: rgba(255,255,255,0.07);
            border-right: 3px solid rgba(255,255,255,0.2);
            align-self: flex-start;
        }

        .msg-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
            font-size: 12px;
            opacity: 0.7;
        }

        .msg-meta strong { font-size: 13px; opacity: 1; color: #fff; }

        .section {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .section h4 { font-size: 16px; color: #38bdf8; margin-bottom: 15px; }

        textarea {
            width: 100%;
            padding: 12px 15px;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.08);
            color: #fff;
            font-size: 14px;
            min-height: 100px;
            resize: vertical;
            transition: 0.3s;
            box-sizing: border-box;
        }

        textarea::placeholder { color: rgba(255,255,255,0.4); }
        textarea:focus { outline: none; border-color: #38bdf8; background: rgba(255,255,255,0.12); }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 15px;
        }

        .btn-send {
            background: #0ea5e9;
            color: #fff;
            padding: 10px 28px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-send:hover { background: #0284c7; transform: translateY(-1px); }

        .btn-back {
            background: rgba(255,255,255,0.1);
            color: #fff;
            padding: 10px 22px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-back:hover { background: rgba(255,255,255,0.18); }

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

        <div class="query-header">
            <h3>المحادثة - الاستفسار #<?php echo $query_id; ?></h3>
            <p><strong>الموضوع:</strong> <?php echo $query['type']; ?></p>
        </div>

        <div class="messages-box">
            <?php while($msg = mysqli_fetch_assoc($messages)): ?>
                <div class="msg-bubble <?php echo $msg['sender_type']; ?>">
                    <div class="msg-meta">
                        <strong>
                            <?php echo $msg['sender_type'] == 'student' ? '👩‍🎓' : '👩‍🏫'; ?>
                            <?php echo $msg['sender_name']; ?>
                        </strong>
                        <span><?php echo date('Y-m-d H:i', strtotime($msg['created_at'])); ?></span>
                    </div>
                    <?php echo nl2br(htmlspecialchars($msg['content'])); ?>
                </div>
            <?php endwhile; ?>
        </div>

        <div class="section">
            <h4>إرسال رسالة جديدة</h4>
            <form method="post">
                <textarea name="content" required placeholder="اكتبي رسالتك هنا..."></textarea>
                <div class="form-actions">
                    <button type="submit" class="btn-send">إرسال</button>
                    <a href="query_details.php?id=<?php echo $query_id; ?>" class="btn-back">← رجوع</a>
                </div>
            </form>
        </div>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
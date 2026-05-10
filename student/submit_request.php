<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id   = $_SESSION["id"];
$student_name = $_SESSION["name"];
$success = "";
$error   = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $request_type = mysqli_real_escape_string($conn, $_POST['request_type']);
    $course_id    = mysqli_real_escape_string($conn, $_POST['course_id']);
    $reason       = mysqli_real_escape_string($conn, $_POST['reason']);

    $sql = "INSERT INTO student_requests (student_id, request_type, course_id, reason, status) 
            VALUES ('$student_id', '$request_type', '$course_id', '$reason', 'pending')";

    if(mysqli_query($conn, $sql)){
        $success = "تم إرسال طلبك بنجاح! سيتم مراجعته من قبل الإدارة.";
    } else {
        $error = "حدث خطأ في الإرسال!";
    }
}

$sql_courses = "SELECT DISTINCT c.course_id, c.course_code, c.course_name 
                FROM student_courses sc 
                JOIN courses c ON sc.course_id = c.course_id 
                WHERE sc.student_id = '$student_id' AND sc.status = 'enrolled'";
$enrolled_courses = mysqli_query($conn, $sql_courses);

$sql_requests = "SELECT sr.*, c.course_code, c.course_name 
                 FROM student_requests sr 
                 LEFT JOIN courses c ON sr.course_id = c.course_id 
                 WHERE sr.student_id = '$student_id' 
                 ORDER BY sr.created_at DESC";
$my_requests = mysqli_query($conn, $sql_requests);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلب حذف أو معادلة - منصة وصل</title>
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

        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-success { background: rgba(34,197,94,0.15); border: 1px solid rgba(34,197,94,0.4); color: #86efac; }
        .alert-error   { background: rgba(239,68,68,0.15);  border: 1px solid rgba(239,68,68,0.4);  color: #fca5a5; }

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
        .form-group textarea { min-height: 120px; resize: vertical; }

        .btn-primary {
            background: #0ea5e9; color: #fff;
            padding: 12px 30px; border-radius: 10px;
            border: none; cursor: pointer;
            font-size: 14px; font-weight: 600;
            width: 100%; transition: 0.3s;
        }
        .btn-primary:hover { background: #0284c7; transform: translateY(-1px); }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        thead th {
            background: rgba(255,255,255,0.08);
            color: #38bdf8;
            padding: 12px 15px;
            text-align: right;
            font-weight: 600;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        tbody td {
            padding: 12px 15px;
            color: rgba(255,255,255,0.8);
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        tbody tr:hover { background: rgba(255,255,255,0.04); }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-pending  { background: rgba(245,158,11,0.2); color: #fcd34d; border: 1px solid rgba(245,158,11,0.4); }
        .badge-answered { background: rgba(34,197,94,0.2);  color: #86efac; border: 1px solid rgba(34,197,94,0.4); }
        .badge-closed   { background: rgba(239,68,68,0.2);  color: #fca5a5; border: 1px solid rgba(239,68,68,0.4); }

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
            <a href="submit_request.php" class="active">طلب حذف/معادلة</a>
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

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>تقديم طلب جديد</h3>
            <form method="post" action="">
                <div class="form-group">
                    <label>نوع الطلب *</label>
                    <select name="request_type" required>
                        <option value="">اختاري نوع الطلب</option>
                        <option value="drop">حذف مقرر</option>
                        <option value="equivalent">معادلة مقرر</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>المقرر *</label>
                    <select name="course_id" required>
                        <option value="">اختاري المقرر</option>
                        <?php while($course = mysqli_fetch_assoc($enrolled_courses)): ?>
                            <option value="<?php echo $course['course_id']; ?>">
                                <?php echo $course['course_code'] . ' - ' . $course['course_name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>سبب الطلب *</label>
                    <textarea name="reason" required
                              placeholder="اشرحي سبب طلب الحذف أو المعادلة..."></textarea>
                </div>

                <button type="submit" class="btn-primary">إرسال الطلب</button>
            </form>
        </div>

        <div class="section">
            <h3>طلباتي السابقة</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>النوع</th>
                            <th>المقرر</th>
                            <th>التاريخ</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($my_requests) > 0): ?>
                            <?php while($req = mysqli_fetch_assoc($my_requests)): ?>
                                <tr>
                                    <td><?php echo $req['request_type'] == 'drop' ? 'حذف' : 'معادلة'; ?></td>
                                    <td><?php echo $req['course_code'] . ' - ' . $req['course_name']; ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($req['created_at'])); ?></td>
                                    <td>
                                        <?php
                                        $statuses = [
                                            'pending'  => '<span class="badge badge-pending">قيد المراجعة</span>',
                                            'approved' => '<span class="badge badge-answered">موافق عليه ✓</span>',
                                            'rejected' => '<span class="badge badge-closed">مرفوض</span>'
                                        ];
                                        echo $statuses[$req['status']] ?? '-';
                                        ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align:center; padding:40px; color:rgba(255,255,255,0.45);">
                                    لا توجد طلبات سابقة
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
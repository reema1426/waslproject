<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "advisor"){
    header("location: ../login.php?type=advisor");
    exit;
}

require_once "../config/database.php";

$advisor_name = $_SESSION["name"];
$filter = isset($_GET['status']) ? $_GET['status'] : 'all';

$sql = "SELECT q.*, s.name as student_name, s.email as student_email 
        FROM queries q 
        JOIN students s ON q.student_id = s.student_id";

if($filter != 'all'){
    $sql .= " WHERE q.status = '$filter'";
}

$sql .= " ORDER BY q.created_at DESC";
$all_queries = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جميع الاستفسارات - منصة وصل</title>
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

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .section-header h3 {
            font-size: 18px;
            color: #38bdf8;
            margin: 0;
        }

        .filter-btns { display: flex; gap: 10px; }

        .filter-btn {
            padding: 7px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
            color: #fff;
        }

        .filter-btn:hover   { opacity: 0.85; transform: translateY(-1px); }
        .filter-btn.active  { background: #0ea5e9; }
        .filter-btn.inactive{ background: rgba(255,255,255,0.1); }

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

        .btn-respond {
            background: #16a34a;
            color: #fff;
            padding: 5px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-respond:hover { background: #15803d; }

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
            <a href="all_queries.php" class="active">الاستفسارات</a>
            <a href="my_students.php">طالباتي</a>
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
            <div class="section-header">
                <h3>جميع الاستفسارات</h3>
                <div class="filter-btns">
                    <a href="?status=all"      class="filter-btn <?php echo $filter == 'all'      ? 'active' : 'inactive'; ?>">الكل</a>
                    <a href="?status=pending"  class="filter-btn <?php echo $filter == 'pending'  ? 'active' : 'inactive'; ?>">معلقة</a>
                    <a href="?status=answered" class="filter-btn <?php echo $filter == 'answered' ? 'active' : 'inactive'; ?>">مجابة</a>
                </div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>الطالبة</th>
                            <th>البريد</th>
                            <th>النوع</th>
                            <th>المحتوى</th>
                            <th>الحالة</th>
                            <th>التاريخ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($all_queries) > 0): ?>
                            <?php while($query = mysqli_fetch_assoc($all_queries)): ?>
                                <tr>
                                    <td><?php echo $query['query_id']; ?></td>
                                    <td><?php echo $query['student_name']; ?></td>
                                    <td><?php echo $query['student_email']; ?></td>
                                    <td><?php echo $query['type']; ?></td>
                                    <td><?php echo mb_substr($query['content'], 0, 60) . '...'; ?></td>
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
                                    <td><?php echo date('Y-m-d H:i', strtotime($query['created_at'])); ?></td>
                                    <td>
                                        <a href="respond.php?id=<?php echo $query['query_id']; ?>" class="btn-respond">الرد</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:60px; opacity:0.6;">
                                    لا توجد استفسارات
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
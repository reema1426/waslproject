<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "admin"){
    header("location: ../login.php?type=admin");
    exit;
}

require_once "../config/database.php";

// إحصائيات عامة
$total_students  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM students"))['total'];
$total_advisors  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM advisors"))['total'];
$total_queries   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM queries"))['total'];
$total_announcements = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM announcements"))['total'];

// إحصائيات الاستفسارات
$pending_queries  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM queries WHERE status = 'pending'"))['total'];
$answered_queries = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM queries WHERE status = 'answered'"))['total'];
$closed_queries   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM queries WHERE status = 'closed'"))['total'];

// تقرير المرشدات
$advisor_report = mysqli_query($conn, "SELECT a.advisor_id, a.name, a.email,
    COUNT(DISTINCT s.student_id) as student_count,
    COUNT(DISTINCT r.response_id) as response_count
    FROM advisors a
    LEFT JOIN students s ON a.advisor_id = s.advisor_id
    LEFT JOIN responses r ON a.advisor_id = r.advisor_id
    GROUP BY a.advisor_id, a.name, a.email
    ORDER BY student_count DESC");

// الطالبات بدون مرشدة
$no_advisor = mysqli_query($conn, "SELECT student_id, name, email FROM students WHERE advisor_id IS NULL ORDER BY name");
$no_advisor_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM students WHERE advisor_id IS NULL"))['total'];

// أكثر أنواع الاستفسارات
$query_types = mysqli_query($conn, "SELECT type, COUNT(*) as total FROM queries GROUP BY type ORDER BY total DESC");

// آخر الإعلانات
$recent_announcements = mysqli_query($conn, "SELECT a.title, a.target, a.created_at, ad.name as admin_name
    FROM announcements a
    JOIN admins ad ON a.admin_id = ad.admin_id
    ORDER BY a.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير - منصة وصل</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, #3b5998, #0f172a, #1e3a8a);
            color: #fff;
            direction: rtl;
            font-family: 'Cairo', sans-serif;
        }

        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: rgba(0,0,0,0.4);
            backdrop-filter: blur(12px);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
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

        .sidebar-footer {
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .btn-danger {
            background: #ef4444;
            color: #fff;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
            display: block;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .btn-danger:hover { background: #dc2626; }

        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
            min-width: 0;
        }

        .welcome-box {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .welcome-box h2 { font-size: 22px; margin-bottom: 5px; }
        .welcome-box p  { opacity: 0.75; font-size: 14px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
        .stat-card h3 { font-size: 36px; margin-bottom: 8px; }
        .stat-card p  { opacity: 0.9; font-size: 14px; }

        .stat-card.blue   { background: #0ea5e9; }
        .stat-card.green  { background: #16a34a; }
        .stat-card.orange { background: #2563eb; }
        .stat-card.red    { background: #ef4444; }
        .stat-card.purple { background: #7c3aed; }
        .stat-card.yellow { background: #d97706; }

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

        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table thead tr { background: rgba(14,165,233,0.2); }
        table th, table td {
            padding: 12px 15px;
            text-align: right;
            color: #fff;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        table tbody tr:hover { background: rgba(255,255,255,0.05); }
        .table-responsive { overflow-x: auto; }

        .queries-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .query-type-card {
            background: rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border-right: 4px solid #0ea5e9;
        }

        .query-type-card h4 { font-size: 28px; color: #38bdf8; margin-bottom: 8px; }
        .query-type-card p  { font-size: 13px; opacity: 0.8; }

        .no-data {
            text-align: center;
            padding: 30px;
            opacity: 0.6;
            font-size: 14px;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-all      { background: #0ea5e9; color: #fff; }
        .badge-students { background: #16a34a; color: #fff; }
        .badge-advisors { background: #7c3aed; color: #fff; }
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
            <a href="requests.php">طلبات الطلاب</a>
            <a href="reports.php" class="active">التقارير</a>
        </div>
        <div class="sidebar-footer">
            <a href="../logout.php" class="btn-danger">تسجيل خروج</a>
        </div>
    </div>

    <div class="main-content">

        <div class="welcome-box">
            <h2>التقارير والإحصائيات</h2>
            <p>نظرة شاملة على أداء منصة وصل</p>
        </div>

        <!-- إحصائيات عامة -->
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
            <div class="stat-card green">
                <h3><?php echo $answered_queries; ?></h3>
                <p>استفسارات مجابة</p>
            </div>
            <div class="stat-card purple">
                <h3><?php echo $total_announcements; ?></h3>
                <p>إجمالي الإعلانات</p>
            </div>
            <div class="stat-card yellow">
                <h3><?php echo $no_advisor_count; ?></h3>
                <p>طالبات بدون مرشدة</p>
            </div>
        </div>

        <!-- تقرير المرشدات -->
        <div class="section">
            <h3>تقرير المرشدات</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>عدد الطالبات</th>
                            <th>عدد الردود</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($advisor = mysqli_fetch_assoc($advisor_report)): ?>
                        <tr>
                            <td><?php echo $advisor['advisor_id']; ?></td>
                            <td><?php echo $advisor['name']; ?></td>
                            <td><?php echo $advisor['email']; ?></td>
                            <td><strong><?php echo $advisor['student_count']; ?></strong></td>
                            <td><strong><?php echo $advisor['response_count']; ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- أنواع الاستفسارات -->
        <div class="section">
            <h3>أنواع الاستفسارات</h3>
            <div class="queries-grid">
                <?php while($type = mysqli_fetch_assoc($query_types)): ?>
                <div class="query-type-card">
                    <h4><?php echo $type['total']; ?></h4>
                    <p><?php echo $type['type']; ?></p>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- الطالبات بدون مرشدة -->
        <div class="section">
            <h3>الطالبات بدون مرشدة (<?php echo $no_advisor_count; ?>)</h3>
            <?php if($no_advisor_count > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($student = mysqli_fetch_assoc($no_advisor)): ?>
                        <tr>
                            <td><?php echo $student['student_id']; ?></td>
                            <td><?php echo $student['name']; ?></td>
                            <td><?php echo $student['email']; ?></td>
                            <td>
                                <a href="manage_users.php" style="color: #0ea5e9; font-size: 13px;">تعيين مرشدة</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="no-data">جميع الطالبات لديهن مرشدة</div>
            <?php endif; ?>
        </div>

        <!-- آخر الإعلانات -->
        <div class="section">
            <h3>آخر الإعلانات</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>العنوان</th>
                            <th>الفئة</th>
                            <th>الناشر</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($ann = mysqli_fetch_assoc($recent_announcements)): ?>
                        <tr>
                            <td><?php echo $ann['title']; ?></td>
                            <td>
                                <?php
                                $targets = ['all' => 'الجميع', 'students' => 'الطالبات', 'advisors' => 'المرشدات'];
                                $badge   = ['all' => 'badge-all', 'students' => 'badge-students', 'advisors' => 'badge-advisors'];
                                ?>
                                <span class="badge <?php echo $badge[$ann['target']]; ?>">
                                    <?php echo $targets[$ann['target']]; ?>
                                </span>
                            </td>
                            <td><?php echo $ann['admin_name']; ?></td>
                            <td><?php echo date('Y-m-d', strtotime($ann['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</body>
</html>
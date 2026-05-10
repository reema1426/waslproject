<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "advisor"){
    header("location: ../login.php?type=advisor");
    exit;
}

require_once "../config/database.php";

$advisor_id = $_SESSION["id"];

$ratings = mysqli_query($conn, "SELECT ar.*, s.name as student_name 
    FROM advisor_ratings ar 
    JOIN students s ON ar.student_id = s.student_id 
    WHERE ar.advisor_id = '$advisor_id' 
    ORDER BY ar.created_at DESC");

$stats   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as average, COUNT(*) as total 
    FROM advisor_ratings WHERE advisor_id = '$advisor_id'"));
$average = $stats['average'] ? round($stats['average'], 1) : 0;
$total   = $stats['total'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقييماتي - منصة وصل</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { display: flex; flex-direction: column; min-height: 100vh; }

        .navbar {
            background: rgba(0,0,0,0.35);
            backdrop-filter: blur(12px);
            padding: 14px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar h1 { color: #38bdf8; font-size: 20px; }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .nav-links a {
            color: #fff;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 14px;
            transition: 0.3s;
            opacity: 0.85;
        }

        .nav-links a:hover  { background: rgba(255,255,255,0.1); opacity: 1; }
        .nav-links a.active { background: #0ea5e9; opacity: 1; }

        .nav-links a.logout {
            margin-right: auto;       
            background: #ef4444;
            opacity: 1;
        }
        .nav-links a.logout:hover { background: #dc2626; }

        .navbar-logo {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 3px 8px rgba(0,0,0,0.3);
        }

        main.container {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto;
            flex: 1;
        }

        .welcome-box {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            text-align: center;
        }

        .welcome-box h2 { font-size: 22px; margin-bottom: 10px; }

        .rating-avg {
            font-size: 56px;
            margin: 15px 0 5px;
        }

        .rating-number {
            font-size: 38px;
            font-weight: 700;
            color: #38bdf8;
            margin-bottom: 8px;
        }

        .welcome-box p { opacity: 0.8; font-size: 14px; }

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

        .response-item {
            background: rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 15px;
            border-right: 4px solid #0ea5e9;
        }

        .response-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .response-header span { color: #fff; }
        .response-header .date { opacity: 0.6; font-size: 13px; }

        .response-content {
            background: rgba(255,255,255,0.05);
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.7;
            margin-top: 10px;
            color: #fff;
            opacity: 0.9;
        }

        .no-data {
            text-align: center;
            padding: 50px;
            opacity: 0.6;
            font-size: 15px;
        }

        footer {
            text-align: center;
            padding: 15px;
            color: #fff;
            opacity: 0.5;
            font-size: 13px;
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <h1>منصة وصل</h1>
        <div class="nav-links">
            <a href="dashboard.php">الرئيسية</a>
            <a href="all_queries.php">الاستفسارات</a>
            <a href="my_students.php">طالباتي</a>
            <a href="sections.php">الشعب</a>
            <a href="notifications.php">إشعارات</a>
            <a href="my_ratings.php" class="active">تقييماتي</a>
            <a href="../logout.php" class="logout">تسجيل خروج</a>
        </div>
        <img src="../logo.jpeg" class="navbar-logo" alt="وصل">
    </nav>

    <main class="container">

        <div class="welcome-box">
            <h2>تقييمي الإجمالي</h2>
            <div class="rating-avg"><?php echo str_repeat('⭐', round($average)); ?></div>
            <div class="rating-number"><?php echo $average; ?> / 5</div>
            <p>بناءً على <?php echo $total; ?> تقييم</p>
        </div>

        <div class="section">
            <h3>التقييمات من الطالبات</h3>

            <?php if(mysqli_num_rows($ratings) > 0): ?>
                <?php while($rating = mysqli_fetch_assoc($ratings)): ?>
                <div class="response-item">
                    <div class="response-header">
                        <span>
                            <strong><?php echo $rating['student_name']; ?></strong>
                             <?php echo str_repeat('⭐', $rating['rating']); ?>
                        </span>
                        <span class="date"><?php echo date('Y-m-d', strtotime($rating['created_at'])); ?></span>
                    </div>
                    <?php if(!empty($rating['comment'])): ?>
                        <div class="response-content">
                            "<?php echo nl2br(htmlspecialchars($rating['comment'])); ?>"
                        </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">لا توجد تقييمات بعد</div>
            <?php endif; ?>
        </div>

    </main>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

</body>
</html>
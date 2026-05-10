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

$sql_advisor = "SELECT a.advisor_id, a.name, a.email 
                FROM students s 
                JOIN advisors a ON s.advisor_id = a.advisor_id 
                WHERE s.student_id = '$student_id'";
$result_advisor = mysqli_query($conn, $sql_advisor);

if(mysqli_num_rows($result_advisor) == 0){
    $error   = "لم يتم تعيين مرشدة لك بعد.";
    $advisor = null;
} else {
    $advisor    = mysqli_fetch_assoc($result_advisor);
    $advisor_id = $advisor['advisor_id'];

    $sql_check      = "SELECT * FROM advisor_ratings WHERE student_id = '$student_id' AND advisor_id = '$advisor_id'";
    $existing_rating = mysqli_query($conn, $sql_check);
    $has_rated      = mysqli_num_rows($existing_rating) > 0;

    if($has_rated){
        $current_rating = mysqli_fetch_assoc($existing_rating);
    }
}

if($_SERVER["REQUEST_METHOD"] == "POST" && $advisor){
    $rating     = intval($_POST['rating']);
    $advisor_id = $advisor['advisor_id'];

    if($has_rated){
        $sql = "UPDATE advisor_ratings SET rating = $rating 
                WHERE student_id = '$student_id' AND advisor_id = '$advisor_id'";
    } else {
        $sql = "INSERT INTO advisor_ratings (student_id, advisor_id, rating) 
                VALUES ('$student_id', '$advisor_id', $rating)";
    }

    if(mysqli_query($conn, $sql)){
        $success  = "تم حفظ التقييم بنجاح! شكراً لك";
        $has_rated = true;
        $existing_rating = mysqli_query($conn, $sql_check);
        $current_rating  = mysqli_fetch_assoc($existing_rating);
    } else {
        $error = "حدث خطأ!";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقييم المرشدة - منصة وصل</title>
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
            font-weight: 600; transition: 0.3s;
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
            text-align: center;
        }
        .alert-success { background: rgba(34,197,94,0.15); border: 1px solid rgba(34,197,94,0.4); color: #86efac; }
        .alert-error   { background: rgba(239,68,68,0.15);  border: 1px solid rgba(239,68,68,0.4);  color: #fca5a5; }

        .advisor-avatar {
            width: 72px; height: 72px;
            border-radius: 50%;
            background: #0ea5e9;
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; font-weight: 700;
            margin: 0 auto 12px;
            color: #fff;
        }

        .current-rating-box {
            background: rgba(14,165,233,0.15);
            border: 1px solid rgba(14,165,233,0.3);
            border-radius: 12px;
            padding: 18px;
            text-align: center;
            margin: 20px 0;
        }
        .current-rating-box .stars-display {
            font-size: 30px;
            letter-spacing: 4px;
            margin-bottom: 6px;
        }
        .current-rating-box strong { color: #38bdf8; font-size: 14px; }

        .rating-stars {
            display: flex;
            justify-content: center;
            gap: 14px;
            margin-bottom: 30px;
        }
        .star-input { display: none; }
        .star-label {
            font-size: 42px;
            cursor: pointer;
            opacity: 0.3;
            transition: 0.2s;
            filter: grayscale(1);
        }
        .star-label::before { content: '★'; }
        .star-label.active  { opacity: 1; filter: none; transform: scale(1.25); }

        .btn-primary {
            background: #0ea5e9; color: #fff;
            padding: 13px 50px; border-radius: 12px;
            border: none; cursor: pointer;
            font-size: 15px; font-weight: 600;
            transition: 0.3s; display: block; margin: 0 auto;
        }
        .btn-primary:hover { background: #0284c7; transform: translateY(-1px); }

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
            <a href="notifications.php">الإشعارات</a>
            <a href="rate_advisor.php" class="active">تقييم المرشدة</a>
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

        <?php if($advisor): ?>
        <div class="section">
            <h3>تقييم المرشدة الأكاديمية</h3>

            <div style="text-align:center; margin-bottom:20px;">
                <div class="advisor-avatar">
                    <?php echo mb_substr($advisor['name'], 0, 2); ?>
                </div>
                <h3 style="color:#fff; font-size:18px; margin-bottom:4px;">
                    <?php echo $advisor['name']; ?>
                </h3>
                <p style="color:rgba(255,255,255,0.6); font-size:13px;">
                    <?php echo $advisor['email']; ?>
                </p>
            </div>

            <?php if($has_rated): ?>
            <div class="current-rating-box">
                <div class="stars-display">
                    <?php echo str_repeat('★', $current_rating['rating']) . str_repeat('☆', 5 - $current_rating['rating']); ?>
                </div>
                <strong>تقييمك الحالي: <?php echo $current_rating['rating']; ?> / 5</strong>
            </div>
            <?php endif; ?>

            <form method="post" action="">
                <div style="text-align:center; margin:30px 0 10px;">
                    <p style="color:rgba(255,255,255,0.85); font-size:15px; font-weight:600; margin-bottom:20px;">
                        تقييمك:
                    </p>
                    <div class="rating-stars">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <input type="radio" name="rating" value="<?php echo $i; ?>"
                                   id="star<?php echo $i; ?>" class="star-input"
                                   <?php echo ($has_rated && $current_rating['rating'] == $i) ? 'checked' : ''; ?>
                                   required>
                            <label for="star<?php echo $i; ?>" class="star-label"
                                   data-rating="<?php echo $i; ?>"></label>
                        <?php endfor; ?>
                    </div>
                </div>

                <button type="submit" class="btn-primary">
                    <?php echo $has_rated ? 'تحديث التقييم' : 'إرسال التقييم'; ?>
                </button>
            </form>
        </div>
        <?php endif; ?>

    </div>

    <footer>
        <p>منصة وصل © 2026</p>
    </footer>

    <script>
        const labels  = document.querySelectorAll('.star-label');
        const inputs  = document.querySelectorAll('.star-input');

        updateStars();

        labels.forEach((lbl, idx) => {
            lbl.addEventListener('click', () => {
                inputs[idx].checked = true;
                updateStars();
            });
            lbl.addEventListener('mouseenter', () => highlightStars(idx + 1));
            lbl.addEventListener('mouseleave', updateStars);
        });

        function updateStars() {
            let selected = 0;
            inputs.forEach((inp, i) => { if(inp.checked) selected = i + 1; });
            labels.forEach((lbl, i) => {
                lbl.classList.toggle('active', i < selected);
                if(i >= selected){ lbl.style.opacity='0.3'; lbl.style.filter='grayscale(1)'; lbl.style.transform='scale(1)'; }
                else{ lbl.style.opacity='1'; lbl.style.filter='none'; lbl.style.transform='scale(1.25)'; }
            });
        }

        function highlightStars(n) {
            labels.forEach((lbl, i) => {
                if(i < n){ lbl.style.opacity='0.85'; lbl.style.filter='none'; lbl.style.transform='scale(1.15)'; }
                else{ lbl.style.opacity='0.3'; lbl.style.filter='grayscale(1)'; lbl.style.transform='scale(1)'; }
            });
        }
    </script>

</body>
</html>
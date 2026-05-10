<<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["type"] != "student"){
    header("location: ../login.php?type=student");
    exit;
}

require_once "../config/database.php";

$student_id   = $_SESSION["id"];
$student_name = $_SESSION["name"];
$message = "";
$error   = "";

$sql_settings = "SELECT * FROM system_settings WHERE setting_key LIKE 'student_schedule%'";
$settings_result = mysqli_query($conn, $sql_settings);
$settings = [];
while($row = mysqli_fetch_assoc($settings_result)){
    $settings[$row['setting_key']] = $row['setting_value'];
}

$is_enabled = isset($settings['student_schedule_enabled']) && $settings['student_schedule_enabled'] == 1;
$start      = $settings['student_schedule_start'] ?? null;
$end        = $settings['student_schedule_end']   ?? null;
$now        = date('Y-m-d H:i:s');
$can_edit   = $is_enabled && $start && $end && ($now >= $start && $now <= $end);

if(isset($_POST['action']) && $_POST['action'] == 'add_course'){
    $course_id = mysqli_real_escape_string($conn, $_POST['new_course_id']);
    $check = mysqli_query($conn, "SELECT * FROM student_courses WHERE student_id = '$student_id' AND course_id = '$course_id'");
    if(mysqli_num_rows($check) > 0){
        $error = "أنتِ مسجلة في هذا المقرر مسبقاً!";
    } else {
        if(mysqli_query($conn, "INSERT INTO student_courses (student_id, course_id, status) VALUES ('$student_id', '$course_id', 'enrolled')")){
            $message = "تم إضافة المقرر بنجاح!";
        } else {
            $error = "حدث خطأ في الإضافة!";
        }
    }
}

if(isset($_POST['action']) && $_POST['action'] == 'remove_course'){
    $course_id = mysqli_real_escape_string($conn, $_POST['remove_course_id']);
    mysqli_query($conn, "DELETE FROM student_courses WHERE student_id = '$student_id' AND course_id = '$course_id'");
    mysqli_query($conn, "DELETE FROM student_schedule WHERE student_id = '$student_id' AND course_id = '$course_id'");
    $message = "تم حذف المقرر من قائمتك.";
}

if(isset($_POST['action']) && $_POST['action'] == 'save_schedule' && $can_edit){
    mysqli_query($conn, "DELETE FROM student_schedule WHERE student_id = '$student_id'");
    if(isset($_POST['schedule']) && is_array($_POST['schedule'])){
        foreach($_POST['schedule'] as $slot){
            $day       = mysqli_real_escape_string($conn, $slot['day']);
            $time      = mysqli_real_escape_string($conn, $slot['time']);
            $course_id = mysqli_real_escape_string($conn, $slot['course']);
            mysqli_query($conn, "INSERT INTO student_schedule (student_id, day_name, time_slot, course_id) VALUES ('$student_id', '$day', '$time', '$course_id')");
        }
        $message = "تم حفظ جدولك بنجاح!";
    }
}

$schedule_result = mysqli_query($conn,
    "SELECT ss.*, c.course_code, c.course_name 
     FROM student_schedule ss 
     JOIN courses c ON CAST(ss.course_id AS CHAR) = CAST(c.course_id AS CHAR)
     WHERE ss.student_id = '$student_id'");
$schedule = [];
while($row = mysqli_fetch_assoc($schedule_result)){
    $schedule[$row['day_name']][$row['time_slot']] = [
        'course_code' => $row['course_code'],
        'course_name' => $row['course_name'],
        'course_id'   => $row['course_id']
    ];
}

$all_courses = mysqli_query($conn, "SELECT * FROM courses ORDER BY course_code");
$days  = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس'];
$times = ['7:30-9:10','7:30-8:20','8:30-9:20','9:30-11:10','9:30-10:20','10:30-11:20','11:30-1:10','11:30-12:20','12:30-1:20','1:30-3:10'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جدولي الدراسي - منصة وصل</title>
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
            display: block; padding: 12px 15px; color: #fff;
            text-decoration: none; border-radius: 10px;
            margin-bottom: 5px; font-size: 14px; transition: 0.3s; opacity: 0.85;
        }

        .sidebar-menu a:hover  { background: rgba(255,255,255,0.1); opacity: 1; }
        .sidebar-menu a.active { background: #0ea5e9; opacity: 1; }

        .sidebar-footer {
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .btn-danger {
            background: #ef4444; color: #fff; padding: 10px;
            border-radius: 10px; text-align: center; display: block;
            text-decoration: none; font-size: 14px; transition: 0.3s;
        }

        .btn-danger:hover { background: #dc2626; }

        .main-content { flex: 1; padding: 30px; overflow-y: auto; min-width: 0; }

        .welcome-box {
            background: rgba(255,255,255,0.08); backdrop-filter: blur(12px);
            padding: 20px 25px; border-radius: 15px; margin-bottom: 25px;
        }

        .welcome-box h2 { font-size: 22px; color: #38bdf8; margin-bottom: 5px; }
        .welcome-box p  { color: #fff; opacity: 0.7; font-size: 14px; }

        .alert-warning {
            background: rgba(245,158,11,0.2); border: 1px solid #f59e0b;
            color: #fbbf24; padding: 12px 18px; border-radius: 10px;
            margin-top: 15px; font-size: 14px; line-height: 1.7;
        }

        .alert-success {
            background: rgba(34,197,94,0.15); border: 1px solid rgba(34,197,94,0.4);
            color: #86efac; padding: 12px 18px; border-radius: 10px;
            margin-bottom: 20px; font-size: 14px;
        }

        .alert-error {
            background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.4);
            color: #fca5a5; padding: 12px 18px; border-radius: 10px;
            margin-bottom: 20px; font-size: 14px;
        }

        .section {
            background: rgba(255,255,255,0.08); backdrop-filter: blur(12px);
            padding: 22px 25px; border-radius: 15px; margin-bottom: 25px;
        }

        .section h3 { font-size: 18px; color: #38bdf8; margin-bottom: 18px; }

        .add-course-form { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }

        .add-course-form select {
            flex: 1; min-width: 220px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px; padding: 11px 14px;
            color: #fff; font-size: 14px; font-family: inherit;
            outline: none; transition: 0.3s;
        }

        .add-course-form select:focus { border-color: #38bdf8; }
        .add-course-form select option { background: #1e3a5f; color: #fff; }

        .btn-add {
            background: #22c55e; color: #fff; padding: 11px 28px;
            border-radius: 10px; border: none; cursor: pointer;
            font-size: 14px; font-weight: 600; font-family: inherit; transition: 0.3s;
        }

        .btn-add:hover { background: #16a34a; transform: translateY(-1px); }

        .enrolled-list { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }

        .enrolled-tag {
            background: rgba(14,165,233,0.15); border: 1px solid rgba(14,165,233,0.35);
            border-radius: 20px; padding: 6px 14px; color: #7dd3fc; font-size: 13px;
            display: flex; align-items: center; gap: 8px;
        }

        .enrolled-tag .remove-course {
            background: rgba(239,68,68,0.3); border: none; cursor: pointer;
            color: #fca5a5; border-radius: 50%; width: 18px; height: 18px;
            font-size: 12px; display: flex; align-items: center; justify-content: center;
            transition: 0.2s; padding: 0;
        }

        .enrolled-tag .remove-course:hover { background: #ef4444; color: #fff; }

        .schedule-container {
            display: grid; grid-template-columns: 230px 1fr;
            gap: 20px; margin-bottom: 25px;
        }

        .courses-list {
            background: rgba(255,255,255,0.08); backdrop-filter: blur(12px);
            padding: 20px; border-radius: 15px;
            max-height: 600px; overflow-y: auto;
        }

        .courses-list h4 { color: #38bdf8; font-size: 15px; margin-bottom: 10px; }
        .courses-list p  { font-size: 12px; color: rgba(255,255,255,0.55); margin-bottom: 15px; }

        .course-item {
            background: rgba(14,165,233,0.2); padding: 12px; margin-bottom: 10px;
            border-radius: 10px; cursor: grab;
            border: 1px solid rgba(14,165,233,0.5);
            transition: 0.3s; color: #fff; font-size: 13px;
            user-select: none;
        }

        .course-item:hover { background: rgba(14,165,233,0.4); transform: scale(1.03); }
        .course-item:active { cursor: grabbing; }
        .course-item strong { color: #38bdf8; }

        .schedule-grid {
            background: rgba(255,255,255,0.08); backdrop-filter: blur(12px);
            padding: 20px; border-radius: 15px; overflow-x: auto;
        }

        .schedule-table { width: 100%; border-collapse: collapse; font-size: 13px; color: #fff; }

        .schedule-table th {
            background: rgba(14,165,233,0.25); padding: 12px 10px;
            border: 1px solid rgba(255,255,255,0.08);
            color: #38bdf8; font-weight: 600; text-align: center;
        }

        .schedule-table td {
            background: rgba(255,255,255,0.04); padding: 6px;
            border: 1px solid rgba(255,255,255,0.07);
            min-height: 70px; min-width: 110px; height: 70px;
            vertical-align: top; position: relative;
        }

        .schedule-table td.time-col {
            background: rgba(14,165,233,0.15); font-weight: 600;
            color: #38bdf8; text-align: center; font-size: 12px;
            vertical-align: middle;
        }

        .schedule-cell { border: 1px dashed rgba(14,165,233,0.35) !important; }
        .schedule-cell.drag-over { background: rgba(14,165,233,0.25) !important; border-color: #0ea5e9 !important; }

        .schedule-slot {
            background: rgba(14,165,233,0.35); padding: 8px 10px;
            border-radius: 8px; border-right: 3px solid #0ea5e9;
            position: relative; font-size: 12px; color: #fff; height: 100%;
        }

        .schedule-slot .remove-btn {
            position: absolute; top: 3px; left: 3px;
            background: #ef4444; color: #fff; border: none;
            border-radius: 50%; width: 18px; height: 18px;
            cursor: pointer; font-size: 11px; display: none;
            line-height: 18px; text-align: center; padding: 0;
        }

        .schedule-slot:hover .remove-btn { display: block; }

        .btn-save {
            display: inline-block; background: #0ea5e9; color: #fff;
            padding: 13px 50px; border: none; border-radius: 12px;
            font-size: 15px; font-weight: 600; cursor: pointer;
            transition: 0.3s; font-family: inherit;
        }

        .btn-save:hover { background: #0284c7; transform: translateY(-2px); }

        footer {
            text-align: center; padding: 15px;
            color: #fff; opacity: 0.6; font-size: 13px;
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
            <a href="my_schedule.php" class="active">جدولي</a>
            <a href="submit_request.php">طلب حذف/معادلة</a>
            <a href="notifications.php">الإشعارات</a>
            <a href="rate_advisor.php">تقييم المرشدة</a>
        </div>
        <div class="sidebar-footer">
            <a href="../logout.php" class="btn-danger">تسجيل خروج</a>
        </div>
    </div>

    <div class="main-content">

        <div class="welcome-box">
            <h2>جدولي الدراسي</h2>
            <p>رتبي جدولك الأسبوعي بالسحب والإفلات</p>
            <?php if(!$can_edit): ?>
                <div class="alert-warning">
                    فترة تعديل الجدول غير متاحة حالياً
                    <?php if($start && $end): ?>
                    <br><small>الفترة المتاحة: من <?php echo date('Y-m-d', strtotime($start)); ?> إلى <?php echo date('Y-m-d', strtotime($end)); ?></small>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if($message): ?>
            <div class="alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>إضافة مقرر للجدول</h3>
            <form method="post">
                <input type="hidden" name="action" value="add_course">
                <div class="add-course-form">
                    <select name="new_course_id" required>
                        <option value="">اختاري المقرر</option>
                        <?php while($c = mysqli_fetch_assoc($all_courses)): ?>
                            <option value="<?php echo $c['course_id']; ?>">
                                <?php echo $c['course_code'] . ' - ' . $c['course_name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit" class="btn-add">إضافة المقرر</button>
                </div>
            </form>

            <div class="enrolled-list">
                <?php
                $courses_display = mysqli_query($conn,
                    "SELECT DISTINCT c.* FROM student_courses sc 
                     JOIN courses c ON sc.course_id = c.course_id 
                     WHERE sc.student_id = '$student_id' AND sc.status = 'enrolled'");
                while($c = mysqli_fetch_assoc($courses_display)):
                ?>
                    <div class="enrolled-tag">
                        <span><?php echo $c['course_code']; ?> - <?php echo $c['course_name']; ?></span>
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="action" value="remove_course">
                            <input type="hidden" name="remove_course_id" value="<?php echo $c['course_id']; ?>">
                            <button type="submit" class="remove-course"
                                    onclick="return confirm('حذف هذا المقرر من قائمتك؟')">×</button>
                        </form>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <form method="post" id="scheduleForm">
            <input type="hidden" name="action" value="save_schedule">
            <div class="schedule-container">

                <div class="courses-list">
                    <h4>المقررات المسجلة</h4>
                    <p>اسحبي المقرر وأفلتيه في الجدول</p>
                    <?php
                    $courses_drag = mysqli_query($conn,
                        "SELECT DISTINCT c.* FROM student_courses sc 
                         JOIN courses c ON sc.course_id = c.course_id 
                         WHERE sc.student_id = '$student_id' AND sc.status = 'enrolled'");
                    while($course = mysqli_fetch_assoc($courses_drag)):
                    ?>
                        <div class="course-item"
                             draggable="true"
                             data-course-id="<?php echo $course['course_id']; ?>"
                             data-course-code="<?php echo $course['course_code']; ?>"
                             data-course-name="<?php echo $course['course_name']; ?>">
                            <strong><?php echo $course['course_code']; ?></strong>
                            <div style="margin-top:4px; opacity:0.85;"><?php echo $course['course_name']; ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <div class="schedule-grid">
                    <table class="schedule-table">
                        <thead>
                            <tr>
                                <th>الوقت</th>
                                <?php foreach($days as $day): ?>
                                    <th><?php echo $day; ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($times as $time): ?>
                                <tr>
                                    <td class="time-col"><?php echo $time; ?></td>
                                    <?php foreach($days as $day): ?>
                                        <td class="schedule-cell"
                                            data-day="<?php echo $day; ?>"
                                            data-time="<?php echo $time; ?>">
                                            <?php if(isset($schedule[$day][$time])): ?>
                                                <div class="schedule-slot">
                                                    <button type="button" class="remove-btn" onclick="removeSlot(this)">×</button>
                                                    <strong><?php echo $schedule[$day][$time]['course_code']; ?></strong>
                                                    <div style="margin-top:3px; opacity:0.8;">
                                                        <?php echo mb_substr($schedule[$day][$time]['course_name'], 0, 20); ?>
                                                    </div>
                                                    <input type="hidden" name="schedule[][day]"    value="<?php echo $day; ?>">
                                                    <input type="hidden" name="schedule[][time]"   value="<?php echo $time; ?>">
                                                    <input type="hidden" name="schedule[][course]" value="<?php echo $schedule[$day][$time]['course_id']; ?>">
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>

            <?php if($can_edit): ?>
                <div style="text-align:center; margin-bottom:30px;">
                    <button type="submit" class="btn-save">حفظ الجدول</button>
                </div>
            <?php endif; ?>
        </form>

        <footer><p>منصة وصل © 2026</p></footer>
    </div>

    <script>
        let draggedCourse = null;
        const canEdit = <?php echo $can_edit ? 'true' : 'false'; ?>;

        document.querySelectorAll('.course-item').forEach(item => {
            item.addEventListener('dragstart', function(e) {
                if(!canEdit){ e.preventDefault(); return; }
                draggedCourse = {
                    id:   this.dataset.courseId,
                    code: this.dataset.courseCode,
                    name: this.dataset.courseName
                };
                this.style.opacity = '0.5';
                e.dataTransfer.effectAllowed = 'copy';
            });

            item.addEventListener('dragend', function() {
                this.style.opacity = '1';
            });
        });

        document.querySelectorAll('.schedule-cell').forEach(cell => {
            cell.addEventListener('dragover', function(e) {
                if(!canEdit) return;
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
                this.classList.add('drag-over');
            });

            cell.addEventListener('dragenter', function(e) {
                if(!canEdit) return;
                e.preventDefault();
                this.classList.add('drag-over');
            });

            cell.addEventListener('dragleave', function() {
                this.classList.remove('drag-over');
            });

            cell.addEventListener('drop', function(e) {
                if(!canEdit) return;
                e.preventDefault();
                e.stopPropagation();
                this.classList.remove('drag-over');

                if(!draggedCourse) return;

                if(this.querySelector('.schedule-slot')){
                    if(!confirm('هل تريدين استبدال المقرر الموجود؟')) return;
                }

                const day  = this.dataset.day;
                const time = this.dataset.time;

                this.innerHTML = `
                    <div class="schedule-slot">
                        <button type="button" class="remove-btn" onclick="removeSlot(this)">×</button>
                        <strong>${draggedCourse.code}</strong>
                        <div style="margin-top:3px; opacity:0.8;">${draggedCourse.name.substring(0,20)}</div>
                        <input type="hidden" name="schedule[][day]"    value="${day}">
                        <input type="hidden" name="schedule[][time]"   value="${time}">
                        <input type="hidden" name="schedule[][course]" value="${draggedCourse.id}">
                    </div>`;

                draggedCourse = null;
            });
        });

        function removeSlot(btn){
            if(!canEdit) return;
            if(confirm('حذف هذا المقرر من الجدول؟')){
                btn.closest('.schedule-cell').innerHTML = '';
            }
        }
    </script>

</body>
</html>
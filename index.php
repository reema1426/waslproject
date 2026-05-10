<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة وصل - الإرشاد الأكاديمي</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #3b5998, #0f172a, #1e3a8a);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: rgba(0,0,0,0.3);
            backdrop-filter: blur(12px);
            padding: 20px 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }

        header img.logo {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            margin: 0;
        }

        header div {
            text-align: right;
        }

        header div h1 {
            font-size: 26px;
            color: #38bdf8;
            margin-bottom: 4px;
        }

        header div p {
            font-size: 14px;
            opacity: 0.85;
            color: #fff;
        }

        main.container {
            flex: 1;
            width: 90%;
            max-width: 1150px;
            margin: 40px auto;
        }

        .hero {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            padding: 50px 40px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 40px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }

        .hero h2 {
            font-size: 30px;
            margin-bottom: 12px;
            color: #fff;
            font-weight: 700;
        }

        .hero p {
            opacity: 0.9;
            margin-bottom: 8px;
            color: #fff;
            font-size: 15px;
        }

        .buttons {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .btn {
            display: inline-block;
            padding: 13px 28px;
            border-radius: 12px;
            text-decoration: none;
            transition: 0.3s;
            font-size: 15px;
            font-weight: 600;
        }

        .btn-primary { background: #0ea5e9; color: #fff; }
        .btn-primary:hover { background: #38bdf8; transform: translateY(-2px); }

        .btn-secondary { background: #1e3a8a; color: #fff; }
        .btn-secondary:hover { background: #2563eb; transform: translateY(-2px); }

        .features {
            text-align: center;
            margin-bottom: 40px;
        }

        .features h3 {
            font-size: 22px;
            margin-bottom: 25px;
            color: #fff;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .feature-card {
            background: rgba(255,255,255,0.1);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            transition: 0.3s;
        }

        .feature-card:hover { transform: translateY(-6px); }

        .feature-card h4 {
            color: #38bdf8;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .feature-card p {
            color: #fff;
            opacity: 0.85;
            font-size: 14px;
            line-height: 1.7;
        }

        footer.main-footer {
            background: #1e3a8a;
            color: #fff;
            padding: 40px 30px 20px;
            margin-top: auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            max-width: 1150px;
            margin: 0 auto 30px;
            text-align: right;
        }

        .footer-grid h4 {
            color: #38bdf8;
            margin-bottom: 15px;
            font-size: 17px;
        }

        .footer-grid p, .footer-grid a {
            font-size: 14px;
            line-height: 1.9;
            opacity: 0.9;
            color: #fff;
            text-decoration: none;
        }

        .footer-grid ul {
            list-style: none;
            padding: 0;
        }

        .footer-grid ul li { margin-bottom: 8px; }
        .footer-grid ul li a:hover { opacity: 1; text-decoration: underline; }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.2);
            padding-top: 20px;
            text-align: center;
            font-size: 13px;
            opacity: 0.85;
        }
    </style>
</head>
<body>

    <header>
        <div>
            <h1>منصة وصل</h1>
            <p>للإرشاد الأكاديمي - نربطك بمرشدتك في أي وقت ومن أي مكان</p>
        </div>
        <img src="logo.jpeg" class="logo" alt="شعار وصل">
    </header>

    <main class="container">
        <section class="hero">
            <h2>مرحباً بك في منصة وصل</h2>
            <p>منصة إلكترونية لتسهيل التواصل بين الطالبات والمرشدات الأكاديميات</p>
            <p>انطلقي نحو النجاح مع إرشاد أكاديمي متاح على مدار الساعة</p>
            <div class="buttons">
                <a href="login.php?type=student" class="btn btn-primary">تسجيل دخول طالبة</a>
                <a href="login.php?type=advisor" class="btn btn-secondary">تسجيل دخول مرشدة</a>
                <a href="login.php?type=admin" class="btn btn-secondary">الإدارة</a>
            </div>
        </section>

        <section class="features">
            <h3>مميزات منصة وصل</h3>
            <div class="feature-grid">
                <div class="feature-card">
                    <h4>إرسال فوري</h4>
                    <p>أرسلي استفساراتك الأكاديمية بسهولة واحصلي على رد سريع</p>
                </div>
                <div class="feature-card">
                    <h4>متابعة ذكية</h4>
                    <p>تابعي حالة استفساراتك بشكل منظم مع إشعارات فورية</p>
                </div>
                <div class="feature-card">
                    <h4>تواصل مستمر</h4>
                    <p>تواصلي مع مرشدتك الأكاديمية عبر منصة آمنة ومتاحة 24/7</p>
                </div>
                <div class="feature-card">
                    <h4>حماية متقدمة</h4>
                    <p>نحمي بياناتك وخصوصيتك بأعلى معايير الأمان</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="main-footer">
        <div class="footer-grid">
            <div>
                <h4>منصة وصل</h4>
                <p>منصة إلكترونية متطورة للإرشاد الأكاديمي تربط الطالبات بمرشداتهن في أي وقت ومن أي مكان</p>
            </div>
            <div>
                <h4>روابط سريعة</h4>
                <ul>
                    <li><a href="index.php">الرئيسية</a></li>
                    <li><a href="login.php?type=student">تسجيل دخول طالبة</a></li>
                    <li><a href="login.php?type=advisor">تسجيل دخول مرشدة</a></li>
                    <li><a href="register.php?type=student">إنشاء حساب</a></li>
                </ul>
            </div>
            <div>
                <h4>تواصل معنا</h4>
                <p><strong>البريد الإلكتروني:</strong><br>Waslsport@outlook.com</p>
                <p><strong>الهاتف:</strong><br>920012345</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>منصة وصل © 2026 - المؤسسة العامة للتدريب التقني والمهني</p>
            <p style="margin-top:6px; opacity:0.7;">نبحر معاً نحو التميز الأكاديمي</p>
        </div>
    </footer>

</body>
</html>
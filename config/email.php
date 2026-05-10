<?php

function send_verification_email($to, $token)
{
    $subject = "تفعيل الحساب - منصة وصل";

    $verification_link = "http://localhost/wasl/verify.php?token=" . $token;

    $message = "
    <html>
    <head>
        <title>تفعيل الحساب</title>
    </head>
    <body>
        <h2>مرحبًا بك في منصة وصل </h2>
        
        <p>اضغطي على الرابط التالي لتفعيل حسابك:</p>

        <a href='$verification_link'>
            تفعيل الحساب
        </a>
    </body>
    </html>
    ";

    $headers  = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Waslsport@outlook.com" . "\r\n";

    @mail($to, $subject, $message, $headers);

    return true;
}

?>
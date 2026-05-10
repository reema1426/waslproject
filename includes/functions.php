<?php

function generate_token($length = 50) {
    return bin2hex(random_bytes($length));
}

function generate_student_id($conn) {
    $year = date('Y');
    $sql = "SELECT student_id FROM students WHERE student_id LIKE 'S$year%' ORDER BY student_id DESC LIMIT 1";
    $result = mysqli_query($conn, $sql);
    
    if(mysqli_num_rows($result) > 0) {
        $last_id = mysqli_fetch_assoc($result)['student_id'];
        $number = intval(substr($last_id, 5)) + 1;
    } else {
        $number = 1;
    }
    
    return 'S' . $year . str_pad($number, 3, '0', STR_PAD_LEFT);
}

function generate_advisor_id($conn) {
    $year = date('Y');
    $sql = "SELECT advisor_id FROM advisors WHERE advisor_id LIKE 'A$year%' ORDER BY advisor_id DESC LIMIT 1";
    $result = mysqli_query($conn, $sql);
    
    if(mysqli_num_rows($result) > 0) {
        $last_id = mysqli_fetch_assoc($result)['advisor_id'];
        $number = intval(substr($last_id, 5)) + 1;
    } else {
        $number = 1;
    }
    
    return 'A' . $year . str_pad($number, 3, '0', STR_PAD_LEFT);
}

function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}


function is_strong_password($password) {
   
    return strlen($password) >= 6;
}

function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function show_success($message) {
    return '<div class="alert alert-success">' . $message . '</div>';
}

function show_error($message) {
    return '<div class="alert alert-error">' . $message . '</div>';
}

function check_login($required_type = null) {
    if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        return false;
    }
    
    if($required_type !== null && $_SESSION["type"] !== $required_type) {
        return false;
    }
    
    return true;
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function days_until($date) {
    $now = new DateTime();
    $target = new DateTime($date);
    $diff = $now->diff($target);
    return $diff->days;
}
?>
<?php
session_start();
$host = 'localhost';
$dbname = 'taskmaster';
$username = 'root';
$password = '';
$conn = mysqli_connect($host, $username, $password, $dbname);
if (!$conn) die("Erreur MySQL : " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8mb4");

$cookie_name = "taskmaster_guest";
if (!isset($_COOKIE[$cookie_name])) {
    $token = bin2hex(random_bytes(32));
    setcookie($cookie_name, $token, time() + (30 * 24 * 60 * 60), "/");
    $_COOKIE[$cookie_name] = $token;
}
$_SESSION['guest_token'] = $_COOKIE[$cookie_name];

function owner_where_clause(&$params, &$types) {
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0) {
        $types .= "i";
        $params[] = (int)$_SESSION['user_id'];
        return " user_id = ? ";
    } else {
        $types .= "s";
        $params[] = $_SESSION['guest_token'];
        return " session_token = ? ";
    }
}
?>
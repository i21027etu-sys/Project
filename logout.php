<?php
require 'config.php';

unset($_SESSION['user_id']);
unset($_SESSION['username']);
session_regenerate_id(true);
header("Location: index.php");
exit();
?>
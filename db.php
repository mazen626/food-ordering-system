<?php
$db_host = "your_host_here";
$db_user = "your_username_here";
$db_pass = "your_password_here";
$db_name = "your_database_name_here";

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

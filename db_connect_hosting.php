<?php
$servername = "sql304.infinityfree.com";
$username = "if0_43662881";
$password = "YOUR_VPANEL_PASSWORD";
$database = "if0_43662881_grants_application_system";

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    http_response_code(500);
    exit("Database connection error. Please try again later.");
}

mysqli_set_charset($conn, "utf8mb4");
?>
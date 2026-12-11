
<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "grants_application_system";

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die("Local database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>

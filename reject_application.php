
<?php
session_start();
require_once("db_connect.php");

// 1. Confirm that the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. Restrict rejection to Administrators
if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== "Administrator"
) {
    die("Access Denied. Only Administrators can reject grant applications.");
}

// 3. Validate the application ID
if (
    !isset($_GET['id']) ||
    !ctype_digit($_GET['id']) ||
    (int) $_GET['id'] <= 0
) {
    die("Invalid grant application selected.");
}

$id = (int) $_GET['id'];

// 4. Update the application status using a prepared statement
$stmt = mysqli_prepare($conn, "
    UPDATE grant_applications
    SET status = 'Rejected'
    WHERE application_id = ?
");

if (!$stmt) {
    die("Database error: Could not prepare the rejection request.");
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    die(
        "Failed to reject grant application: " .
        htmlspecialchars($error, ENT_QUOTES, 'UTF-8')
    );
}

// 5. Check whether the application exists
$affected_rows = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);

// 6. Redirect with an appropriate message
if ($affected_rows > 0) {
    header("Location: manage_grant_applications.php?success=rejected");
    exit();
} else {
    header("Location: manage_grant_applications.php?info=no_change");
    exit();
}
?>

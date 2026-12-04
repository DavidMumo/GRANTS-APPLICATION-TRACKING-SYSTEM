
<?php
session_start();
include("db_connect.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid application selected.");
}

$id = (int) $_GET['id'];

mysqli_begin_transaction($conn);

try {

    // 1. Retrieve the selected application
    $stmt = mysqli_prepare($conn, "
        SELECT call_id, applicant_id, status
        FROM collaboration_applications
        WHERE application_id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $application = mysqli_fetch_assoc($result);

    if (!$application) {
        throw new Exception("Application not found.");
    }

    $call_id = (int) $application['call_id'];
    $applicant_id = (int) $application['applicant_id'];

    // 2. Check whether this member is already shortlisted
    $check = mysqli_prepare($conn, "
        SELECT shortlist_id
        FROM shortlisted_members
        WHERE call_id = ? AND applicant_id = ?
    ");

    mysqli_stmt_bind_param($check, "ii", $call_id, $applicant_id);
    mysqli_stmt_execute($check);

    $checkResult = mysqli_stmt_get_result($check);

    // 3. Insert the shortlisted member if not already present
    if (mysqli_num_rows($checkResult) == 0) {

        $insert = mysqli_prepare($conn, "
            INSERT INTO shortlisted_members
            (call_id, applicant_id, shortlisted_date, remarks)
            VALUES (?, ?, CURDATE(), ?)
        ");

        $remarks = "Shortlisted";

        mysqli_stmt_bind_param(
            $insert,
            "iis",
            $call_id,
            $applicant_id,
            $remarks
        );

        if (!mysqli_stmt_execute($insert)) {
            throw new Exception(mysqli_error($conn));
        }
    }

    // 4. Update the application status
    $update = mysqli_prepare($conn, "
        UPDATE collaboration_applications
        SET status = 'Shortlisted'
        WHERE application_id = ?
    ");

    mysqli_stmt_bind_param($update, "i", $id);

    if (!mysqli_stmt_execute($update)) {
        throw new Exception(mysqli_error($conn));
    }

    // 5. Commit both operations
    mysqli_commit($conn);

    header("Location: manage_collaboration_applications.php?success=shortlisted");
    exit();

} catch (Exception $e) {

    mysqli_rollback($conn);

    die("Shortlisting failed: " . $e->getMessage());
}
?>

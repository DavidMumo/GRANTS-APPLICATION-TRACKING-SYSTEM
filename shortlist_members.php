
<?php
session_start();
require_once("db_connect.php");

// 1. Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// 2. Validate the application ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Invalid application selected.");
}

$application_id = (int) $_GET['id'];

mysqli_begin_transaction($conn);

try {

    // 3. Retrieve the application and verify call ownership
    $stmt = mysqli_prepare($conn, "
        SELECT
            ca.application_id,
            ca.call_id,
            ca.applicant_id,
            ca.status,
            cc.created_by
        FROM collaboration_applications ca
        INNER JOIN collaboration_calls cc
            ON ca.call_id = cc.call_id
        WHERE ca.application_id = ?
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception("Could not prepare application query.");
    }

    mysqli_stmt_bind_param($stmt, "i", $application_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $application = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$application) {
        throw new Exception("Application not found.");
    }

    $call_id = (int) $application['call_id'];
    $applicant_id = (int) $application['applicant_id'];
    $current_status = $application['status'];
    $call_owner = (int) $application['created_by'];

    // 4. Confirm that the logged-in user created this call
    if ($call_owner !== $user_id) {
        throw new Exception(
            "Access denied. Only the creator of this collaboration call can shortlist applicants."
        );
    }

    // 5. Prevent shortlisting an already rejected application
    if (strcasecmp($current_status, 'Rejected') === 0) {
        throw new Exception(
            "This application has already been rejected and cannot be shortlisted."
        );
    }

    // 6. Check whether the applicant is already shortlisted
    $check = mysqli_prepare($conn, "
        SELECT shortlist_id
        FROM shortlisted_members
        WHERE call_id = ? AND applicant_id = ?
        LIMIT 1
    ");

    if (!$check) {
        throw new Exception("Could not prepare shortlist verification.");
    }

    mysqli_stmt_bind_param($check, "ii", $call_id, $applicant_id);
    mysqli_stmt_execute($check);

    $checkResult = mysqli_stmt_get_result($check);
    $already_shortlisted = mysqli_num_rows($checkResult) > 0;

    mysqli_stmt_close($check);

    // 7. Insert into shortlisted_members if not already present
    if (!$already_shortlisted) {

        $insert = mysqli_prepare($conn, "
            INSERT INTO shortlisted_members
                (call_id, applicant_id, shortlisted_date, remarks)
            VALUES (?, ?, CURDATE(), ?)
        ");

        if (!$insert) {
            throw new Exception("Could not prepare shortlist insertion.");
        }

        $remarks = "Shortlisted";

        mysqli_stmt_bind_param(
            $insert,
            "iis",
            $call_id,
            $applicant_id,
            $remarks
        );

        if (!mysqli_stmt_execute($insert)) {
            throw new Exception(
                "Could not add applicant to shortlisted members: " .
                mysqli_stmt_error($insert)
            );
        }

        mysqli_stmt_close($insert);
    }

    // 8. Update the application status
    $update = mysqli_prepare($conn, "
        UPDATE collaboration_applications
        SET status = 'Shortlisted'
        WHERE application_id = ?
    ");

    if (!$update) {
        throw new Exception("Could not prepare application status update.");
    }

    mysqli_stmt_bind_param($update, "i", $application_id);

    if (!mysqli_stmt_execute($update)) {
        throw new Exception(
            "Could not update application status: " .
            mysqli_stmt_error($update)
        );
    }

    mysqli_stmt_close($update);

    // 9. Commit both database operations
    mysqli_commit($conn);

    // 10. Return to the applicants page
    header(
        "Location: view_applicants.php?call_id=" .
        $call_id . "&success=shortlisted"
    );
    exit();

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die(
        "Shortlisting failed: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );
}
?>


<?php
session_start();
require_once("db_connect.php");

// Ensure the researcher is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$message = "";
$grant = null;
$application_id = 0;
$show_collaboration_prompt = false;

// Validate grant ID
$grant_id = filter_input(INPUT_GET, 'grant_id', FILTER_VALIDATE_INT);

if (!$grant_id || $grant_id < 1) {
    die("Invalid or missing grant selection.");
}

// Fetch grant details
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM grants WHERE grant_id = ? LIMIT 1"
);

if (!$stmt) {
    die("Database error: Unable to retrieve grant details.");
}

mysqli_stmt_bind_param($stmt, "i", $grant_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$grant = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$grant) {
    die("The selected grant could not be found.");
}

// Check whether this page is displaying a successful submission
if (
    isset($_GET['submitted'], $_GET['application_id']) &&
    $_GET['submitted'] === '1'
) {

    $application_id = filter_input(
        INPUT_GET,
        'application_id',
        FILTER_VALIDATE_INT
    );

    if ($application_id && $application_id > 0) {

        // Confirm that the application belongs to the logged-in researcher
        $check = mysqli_prepare(
            $conn,
            "SELECT application_id
             FROM grant_applications
             WHERE application_id = ?
             AND user_id = ?
             AND grant_id = ?
             LIMIT 1"
        );

        if ($check) {

            mysqli_stmt_bind_param(
                $check,
                "iii",
                $application_id,
                $user_id,
                $grant_id
            );

            mysqli_stmt_execute($check);

            $check_result = mysqli_stmt_get_result($check);

            if (mysqli_num_rows($check_result) === 1) {
                $show_collaboration_prompt = true;
                $message = "Your grant application has been submitted successfully!";
            }

            mysqli_stmt_close($check);
        }
    }
}

// Process grant application
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['apply'])
) {

    // Check that the grant is still open
    if (strtolower(trim($grant['status'] ?? '')) !== 'open') {

        $message = "This grant is no longer open for applications.";

    } elseif (
        !isset($_FILES['proposal']) ||
        $_FILES['proposal']['error'] !== UPLOAD_ERR_OK
    ) {

        $message = "Please select a valid PDF proposal to upload.";

    } else {

        $file = $_FILES['proposal'];

        // Maximum upload size: 10 MB
        $maximum_size = 10 * 1024 * 1024;

        $original_name = $file['name'];
        $temporary_file = $file['tmp_name'];

        $file_extension = strtolower(
            pathinfo($original_name, PATHINFO_EXTENSION)
        );

        // Verify uploaded file MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {

            $mime_type = false;

        } else {

            $mime_type = finfo_file($finfo, $temporary_file);

            // finfo_close() is intentionally omitted because
            // it is deprecated in PHP 8.5.
        }

        if ($mime_type === false) {

            $message = "Unable to verify the uploaded file. Please try again.";

        } elseif (
            $file_extension !== 'pdf' ||
            $mime_type !== 'application/pdf'
        ) {

            $message = "Only PDF proposal documents are accepted.";

        } elseif ($file['size'] > $maximum_size) {

            $message = "Your proposal exceeds the 10 MB upload limit.";

        } else {

            // Create uploads directory if it does not exist
            $upload_directory = __DIR__ . DIRECTORY_SEPARATOR . "uploads";

            if (
                !is_dir($upload_directory) &&
                !mkdir($upload_directory, 0755, true)
            ) {

                $message = "Unable to create the uploads directory.";

            } else {

                // Generate a unique filename
                $new_filename = "proposal_" . $user_id . "_" .
                    bin2hex(random_bytes(8)) . ".pdf";

                $destination = $upload_directory .
                    DIRECTORY_SEPARATOR . $new_filename;

                if (!move_uploaded_file($temporary_file, $destination)) {

                    $message = "The proposal could not be uploaded. Please try again.";

                } else {

                    // Save application using a prepared statement
                    $insert = mysqli_prepare(
                        $conn,
                        "INSERT INTO grant_applications
                         (user_id, grant_id, proposal_file, status)
                         VALUES (?, ?, ?, 'Pending')"
                    );

                    if (!$insert) {

                        unlink($destination);

                        $message = "Database error: Unable to prepare the application.";

                    } else {

                        mysqli_stmt_bind_param(
                            $insert,
                            "iis",
                            $user_id,
                            $grant_id,
                            $new_filename
                        );

                        if (mysqli_stmt_execute($insert)) {

                            // Retrieve the newly created application ID
                            $new_application_id = mysqli_insert_id($conn);

                            mysqli_stmt_close($insert);

                            // Redirect to prevent accidental form resubmission
                            header(
                                "Location: apply_grant.php?grant_id=" .
                                $grant_id .
                                "&submitted=1&application_id=" .
                                $new_application_id
                            );

                            exit();

                        } else {

                            // Remove uploaded file if database insertion fails
                            unlink($destination);

                            $message = "Application failed: " .
                                mysqli_stmt_error($insert);

                            mysqli_stmt_close($insert);
                        }
                    }
                }
            }
        }
    }
}

// Safe output function
function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Apply for Grant | GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f4f7fb;
            color: #243247;
            padding: 35px 15px;
        }

        .container-box {
            max-width: 760px;
            margin: auto;
            background: white;
            padding: 32px;
            border-radius: 17px;
            box-shadow: 0 5px 22px rgba(0,0,0,.06);
        }

        .brand {
            color: #173f73;
            font-size: 23px;
            font-weight: 800;
            text-decoration: none;
        }

        .brand span {
            color: #36a3a0;
        }

        .page-title {
            color: #173f73;
            font-weight: 800;
            margin-top: 25px;
        }

        .grant-details {
            background: #f5f8fc;
            border-radius: 12px;
            padding: 22px;
            margin: 22px 0;
        }

        .grant-details h4 {
            color: #173f73;
            font-weight: 750;
        }

        .submit-btn {
            background: #173f73;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 9px;
            font-weight: 700;
        }

        .submit-btn:hover {
            background: #2463a6;
            color: white;
        }

        .prompt-box {
            background: #eff8ff;
            border: 1px solid #cfe5fb;
            border-radius: 13px;
            padding: 25px;
            margin-top: 25px;
        }

        .prompt-box h4 {
            color: #173f73;
            font-weight: 800;
        }

        .yes-btn {
            background: #16845b;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 11px 22px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
        }

        .yes-btn:hover {
            background: #116b49;
            color: white;
        }

        .no-btn {
            border: 1px solid #64748b;
            color: #475569;
            border-radius: 8px;
            padding: 11px 22px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
        }

        .no-btn:hover {
            background: #e2e8f0;
            color: #243247;
        }

        .form-control {
            padding: 12px;
            border-radius: 9px;
        }

        @media(max-width: 600px) {
            .container-box {
                padding: 22px;
            }
        }

    </style>

</head>

<body>

<div class="container-box">

    <a href="dashboard.php" class="brand">
        Grant<span>Connect</span>
    </a>

    <h2 class="page-title">
        <i class="bi bi-file-earmark-text me-2"></i>
        Grant Application
    </h2>

    <?php if ($message !== ''): ?>

        <div class="alert <?php echo $show_collaboration_prompt ? 'alert-success' : 'alert-info'; ?> mt-3">
            <?php echo e($message); ?>
        </div>

    <?php endif; ?>

    <div class="grant-details">

        <h4><?php echo e($grant['title']); ?></h4>

        <p>
            <strong>Organization:</strong>
            <?php echo e($grant['organization']); ?>
        </p>

        <p>
            <strong>Description:</strong>
            <?php echo nl2br(e($grant['description'])); ?>
        </p>

        <p>
            <strong>Funding:</strong>
            Ksh <?php echo number_format((float)($grant['funding_amount'] ?? 0)); ?>
        </p>

        <p class="mb-0">
            <strong>Deadline:</strong>
            <?php echo e($grant['deadline']); ?>
        </p>

    </div>

    <?php if ($show_collaboration_prompt): ?>

        <div class="prompt-box">

            <h4>
                <i class="bi bi-people-fill me-2"></i>
                Create a Collaboration Call?
            </h4>

            <p class="mt-3">
                Your grant application has been recorded successfully.
                Would you like to invite other researchers to collaborate
                with you on this grant application?
            </p>

            <p>
                If you select Yes, you will proceed directly to the
                collaboration call form. The call will be linked to
                this grant application.
            </p>

            <div class="d-flex flex-wrap gap-3 mt-4">

                <a class="yes-btn"
                   href="create_call.php?grant_application_id=<?php echo (int)$application_id; ?>">

                    <i class="bi bi-plus-circle me-1"></i>
                    Yes, Create Collaboration Call

                </a>

                <a class="no-btn" href="view_grants.php">

                    No, Maybe Later

                </a>

            </div>

        </div>

    <?php else: ?>

        <form method="POST"
              enctype="multipart/form-data"
              action="apply_grant.php?grant_id=<?php echo (int)$grant_id; ?>">

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Research Proposal (PDF)
                </label>

                <input type="file"
                       name="proposal"
                       class="form-control"
                       accept=".pdf,application/pdf"
                       required>

                <small class="text-muted">
                    Upload your research proposal in PDF format.
                    Maximum file size: 10 MB.
                </small>

            </div>

            <button type="submit"
                    name="apply"
                    class="submit-btn">

                <i class="bi bi-send me-1"></i>
                Submit Application

            </button>

        </form>

    <?php endif; ?>

    <hr class="my-4">

    <a href="view_grants.php"
       class="btn btn-outline-primary rounded-pill px-4">

        <i class="bi bi-arrow-left me-1"></i>
        Back to Available Grants

    </a>

</div>

</body>
</html>


<?php
session_start();
require_once("db_connect.php");

// --------------------------------------------------
// 1. AUTHENTICATION
// --------------------------------------------------

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$applicant_id = (int) $_SESSION['user_id'];

$message = "";
$message_type = "danger";

$call = null;
$already_applied = false;
$is_owner = false;
$expired = false;

// --------------------------------------------------
// 2. HELPER FUNCTION
// --------------------------------------------------

function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// --------------------------------------------------
// 3. VALIDATE COLLABORATION CALL ID
// --------------------------------------------------

if (
    !isset($_GET['call_id']) ||
    !ctype_digit((string)$_GET['call_id'])
) {
    die("Invalid Collaboration Call.");
}

$call_id = (int) $_GET['call_id'];

if ($call_id <= 0) {
    die("Invalid Collaboration Call.");
}

// --------------------------------------------------
// 4. RETRIEVE COLLABORATION CALL
// --------------------------------------------------

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        call_id,
        created_by,
        project_title,
        research_area,
        description,
        required_members,
        required_skills,
        deadline
     FROM collaboration_calls
     WHERE call_id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to retrieve collaboration call.");
}

mysqli_stmt_bind_param($stmt, "i", $call_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$call = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$call) {
    die("The requested collaboration call does not exist.");
}

// --------------------------------------------------
// 5. PREVENT CREATOR FROM APPLYING TO OWN CALL
// --------------------------------------------------

$is_owner = ((int)$call['created_by'] === $applicant_id);

// --------------------------------------------------
// 6. CHECK APPLICATION DEADLINE
// --------------------------------------------------

$expired = (
    strtotime($call['deadline']) < strtotime(date('Y-m-d'))
);

// --------------------------------------------------
// 7. CHECK WHETHER USER HAS ALREADY APPLIED
// --------------------------------------------------

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT application_id
     FROM collaboration_applications
     WHERE call_id = ?
     AND applicant_id = ?
     LIMIT 1"
);

if (!$check_stmt) {
    die("Unable to check your application status.");
}

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $call_id,
    $applicant_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$already_applied = (
    mysqli_num_rows($check_result) > 0
);

mysqli_stmt_close($check_stmt);

// --------------------------------------------------
// 8. PROCESS ONE-CLICK APPLICATION
// --------------------------------------------------

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['apply'])
) {

    // Verify that the submitted call ID matches this page.
    $posted_call_id = filter_input(
        INPUT_POST,
        'call_id',
        FILTER_VALIDATE_INT
    );

    if (!$posted_call_id || $posted_call_id !== $call_id) {

        $message = "Invalid application request.";

    } elseif ($is_owner) {

        $message = "You cannot apply to your own collaboration call.";

    } elseif ($expired) {

        $message = "The application deadline for this collaboration call has passed.";

    } elseif ($already_applied) {

        $message = "You have already applied for this collaboration call.";

    } else {

        // No motivation form is required.
        // An empty string preserves compatibility with the existing column.

        $motivation = '';

        $insert_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO collaboration_applications
             (call_id, applicant_id, motivation)
             VALUES (?, ?, ?)"
        );

        if (!$insert_stmt) {

            $message = "Unable to prepare your application. Please try again.";

        } else {

            mysqli_stmt_bind_param(
                $insert_stmt,
                "iis",
                $call_id,
                $applicant_id,
                $motivation
            );

            if (mysqli_stmt_execute($insert_stmt)) {

                $message = "Your collaboration application has been submitted successfully!";
                $message_type = "success";

                $already_applied = true;

            } else {

                // Handle a possible duplicate application safely.
                if (mysqli_errno($conn) === 1062) {

                    $message = "You have already applied for this collaboration call.";

                    $already_applied = true;

                } else {

                    $message = "Unable to submit your application. Please try again.";
                }
            }

            mysqli_stmt_close($insert_stmt);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Apply for Collaboration | GrantConnect</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
        }

        .application-container {
            max-width: 750px;
            margin: 45px auto;
            padding: 30px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .page-heading {
            color: #123c69;
            font-weight: 700;
        }

        .call-details {
            background: #f1f6fc;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .call-details h4 {
            color: #123c69;
            margin-bottom: 18px;
        }

        .call-details p {
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .btn-submit {
            background: #198754;
            color: white;
            border: none;
            padding: 11px 22px;
            border-radius: 7px;
            font-weight: 600;
        }

        .btn-submit:hover {
            background: #146c43;
            color: white;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="application-container">

        <h2 class="page-heading mb-3">
            Apply for Collaboration
        </h2>

        <p class="text-muted">
            Submit your application to join this research collaboration.
        </p>


        <!-- FEEDBACK MESSAGE -->

        <?php if ($message !== ""): ?>

            <div class="alert alert-<?php echo e($message_type); ?>">

                <?php echo e($message); ?>

            </div>

        <?php endif; ?>


        <!-- COLLABORATION DETAILS -->

        <div class="call-details">

            <h4>
                <?php echo e($call['project_title']); ?>
            </h4>

            <p>
                <strong>Research Area:</strong>
                <?php echo e($call['research_area']); ?>
            </p>

            <p>
                <strong>Description:</strong><br>
                <?php echo nl2br(e($call['description'])); ?>
            </p>

            <p>
                <strong>Required Members:</strong>
                <?php echo e($call['required_members']); ?>
            </p>

            <p>
                <strong>Required Skills:</strong>
                <?php echo e($call['required_skills']); ?>
            </p>

            <p>
                <strong>Application Deadline:</strong>
                <?php echo e($call['deadline']); ?>
            </p>

        </div>


        <!-- APPLICATION ACTION -->

        <?php if ($is_owner): ?>

            <div class="alert alert-warning">

                You created this collaboration call.
                You cannot apply to it.

            </div>

        <?php elseif ($expired): ?>

            <div class="alert alert-danger">

                This collaboration call has expired.
                Applications are closed.

            </div>

        <?php elseif ($already_applied): ?>

            <div class="alert alert-info">

                <strong>Application recorded!</strong>

                You have already submitted an application for this collaboration call.

                The researcher who created this call can now review your registered profile and uploaded CV.

            </div>

        <?php else: ?>

            

            <form method="POST">

                <input
                    type="hidden"
                    name="call_id"
                    value="<?php echo $call_id; ?>"
                >

                <button
                    type="submit"
                    name="apply"
                    value="1"
                    class="btn btn-submit"
                >

                    <i class="bi bi-send me-1"></i>
                    Apply Now

                </button>

            </form>

        <?php endif; ?>


        <!-- NAVIGATION -->

        <div class="mt-4">

            <a href="view_grants.php" class="btn btn-outline-secondary">

                Back to Available Grants

            </a>

            <a href="view_calls.php" class="btn btn-outline-primary">

                View Collaboration Calls

            </a>

        </div>

    </div>

</div>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
    rel="stylesheet"
>

</body>
</html>

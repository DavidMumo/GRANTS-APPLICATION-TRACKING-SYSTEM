
<?php
session_start();
require_once("db_connect.php");

// 1. Confirm that the user is logged in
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

// 2. Validate the collaboration call ID
if (!isset($_GET['call_id']) || !ctype_digit((string) $_GET['call_id'])) {
    die("Invalid Collaboration Call.");
}

$call_id = (int) $_GET['call_id'];

// 3. Retrieve the collaboration call
$stmt = mysqli_prepare(
    $conn,
    "SELECT call_id, created_by, project_title, research_area,
            description, required_members, required_skills, deadline
     FROM collaboration_calls
     WHERE call_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $call_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$call = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$call) {
    die("The requested collaboration call does not exist.");
}

// 4. Prevent the creator from applying to their own call
$is_owner = ((int)$call['created_by'] === $applicant_id);

// 5. Check whether the deadline has passed
$expired = (strtotime($call['deadline']) < strtotime(date('Y-m-d')));

// 6. Check whether the user has already applied
$check_stmt = mysqli_prepare(
    $conn,
    "SELECT call_id
     FROM collaboration_applications
     WHERE call_id = ? AND applicant_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($check_stmt, "ii", $call_id, $applicant_id);
mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);
$already_applied = (mysqli_num_rows($check_result) > 0);

mysqli_stmt_close($check_stmt);

// 7. Process the application
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['apply'])) {

    $motivation = trim($_POST['motivation'] ?? '');

    if ($is_owner) {
        $message = "You cannot apply to your own collaboration call.";
    } elseif ($expired) {
        $message = "The application deadline for this collaboration call has passed.";
    } elseif ($already_applied) {
        $message = "You have already applied for this collaboration call.";
    } elseif ($motivation === '') {
        $message = "Please explain why you should be selected.";
    } else {

        $insert_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO collaboration_applications
             (call_id, applicant_id, motivation)
             VALUES (?, ?, ?)"
        );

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
            $message = "Unable to submit your application. Please try again.";
        }

        mysqli_stmt_close($insert_stmt);
    }
}

function e(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Collaboration | GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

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
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        textarea {
            min-height: 160px;
            resize: vertical;
        }

        .btn-submit {
            background: #198754;
            color: white;
            border: none;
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

        <h2 class="page-heading mb-3">Apply for Collaboration</h2>

        <p class="text-muted">
            Submit your application to join this research collaboration.
        </p>

        <?php if ($message !== ""): ?>
            <div class="alert alert-<?php echo e($message_type); ?>">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <div class="call-details">
            <h4><?php echo e($call['project_title']); ?></h4>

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

        <?php if ($is_owner): ?>

            <div class="alert alert-warning">
                You created this collaboration call. You cannot apply to it.
            </div>

        <?php elseif ($expired): ?>

            <div class="alert alert-danger">
                This collaboration call has expired. Applications are closed.
            </div>

        <?php elseif ($already_applied): ?>

            <div class="alert alert-info">
                You have already submitted an application for this collaboration call.
            </div>

        <?php else: ?>

            <form method="POST">

                <div class="mb-3">
                    <label for="motivation" class="form-label fw-bold">
                        Why should you be selected?
                    </label>

                    <textarea
                        name="motivation"
                        id="motivation"
                        class="form-control"
                        placeholder="Explain your research interests, relevant skills and how you can contribute..."
                        required></textarea>
                </div>

                <button type="submit" name="apply" class="btn btn-submit px-4">
                    Submit Application
                </button>

            </form>

        <?php endif; ?>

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

</body>
</html>

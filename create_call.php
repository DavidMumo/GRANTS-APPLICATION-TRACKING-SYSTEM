
<?php
session_start();
require_once("db_connect.php");

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$created_by = $user_id;

$message = "";
$message_type = "";

$project_title = "";
$research_area = "";
$description = "";
$required_skills = "";
$required_members = "";
$deadline = "";

// Get the grant application ID
$grant_application_id = filter_input(
    INPUT_GET,
    'grant_application_id',
    FILTER_VALIDATE_INT
);

// Also accept the ID submitted through the form
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $grant_application_id = filter_input(
        INPUT_POST,
        'grant_application_id',
        FILTER_VALIDATE_INT
    );
}

// Validate the application ID
if (!$grant_application_id || $grant_application_id < 1) {
    die("Invalid or missing grant application. Please submit a grant application first.");
}

// Confirm that this grant application belongs to the logged-in researcher
$application_sql = "
    SELECT
        ga.application_id,
        ga.user_id,
        ga.grant_id,
        ga.status,
        g.title,
        g.organization
    FROM grant_applications ga
    INNER JOIN grants g ON ga.grant_id = g.grant_id
    WHERE ga.application_id = ?
      AND ga.user_id = ?
    LIMIT 1
";

$application_stmt = mysqli_prepare($conn, $application_sql);

if (!$application_stmt) {
    die("Database error while checking the grant application.");
}

mysqli_stmt_bind_param(
    $application_stmt,
    "ii",
    $grant_application_id,
    $user_id
);

mysqli_stmt_execute($application_stmt);

$application_result = mysqli_stmt_get_result($application_stmt);
$application = mysqli_fetch_assoc($application_result);

mysqli_stmt_close($application_stmt);

if (!$application) {
    die("The selected grant application does not exist or does not belong to your account.");
}

// Pre-fill the project title using the grant title
$project_title = $application['title'] ?? "";

// Process collaboration call submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['create_call'])) {

    // Collect and trim form data
    $project_title = trim($_POST['project_title'] ?? "");
    $research_area = trim($_POST['research_area'] ?? "");
    $description = trim($_POST['description'] ?? "");
    $required_skills = trim($_POST['required_skills'] ?? "");
    $required_members = trim($_POST['required_members'] ?? "");
    $deadline = trim($_POST['deadline'] ?? "");

    // Validate required fields
    if (
        $project_title === "" ||
        $research_area === "" ||
        $description === "" ||
        $required_skills === "" ||
        $required_members === "" ||
        $deadline === ""
    ) {

        $message = "Please complete all required fields.";
        $message_type = "danger";

    } elseif (
        filter_var($required_members, FILTER_VALIDATE_INT) === false ||
        (int)$required_members < 1
    ) {

        $message = "Required members must be a whole number greater than zero.";
        $message_type = "danger";

    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) ||
        strtotime($deadline) === false ||
        $deadline < date("Y-m-d")
    ) {

        $message = "Please select a valid deadline that is today or later.";
        $message_type = "danger";

    } else {

        $members = (int)$required_members;

        // Insert the collaboration call and link it to the grant application
        $sql = "
            INSERT INTO collaboration_calls
            (
                grant_application_id,
                user_id,
                created_by,
                project_title,
                research_area,
                description,
                required_skills,
                required_members,
                deadline
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "iiissssis",
                $grant_application_id,
                $user_id,
                $created_by,
                $project_title,
                $research_area,
                $description,
                $required_skills,
                $members,
                $deadline
            );

            if (mysqli_stmt_execute($stmt)) {

                $new_call_id = mysqli_insert_id($conn);

                mysqli_stmt_close($stmt);

                // Redirect to avoid duplicate submission on page refresh
                header(
                    "Location: view_calls.php?created=1&call_id=" .
                    $new_call_id
                );
                exit();

            } else {

                $message = "Unable to create the collaboration call. " .
                    mysqli_stmt_error($stmt);

                $message_type = "danger";

                mysqli_stmt_close($stmt);
            }

        } else {

            $message = "Database error: Unable to prepare your request.";
            $message_type = "danger";
        }
    }
}

// Escape output safely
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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Create Collaboration Call | GrantConnect</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>

        body {
            background: #f3f6fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #25344a;
        }

        .top-navbar {
            background: #142c50;
            padding: 16px 0;
            box-shadow: 0 3px 12px rgba(0,0,0,0.12);
        }

        .brand {
            color: white;
            font-size: 23px;
            font-weight: 700;
            text-decoration: none;
            letter-spacing: 0.4px;
        }

        .brand i {
            color: #60a5fa;
            margin-right: 8px;
        }

        .nav-back {
            color: white;
            text-decoration: none;
            padding: 9px 16px;
            border: 1px solid rgba(255,255,255,0.4);
            border-radius: 7px;
            transition: 0.3s;
        }

        .nav-back:hover {
            background: white;
            color: #142c50;
        }

        .main-container {
            max-width: 900px;
            margin: 45px auto;
            padding: 0 18px;
        }

        .form-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(20,44,80,0.09);
            border: 1px solid #e5eaf2;
        }

        .form-header {
            background: linear-gradient(120deg, #142c50, #2563a6);
            padding: 32px;
            color: white;
        }

        .form-header h2 {
            font-weight: 700;
            margin-bottom: 9px;
        }

        .form-header p {
            color: #dbeafe;
            margin-bottom: 0;
            line-height: 1.6;
        }

        .header-icon {
            width: 58px;
            height: 58px;
            border-radius: 13px;
            background: rgba(255,255,255,0.15);
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 29px;
            margin-bottom: 17px;
        }

        .form-body {
            padding: 35px;
        }

        .linked-grant {
            background: #eff8ff;
            border: 1px solid #cfe5fb;
            padding: 17px 20px;
            border-radius: 10px;
            margin-bottom: 28px;
        }

        .linked-grant strong {
            color: #142c50;
        }

        .section-heading {
            color: #142c50;
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 22px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e8edf4;
        }

        .section-heading i {
            color: #2563eb;
            margin-right: 8px;
        }

        .form-label {
            font-weight: 600;
            color: #34445c;
            margin-bottom: 8px;
        }

        .form-control {
            border: 1px solid #d7dfeb;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 14px;
            transition: 0.2s;
        }

        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
        }

        textarea.form-control {
            min-height: 125px;
            resize: vertical;
        }

        .field-hint {
            font-size: 12px;
            color: #77859a;
            margin-top: 6px;
        }

        .submit-btn {
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 13px 25px;
            font-weight: 600;
            transition: 0.3s;
        }

        .submit-btn:hover {
            background: #1749b8;
            color: white;
            transform: translateY(-1px);
        }

        .cancel-btn {
            border-radius: 8px;
            padding: 13px 22px;
            font-weight: 600;
        }

        .form-footer {
            background: #f8fafc;
            border-top: 1px solid #edf1f6;
            padding: 17px 35px;
            color: #718096;
            font-size: 13px;
        }

        .alert {
            border-radius: 8px;
        }

        @media (max-width: 576px) {

            .main-container {
                margin: 25px auto;
            }

            .form-header,
            .form-body {
                padding: 23px;
            }

            .form-footer {
                padding: 15px 23px;
            }

            .form-header h2 {
                font-size: 23px;
            }

            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .action-buttons .btn {
                width: 100%;
            }
        }

    </style>

</head>

<body>

<!-- NAVIGATION -->
<nav class="top-navbar">

    <div class="container d-flex justify-content-between align-items-center">

        <a href="dashboard.php" class="brand">
            <i class="bi bi-diagram-3-fill"></i>
            GrantConnect
        </a>

        <a href="view_grants.php" class="nav-back">
            <i class="bi bi-arrow-left"></i>
            Available Grants
        </a>

    </div>

</nav>

<!-- MAIN CONTENT -->
<div class="main-container">

    <div class="form-card">

        <!-- HEADER -->
        <div class="form-header">

            <div class="header-icon">
                <i class="bi bi-people-fill"></i>
            </div>

            <h2>Create Collaboration Call</h2>

            <p>
                Invite qualified researchers to collaborate on your
                research project and build a strong research team.
            </p>

        </div>

        <!-- FORM BODY -->
        <div class="form-body">

            <div class="linked-grant">

                <div class="mb-1">
                    <i class="bi bi-link-45deg me-2"></i>
                    <strong>Linked Grant Application</strong>
                </div>

                <div>
                    <?php echo e($application['title']); ?>
                </div>

                <small class="text-muted">
                    Application reference:
                    #<?php echo (int)$grant_application_id; ?>
                </small>

            </div>

            <?php if ($message !== ""): ?>

                <div class="alert alert-<?php echo e($message_type); ?> alert-dismissible fade show"
                     role="alert">

                    <i class="bi bi-info-circle-fill me-2"></i>

                    <?php echo e($message); ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close"></button>

                </div>

            <?php endif; ?>

            <form method="POST"
                  action="create_call.php"
                  id="collaborationForm">

                <input type="hidden"
                       name="grant_application_id"
                       value="<?php echo (int)$grant_application_id; ?>">

                <!-- PROJECT INFORMATION -->
                <div class="section-heading">

                    <i class="bi bi-file-earmark-text"></i>
                    Project Information

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Project Title <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        name="project_title"
                        class="form-control"
                        placeholder="Enter your research project title"
                        value="<?php echo e($project_title); ?>"
                        maxlength="200"
                        required
                    >

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Research Area <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        name="research_area"
                        class="form-control"
                        placeholder="e.g. Information Technology, Agriculture, Health"
                        value="<?php echo e($research_area); ?>"
                        required
                    >

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Project Description <span class="text-danger">*</span>
                    </label>

                    <textarea
                        name="description"
                        class="form-control"
                        placeholder="Describe your project, research objectives and what you intend to achieve..."
                        required
                    ><?php echo e($description); ?></textarea>

                    <div class="field-hint">
                        Provide enough information to help potential collaborators understand your project.
                    </div>

                </div>

                <!-- COLLABORATION REQUIREMENTS -->
                <div class="section-heading mt-5">

                    <i class="bi bi-person-check-fill"></i>
                    Collaboration Requirements

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Required Skills <span class="text-danger">*</span>
                    </label>

                    <textarea
                        name="required_skills"
                        class="form-control"
                        placeholder="List the skills, qualifications or experience required from collaborators..."
                        required
                    ><?php echo e($required_skills); ?></textarea>

                    <div class="field-hint">
                        Example: PHP, MySQL, Data Analysis, Research Writing, Machine Learning.
                    </div>

                </div>

                <div class="row">

                    <div class="col-md-6 mb-4">

                        <label class="form-label">
                            Required Members <span class="text-danger">*</span>
                        </label>

                        <input
                            type="number"
                            name="required_members"
                            class="form-control"
                            placeholder="e.g. 4"
                            min="1"
                            step="1"
                            value="<?php echo e($required_members); ?>"
                            required
                        >

                        <div class="field-hint">
                            Number of additional collaborators required.
                        </div>

                    </div>

                    <div class="col-md-6 mb-4">

                        <label class="form-label">
                            Application Deadline <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            name="deadline"
                            class="form-control"
                            min="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo e($deadline); ?>"
                            required
                        >

                        <div class="field-hint">
                            Last date for researchers to apply.
                        </div>

                    </div>

                </div>

                <!-- FORM ACTIONS -->
                <div class="action-buttons d-flex flex-wrap gap-3 mt-4">

                    <button
                        type="submit"
                        name="create_call"
                        class="btn submit-btn"
                    >

                        <i class="bi bi-plus-circle me-2"></i>
                        Create Collaboration Call

                    </button>

                    <a href="view_grants.php"
                       class="btn btn-outline-secondary cancel-btn">

                        <i class="bi bi-x-circle me-2"></i>
                        Cancel

                    </a>

                </div>

            </form>

        </div>

        <!-- FOOTER -->
        <div class="form-footer">

            <i class="bi bi-shield-check me-2"></i>

            Your collaboration call will be published for eligible researchers
            to view and apply. It will remain linked to the grant application
            that initiated it.

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

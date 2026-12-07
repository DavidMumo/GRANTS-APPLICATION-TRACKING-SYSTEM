
<?php
session_start();
require_once("db_connect.php");

// =============================================
// AUTHENTICATION
// =============================================

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$message = "";
$message_type = "";

// =============================================
// SECURITY: CSRF TOKEN
// =============================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// =============================================
// HELPER FUNCTION
// =============================================

function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// =============================================
// GET COLLABORATION CALL ID
// =============================================

$call_id = filter_input(INPUT_GET, 'call_id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_call_id = filter_input(
        INPUT_POST,
        'call_id',
        FILTER_VALIDATE_INT
    );

    if ($posted_call_id !== false && $posted_call_id !== null) {
        $call_id = $posted_call_id;
    }
}

if (!$call_id || $call_id < 1) {
    die("Invalid or missing collaboration call.");
}

// =============================================
// VERIFY THAT THE LOGGED-IN USER CREATED
// THIS COLLABORATION CALL
// =============================================

$call_stmt = mysqli_prepare(
    $conn,
    "SELECT project_title, research_area
     FROM collaboration_calls
     WHERE call_id = ?
     AND created_by = ?
     LIMIT 1"
);

if (!$call_stmt) {
    die("Unable to verify collaboration call.");
}

mysqli_stmt_bind_param(
    $call_stmt,
    "ii",
    $call_id,
    $user_id
);

mysqli_stmt_execute($call_stmt);

mysqli_stmt_bind_result(
    $call_stmt,
    $project_title,
    $research_area
);

$call_exists = mysqli_stmt_fetch($call_stmt);

mysqli_stmt_close($call_stmt);

if (!$call_exists) {
    http_response_code(403);
    die("Access denied. You can only manage applicants for collaboration calls you created.");
}

// =============================================
// PROCESS SHORTLIST / REJECT DECISION
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted_token = $_POST['csrf_token'] ?? '';

    $application_id = filter_input(
        INPUT_POST,
        'application_id',
        FILTER_VALIDATE_INT
    );

    $decision = $_POST['decision'] ?? '';

    // Verify CSRF token
    if (
        !is_string($submitted_token) ||
        !hash_equals($csrf_token, $submitted_token)
    ) {
        $message = "Security verification failed. Please refresh the page and try again.";
        $message_type = "danger";

    } elseif (!$application_id || $application_id < 1) {

        $message = "Invalid application selected.";
        $message_type = "danger";

    } elseif (!in_array($decision, ['Shortlisted', 'Rejected'], true)) {

        $message = "Invalid application decision.";
        $message_type = "danger";

    } else {

        // Confirm that this application belongs to this call
        $check_stmt = mysqli_prepare(
            $conn,
            "SELECT application_id, status
             FROM collaboration_applications
             WHERE application_id = ?
             AND call_id = ?
             LIMIT 1"
        );

        if (!$check_stmt) {

            $message = "Unable to verify the selected application.";
            $message_type = "danger";

        } else {

            mysqli_stmt_bind_param(
                $check_stmt,
                "ii",
                $application_id,
                $call_id
            );

            mysqli_stmt_execute($check_stmt);

            mysqli_stmt_bind_result(
                $check_stmt,
                $verified_application_id,
                $current_status
            );

            $application_exists = mysqli_stmt_fetch($check_stmt);

            mysqli_stmt_close($check_stmt);

            if (!$application_exists) {

                $message = "The selected application does not belong to this collaboration call.";
                $message_type = "danger";

            } elseif (
                in_array(
                    strtolower(trim((string)$current_status)),
                    ['shortlisted', 'rejected'],
                    true
                )
            ) {

                $message = "This application has already been processed.";
                $message_type = "warning";

            } else {

                // Update application decision
                $update_stmt = mysqli_prepare(
                    $conn,
                    "UPDATE collaboration_applications
                     SET status = ?
                     WHERE application_id = ?
                     AND call_id = ?"
                );

                if (!$update_stmt) {

                    $message = "Unable to prepare the application update.";
                    $message_type = "danger";

                } else {

                    mysqli_stmt_bind_param(
                        $update_stmt,
                        "sii",
                        $decision,
                        $application_id,
                        $call_id
                    );

                    if (mysqli_stmt_execute($update_stmt)) {

                        if (mysqli_stmt_affected_rows($update_stmt) === 1) {

                            $message = $decision === "Shortlisted"
                                ? "Applicant successfully shortlisted."
                                : "Application successfully rejected.";

                            $message_type = "success";

                        } else {

                            $message = "No application status was changed.";
                            $message_type = "warning";
                        }

                    } else {

                        $message = "An error occurred while updating the application.";
                        $message_type = "danger";
                    }

                    mysqli_stmt_close($update_stmt);
                }
            }
        }
    }
}

// =============================================
// FETCH APPLICANTS FOR THIS COLLABORATION CALL
// =============================================

$applicants = [];

$applicant_stmt = mysqli_prepare(
    $conn,
    "SELECT
        ca.application_id,
        ca.applicant_id,
        ca.motivation,
        ca.status,
        ca.application_date,
        u.full_name,
        u.email,
        u.institution,
        u.phone_number
     FROM collaboration_applications ca
     INNER JOIN users u
        ON ca.applicant_id = u.user_id
     WHERE ca.call_id = ?
     ORDER BY ca.application_date DESC"
);

if (!$applicant_stmt) {
    die("Unable to retrieve collaboration applicants.");
}

mysqli_stmt_bind_param(
    $applicant_stmt,
    "i",
    $call_id
);

mysqli_stmt_execute($applicant_stmt);

$applicant_result = mysqli_stmt_get_result($applicant_stmt);

if ($applicant_result) {
    while ($row = mysqli_fetch_assoc($applicant_result)) {
        $applicants[] = $row;
    }
}

mysqli_stmt_close($applicant_stmt);

// =============================================
// CALCULATE APPLICATION STATISTICS
// =============================================

$total_applicants = count($applicants);
$pending_count = 0;
$shortlisted_count = 0;
$rejected_count = 0;

foreach ($applicants as $applicant) {

    $status = strtolower(trim($applicant['status'] ?? ''));

    if ($status === 'shortlisted') {
        $shortlisted_count++;

    } elseif ($status === 'rejected') {
        $rejected_count++;

    } else {
        $pending_count++;
    }
}

// =============================================
// GET RESEARCHER NAME
// =============================================

$fullname = $_SESSION['full_name']
    ?? $_SESSION['fullname']
    ?? 'Researcher';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Applicants | GrantConnect</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
            color: #263445;
        }

        .main-container {
            max-width: 1250px;
            margin: 35px auto;
            padding: 0 20px;
        }

        /* PAGE HEADER */

        .page-header {
            background: linear-gradient(120deg, #14213d, #1e497d, #2563eb);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(20, 33, 61, 0.12);
        }

        .page-header h2 {
            font-weight: 750;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #dbeafe;
            margin-bottom: 0;
        }

        .call-info {
            background: rgba(255,255,255,0.12);
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
        }

        /* STATISTICS */

        .stat-card {
            border: none;
            border-radius: 13px;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: 0.25s ease;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-4px);
        }

        .stat-card .card-body {
            padding: 22px;
        }

        .stat-number {
            font-size: 30px;
            font-weight: 800;
            margin-bottom: 3px;
        }

        .stat-label {
            color: #718096;
            font-size: 13px;
            font-weight: 600;
        }

        .stat-icon {
            font-size: 32px;
        }

        /* APPLICANTS TABLE */

        .applicants-card {
            border: none;
            border-radius: 13px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .applicants-card .card-header {
            background: white;
            padding: 20px;
            border-bottom: 1px solid #e8edf4;
        }

        .applicants-card .card-header h5 {
            color: #173f73;
            font-weight: 750;
            margin: 0;
        }

        .table thead th {
            background: #f1f5f9;
            color: #526174;
            font-size: 12px;
            font-weight: 750;
            text-transform: uppercase;
            padding: 15px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 16px 15px;
            vertical-align: middle;
            font-size: 13px;
        }

        .table tbody tr:hover {
            background: #f8fbff;
        }

        .applicant-name {
            font-weight: 750;
            color: #173f73;
        }

        .applicant-email {
            font-size: 12px;
            color: #718096;
        }

        /* STATUS BADGES */

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 750;
        }

        .status-pending {
            background: #fff3cd;
            color: #946200;
        }

        .status-shortlisted {
            background: #d1fae5;
            color: #087443;
        }

        .status-rejected {
            background: #fee2e2;
            color: #b42318;
        }

        /* ACTION BUTTONS */

        .btn-shortlist {
            background: #16845b;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 700;
        }

        .btn-shortlist:hover {
            background: #116b49;
            color: white;
        }

        .btn-reject {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 700;
        }

        .btn-reject:hover {
            background: #bb2635;
            color: white;
        }

        .decision-actions form {
            display: inline-block;
            margin: 2px;
        }

        /* MOTIVATION */

        .motivation-text {
            max-width: 220px;
            white-space: normal;
            line-height: 1.5;
            color: #64748b;
        }

        /* EMPTY STATE */

        .empty-state {
            text-align: center;
            padding: 55px 20px;
        }

        .empty-state i {
            font-size: 55px;
            color: #9db5d1;
        }

        .empty-state h5 {
            color: #173f73;
            margin-top: 15px;
            font-weight: 750;
        }

        /* SEARCH */

        .search-box {
            max-width: 300px;
        }

        /* RESPONSIVENESS */

        @media(max-width: 768px) {

            .main-container {
                margin-top: 20px;
                padding: 0 12px;
            }

            .page-header {
                padding: 22px;
            }

            .page-header h2 {
                font-size: 22px;
            }

            .table {
                min-width: 950px;
            }

            .search-box {
                max-width: 100%;
                width: 100%;
            }

        }

        @media(prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }

    </style>

</head>

<body>

<!-- NAVIGATION -->
<?php include("navbar.php"); ?>


<div class="main-container">

    <!-- =====================================
         PAGE HEADER
    ====================================== -->

    <div class="page-header">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>

                <span class="badge bg-light text-primary mb-3">
                    <i class="bi bi-people-fill me-1"></i>
                    Research Collaboration Management
                </span>

                <h2>
                    <i class="bi bi-person-lines-fill me-2"></i>
                    Manage Applicants
                </h2>

                <p>
                    Review applications and select suitable researchers
                    for your collaboration project.
                </p>

            </div>

            <div class="text-end">

                <a href="view_calls.php" class="btn btn-light">

                    <i class="bi bi-arrow-left me-1"></i>
                    Back to Collaboration Calls

                </a>

            </div>

        </div>


        <div class="call-info">

            <div class="row g-3">

                <div class="col-md-6">

                    <small class="text-white-50">
                        COLLABORATION PROJECT
                    </small>

                    <h5 class="fw-bold mt-1 mb-0">
                        <?php echo e($project_title); ?>
                    </h5>

                </div>

                <div class="col-md-6">

                    <small class="text-white-50">
                        RESEARCH AREA
                    </small>

                    <h5 class="fw-bold mt-1 mb-0">
                        <?php echo e($research_area); ?>
                    </h5>

                </div>

            </div>

        </div>

    </div>


    <!-- =====================================
         SUCCESS / ERROR MESSAGES
    ====================================== -->

    <?php if ($message !== ""): ?>

        <div class="alert alert-<?php echo e($message_type); ?> alert-dismissible fade show">

            <?php if ($message_type === "success"): ?>

                <i class="bi bi-check-circle-fill me-2"></i>

            <?php else: ?>

                <i class="bi bi-exclamation-circle-fill me-2"></i>

            <?php endif; ?>

            <?php echo e($message); ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>


    <!-- =====================================
         APPLICATION STATISTICS
    ====================================== -->

    <div class="row g-3 mb-4">

        <!-- TOTAL APPLICANTS -->

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <div class="stat-number text-primary">
                            <?php echo $total_applicants; ?>
                        </div>

                        <div class="stat-label">
                            Total Applicants
                        </div>

                    </div>

                    <i class="bi bi-people-fill stat-icon text-primary"></i>

                </div>

            </div>

        </div>


        <!-- PENDING -->

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <div class="stat-number text-warning">
                            <?php echo $pending_count; ?>
                        </div>

                        <div class="stat-label">
                            Pending Applications
                        </div>

                    </div>

                    <i class="bi bi-hourglass-split stat-icon text-warning"></i>

                </div>

            </div>

        </div>


        <!-- SHORTLISTED -->

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <div class="stat-number text-success">
                            <?php echo $shortlisted_count; ?>
                        </div>

                        <div class="stat-label">
                            Shortlisted Members
                        </div>

                    </div>

                    <i class="bi bi-check-circle-fill stat-icon text-success"></i>

                </div>

            </div>

        </div>


        <!-- REJECTED -->

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <div class="stat-number text-danger">
                            <?php echo $rejected_count; ?>
                        </div>

                        <div class="stat-label">
                            Rejected Applications
                        </div>

                    </div>

                    <i class="bi bi-x-circle-fill stat-icon text-danger"></i>

                </div>

            </div>

        </div>

    </div>


    <!-- =====================================
         APPLICANTS TABLE
    ====================================== -->

    <div class="card applicants-card">

        <div class="card-header">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                <div>

                    <h5>
                        <i class="bi bi-person-check-fill me-2"></i>
                        Collaboration Applicants
                    </h5>

                    <small class="text-muted">
                        Review applicant details and make your decisions.
                    </small>

                </div>


                <div class="search-box">

                    <input
                        type="text"
                        id="applicantSearch"
                        class="form-control"
                        placeholder="Search applicants..."
                    >

                </div>

            </div>

        </div>


        <div class="card-body p-0">

            <?php if ($total_applicants > 0): ?>

                <div class="table-responsive">

                    <table class="table table-hover mb-0" id="applicantsTable">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Applicant</th>

                                <th>Institution</th>

                                <th>Phone</th>

                                <th>Motivation</th>

                                <th>Date Applied</th>

                                <th>Status</th>

                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php
                            $counter = 1;

                            foreach ($applicants as $applicant):

                                $application_id = (int)$applicant['application_id'];

                                $status = trim($applicant['status'] ?? 'Pending');

                                $status_key = strtolower($status);

                                if ($status_key === 'shortlisted') {
                                    $badge_class = 'status-shortlisted';
                                    $status_label = 'Shortlisted';

                                } elseif ($status_key === 'rejected') {
                                    $badge_class = 'status-rejected';
                                    $status_label = 'Rejected';

                                } else {
                                    $badge_class = 'status-pending';
                                    $status_label = 'Pending';
                                }

                            ?>

                                <tr>

                                    <!-- NUMBER -->

                                    <td>
                                        <?php echo $counter++; ?>
                                    </td>


                                    <!-- APPLICANT -->

                                    <td>

                                        <div class="applicant-name">
                                            <?php echo e($applicant['full_name']); ?>
                                        </div>

                                        <div class="applicant-email">
                                            <?php echo e($applicant['email']); ?>
                                        </div>

                                    </td>


                                    <!-- INSTITUTION -->

                                    <td>
                                        <?php echo e($applicant['institution']); ?>
                                    </td>


                                    <!-- PHONE -->

                                    <td>
                                        <?php echo e($applicant['phone_number']); ?>
                                    </td>


                                    <!-- MOTIVATION -->

                                    <td>

                                        <div class="motivation-text">

                                            <?php
                                            $motivation = $applicant['motivation'] ?? '';

                                            if ($motivation !== '') {
                                                echo e($motivation);
                                            } else {
                                                echo '<span class="text-muted">No motivation provided</span>';
                                            }
                                            ?>

                                        </div>

                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <?php

                                        if (!empty($applicant['application_date'])) {

                                            echo e(
                                                date(
                                                    'd M Y',
                                                    strtotime($applicant['application_date'])
                                                )
                                            );

                                        } else {

                                            echo "Not available";

                                        }

                                        ?>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <span class="status-badge <?php echo e($badge_class); ?>">

                                            <?php echo e($status_label); ?>

                                        </span>

                                    </td>


                                    <!-- ACTIONS -->

                                    <td>

                                        <div class="decision-actions">

                                            <?php if (
                                                $status_key !== 'shortlisted' &&
                                                $status_key !== 'rejected'
                                            ): ?>

                                                <!-- SHORTLIST FORM -->

                                                <form
                                                    method="POST"
                                                    action="view_applicants.php?call_id=<?php echo $call_id; ?>"
                                                    onsubmit="return confirm('Are you sure you want to shortlist this applicant?');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?php echo e($csrf_token); ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="call_id"
                                                        value="<?php echo $call_id; ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="application_id"
                                                        value="<?php echo $application_id; ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="decision"
                                                        value="Shortlisted"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn-shortlist"
                                                    >

                                                        <i class="bi bi-check-circle me-1"></i>
                                                        Shortlist

                                                    </button>

                                                </form>


                                                <!-- REJECT FORM -->

                                                <form
                                                    method="POST"
                                                    action="view_applicants.php?call_id=<?php echo $call_id; ?>"
                                                    onsubmit="return confirm('Are you sure you want to reject this application?');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?php echo e($csrf_token); ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="call_id"
                                                        value="<?php echo $call_id; ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="application_id"
                                                        value="<?php echo $application_id; ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="decision"
                                                        value="Rejected"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn-reject"
                                                    >

                                                        <i class="bi bi-x-circle me-1"></i>
                                                        Reject

                                                    </button>

                                                </form>


                                            <?php elseif ($status_key === 'shortlisted'): ?>

                                                <span class="badge bg-success p-2">

                                                    <i class="bi bi-check-circle-fill me-1"></i>
                                                    Shortlisted

                                                </span>


                                            <?php elseif ($status_key === 'rejected'): ?>

                                                <span class="badge bg-danger p-2">

                                                    <i class="bi bi-x-circle-fill me-1"></i>
                                                    Rejected

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


            <?php else: ?>

                <!-- EMPTY STATE -->

                <div class="empty-state">

                    <i class="bi bi-people"></i>

                    <h5>No Applicants Yet</h5>

                    <p class="text-muted">

                        No researchers have applied to this collaboration call.

                        Once researchers submit applications, their details
                        will appear here.

                    </p>

                    <a href="view_calls.php" class="btn btn-primary mt-2">

                        <i class="bi bi-arrow-left me-1"></i>
                        Back to Collaboration Calls

                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>



    <!-- FOOTER -->

    <footer class="text-center text-muted small mt-4 mb-4">

        &copy; <?php echo date("Y"); ?> GrantConnect.
        All Rights Reserved.

    </footer>

</div>


<!-- BOOTSTRAP JAVASCRIPT -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- APPLICANT SEARCH -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("applicantSearch");

    const table = document.getElementById("applicantsTable");

    if (searchInput && table) {

        searchInput.addEventListener("keyup", function () {

            const searchValue = this.value.toLowerCase();

            const rows = table.querySelectorAll("tbody tr");

            rows.forEach(function (row) {

                const rowText = row.textContent.toLowerCase();

                row.style.display = rowText.includes(searchValue)
                    ? ""
                    : "none";

            });

        });

    }

});

</script>

</body>
</html>


<?php
session_start();
require_once("db_connect.php");

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Validate collaboration call ID
$call_id = filter_input(INPUT_GET, 'call_id', FILTER_VALIDATE_INT);

if (!$call_id || $call_id < 1) {
    die("Invalid Collaboration Call.");
}

// Verify that the logged-in user owns this call
$check_stmt = mysqli_prepare(
    $conn,
    "SELECT project_title, research_area
     FROM collaboration_calls
     WHERE call_id = ? AND created_by = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($check_stmt, "ii", $call_id, $user_id);
mysqli_stmt_execute($check_stmt);

mysqli_stmt_bind_result(
    $check_stmt,
    $project_title,
    $research_area
);

if (!mysqli_stmt_fetch($check_stmt)) {
    mysqli_stmt_close($check_stmt);
    http_response_code(403);
    die("You are not allowed to manage applicants for this collaboration call.");
}

mysqli_stmt_close($check_stmt);

$project_title = (string) ($project_title ?? "");
$research_area = (string) ($research_area ?? "");

// Fetch applicants
$sql = "SELECT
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
        ORDER BY ca.application_date DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to prepare applicant query.");
}

mysqli_stmt_bind_param($stmt, "i", $call_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$applicants = [];

$total_applicants = 0;
$pending_count = 0;
$shortlisted_count = 0;
$rejected_count = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $applicants[] = $row;
    $total_applicants++;

    $status = strtolower(trim((string) ($row['status'] ?? 'pending')));

    if ($status === "shortlisted") {
        $shortlisted_count++;
    } elseif ($status === "rejected") {
        $rejected_count++;
    } else {
        $pending_count++;
    }
}

mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Applicants | GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>

        body {
            background: #f3f6fb;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #25344a;
        }

        /* Navigation */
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
        }

        .nav-back:hover {
            background: white;
            color: #142c50;
        }

        /* Main layout */
        .main-container {
            max-width: 1250px;
            margin: 40px auto;
            padding: 0 18px;
        }

        /* Page header */
        .page-header {
            background: linear-gradient(120deg, #142c50, #2563a6);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(20,44,80,0.12);
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
        }

        .page-header p {
            color: #dbeafe;
            margin-bottom: 0;
        }

        .project-label {
            color: #bfdbfe;
            font-size: 13px;
            margin-bottom: 7px;
        }

        /* Statistics */
        .stat-card {
            background: white;
            border: 1px solid #e5eaf2;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
            box-shadow: 0 4px 15px rgba(20,44,80,0.04);
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .stat-number {
            font-size: 26px;
            font-weight: 700;
            color: #142c50;
            margin-top: 12px;
        }

        .stat-label {
            color: #718096;
            font-size: 13px;
        }

        /* Applicants panel */
        .applicants-panel {
            background: white;
            border: 1px solid #e5eaf2;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 5px 18px rgba(20,44,80,0.05);
            margin-top: 25px;
        }

        .panel-heading {
            padding: 22px;
            border-bottom: 1px solid #edf1f6;
        }

        .panel-heading h4 {
            color: #142c50;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .search-input {
            border: 1px solid #d7dfeb;
            border-radius: 8px;
            padding: 11px 14px;
        }

        .search-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
        }

        /* Table */
        .table-responsive {
            padding: 0 20px 20px;
        }

        .table {
            vertical-align: middle;
            margin-top: 15px;
            min-width: 950px;
        }

        .table thead th {
            background: #f1f5f9;
            color: #34445c;
            font-size: 13px;
            padding: 15px 12px;
            border-bottom: 1px solid #dfe6ef;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 15px 12px;
            color: #526176;
            font-size: 13px;
            border-bottom: 1px solid #edf1f6;
        }

        .table tbody tr:hover {
            background: #f8fafc;
        }

        .applicant-name {
            font-weight: 700;
            color: #142c50;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-shortlisted {
            background: #dcfce7;
            color: #15803d;
        }

        .status-rejected {
            background: #fee2e2;
            color: #b91c1c;
        }

        .btn-shortlist {
            background: #16a34a;
            color: white;
            border: none;
            padding: 7px 11px;
            border-radius: 6px;
            font-size: 12px;
        }

        .btn-shortlist:hover {
            background: #15803d;
            color: white;
        }

        .btn-reject {
            background: #dc2626;
            color: white;
            border: none;
            padding: 7px 11px;
            border-radius: 6px;
            font-size: 12px;
        }

        .btn-reject:hover {
            background: #b91c1c;
            color: white;
        }

        .empty-state {
            padding: 55px 20px;
            text-align: center;
        }

        .empty-state i {
            font-size: 55px;
            color: #94a3b8;
        }

        .empty-state h4 {
            color: #142c50;
            font-weight: 700;
            margin-top: 15px;
        }

        .footer-note {
            text-align: center;
            color: #8491a3;
            font-size: 13px;
            padding: 25px 0;
        }

        @media(max-width: 576px) {

            .main-container {
                margin: 25px auto;
            }

            .page-header {
                padding: 23px;
            }

            .page-header h1 {
                font-size: 23px;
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

        <a href="view_calls.php" class="nav-back">
            <i class="bi bi-arrow-left"></i>
            Collaboration Calls
        </a>

    </div>

</nav>


<div class="main-container">

    <!-- PAGE HEADER -->
    <div class="page-header">

        <div class="project-label">
            APPLICANT MANAGEMENT
        </div>

        <h1>
            <i class="bi bi-people-fill me-2"></i>
            Manage Applicants
        </h1>

        <h5 class="mt-3 mb-2">
            <?php echo htmlspecialchars($project_title); ?>
        </h5>

        <p>
            Research Area:
            <?php echo htmlspecialchars($research_area); ?>
        </p>

        <p class="mt-3">
            Review applications, assess researcher motivation and
            select suitable collaboration team members.
        </p>

    </div>


    <!-- STATISTICS -->
    <div class="row g-3">

        <div class="col-md-3 col-6">

            <div class="stat-card">

                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>

                <div class="stat-number">
                    <?php echo $total_applicants; ?>
                </div>

                <div class="stat-label">
                    Total Applicants
                </div>

            </div>

        </div>


        <div class="col-md-3 col-6">

            <div class="stat-card">

                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-hourglass-split"></i>
                </div>

                <div class="stat-number">
                    <?php echo $pending_count; ?>
                </div>

                <div class="stat-label">
                    Pending
                </div>

            </div>

        </div>


        <div class="col-md-3 col-6">

            <div class="stat-card">

                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-person-check-fill"></i>
                </div>

                <div class="stat-number">
                    <?php echo $shortlisted_count; ?>
                </div>

                <div class="stat-label">
                    Shortlisted
                </div>

            </div>

        </div>


        <div class="col-md-3 col-6">

            <div class="stat-card">

                <div class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-person-x-fill"></i>
                </div>

                <div class="stat-number">
                    <?php echo $rejected_count; ?>
                </div>

                <div class="stat-label">
                    Rejected
                </div>

            </div>

        </div>

    </div>


    <!-- APPLICANTS TABLE -->
    <div class="applicants-panel">

        <div class="panel-heading">

            <div class="row align-items-center g-3">

                <div class="col-md-6">

                    <h4>Researcher Applications</h4>

                    <small class="text-muted">
                        Review and manage researchers who applied to your call.
                    </small>

                </div>


                <div class="col-md-6">

                    <input
                        type="text"
                        id="applicantSearch"
                        class="form-control search-input"
                        placeholder="Search by name, email or institution..."
                    >

                </div>

            </div>

        </div>


        <?php if ($total_applicants > 0): ?>

            <div class="table-responsive">

                <table class="table" id="applicantsTable">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Applicant</th>
                            <th>Email</th>
                            <th>Institution</th>
                            <th>Motivation</th>
                            <th>Applied On</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php $number = 1; ?>

                        <?php foreach ($applicants as $row): ?>

                            <?php
                                $application_id = (int) $row['application_id'];

                                $applicant_name = (string) ($row['full_name'] ?? "");
                                $applicant_email = (string) ($row['email'] ?? "");
                                $institution = (string) ($row['institution'] ?? "");
                                $motivation = (string) ($row['motivation'] ?? "");
                                $application_date = (string) ($row['application_date'] ?? "");

                                $current_status = trim((string) ($row['status'] ?? "Pending"));
                                $status_key = strtolower($current_status);

                                if ($status_key === "shortlisted") {
                                    $status_class = "status-shortlisted";
                                    $status_label = "Shortlisted";
                                } elseif ($status_key === "rejected") {
                                    $status_class = "status-rejected";
                                    $status_label = "Rejected";
                                } else {
                                    $status_class = "status-pending";
                                    $status_label = "Pending";
                                }
                            ?>

                            <tr class="applicant-row">

                                <td><?php echo $number++; ?></td>

                                <td>
                                    <span class="applicant-name">
                                        <?php echo htmlspecialchars($applicant_name); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($applicant_email); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($institution); ?>
                                </td>

                                <td style="max-width:220px; white-space:normal;">

                                    <?php echo nl2br(htmlspecialchars($motivation)); ?>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($application_date); ?>
                                </td>

                                <td>

                                    <span class="status-badge <?php echo $status_class; ?>">

                                        <?php echo htmlspecialchars($status_label); ?>

                                    </span>

                                </td>

                                <td>

                                    <div class="d-flex gap-2 flex-wrap">

                                        <?php if ($status_key !== "shortlisted"): ?>

                                            <form method="POST"
                                                  action="shortlist_members.php"
                                                  onsubmit="return confirm('Are you sure you want to shortlist this applicant?');">

                                                <input type="hidden"
                                                       name="application_id"
                                                       value="<?php echo $application_id; ?>">

                                                <input type="hidden"
                                                       name="call_id"
                                                       value="<?php echo $call_id; ?>">

                                                <button type="submit"
                                                        name="shortlist_application"
                                                        class="btn-shortlist">

                                                    <i class="bi bi-check-circle me-1"></i>
                                                    Shortlist

                                                </button>

                                            </form>

                                        <?php endif; ?>


                                        <?php if ($status_key !== "rejected"): ?>

                                            <form method="POST"
                                                  action="reject_application.php"
                                                  onsubmit="return confirm('Are you sure you want to reject this application?');">

                                                <input type="hidden"
                                                       name="application_id"
                                                       value="<?php echo $application_id; ?>">

                                                <input type="hidden"
                                                       name="call_id"
                                                       value="<?php echo $call_id; ?>">

                                                <button type="submit"
                                                        name="reject_application"
                                                        class="btn-reject">

                                                    <i class="bi bi-x-circle me-1"></i>
                                                    Reject

                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

                <div id="noResults"
                     class="text-center text-muted py-4"
                     style="display:none;">

                    No matching applicants found.

                </div>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <i class="bi bi-person-plus"></i>

                <h4>No Applicants Yet</h4>

                <p class="text-muted">
                    Researchers have not applied to this collaboration call yet.
                    Applications will appear here when submitted.
                </p>

                <a href="view_calls.php" class="btn btn-primary mt-3">
                    Back to Collaboration Calls
                </a>

            </div>

        <?php endif; ?>

    </div>


    <div class="footer-note">

        <i class="bi bi-shield-check me-1"></i>

        GrantConnect – Research Collaboration Management

    </div>

</div>


<!-- SEARCH SCRIPT -->
<script>

    const applicantSearch =
        document.getElementById("applicantSearch");

    if (applicantSearch) {

        applicantSearch.addEventListener("input", function() {

            const searchValue = this.value.toLowerCase().trim();

            const rows = document.querySelectorAll(".applicant-row");

            let visibleCount = 0;

            rows.forEach(function(row) {

                const rowText = row.innerText.toLowerCase();

                if (rowText.includes(searchValue)) {

                    row.style.display = "";
                    visibleCount++;

                } else {

                    row.style.display = "none";

                }

            });

            const noResults = document.getElementById("noResults");

            if (noResults) {
                noResults.style.display =
                    visibleCount === 0 ? "block" : "none";
            }

        });

    }

</script>

</body>
</html>

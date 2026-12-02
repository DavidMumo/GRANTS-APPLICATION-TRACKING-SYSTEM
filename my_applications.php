
<?php
session_start();
include("db_connect.php");

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Safely escape output
function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Retrieve applications belonging to the logged-in user
$sql = "
    SELECT
        ga.application_id,
        ga.grant_id,
        g.title,
        g.organization,
        ga.application_date,
        ga.proposal_file,
        ga.status,
        ga.feedback
    FROM grant_applications ga
    INNER JOIN grants g ON ga.grant_id = g.grant_id
    WHERE ga.user_id = ?
    ORDER BY ga.application_date DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to prepare application query: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$applications = [];

$total_applications = 0;
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;

while ($row = $result->fetch_assoc()) {

    $applications[] = $row;
    $total_applications++;

    $status = strtolower(trim((string)($row['status'] ?? 'pending')));

    if ($status === 'approved') {
        $approved_count++;
    } elseif ($status === 'rejected') {
        $rejected_count++;
    } else {
        $pending_count++;
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Applications | GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        :root {
            --primary: #173f73;
            --secondary: #2463a6;
            --light-bg: #f4f7fb;
            --text-dark: #243247;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: var(--light-bg);
            color: var(--text-dark);
            margin: 0;
        }

        .navbar {
            background: #fff;
            padding: 15px 5%;
            box-shadow: 0 2px 12px rgba(0,0,0,.06);
        }

        .brand {
            font-size: 23px;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
        }

        .brand span {
            color: #36a3a0;
        }

        .navbar .nav-link {
            color: #475569;
            font-weight: 600;
        }

        .page-container {
            max-width: 1250px;
            margin: auto;
            padding: 35px 20px 60px;
        }

        .hero {
            background: linear-gradient(120deg, #173f73, #2875b8);
            color: white;
            padding: 38px;
            border-radius: 20px;
            margin-bottom: 28px;
        }

        .hero h1 {
            font-size: 31px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .hero p {
            color: #e2edfa;
            margin-bottom: 0;
            line-height: 1.7;
        }

        .stat-card {
            background: white;
            padding: 21px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
        }

        .icon-blue {
            background: #e8f1fc;
            color: #2463a6;
        }

        .icon-orange {
            background: #fff2d9;
            color: #c47a00;
        }

        .icon-green {
            background: #dcfce7;
            color: #16845b;
        }

        .icon-red {
            background: #fee2e2;
            color: #dc2626;
        }

        .stat-card h3 {
            font-weight: 800;
            margin: 0;
            font-size: 24px;
        }

        .stat-card small {
            color: #64748b;
        }

        .filter-panel {
            background: white;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
            margin-bottom: 25px;
        }

        .form-control,
        .form-select {
            min-height: 46px;
            border-radius: 9px;
        }

        .applications-panel {
            background: white;
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
        }

        .table {
            vertical-align: middle;
            margin-bottom: 0;
        }

        .table thead th {
            background: #f0f5fb;
            color: #334155;
            font-size: 13px;
            padding: 16px 12px;
            white-space: nowrap;
            border-bottom: 1px solid #e2e8f0;
        }

        .table tbody td {
            padding: 16px 12px;
            font-size: 14px;
            color: #475569;
        }

        .table tbody tr:hover {
            background: #f8fbff;
        }

        .grant-title {
            color: var(--primary);
            font-weight: 700;
            max-width: 220px;
        }

        .organization {
            color: #64748b;
            font-size: 13px;
        }

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-pending {
            background: #fff2d9;
            color: #a16207;
        }

        .status-approved {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-other {
            background: #e2e8f0;
            color: #475569;
        }

        .proposal-btn {
            display: inline-block;
            text-decoration: none;
            background: #e8f1fc;
            color: #2463a6;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }

        .proposal-btn:hover {
            background: #d4e5fa;
            color: #173f73;
        }

        .no-proposal {
            color: #94a3b8;
            font-size: 13px;
        }

        .feedback-text {
            max-width: 220px;
            min-width: 130px;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .empty-state {
            background: white;
            border-radius: 16px;
            padding: 55px 20px;
            text-align: center;
            color: #64748b;
        }

        .empty-state i {
            font-size: 48px;
            color: #94a3b8;
        }

        .empty-state h4 {
            color: #334155;
            font-weight: 750;
        }

        footer {
            text-align: center;
            color: #64748b;
            padding: 25px 10px;
            font-size: 13px;
        }

        @media(max-width: 600px) {

            .hero {
                padding: 27px 22px;
            }

            .hero h1 {
                font-size: 25px;
            }

            .page-container {
                padding: 22px 14px 40px;
            }

            .applications-panel {
                padding: 12px;
            }
        }

    </style>

</head>

<body>

<!-- Navigation -->

<nav class="navbar navbar-expand-lg">

    <div class="container-fluid">

        <a href="dashboard.php" class="brand">
            Grant<span>Connect</span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

                <a class="nav-link" href="dashboard.php">
                    Dashboard
                </a>

                <a class="nav-link" href="view_grants.php">
                    Available Grants
                </a>

                <a class="nav-link active" href="my_applications.php">
                    My Applications
                </a>

                <a class="nav-link" href="view_calls.php">
                    Collaboration Calls
                </a>

                <a class="nav-link" href="profile.php">
                    <i class="bi bi-person-circle"></i>
                    My Profile
                </a>

            </div>

        </div>

    </div>

</nav>


<main class="page-container">

    <!-- Page Header -->

    <section class="hero">

        <h1>
            <i class="bi bi-folder-check me-2"></i>
            My Grant Applications
        </h1>

        <p>
            Monitor your submitted grant applications, track their progress,
            review application feedback and access your submitted proposals.
        </p>

    </section>


    <!-- Application Statistics -->

    <div class="row">

        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-collection"></i>
                </div>

                <div>
                    <h3><?php echo $total_applications; ?></h3>
                    <small>Total Applications</small>
                </div>

            </div>

        </div>


        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-clock-history"></i>
                </div>

                <div>
                    <h3><?php echo $pending_count; ?></h3>
                    <small>Pending</small>
                </div>

            </div>

        </div>


        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-icon icon-green">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div>
                    <h3><?php echo $approved_count; ?></h3>
                    <small>Approved</small>
                </div>

            </div>

        </div>


        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-icon icon-red">
                    <i class="bi bi-x-circle"></i>
                </div>

                <div>
                    <h3><?php echo $rejected_count; ?></h3>
                    <small>Rejected</small>
                </div>

            </div>

        </div>

    </div>


    <!-- Search and Filter -->

    <section class="filter-panel">

        <div class="row g-3 align-items-end">

            <div class="col-md-8">

                <label class="form-label fw-semibold">
                    Search Applications
                </label>

                <div class="input-group">

                    <span class="input-group-text bg-white">
                        <i class="bi bi-search"></i>
                    </span>

                    <input type="text"
                           id="applicationSearch"
                           class="form-control"
                           placeholder="Search by grant title or organisation...">

                </div>

            </div>


            <div class="col-md-4">

                <label class="form-label fw-semibold">
                    Filter by Status
                </label>

                <select id="statusFilter" class="form-select">

                    <option value="all">All Applications</option>

                    <option value="pending">Pending</option>

                    <option value="approved">Approved</option>

                    <option value="rejected">Rejected</option>

                </select>

            </div>

        </div>

    </section>


    <!-- Applications Table -->

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h4 class="fw-bold mb-0">
            Application Records
        </h4>

        <span class="text-muted small" id="resultCount">
            <?php echo $total_applications; ?> applications found
        </span>

    </div>


    <?php if ($total_applications > 0): ?>

        <section class="applications-panel">

            <div class="table-responsive">

                <table class="table table-hover" id="applicationsTable">

                    <thead>

                        <tr>

                            <th>Application ID</th>

                            <th>Grant Details</th>

                            <th>Date Applied</th>

                            <th>Proposal</th>

                            <th>Status</th>

                            <th>Feedback</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($applications as $row): ?>

                            <?php

                            $status = trim((string)($row['status'] ?? 'Pending'));

                            $status_lower = strtolower($status);

                            $status_class = 'status-other';

                            if ($status_lower === 'pending') {
                                $status_class = 'status-pending';
                            } elseif ($status_lower === 'approved') {
                                $status_class = 'status-approved';
                            } elseif ($status_lower === 'rejected') {
                                $status_class = 'status-rejected';
                            }

                            $search_text = strtolower(
                                (string)($row['title'] ?? '') . ' ' .
                                (string)($row['organization'] ?? '')
                            );

                            $proposal_file = trim((string)($row['proposal_file'] ?? ''));

                            ?>

                            <tr class="application-row"
                                data-search="<?php echo e($search_text); ?>"
                                data-status="<?php echo e($status_lower); ?>">

                                <td>
                                    <strong>
                                        #<?php echo (int)$row['application_id']; ?>
                                    </strong>
                                </td>


                                <td>

                                    <div class="grant-title">
                                        <?php echo e($row['title']); ?>
                                    </div>

                                    <div class="organization">
                                        <i class="bi bi-building me-1"></i>
                                        <?php echo e($row['organization']); ?>
                                    </div>

                                </td>


                                <td>

                                    <?php

                                    $date = $row['application_date'] ?? '';

                                    $timestamp = $date
                                        ? strtotime((string)$date)
                                        : false;

                                    echo $timestamp
                                        ? e(date('d M Y', $timestamp))
                                        : 'Not specified';

                                    ?>

                                </td>


                                <td>

                                    <?php if ($proposal_file !== ''): ?>

                                        <?php
                                        // Support stored paths and filename-only values.
                                        $proposal_path = str_replace('\\', '/', $proposal_file);

                                        if (preg_match('/^(https?:)?\/\//i', $proposal_path)) {
                                            $proposal_url = $proposal_path;
                                        } else {
                                            $proposal_url = 'uploads/' . implode(
                                                '/',
                                                array_map('rawurlencode', explode('/', ltrim($proposal_path, '/')))
                                            );
                                        }
                                        ?>

                                        <a href="<?php echo e($proposal_url); ?>"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="proposal-btn">

                                            <i class="bi bi-file-earmark-pdf me-1"></i>
                                            View Proposal

                                        </a>

                                    <?php else: ?>

                                        <span class="no-proposal">
                                            Not uploaded
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <span class="status-badge <?php echo e($status_class); ?>">

                                        <?php if ($status_lower === 'approved'): ?>

                                            <i class="bi bi-check-circle me-1"></i>

                                        <?php elseif ($status_lower === 'rejected'): ?>

                                            <i class="bi bi-x-circle me-1"></i>

                                        <?php else: ?>

                                            <i class="bi bi-clock me-1"></i>

                                        <?php endif; ?>

                                        <?php echo e($status); ?>

                                    </span>

                                </td>


                                <td>

                                    <div class="feedback-text">

                                        <?php

                                        $feedback = trim((string)($row['feedback'] ?? ''));

                                        echo $feedback !== ''
                                            ? e($feedback)
                                            : '<span class="text-muted">No feedback yet</span>';

                                        ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php else: ?>

        <div class="empty-state">

            <i class="bi bi-folder2-open"></i>

            <h4 class="mt-3">
                No Applications Yet
            </h4>

            <p>
                You have not submitted any grant applications.
                Explore available opportunities and submit your first application.
            </p>

            <a href="view_grants.php" class="btn btn-primary rounded-pill px-4 mt-2">

                <i class="bi bi-search me-1"></i>
                Explore Available Grants

            </a>

        </div>

    <?php endif; ?>


    <!-- No Search Results -->

    <div class="empty-state mt-3 d-none" id="noSearchResults">

        <i class="bi bi-search"></i>

        <h4 class="mt-3">
            No Matching Applications
        </h4>

        <p>
            Try changing your search term or status filter.
        </p>

    </div>


    <!-- Back Button -->

    <div class="mt-4">

        <a href="dashboard.php"
           class="btn btn-outline-primary rounded-pill px-4">

            <i class="bi bi-arrow-left me-1"></i>
            Back to Dashboard

        </a>

    </div>

</main>


<footer>

    &copy; <?php echo date('Y'); ?> GrantConnect |

    Grants Application Tracking and Collaboration Management System

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<script>

    const searchInput = document.getElementById('applicationSearch');

    const statusFilter = document.getElementById('statusFilter');

    const applicationRows = document.querySelectorAll('.application-row');

    const noResults = document.getElementById('noSearchResults');

    const resultCount = document.getElementById('resultCount');


    function filterApplications() {

        const searchValue = searchInput.value.toLowerCase().trim();

        const selectedStatus = statusFilter.value;

        let visibleCount = 0;


        applicationRows.forEach(function(row) {

            const searchText = row.dataset.search || '';

            const status = row.dataset.status || '';

            const matchesSearch = searchText.includes(searchValue);

            const matchesStatus =
                selectedStatus === 'all' || status === selectedStatus;


            if (matchesSearch && matchesStatus) {

                row.classList.remove('d-none');

                visibleCount++;

            } else {

                row.classList.add('d-none');

            }

        });


        resultCount.textContent = visibleCount + ' applications found';


        if (noResults) {

            noResults.classList.toggle('d-none', visibleCount !== 0);

        }

    }


    searchInput.addEventListener('input', filterApplications);

    statusFilter.addEventListener('change', filterApplications);

</script>

</body>
</html>

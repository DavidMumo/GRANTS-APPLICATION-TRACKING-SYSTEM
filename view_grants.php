
<?php
session_start();
require_once("db_connect.php");

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['full_name']
    ?? $_SESSION['fullname']
    ?? 'Researcher';

// Fetch all grants
$sql = "SELECT * FROM grants ORDER BY date_created DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to retrieve grants: " . mysqli_error($conn));
}

$total_grants = mysqli_num_rows($result);
$grants = [];

while ($row = mysqli_fetch_assoc($result)) {
    $grants[] = $row;
}

// Fetch active collaboration calls linked to grants
$collaboration_calls = [];

$collaboration_sql = "
    SELECT
        cc.call_id,
        cc.grant_application_id,
        cc.grant_id AS direct_grant_id,
        cc.project_title,
        cc.research_area,
        cc.description,
        cc.required_skills,
        cc.required_members,
        cc.deadline,
        cc.created_by,
        cc.user_id,
        COALESCE(cc.grant_id, ga.grant_id) AS linked_grant_id,
        COALESCE(u.full_name, 'Researcher') AS researcher_name

    FROM collaboration_calls cc

    LEFT JOIN grant_applications ga
        ON cc.grant_application_id = ga.application_id

    LEFT JOIN users u
        ON u.user_id = COALESCE(
            NULLIF(cc.created_by, 0),
            cc.user_id
        )

    WHERE
        (cc.deadline IS NULL OR cc.deadline >= CURDATE())
        AND COALESCE(cc.grant_id, ga.grant_id) IS NOT NULL

    ORDER BY cc.date_created DESC
";

$collaboration_result = mysqli_query($conn, $collaboration_sql);

if (!$collaboration_result) {
    die(
        "Unable to retrieve collaboration opportunities: "
        . mysqli_error($conn)
    );
}

while ($call = mysqli_fetch_assoc($collaboration_result)) {
    $linked_grant_id = (int)$call['linked_grant_id'];

    if (!isset($collaboration_calls[$linked_grant_id])) {
        $collaboration_calls[$linked_grant_id] = [];
    }

    $collaboration_calls[$linked_grant_id][] = $call;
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Available Grants | GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>
        :root {
            --primary: #173f73;
            --secondary: #2463a6;
            --light-bg: #f4f7fb;
            --text-dark: #243247;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: var(--light-bg);
            color: var(--text-dark);
            margin: 0;
        }

        /* NAVIGATION */
        .navbar {
            background: #fff;
            padding: 13px 5%;
            box-shadow: 0 2px 12px rgba(0,0,0,.06);
        }

        .brand {
            font-size: 22px;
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
            font-size: 14px;
        }

        .navbar .nav-link:hover,
        .navbar .nav-link.active {
            color: var(--secondary);
        }

        /* MAIN CONTAINER */
        .page-container {
            max-width: 1450px;
            margin: auto;
            padding: 25px 22px 45px;
        }

        /* HERO */
        .hero {
            background: linear-gradient(120deg, #173f73, #2875b8);
            color: white;
            padding: 27px 32px;
            border-radius: 16px;
            margin-bottom: 22px;
            position: relative;
            overflow: hidden;
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 210px;
            height: 210px;
            border: 30px solid rgba(255,255,255,.08);
            border-radius: 50%;
            right: -55px;
            top: -100px;
            pointer-events: none;
        }

        .hero h1 {
            font-weight: 800;
            font-size: 27px;
            margin-bottom: 7px;
        }

        .hero p {
            color: #e2edfa;
            max-width: 700px;
            margin-bottom: 0;
            font-size: 14px;
            line-height: 1.6;
        }

        /* SEARCH AND FILTER */
        .filter-panel {
            background: white;
            padding: 16px 19px;
            border-radius: 13px;
            box-shadow: 0 3px 12px rgba(0,0,0,.035);
            margin-bottom: 22px;
        }

        .form-control,
        .form-select {
            min-height: 42px;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-label {
            font-size: 13px;
            margin-bottom: 6px;
        }

        /* GRANT LIST */
        #grantList {
            align-items: flex-start;
        }

        .grant-item {
            display: flex;
            align-items: flex-start;
        }

        /* COMPACT GRANT CARD */
        .grant-card {
            width: 100%;
            height: auto;
            background: white;
            border: 1px solid #e8edf4;
            border-radius: 13px;
            padding: 17px;
            box-shadow: 0 3px 12px rgba(0,0,0,.035);
            transition: transform .2s ease, box-shadow .2s ease;
            display: flex;
            flex-direction: column;
        }

        .grant-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(20,55,95,.09);
        }

        .grant-icon {
            width: 39px;
            height: 39px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #eaf2fc;
            color: var(--secondary);
            font-size: 19px;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .status-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            border-radius: 30px;
            padding: 5px 10px;
            margin-bottom: 10px;
            width: fit-content;
        }

        .status-open {
            background: #dcfce7;
            color: #166534;
        }

        .status-closed {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-other {
            background: #e2e8f0;
            color: #475569;
        }

        .grant-card h5 {
            font-size: 17px;
            font-weight: 750;
            color: var(--primary);
            line-height: 1.35;
            margin-bottom: 6px;
            overflow-wrap: anywhere;
        }

        .organization {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 9px;
        }

        
/* LIMIT DESCRIPTION HEIGHT */
.description {
    color: #536174;
    font-size: 13px;
    line-height: 1.55;
    margin-bottom: 10px;

    display: -webkit-box;

    /* Standard property for modern browsers */
    line-clamp: 3;

    /* WebKit compatibility */
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;

    overflow: hidden;
}


        /* GRANT INFORMATION */
        .grant-details {
            border-top: 1px solid #edf0f5;
            padding-top: 10px;
            margin-top: 4px;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 9px;
            font-size: 12px;
        }

        .detail-item:last-child {
            margin-bottom: 0;
        }

        .detail-item span:first-child {
            color: #64748b;
            white-space: nowrap;
        }

        .detail-item strong {
            text-align: right;
            overflow-wrap: anywhere;
            max-width: 62%;
        }

        .funding {
            color: #16845b;
            font-size: 15px;
        }

        /* GRANT APPLY BUTTON */
        .apply-btn {
            display: block;
            width: 100%;
            text-align: center;
            background: var(--primary);
            color: white;
            text-decoration: none;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            margin-top: 12px;
            transition: .2s;
        }

        .apply-btn:hover {
            background: var(--secondary);
            color: white;
        }

        .apply-disabled {
            display: block;
            width: 100%;
            text-align: center;
            background: #e2e8f0;
            color: #64748b;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            margin-top: 12px;
        }

        /* COLLABORATION OPPORTUNITIES */
        .collaboration-section {
            background: #f0fdf7;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 11px;
            margin-top: 12px;
        }

        .collaboration-heading {
            color: #166534;
            font-weight: 800;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .collaboration-intro {
            color: #64748b;
            font-size: 11px;
            margin-bottom: 9px;
            line-height: 1.5;
        }

        .collaboration-item {
            background: white;
            border: 1px solid #dcfce7;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 8px;
        }

        .collaboration-item:last-child {
            margin-bottom: 0;
        }

        .collaboration-title {
            color: #173f73;
            font-size: 13px;
            font-weight: 750;
            margin-bottom: 7px;
        }

        .collaboration-meta {
            display: flex;
            flex-direction: column;
            gap: 5px;
            color: #64748b;
            font-size: 11px;
            margin-bottom: 9px;
        }

        .collaboration-apply-btn {
            display: block;
            background: #16845b;
            color: white;
            text-decoration: none;
            text-align: center;
            padding: 8px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 700;
            transition: .2s;
        }

        .collaboration-apply-btn:hover {
            background: #116b49;
            color: white;
        }

        /* EMPTY STATES */
        .empty-state {
            background: white;
            border-radius: 13px;
            padding: 40px 20px;
            text-align: center;
            color: #64748b;
        }

        .empty-state i {
            font-size: 40px;
            color: #94a3b8;
        }

        /* FOOTER */
        footer {
            text-align: center;
            color: #64748b;
            padding: 20px 10px;
            font-size: 12px;
        }

        /* RESPONSIVE DESIGN */
        @media (min-width: 1400px) {
            .page-container {
                max-width: 1500px;
            }
        }

        @media (max-width: 767px) {
            .page-container {
                padding: 20px 14px 35px;
            }

            .hero {
                padding: 23px 20px;
            }

            .hero h1 {
                font-size: 23px;
            }

            .grant-card {
                padding: 16px;
            }
        }

        @media (max-width: 480px) {
            .hero h1 {
                font-size: 21px;
            }

            .detail-item {
                font-size: 11px;
            }
        }
    </style>
</head>

<body>

<!-- NAVIGATION -->
<nav class="navbar navbar-expand-lg">

    <div class="container-fluid">

        <a href="dashboard.php" class="brand">
            Grant<span>Connect</span>
        </a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

                <a class="nav-link" href="dashboard.php">
                    Dashboard
                </a>

                <a class="nav-link active" href="view_grants.php">
                    Available Grants
                </a>

                <a class="nav-link" href="my_applications.php">
                    My Applications
                </a>

                <a class="nav-link" href="view_calls.php">
                    Collaboration Calls
                </a>

                <a class="nav-link" href="profile.php">
                    <i class="bi bi-person-circle"></i>
                    <?php echo e($user_name); ?>
                </a>

            </div>

        </div>

    </div>

</nav>

<main class="page-container">

    <!-- HERO SECTION -->
    <section class="hero">

        <h1>
            <i class="bi bi-mortarboard-fill me-2"></i>
            Explore Available Grants
        </h1>

        <p>
            Discover funding opportunities, support your research projects,
            and take the next step towards making your research ideas a reality.
            You can also discover collaboration opportunities created by other researchers.
        </p>

    </section>

    <!-- SEARCH AND FILTER -->
    <section class="filter-panel">

        <div class="row g-3 align-items-end">

            <div class="col-md-8">

                <label class="form-label fw-semibold">
                    Search grants
                </label>

                <div class="input-group">

                    <span class="input-group-text bg-white">
                        <i class="bi bi-search"></i>
                    </span>

                    <input
                        type="text"
                        id="grantSearch"
                        class="form-control"
                        placeholder="Search by grant title or organisation..."
                    >

                </div>

            </div>

            <div class="col-md-4">

                <label class="form-label fw-semibold">
                    Filter by status
                </label>

                <select id="statusFilter" class="form-select">

                    <option value="all">All grants</option>
                    <option value="open">Open grants</option>
                    <option value="closed">Closed grants</option>

                </select>

            </div>

        </div>

    </section>

    <!-- GRANT LIST HEADING -->
    <div class="d-flex justify-content-between align-items-center mb-3">

        <h4 class="fw-bold mb-0" style="font-size:19px;">
            Funding Opportunities
        </h4>

        <span class="text-muted small" id="resultCount">
            <?php echo $total_grants; ?> grants found
        </span>

    </div>

    <!-- GRANT CARDS -->
    <div class="row g-3" id="grantList">

        <?php if ($total_grants > 0): ?>

            <?php foreach ($grants as $row): ?>

                <?php
                    $status = trim((string)($row['status'] ?? 'Open'));
                    $status_lower = strtolower($status);

                    $status_class = 'status-other';

                    if ($status_lower === 'open') {
                        $status_class = 'status-open';
                    } elseif ($status_lower === 'closed') {
                        $status_class = 'status-closed';
                    }

                    $deadline = $row['deadline'] ?? '';

                    $deadline_timestamp = $deadline
                        ? strtotime((string)$deadline)
                        : false;

                    $deadline_text = $deadline_timestamp
                        ? date('d M Y', $deadline_timestamp)
                        : 'Not specified';

                    $is_open = $status_lower === 'open';

                    $search_text = strtolower(
                        (string)($row['title'] ?? '') . ' ' .
                        (string)($row['organization'] ?? '')
                    );

                    $current_grant_id = (int)$row['grant_id'];

                    $grant_calls = $collaboration_calls[$current_grant_id] ?? [];
                ?>

                <div class="col-lg-4 col-md-6 grant-item"
                     data-search="<?php echo e($search_text); ?>"
                     data-status="<?php echo e($status_lower); ?>">

                    <div class="grant-card">

                        <!-- GRANT ICON -->
                        <div class="grant-icon">
                            <i class="bi bi-award-fill"></i>
                        </div>

                        <!-- GRANT STATUS -->
                        <span class="status-badge <?php echo e($status_class); ?>">

                            <i class="bi bi-circle-fill me-1"
                               style="font-size:8px;"></i>

                            <?php echo e($status); ?>

                        </span>

                        <!-- GRANT TITLE -->
                        <h5>
                            <?php echo e($row['title'] ?? ''); ?>
                        </h5>

                        <!-- ORGANIZATION -->
                        <div class="organization">

                            <i class="bi bi-building me-1"></i>

                            <?php echo e($row['organization'] ?? ''); ?>

                        </div>

                        <!-- DESCRIPTION -->
                        <p class="description">
                            <?php echo e($row['description'] ?? ''); ?>
                        </p>

                        <!-- GRANT DETAILS -->
                        <div class="grant-details">

                            <div class="detail-item">

                                <span>
                                    <i class="bi bi-cash-stack me-1"></i>
                                    Funding
                                </span>

                                <strong class="funding">
                                    Ksh <?php echo number_format(
                                        (float)($row['funding_amount'] ?? 0)
                                    ); ?>
                                </strong>

                            </div>

                            <div class="detail-item">

                                <span>
                                    <i class="bi bi-calendar-event me-1"></i>
                                    Deadline
                                </span>

                                <strong>
                                    <?php echo e($deadline_text); ?>
                                </strong>

                            </div>

                            <?php if (!empty($row['eligibility'])): ?>

                                <div class="detail-item">

                                    <span>
                                        <i class="bi bi-people me-1"></i>
                                        Eligibility
                                    </span>

                                    <strong title="<?php echo e($row['eligibility']); ?>">

                                        <?php
                                            $eligibility = (string)$row['eligibility'];

                                            echo e(
                                                strlen($eligibility) > 35
                                                ? substr($eligibility, 0, 35) . '...'
                                                : $eligibility
                                            );
                                        ?>

                                    </strong>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- COLLABORATION OPPORTUNITIES -->
                        <?php if (!empty($grant_calls)): ?>

                            <div class="collaboration-section">

                                <div class="collaboration-heading">

                                    <i class="bi bi-people-fill me-2"></i>
                                    Collaboration Opportunities

                                </div>

                                <p class="collaboration-intro">
                                    Researchers have created collaboration
                                    calls linked to this grant.
                                </p>

                                <?php foreach ($grant_calls as $call): ?>

                                    <div class="collaboration-item">

                                        <div class="collaboration-title">
                                            <?php echo e($call['project_title']); ?>
                                        </div>

                                        <div class="collaboration-meta">

                                            <span>
                                                <i class="bi bi-person-circle me-1"></i>

                                                <?php echo e(
                                                    $call['researcher_name'] ?: 'Researcher'
                                                ); ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-people me-1"></i>

                                                <?php echo (int)$call['required_members']; ?>
                                                members needed
                                            </span>

                                            <span>
                                                <i class="bi bi-calendar-event me-1"></i>
                                                Deadline:

                                                <?php
                                                    $call_deadline = !empty($call['deadline'])
                                                        ? strtotime((string)$call['deadline'])
                                                        : false;

                                                    echo $call_deadline
                                                        ? e(date('d M Y', $call_deadline))
                                                        : 'Not specified';
                                                ?>
                                            </span>

                                        </div>

                                        <a
                                            href="apply_call.php?call_id=<?php echo (int)$call['call_id']; ?>"
                                            class="collaboration-apply-btn"
                                        >
                                            <i class="bi bi-person-plus-fill me-1"></i>
                                            Apply for Collaboration
                                        </a>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        <!-- GRANT APPLICATION BUTTON -->
                        <?php if ($is_open): ?>

                            <a
                                class="apply-btn"
                                href="apply_grant.php?grant_id=<?php echo (int)$row['grant_id']; ?>"
                            >
                                Apply for Grant
                                <i class="bi bi-arrow-right ms-1"></i>
                            </a>

                        <?php else: ?>

                            <span class="apply-disabled">
                                Grant Applications Closed
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="col-12">

                <div class="empty-state">

                    <i class="bi bi-folder2-open"></i>

                    <h4 class="mt-3">
                        No Grants Available
                    </h4>

                    <p>
                        There are currently no grants listed.
                        Please check again later.
                    </p>

                </div>

            </div>

        <?php endif; ?>

        <!-- NO SEARCH RESULTS -->
        <div class="col-12 d-none" id="noSearchResults">

            <div class="empty-state">

                <i class="bi bi-search"></i>

                <h4 class="mt-3">
                    No Matching Grants Found
                </h4>

                <p>
                    Try changing your search term or grant status filter.
                </p>

            </div>

        </div>

    </div>

    <!-- BACK TO DASHBOARD -->
    <div class="mt-4">

        <a href="dashboard.php"
           class="btn btn-outline-primary rounded-pill px-4">

            <i class="bi bi-arrow-left me-1"></i>
            Back to Dashboard

        </a>

    </div>

</main>

<!-- FOOTER -->
<footer>

    &copy; <?php echo date('Y'); ?> GrantConnect |
    Grants Application Tracking and Collaboration Management System

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const searchInput = document.getElementById('grantSearch');
    const statusFilter = document.getElementById('statusFilter');
    const grantItems = document.querySelectorAll('.grant-item');
    const noResults = document.getElementById('noSearchResults');
    const resultCount = document.getElementById('resultCount');

    function filterGrants() {

        const searchValue = searchInput.value.toLowerCase().trim();
        const selectedStatus = statusFilter.value;

        let visibleCount = 0;

        grantItems.forEach(function(item) {

            const searchText = item.dataset.search || '';
            const status = item.dataset.status || '';

            const matchesSearch = searchText.includes(searchValue);

            const matchesStatus =
                selectedStatus === 'all' || status === selectedStatus;

            if (matchesSearch && matchesStatus) {

                item.classList.remove('d-none');
                visibleCount++;

            } else {

                item.classList.add('d-none');

            }

        });

        resultCount.textContent = visibleCount + ' grants found';

        if (noResults) {
            noResults.classList.toggle('d-none', visibleCount !== 0);
        }
    }

    searchInput.addEventListener('input', filterGrants);
    statusFilter.addEventListener('change', filterGrants);
</script>

</body>
</html>

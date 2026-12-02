
<?php
session_start();
require_once("db_connect.php");

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int) $_SESSION['user_id'];

// Fetch collaboration calls and their creators
$sql = "SELECT
            collaboration_calls.*,
            users.full_name
        FROM collaboration_calls
        INNER JOIN users
            ON collaboration_calls.created_by = users.user_id
        ORDER BY collaboration_calls.date_created DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to retrieve collaboration calls: " .
        htmlspecialchars(mysqli_error($conn)));
}

// Count collaboration calls
$total_calls = mysqli_num_rows($result);

// Store results for display and filtering
$calls = [];

while ($row = mysqli_fetch_assoc($result)) {
    $calls[] = $row;
}

$today = date("Y-m-d");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Collaboration Calls | GrantConnect</title>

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
            transition: 0.3s;
        }

        .nav-back:hover {
            background: white;
            color: #142c50;
        }

        /* Main content */
        .main-container {
            max-width: 1150px;
            margin: 40px auto;
            padding: 0 18px;
        }

        /* Page heading */
        .page-header {
            background: linear-gradient(120deg, #142c50, #2563a6);
            color: white;
            padding: 32px;
            border-radius: 15px;
            margin-bottom: 28px;
            box-shadow: 0 8px 25px rgba(20,44,80,0.12);
        }

        .page-header h1 {
            font-size: 29px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #dbeafe;
            margin-bottom: 0;
        }

        .header-icon {
            width: 55px;
            height: 55px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 16px;
        }

        /* Summary */
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5eaf2;
            box-shadow: 0 4px 15px rgba(20,44,80,0.04);
            margin-bottom: 25px;
        }

        .summary-number {
            color: #2563eb;
            font-size: 27px;
            font-weight: 700;
        }

        .summary-label {
            color: #718096;
            font-size: 13px;
        }

        /* Search */
        .search-panel {
            background: white;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5eaf2;
            margin-bottom: 25px;
        }

        .search-panel .form-control,
        .search-panel .form-select {
            border-radius: 8px;
            padding: 11px 13px;
            border-color: #d7dfeb;
        }

        .search-panel .form-control:focus,
        .search-panel .form-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
        }

        /* Collaboration cards */
        .call-card {
            background: white;
            border: 1px solid #e5eaf2;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 22px;
            box-shadow: 0 5px 18px rgba(20,44,80,0.05);
            transition: 0.25s;
        }

        .call-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(20,44,80,0.10);
        }

        .call-title {
            color: #142c50;
            font-size: 21px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .research-badge {
            display: inline-block;
            background: #eaf2ff;
            color: #2563eb;
            border-radius: 20px;
            padding: 6px 13px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-open {
            background: #dcfce7;
            color: #15803d;
        }

        .status-expired {
            background: #fee2e2;
            color: #b91c1c;
        }

        .call-description {
            color: #5b687a;
            line-height: 1.7;
            margin-top: 18px;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .call-details {
            background: #f8fafc;
            border-radius: 10px;
            padding: 17px;
            margin: 20px 0;
        }

        .detail-item {
            margin-bottom: 12px;
            color: #526176;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .detail-item:last-child {
            margin-bottom: 0;
        }

        .detail-item i {
            color: #2563eb;
            margin-right: 8px;
        }

        .call-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-apply {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-apply:hover {
            background: #1749b8;
            color: white;
        }

        .btn-applicants {
            background: #142c50;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-applicants:hover {
            background: #254c7c;
            color: white;
        }

        .btn-disabled {
            background: #e2e8f0;
            color: #64748b;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: not-allowed;
        }

        /* Empty results */
        .empty-state {
            background: white;
            padding: 55px 20px;
            border-radius: 14px;
            text-align: center;
            border: 1px solid #e5eaf2;
        }

        .empty-state i {
            font-size: 55px;
            color: #94a3b8;
        }

        .empty-state h4 {
            color: #142c50;
            margin-top: 18px;
            font-weight: 700;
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
                padding: 24px;
            }

            .page-header h1 {
                font-size: 23px;
            }

            .call-card {
                padding: 19px;
            }

            .call-actions {
                flex-direction: column;
            }

            .call-actions a {
                width: 100%;
                text-align: center;
            }
        }

    </style>

</head>

<body>

<!-- NAVIGATION BAR -->
<nav class="top-navbar">

    <div class="container d-flex justify-content-between align-items-center">

        <a href="dashboard.php" class="brand">
            <i class="bi bi-diagram-3-fill"></i>
            GrantConnect
        </a>

        <a href="dashboard.php" class="nav-back">
            <i class="bi bi-arrow-left"></i>
            Dashboard
        </a>

    </div>

</nav>


<!-- MAIN CONTENT -->
<div class="main-container">

    <!-- PAGE HEADER -->
    <div class="page-header">

        <div class="header-icon">
            <i class="bi bi-people-fill"></i>
        </div>

        <h1>Available Collaboration Calls</h1>

        <p>
            Discover research opportunities, connect with other researchers
            and build meaningful research partnerships.
        </p>

    </div>


    <!-- SUMMARY -->
    <div class="summary-card">

        <div class="d-flex align-items-center gap-3">

            <div>
                <i class="bi bi-collection-fill fs-2 text-primary"></i>
            </div>

            <div>

                <div class="summary-number">
                    <?php echo $total_calls; ?>
                </div>

                <div class="summary-label">
                    Total Collaboration Calls
                </div>

            </div>

        </div>

    </div>


    <!-- SEARCH AND FILTER -->
    <div class="search-panel">

        <div class="row g-3">

            <div class="col-md-8">

                <label class="form-label fw-semibold">
                    Search Collaboration Calls
                </label>

                <div class="input-group">

                    <span class="input-group-text bg-white">
                        <i class="bi bi-search text-primary"></i>
                    </span>

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control"
                        placeholder="Search by project title, research area or skills..."
                    >

                </div>

            </div>


            <div class="col-md-4">

                <label class="form-label fw-semibold">
                    Filter by Status
                </label>

                <select id="statusFilter" class="form-select">

                    <option value="all">All Calls</option>
                    <option value="open">Open Calls</option>
                    <option value="expired">Expired Calls</option>

                </select>

            </div>

        </div>

    </div>


    <!-- COLLABORATION CALLS -->
    <div id="callsContainer">

        <?php if ($total_calls > 0): ?>

            <?php foreach ($calls as $row): ?>

                <?php
                    $call_id = (int) $row['call_id'];
                    $creator_id = (int) $row['created_by'];

                    $is_owner = ($current_user_id === $creator_id);

                    $deadline = (string) ($row['deadline'] ?? "");

                    $is_expired = (
                        $deadline !== "" &&
                        $deadline < $today
                    );

                    $status = $is_expired ? "expired" : "open";

                    $project_title = (string) ($row['project_title'] ?? "");
                    $research_area = (string) ($row['research_area'] ?? "");
                    $description = (string) ($row['description'] ?? "");
                    $required_skills = (string) ($row['required_skills'] ?? "");
                    $required_members = (int) ($row['required_members'] ?? 0);
                    $creator_name = (string) ($row['full_name'] ?? "Researcher");
                ?>

                <div class="call-card collaboration-item"

                     data-search="<?php
                        echo htmlspecialchars(
                            strtolower(
                                $project_title . " " .
                                $research_area . " " .
                                $required_skills . " " .
                                $creator_name
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        );
                     ?>"

                     data-status="<?php echo $status; ?>">

                    <!-- CARD HEADING -->
                    <div class="d-flex justify-content-between
                                align-items-start flex-wrap gap-2">

                        <div>

                            <h2 class="call-title">
                                <?php echo htmlspecialchars($project_title); ?>
                            </h2>

                            <span class="research-badge">

                                <i class="bi bi-bookmark-fill me-1"></i>

                                <?php echo htmlspecialchars($research_area); ?>

                            </span>

                        </div>


                        <div>

                            <?php if ($is_expired): ?>

                                <span class="status-badge status-expired">
                                    <i class="bi bi-clock-history me-1"></i>
                                    Expired
                                </span>

                            <?php else: ?>

                                <span class="status-badge status-open">
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                    Open
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>


                    <!-- DESCRIPTION -->
                    <div class="call-description">

                        <?php echo nl2br(htmlspecialchars($description)); ?>

                    </div>


                    <!-- CALL DETAILS -->
                    <div class="call-details">

                        <div class="detail-item">

                            <i class="bi bi-tools"></i>

                            <strong>Required Skills:</strong>

                            <?php echo nl2br(htmlspecialchars($required_skills)); ?>

                        </div>


                        <div class="detail-item">

                            <i class="bi bi-people"></i>

                            <strong>Required Additional Members:</strong>

                            <?php echo $required_members; ?>

                        </div>


                        <div class="detail-item">

                            <i class="bi bi-calendar-event"></i>

                            <strong>Application Deadline:</strong>

                            <?php
                                echo $deadline !== ""
                                    ? htmlspecialchars($deadline)
                                    : "Not specified";
                            ?>

                        </div>


                        <div class="detail-item">

                            <i class="bi bi-person-circle"></i>

                            <strong>Posted By:</strong>

                            <?php echo htmlspecialchars($creator_name); ?>

                        </div>

                    </div>


                    <!-- ACTION BUTTONS -->
                    <div class="call-actions">

                        <?php if ($is_owner): ?>

                            <span class="btn btn-light border text-primary">
                                <i class="bi bi-person-check-fill me-1"></i>
                                Your Collaboration Call
                            </span>

                            <a
                                href="view_applicants.php?call_id=<?php echo $call_id; ?>"
                                class="btn btn-applicants"
                            >

                                <i class="bi bi-people-fill me-2"></i>
                                View Applicants

                            </a>

                        <?php elseif ($is_expired): ?>

                            <button type="button" class="btn btn-disabled" disabled>

                                <i class="bi bi-lock-fill me-2"></i>
                                Applications Closed

                            </button>

                        <?php else: ?>

                            <a
                                href="apply_call.php?call_id=<?php echo $call_id; ?>"
                                class="btn btn-apply"
                            >

                                <i class="bi bi-send-fill me-2"></i>
                                Apply Now

                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-state">

                <i class="bi bi-people"></i>

                <h4>No Collaboration Calls Available</h4>

                <p class="text-muted">
                    There are currently no collaboration opportunities.
                    Please check again later.
                </p>

            </div>

        <?php endif; ?>


        <!-- NO SEARCH RESULTS -->
        <div id="noSearchResults"
             class="empty-state"
             style="display:none;">

            <i class="bi bi-search"></i>

            <h4>No Matching Calls Found</h4>

            <p class="text-muted">
                Try changing your search keywords or status filter.
            </p>

        </div>

    </div>


    <!-- FOOTER -->
    <div class="footer-note">

        <i class="bi bi-shield-check me-1"></i>

        GrantConnect – Grants Application Tracking and Collaboration Management System

    </div>

</div>


<!-- SEARCH AND FILTER SCRIPT -->
<script>

    const searchInput = document.getElementById("searchInput");
    const statusFilter = document.getElementById("statusFilter");

    const collaborationItems =
        document.querySelectorAll(".collaboration-item");

    const noSearchResults =
        document.getElementById("noSearchResults");

    function filterCalls() {

        const searchValue =
            searchInput.value.toLowerCase().trim();

        const selectedStatus =
            statusFilter.value;

        let visibleCount = 0;

        collaborationItems.forEach(function(card) {

            const searchText = card.dataset.search;
            const status = card.dataset.status;

            const matchesSearch =
                searchText.includes(searchValue);

            const matchesStatus =
                selectedStatus === "all" ||
                status === selectedStatus;

            if (matchesSearch && matchesStatus) {

                card.style.display = "block";
                visibleCount++;

            } else {

                card.style.display = "none";

            }

        });

        noSearchResults.style.display =
            visibleCount === 0 ? "block" : "none";
    }

    searchInput.addEventListener("input", filterCalls);

    statusFilter.addEventListener("change", filterCalls);

</script>

</body>
</html>

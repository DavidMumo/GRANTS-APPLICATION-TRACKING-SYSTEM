
<?php
session_start();
require_once("db_connect.php");

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Escape output safely
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Fetch only collaboration calls created by the logged-in user.
// The subqueries calculate applicant and shortlisted-member counts.
$sql = "
    SELECT
        cc.call_id,
        cc.project_title,
        cc.research_area,
        cc.description,
        cc.required_skills,
        cc.required_members,
        cc.deadline,
        cc.created_by,

        (
            SELECT COUNT(*)
            FROM collaboration_applications ca
            WHERE ca.call_id = cc.call_id
        ) AS applicant_count,

        (
            SELECT COUNT(*)
            FROM shortlisted_members sm
            WHERE sm.call_id = cc.call_id
        ) AS shortlisted_count

    FROM collaboration_calls cc
    WHERE cc.created_by = ?
    ORDER BY cc.call_id DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to prepare collaboration calls query.");
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Unable to retrieve your collaboration calls.");
}

$calls = [];

while ($row = mysqli_fetch_assoc($result)) {
    $calls[] = $row;
}

mysqli_stmt_close($stmt);

$total_calls = count($calls);
$today = date("Y-m-d");

$total_applicants = 0;
$total_shortlisted = 0;

foreach ($calls as $call) {
    $total_applicants += (int)$call['applicant_count'];
    $total_shortlisted += (int)$call['shortlisted_count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Collaboration Calls | GrantConnect</title>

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

        .top-navbar {
            background: #142c50;
            padding: 16px 0;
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
            border: 1px solid rgba(255,255,255,.4);
            border-radius: 7px;
        }

        .nav-back:hover {
            background: white;
            color: #142c50;
        }

        .main-container {
            max-width: 1150px;
            margin: 35px auto;
            padding: 0 18px;
        }

        .page-header {
            background: linear-gradient(120deg, #142c50, #2563a6);
            color: white;
            padding: 32px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 29px;
            font-weight: 700;
        }

        .page-header p {
            color: #dbeafe;
            margin-bottom: 0;
        }

        .summary-card {
            background: white;
            border: 1px solid #e5eaf2;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
        }

        .summary-number {
            font-size: 28px;
            font-weight: 700;
            color: #2563eb;
        }

        .summary-label {
            color: #718096;
            font-size: 13px;
        }

        .call-card {
            background: white;
            border: 1px solid #e5eaf2;
            border-radius: 14px;
            padding: 25px;
            margin-top: 22px;
            box-shadow: 0 5px 18px rgba(20,44,80,.05);
        }

        .call-title {
            color: #142c50;
            font-size: 21px;
            font-weight: 700;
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

        .call-details {
            background: #f8fafc;
            border-radius: 10px;
            padding: 17px;
            margin-top: 20px;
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

        .call-description {
            color: #5b687a;
            line-height: 1.7;
            margin-top: 15px;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .call-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-applicants {
            background: #142c50;
            color: white;
        }

        .btn-applicants:hover {
            background: #254c7c;
            color: white;
        }

        .btn-shortlisted {
            background: #15803d;
            color: white;
        }

        .btn-shortlisted:hover {
            background: #166534;
            color: white;
        }

        .empty-state {
            background: white;
            padding: 55px 20px;
            border-radius: 14px;
            text-align: center;
            border: 1px solid #e5eaf2;
            margin-top: 22px;
        }

        .empty-state i {
            font-size: 55px;
            color: #94a3b8;
        }

        .footer-note {
            text-align: center;
            color: #8491a3;
            font-size: 13px;
            padding: 25px 0;
        }

        @media(max-width: 576px) {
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

<div class="main-container">

    <div class="page-header">
        <h1>
            <i class="bi bi-people-fill me-2"></i>
            My Collaboration Calls
        </h1>

        <p>
            Manage your research collaboration opportunities,
            review applicants and monitor shortlisted members.
        </p>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3">

        <div class="col-md-4">
            <div class="summary-card">
                <div class="summary-number">
                    <?php echo $total_calls; ?>
                </div>
                <div class="summary-label">Calls Created</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-card">
                <div class="summary-number">
                    <?php echo $total_applicants; ?>
                </div>
                <div class="summary-label">Total Applicants</div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-card">
                <div class="summary-number">
                    <?php echo $total_shortlisted; ?>
                </div>
                <div class="summary-label">Shortlisted Members</div>
            </div>
        </div>

    </div>

    <!-- COLLABORATION CALLS -->
    <?php if ($total_calls > 0): ?>

        <?php foreach ($calls as $call): ?>

            <?php
                $call_id = (int)$call['call_id'];
                $deadline = (string)($call['deadline'] ?? '');

                $is_expired = (
                    $deadline !== '' &&
                    $deadline < $today
                );

                $applicant_count = (int)$call['applicant_count'];
                $shortlisted_count = (int)$call['shortlisted_count'];
            ?>

            <div class="call-card">

                <div class="d-flex justify-content-between
                            align-items-start flex-wrap gap-2">

                    <div>
                        <h2 class="call-title">
                            <?php echo e($call['project_title']); ?>
                        </h2>

                        <span class="research-badge">
                            <i class="bi bi-bookmark-fill me-1"></i>
                            <?php echo e($call['research_area']); ?>
                        </span>
                    </div>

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

                <div class="call-description">
                    <?php echo nl2br(e($call['description'])); ?>
                </div>

                <div class="call-details">

                    <div class="detail-item">
                        <i class="bi bi-tools"></i>
                        <strong>Required Skills:</strong>
                        <?php echo nl2br(e($call['required_skills'])); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-person-plus"></i>
                        <strong>Required Additional Members:</strong>
                        <?php echo (int)$call['required_members']; ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-calendar-event"></i>
                        <strong>Deadline:</strong>
                        <?php echo $deadline !== '' ? e($deadline) : 'Not specified'; ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-people"></i>
                        <strong>Applicants:</strong>
                        <?php echo $applicant_count; ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-person-check"></i>
                        <strong>Shortlisted Members:</strong>
                        <?php echo $shortlisted_count; ?>
                    </div>

                </div>

                <div class="call-actions">

                    <a
                        href="view_applicants.php?call_id=<?php echo $call_id; ?>"
                        class="btn btn-applicants"
                    >
                        <i class="bi bi-people-fill me-1"></i>
                        View Applicants
                    </a>

                    <a
                        href="view_shortlisted_members.php?call_id=<?php echo $call_id; ?>"
                        class="btn btn-shortlisted"
                    >
                        <i class="bi bi-person-check-fill me-1"></i>
                        View Shortlisted Members
                    </a>

                    <a href="find_researchers.php?call_id=<?php echo (int)$call['call_id']; ?>"
   class="btn btn-primary btn-sm">
    <i class="bi bi-person-plus-fill"></i>
    Find Potential Collaborators
</a>

<a href="manage_invitations.php?call_id=<?= (int)$call['call_id'] ?>"
   class="btn btn-outline-primary btn-sm">
    <i class="bi bi-envelope-paper"></i>
    Manage Invitations
</a>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">
            <i class="bi bi-people"></i>

            <h4 class="mt-3">You Have Not Created Any Collaboration Calls</h4>

            <p class="text-muted">
                Create a collaboration call to invite other researchers
                to participate in your research project.
            </p>

            <a href="create_call.php" class="btn btn-primary mt-2">
                <i class="bi bi-plus-circle me-1"></i>
                Create Collaboration Call
            </a>
        </div>

    <?php endif; ?>

    <div class="footer-note">
        <i class="bi bi-shield-check me-1"></i>
        GrantConnect – Grants Application Tracking and Collaboration Management System
    </div>

</div>

</body>
</html>

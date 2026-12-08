
<?php
session_start();
require_once("db_connect.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$call_id = filter_input(INPUT_GET, 'call_id', FILTER_VALIDATE_INT);

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (!$call_id || $call_id <= 0) {
    die("Invalid collaboration call.");
}

/*
|--------------------------------------------------------------------------
| Confirm that the logged-in user owns this collaboration call
|--------------------------------------------------------------------------
*/
$call_sql = "
    SELECT call_id, project_title, research_area, deadline
    FROM collaboration_calls
    WHERE call_id = ? AND created_by = ?
    LIMIT 1
";

$call_stmt = $conn->prepare($call_sql);

if (!$call_stmt) {
    die("Unable to prepare call query.");
}

$call_stmt->bind_param("ii", $call_id, $user_id);
$call_stmt->execute();

$call_result = $call_stmt->get_result();
$call = $call_result->fetch_assoc();

$call_stmt->close();

if (!$call) {
    http_response_code(403);
    die("You are not authorised to manage invitations for this call.");
}

/*
|--------------------------------------------------------------------------
| Fetch invitations and invited researchers
|--------------------------------------------------------------------------
*/
$invitation_sql = "
    SELECT
        ci.invitation_id,
        ci.message,
        ci.status,
        ci.invited_at,
        ci.responded_at,
        u.user_id,
        u.full_name,
        u.email,
        u.institution,
        u.specialization,
        u.highest_degree
    FROM collaboration_invitations ci
    INNER JOIN users u ON ci.invitee_id = u.user_id
    WHERE ci.call_id = ?
      AND ci.inviter_id = ?
    ORDER BY ci.invited_at DESC
";

$invitation_stmt = $conn->prepare($invitation_sql);

if (!$invitation_stmt) {
    die("Unable to prepare invitations query.");
}

$invitation_stmt->bind_param("ii", $call_id, $user_id);
$invitation_stmt->execute();

$invitations = $invitation_stmt->get_result();

/*
|--------------------------------------------------------------------------
| Invitation statistics
|--------------------------------------------------------------------------
*/
$total = 0;
$pending = 0;
$accepted = 0;
$declined = 0;

$rows = [];

while ($invitation = $invitations->fetch_assoc()) {
    $rows[] = $invitation;
    $total++;

    if ($invitation['status'] === 'Pending') {
        $pending++;
    } elseif ($invitation['status'] === 'Accepted') {
        $accepted++;
    } elseif ($invitation['status'] === 'Declined') {
        $declined++;
    }
}

$invitation_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Invitations | GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
            color: #243247;
        }

        .topbar {
            background: #12345a;
            color: white;
            padding: 20px 0;
        }

        .page-container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 18px;
        }

        .page-heading {
            font-weight: 700;
            color: #12345a;
        }

        .call-panel,
        .invitation-panel {
            background: white;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.05);
        }

        .stat-card {
            background: white;
            border-radius: 13px;
            padding: 20px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.05);
            height: 100%;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }

        .stat-icon {
            font-size: 25px;
            color: #1769aa;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-accepted {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-declined {
            background: #f8d7da;
            color: #842029;
        }

        .researcher-name {
            font-weight: 700;
            color: #12345a;
        }

        .message-box {
            background: #f7f9fc;
            border-left: 3px solid #1769aa;
            padding: 10px 13px;
            border-radius: 5px;
            font-size: 14px;
        }

        .table th {
            background: #f1f5f9;
            color: #34445b;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .empty-state {
            padding: 55px 15px;
            text-align: center;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 48px;
            color: #9aabc0;
        }

        @media (max-width: 768px) {
            .call-panel,
            .invitation-panel {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="mb-1">
                <i class="bi bi-envelope-paper me-2"></i>GrantConnect
            </h4>
            <small>Collaboration Invitation Management</small>
        </div>

        <a href="my_collaboration_calls.php"
           class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left me-1"></i>
            My Collaboration Calls
        </a>
    </div>
</header>

<main class="page-container">

    <div class="mb-4">
        <h2 class="page-heading">Sent Invitations</h2>
        <p class="text-muted mb-0">
            Monitor researchers invited to join your collaboration opportunity.
        </p>
    </div>

    <section class="call-panel mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <span class="badge text-bg-primary mb-2">
                    Collaboration Call #<?= e($call['call_id']) ?>
                </span>

                <h4 class="mb-2"><?= e($call['project_title']) ?></h4>

                <p class="text-muted mb-1">
                    <i class="bi bi-diagram-3 me-1"></i>
                    <?= e($call['research_area']) ?>
                </p>

                <p class="text-muted mb-0">
                    <i class="bi bi-calendar-event me-1"></i>
                    Deadline:
                    <?= $call['deadline']
                        ? e(date('d M Y', strtotime($call['deadline'])))
                        : 'Not specified' ?>
                </p>
            </div>

            <a href="find_researchers.php?call_id=<?= e($call_id) ?>"
               class="btn btn-primary">
                <i class="bi bi-search me-1"></i>
                Find Researchers
            </a>
        </div>
    </section>

    <!-- Invitation statistics -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <i class="bi bi-envelope stat-icon"></i>
                <div class="stat-number"><?= $total ?></div>
                <div class="stat-label">Total Invitations</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <i class="bi bi-hourglass-split text-warning stat-icon"></i>
                <div class="stat-number"><?= $pending ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <i class="bi bi-check-circle text-success stat-icon"></i>
                <div class="stat-number"><?= $accepted ?></div>
                <div class="stat-label">Accepted</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <i class="bi bi-x-circle text-danger stat-icon"></i>
                <div class="stat-number"><?= $declined ?></div>
                <div class="stat-label">Declined</div>
            </div>
        </div>

    </div>

    <!-- Invitation records -->
    <section class="invitation-panel">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="mb-0">Researchers Invited</h5>

            <span class="text-muted small">
                <?= $total ?> invitation(s)
            </span>
        </div>

        <?php if (count($rows) > 0): ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Researcher</th>
                            <th>Professional Details</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Invited On</th>
                            <th>Responded On</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($rows as $row): ?>

                        <?php
                        $status_class = 'status-pending';

                        if ($row['status'] === 'Accepted') {
                            $status_class = 'status-accepted';
                        } elseif ($row['status'] === 'Declined') {
                            $status_class = 'status-declined';
                        }
                        ?>

                        <tr>
                            <td>
                                <div class="researcher-name">
                                    <?= e($row['full_name']) ?>
                                </div>

                                <small class="text-muted">
                                    <?= e($row['email']) ?>
                                </small>

                                <?php if (!empty($row['institution'])): ?>
                                    <div class="small text-muted mt-1">
                                        <?= e($row['institution']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($row['specialization'])): ?>
                                    <div><?= e($row['specialization']) ?></div>
                                <?php endif; ?>

                                <?php if (!empty($row['highest_degree'])): ?>
                                    <small class="text-muted">
                                        <?= e($row['highest_degree']) ?>
                                    </small>
                                <?php endif; ?>

                                <?php if (empty($row['specialization']) &&
                                          empty($row['highest_degree'])): ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </td>

                            <td style="min-width: 180px;">
                                <?php if (!empty($row['message'])): ?>
                                    <div class="message-box">
                                        <?= nl2br(e($row['message'])) ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">No message</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="status <?= $status_class ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= e(date('d M Y', strtotime($row['invited_at']))) ?>
                            </td>

                            <td>
                                <?php if (!empty($row['responded_at'])): ?>
                                    <?= e(date('d M Y', strtotime($row['responded_at']))) ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <i class="bi bi-envelope-open d-block mb-3"></i>

                <h5>No invitations sent yet</h5>

                <p class="mb-3">
                    You have not invited any researchers to this collaboration call.
                </p>

                <a href="find_researchers.php?call_id=<?= e($call_id) ?>"
                   class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>
                    Find Researchers
                </a>
            </div>

        <?php endif; ?>

    </section>

    <div class="mt-4">
        <a href="view_applicants.php?call_id=<?= e($call_id) ?>"
           class="btn btn-outline-primary">
            <i class="bi bi-people me-1"></i>
            View Formal Applicants
        </a>

        <a href="my_collaboration_calls.php"
           class="btn btn-outline-secondary">
            Back to My Calls
        </a>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

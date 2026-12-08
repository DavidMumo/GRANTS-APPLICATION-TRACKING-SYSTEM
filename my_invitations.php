
<?php
session_start();
require_once("db_connect.php");

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$feedback = '';
$feedback_type = 'info';

// Handle invitation response
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submitted_token) ||
        !hash_equals($csrf_token, $submitted_token)
    ) {
        die("Invalid security token. Please refresh and try again.");
    }

    $invitation_id = filter_input(
        INPUT_POST,
        'invitation_id',
        FILTER_VALIDATE_INT
    );

    $decision = $_POST['decision'] ?? '';

    if (
        !$invitation_id ||
        !in_array($decision, ['Accepted', 'Declined'], true)
    ) {
        $feedback = "Invalid invitation response.";
        $feedback_type = "danger";
    } else {

        // Update only invitations belonging to the logged-in researcher
        // and which are still pending.
        $update_sql = "
            UPDATE collaboration_invitations
            SET status = ?, responded_at = CURRENT_TIMESTAMP
            WHERE invitation_id = ?
              AND invitee_id = ?
              AND status = 'Pending'
        ";

        $update_stmt = $conn->prepare($update_sql);

        if (!$update_stmt) {
            $feedback = "Unable to process your response.";
            $feedback_type = "danger";
        } else {

            $update_stmt->bind_param(
                "sii",
                $decision,
                $invitation_id,
                $user_id
            );

            if ($update_stmt->execute() && $update_stmt->affected_rows > 0) {

                if ($decision === 'Accepted') {
                    $feedback = "Invitation accepted successfully. You can now open the collaboration call and apply.";
                    $feedback_type = "success";
                } else {
                    $feedback = "You have declined the collaboration invitation.";
                    $feedback_type = "warning";
                }

            } else {
                $feedback = "This invitation may already have been answered or is unavailable.";
                $feedback_type = "warning";
            }

            $update_stmt->close();
        }
    }
}

// Fetch invitations received by the logged-in user
$sql = "
    SELECT
        ci.invitation_id,
        ci.call_id,
        ci.inviter_id,
        ci.message,
        ci.status,
        ci.invited_at,
        ci.responded_at,

        cc.project_title,
        cc.research_area,
        cc.description,
        cc.required_skills,
        cc.required_members,
        cc.deadline,

        u.full_name AS inviter_name,
        u.institution AS inviter_institution

    FROM collaboration_invitations ci

    INNER JOIN collaboration_calls cc
        ON ci.call_id = cc.call_id

    INNER JOIN users u
        ON ci.inviter_id = u.user_id

    WHERE ci.invitee_id = ?

    ORDER BY
        CASE
            WHEN ci.status = 'Pending' THEN 1
            WHEN ci.status = 'Accepted' THEN 2
            ELSE 3
        END,
        ci.invited_at DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to retrieve invitations. Please check the database structure.");
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$invitations = [];

while ($row = $result->fetch_assoc()) {
    $invitations[] = $row;
}

$stmt->close();

// Calculate invitation statistics
$total_invitations = count($invitations);
$pending_count = 0;
$accepted_count = 0;
$declined_count = 0;

foreach ($invitations as $invitation) {
    if ($invitation['status'] === 'Pending') {
        $pending_count++;
    } elseif ($invitation['status'] === 'Accepted') {
        $accepted_count++;
    } elseif ($invitation['status'] === 'Declined') {
        $declined_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Invitations | GrantConnect</title>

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

        .invitation-card {
            background: white;
            border: 1px solid #e5eaf2;
            border-radius: 14px;
            padding: 25px;
            margin-top: 22px;
            box-shadow: 0 5px 18px rgba(20,44,80,.05);
        }

        .project-title {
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
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .pending {
            background: #fef3c7;
            color: #92400e;
        }

        .accepted {
            background: #dcfce7;
            color: #15803d;
        }

        .declined {
            background: #fee2e2;
            color: #b91c1c;
        }

        .invitation-details {
            background: #f8fafc;
            border-radius: 10px;
            padding: 18px;
            margin-top: 18px;
        }

        .detail-item {
            margin-bottom: 11px;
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

        .invitation-message {
            border-left: 4px solid #2563eb;
            background: #eff6ff;
            padding: 14px;
            margin-top: 17px;
            border-radius: 5px;
            color: #334155;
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

            .invitation-card {
                padding: 19px;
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
            <i class="bi bi-envelope-paper-fill me-2"></i>
            My Collaboration Invitations
        </h1>

        <p>
            View invitations from researchers and respond to collaboration opportunities.
        </p>

    </div>

    <?php if ($feedback !== ''): ?>
        <div class="alert alert-<?php echo e($feedback_type); ?> alert-dismissible fade show">
            <?php echo e($feedback); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- INVITATION STATISTICS -->

    <div class="row g-3">

        <div class="col-md-3 col-6">
            <div class="summary-card">
                <div class="summary-number">
                    <?php echo $total_invitations; ?>
                </div>
                <div class="summary-label">Total Invitations</div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="summary-card">
                <div class="summary-number text-warning">
                    <?php echo $pending_count; ?>
                </div>
                <div class="summary-label">Pending</div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="summary-card">
                <div class="summary-number text-success">
                    <?php echo $accepted_count; ?>
                </div>
                <div class="summary-label">Accepted</div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="summary-card">
                <div class="summary-number text-danger">
                    <?php echo $declined_count; ?>
                </div>
                <div class="summary-label">Declined</div>
            </div>
        </div>

    </div>

    <!-- INVITATION LIST -->

    <?php if ($total_invitations > 0): ?>

        <?php foreach ($invitations as $invitation): ?>

            <div class="invitation-card">

                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

                    <div>

                        <h2 class="project-title">
                            <?php echo e($invitation['project_title']); ?>
                        </h2>

                        <span class="research-badge">
                            <i class="bi bi-bookmark-fill me-1"></i>
                            <?php echo e($invitation['research_area']); ?>
                        </span>

                    </div>

                    <span class="status-badge <?php echo strtolower(e($invitation['status'])); ?>">
                        <?php echo e($invitation['status']); ?>
                    </span>

                </div>

                <div class="invitation-details">

                    <div class="detail-item">
                        <i class="bi bi-person-circle"></i>
                        <strong>Invited by:</strong>
                        <?php echo e($invitation['inviter_name']); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-building"></i>
                        <strong>Institution:</strong>
                        <?php echo e($invitation['inviter_institution'] ?: 'Not provided'); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-calendar-event"></i>
                        <strong>Invitation Date:</strong>
                        <?php echo e($invitation['invited_at']); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-people"></i>
                        <strong>Additional Members Required:</strong>
                        <?php echo (int)$invitation['required_members']; ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-tools"></i>
                        <strong>Required Skills:</strong>
                        <?php echo nl2br(e($invitation['required_skills'])); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-calendar-check"></i>
                        <strong>Application Deadline:</strong>
                        <?php echo e($invitation['deadline'] ?: 'Not specified'); ?>
                    </div>

                </div>

                <?php if (!empty($invitation['description'])): ?>

                    <div class="mt-3">
                        <strong>Project Description</strong>

                        <p class="text-muted mt-1">
                            <?php echo nl2br(e($invitation['description'])); ?>
                        </p>
                    </div>

                <?php endif; ?>

                <?php if (!empty($invitation['message'])): ?>

                    <div class="invitation-message">
                        <strong>
                            <i class="bi bi-chat-left-text"></i>
                            Invitation Message
                        </strong>

                        <p class="mb-0 mt-2">
                            <?php echo nl2br(e($invitation['message'])); ?>
                        </p>
                    </div>

                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2 mt-4">

                    <?php if ($invitation['status'] === 'Pending'): ?>

                        <form method="POST" action="my_invitations.php">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?php echo e($csrf_token); ?>">

                            <input type="hidden"
                                   name="invitation_id"
                                   value="<?php echo (int)$invitation['invitation_id']; ?>">

                            <input type="hidden"
                                   name="decision"
                                   value="Accepted">

                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle me-1"></i>
                                Accept Invitation
                            </button>

                        </form>

                        <form method="POST" action="my_invitations.php"
                              onsubmit="return confirm('Are you sure you want to decline this invitation?');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?php echo e($csrf_token); ?>">

                            <input type="hidden"
                                   name="invitation_id"
                                   value="<?php echo (int)$invitation['invitation_id']; ?>">

                            <input type="hidden"
                                   name="decision"
                                   value="Declined">

                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-x-circle me-1"></i>
                                Decline Invitation
                            </button>

                        </form>

                    <?php elseif ($invitation['status'] === 'Accepted'): ?>

                        <a href="apply_call.php?call_id=<?php echo (int)$invitation['call_id']; ?>"
                           class="btn btn-primary">
                            <i class="bi bi-file-earmark-text me-1"></i>
                            Proceed to Apply
                        </a>

                    <?php endif; ?>

                </div>

                <?php if ($invitation['status'] === 'Accepted'): ?>
                    <div class="alert alert-success mt-3 mb-0">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        You accepted this invitation. You can now proceed to submit your collaboration application.
                    </div>
                <?php elseif ($invitation['status'] === 'Declined'): ?>
                    <div class="alert alert-secondary mt-3 mb-0">
                        You declined this collaboration invitation.
                    </div>
                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">

            <i class="bi bi-envelope-open"></i>

            <h4 class="mt-3">No Invitations Yet</h4>

            <p class="text-muted">
                When researchers invite you to join their collaboration calls,
                the invitations will appear here.
            </p>

            <a href="view_calls.php" class="btn btn-primary mt-2">
                <i class="bi bi-search me-1"></i>
                Explore Collaboration Calls
            </a>

        </div>

    <?php endif; ?>

    <div class="footer-note">
        <i class="bi bi-shield-check me-1"></i>
        GrantConnect – Grants Application Tracking and Collaboration Management System
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
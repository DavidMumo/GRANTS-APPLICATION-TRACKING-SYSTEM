
<?php
session_start();
require_once("db_connect.php");

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Escape output
function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Validate call ID
if (
    !isset($_GET['call_id']) ||
    !ctype_digit((string)$_GET['call_id'])
) {
    die("Invalid collaboration call selected.");
}

$call_id = (int)$_GET['call_id'];

// Verify that the logged-in user owns this collaboration call
$call_stmt = mysqli_prepare($conn, "
    SELECT call_id, project_title, research_area, created_by
    FROM collaboration_calls
    WHERE call_id = ? AND created_by = ?
    LIMIT 1
");

if (!$call_stmt) {
    die("Unable to prepare collaboration call query.");
}

mysqli_stmt_bind_param($call_stmt, "ii", $call_id, $user_id);
mysqli_stmt_execute($call_stmt);

$call_result = mysqli_stmt_get_result($call_stmt);
$call = mysqli_fetch_assoc($call_result);

mysqli_stmt_close($call_stmt);

if (!$call) {
    http_response_code(403);
    die("Access denied. You can only view shortlisted members for your own collaboration calls.");
}

// Retrieve shortlisted members and their researcher details
$sql = "
    SELECT
        sm.shortlist_id,
        sm.call_id,
        sm.applicant_id,
        sm.shortlisted_date,
        sm.remarks,

        u.full_name,
        u.email,
        u.phone_number,
        u.institution,
        u.specialization,
        u.highest_degree,
        u.bio,
        u.orcid_link,
        u.linkedin_link,
        u.cv_path

    FROM shortlisted_members sm

    INNER JOIN users u
        ON sm.applicant_id = u.user_id

    WHERE sm.call_id = ?

    ORDER BY sm.shortlisted_date DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to prepare shortlisted members query.");
}

mysqli_stmt_bind_param($stmt, "i", $call_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Unable to retrieve shortlisted members.");
}

$members = [];

while ($row = mysqli_fetch_assoc($result)) {
    $members[] = $row;
}

mysqli_stmt_close($stmt);

$total_members = count($members);

// Count applications for this call
$count_stmt = mysqli_prepare($conn, "
    SELECT COUNT(*)
    FROM collaboration_applications
    WHERE call_id = ?
");

$total_applicants = 0;

if ($count_stmt) {
    mysqli_stmt_bind_param($count_stmt, "i", $call_id);
    mysqli_stmt_execute($count_stmt);
    mysqli_stmt_bind_result($count_stmt, $total_applicants);
    mysqli_stmt_fetch($count_stmt);
    mysqli_stmt_close($count_stmt);
}

// Format a safe CV link
function validCvPath(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    $path = str_replace("\\", "/", trim($path));

    // Only allow files inside uploads/cvs/
    if (!preg_match(
        '#^uploads/cvs/[a-zA-Z0-9._-]+\.pdf$#i',
        $path
    )) {
        return null;
    }

    return $path;
}

// Validate professional profile links
function validProfileUrl(?string $url): ?string
{
    if (!$url) {
        return null;
    }

    $url = trim($url);

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $scheme = strtolower(
        (string)parse_url($url, PHP_URL_SCHEME)
    );

    return in_array($scheme, ['http', 'https'], true)
        ? $url
        : null;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Shortlisted Members | GrantConnect</title>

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
            font-size: 28px;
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
            color: #2563eb;
            font-size: 28px;
            font-weight: 700;
        }

        .summary-label {
            color: #718096;
            font-size: 13px;
        }

        .member-card {
            background: white;
            border: 1px solid #e5eaf2;
            border-radius: 14px;
            padding: 24px;
            margin-top: 20px;
            box-shadow: 0 5px 18px rgba(20,44,80,.05);
        }

        .member-name {
            color: #142c50;
            font-size: 20px;
            font-weight: 700;
        }

        .shortlisted-badge {
            display: inline-block;
            background: #dcfce7;
            color: #15803d;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .member-details {
            background: #f8fafc;
            border-radius: 10px;
            padding: 17px;
            margin-top: 18px;
        }

        .detail-item {
            margin-bottom: 12px;
            font-size: 14px;
            color: #526176;
            overflow-wrap: anywhere;
        }

        .detail-item:last-child {
            margin-bottom: 0;
        }

        .detail-item i {
            color: #2563eb;
            margin-right: 8px;
        }

        .profile-link {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        .profile-link:hover {
            text-decoration: underline;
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

            .member-card {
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

        <a href="my_collaboration_calls.php" class="nav-back">
            <i class="bi bi-arrow-left"></i>
            My Calls
        </a>

    </div>
</nav>

<div class="main-container">

    <!-- PAGE HEADER -->
    <div class="page-header">

        <h1>
            <i class="bi bi-person-check-fill me-2"></i>
            Shortlisted Members
        </h1>

        <p>
            Review the researchers selected for your collaboration opportunity.
        </p>

        <hr class="border-light">

        <h5><?php echo e($call['project_title']); ?></h5>

        <p class="mb-0">
            Research Area: <?php echo e($call['research_area']); ?>
        </p>

    </div>

    <!-- SUMMARY -->
    <div class="row g-3">

        <div class="col-md-6">
            <div class="summary-card">
                <div class="summary-number">
                    <?php echo $total_applicants; ?>
                </div>

                <div class="summary-label">
                    Total Applicants
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="summary-card">
                <div class="summary-number">
                    <?php echo $total_members; ?>
                </div>

                <div class="summary-label">
                    Shortlisted Members
                </div>
            </div>
        </div>

    </div>

    <!-- SHORTLISTED MEMBERS -->
    <?php if ($total_members > 0): ?>

        <?php foreach ($members as $member): ?>

            <?php
                $profile_url = validProfileUrl(
                    $member['orcid_link'] ?: $member['linkedin_link']
                );

                $cv_path = validCvPath($member['cv_path'] ?? null);
            ?>

            <div class="member-card">

                <div class="d-flex justify-content-between
                            align-items-start flex-wrap gap-2">

                    <div>
                        <h3 class="member-name">
                            <i class="bi bi-person-circle me-2"></i>
                            <?php echo e($member['full_name']); ?>
                        </h3>

                        <span class="shortlisted-badge">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            Shortlisted
                        </span>
                    </div>

                    <small class="text-muted">
                        Selected:
                        <?php echo e($member['shortlisted_date']); ?>
                    </small>

                </div>

                <div class="member-details">

                    <div class="detail-item">
                        <i class="bi bi-envelope"></i>
                        <strong>Email:</strong>
                        <?php echo e($member['email']); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-telephone"></i>
                        <strong>Phone:</strong>
                        <?php echo e($member['phone_number']); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-building"></i>
                        <strong>Institution:</strong>
                        <?php echo e($member['institution']); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-mortarboard"></i>
                        <strong>Highest Qualification:</strong>
                        <?php echo e($member['highest_degree']); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-book"></i>
                        <strong>Specialisation:</strong>
                        <?php echo e($member['specialization']); ?>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-person-lines-fill"></i>
                        <strong>Researcher Biography:</strong><br>
                        <?php echo nl2br(e($member['bio'])); ?>
                    </div>

                    <?php if ($profile_url): ?>
                        <div class="detail-item">
                            <i class="bi bi-link-45deg"></i>
                            <strong>Professional Profile:</strong>

                            <a href="<?php echo e($profile_url); ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="profile-link">
                                View Profile
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if ($cv_path): ?>
                        <div class="detail-item">
                            <i class="bi bi-file-earmark-pdf"></i>
                            <strong>CV:</strong>

                            <a href="<?php echo e($cv_path); ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="profile-link">
                                View CV
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($member['remarks'])): ?>
                        <div class="detail-item">
                            <i class="bi bi-chat-left-text"></i>
                            <strong>Remarks:</strong>
                            <?php echo e($member['remarks']); ?>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">

            <i class="bi bi-person-x"></i>

            <h4 class="mt-3">No Shortlisted Members Yet</h4>

            <p class="text-muted">
                No applicants have been shortlisted for this collaboration call.
                Review your applicants and shortlist suitable researchers.
            </p>

            <a href="view_applicants.php?call_id=<?php echo $call_id; ?>"
               class="btn btn-primary mt-2">

                <i class="bi bi-people-fill me-1"></i>
                View Applicants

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


<?php
session_start();
require_once("db_connect.php");

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$call_id = filter_input(INPUT_GET, 'call_id', FILTER_VALIDATE_INT);

if (!$call_id || $call_id < 1) {
    die("Invalid collaboration call.");
}

// Confirm that the logged-in user owns this call
$call_sql = "
    SELECT call_id, project_title, research_area, required_skills,
           required_members, deadline
    FROM collaboration_calls
    WHERE call_id = ? AND created_by = ?
    LIMIT 1
";

$call_stmt = $conn->prepare($call_sql);

if (!$call_stmt) {
    die("Unable to load collaboration call.");
}

$call_stmt->bind_param("ii", $call_id, $user_id);
$call_stmt->execute();

$call_result = $call_stmt->get_result();
$call = $call_result->fetch_assoc();
$call_stmt->close();

if (!$call) {
    die("You are not authorised to manage this collaboration call.");
}

// Search filters
$search = trim($_GET['search'] ?? '');
$specialization = trim($_GET['specialization'] ?? '');
$institution = trim($_GET['institution'] ?? '');
$degree = trim($_GET['degree'] ?? '');

$researchers = [];
$error = "";

// Build researcher search query
$sql = "
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.institution,
        u.specialization,
        u.highest_degree,
        u.bio,
        u.orcid_link,
        u.linkedin_link,
        ci.status AS invitation_status
    FROM users u
    LEFT JOIN collaboration_invitations ci
        ON ci.invitee_id = u.user_id
        AND ci.call_id = ?
    WHERE u.user_id != ?
      AND u.role IN ('Researcher', 'Collaborator')
";

$params = [$call_id, $user_id];
$types = "ii";

if ($search !== '') {
    $sql .= "
        AND (
            u.full_name LIKE ?
            OR u.email LIKE ?
            OR u.institution LIKE ?
            OR u.specialization LIKE ?
            OR u.bio LIKE ?
        )
    ";

    $term = "%" . $search . "%";

    for ($i = 0; $i < 5; $i++) {
        $params[] = $term;
        $types .= "s";
    }
}

if ($specialization !== '') {
    $sql .= " AND u.specialization LIKE ?";
    $params[] = "%" . $specialization . "%";
    $types .= "s";
}

if ($institution !== '') {
    $sql .= " AND u.institution LIKE ?";
    $params[] = "%" . $institution . "%";
    $types .= "s";
}

if ($degree !== '') {
    $sql .= " AND u.highest_degree = ?";
    $params[] = $degree;
    $types .= "s";
}

$sql .= " ORDER BY u.full_name ASC LIMIT 100";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $error = "Unable to search researchers. Please check the database structure.";
} else {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $researchers[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Researchers | GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .page-header {
            background: linear-gradient(135deg, #123b65, #2563a6);
            color: white;
            padding: 30px;
            border-radius: 14px;
            margin-bottom: 25px;
        }

        .search-card,
        .researcher-card {
            background: white;
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .researcher-card {
            height: 100%;
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .researcher-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 22px rgba(0,0,0,0.09);
        }

        .profile-icon {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: #e7f0fb;
            color: #1d5d99;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }

        .muted-label {
            color: #6c757d;
            font-size: 13px;
        }

        .tag {
            display: inline-block;
            background: #edf4fc;
            color: #245b91;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            margin: 3px 3px 3px 0;
        }

        .btn-invite {
            background: #1769aa;
            color: white;
        }

        .btn-invite:hover {
            background: #104f83;
            color: white;
        }
    </style>
</head>

<body>

<?php
// Include the existing project navigation bar if available
if (file_exists("navbar.php")) {
    include("navbar.php");
}
?>

<div class="container py-4">

<?php if (isset($_GET['message'])): ?>
    <?php
    $feedback_type = $_GET['type'] ?? 'info';

    $allowed_types = ['success', 'warning', 'danger', 'info'];

    if (!in_array($feedback_type, $allowed_types, true)) {
        $feedback_type = 'info';
    }
    ?>

    <div class="alert alert-<?php echo e($feedback_type); ?> alert-dismissible fade show">
        <?php echo e($_GET['message']); ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"></button>
    </div>
<?php endif; ?>

    <div class="page-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="fw-bold">
                    <i class="bi bi-people-fill"></i>
                    Find Potential Collaborators
                </h2>

                <p class="mb-2">
                    Discover researchers whose expertise matches your collaboration call.
                </p>

                <h5 class="mb-0">
                    <?php echo e($call['project_title']); ?>
                </h5>

                <small>
                    Research Area: <?php echo e($call['research_area']); ?>
                </small>
            </div>

            <a href="my_collaboration_calls.php"
               class="btn btn-light">
                <i class="bi bi-arrow-left"></i>
                My Collaboration Calls
            </a>
        </div>
    </div>

    <div class="card search-card p-4 mb-4">

        <h5 class="fw-bold mb-3">
            <i class="bi bi-search"></i>
            Search Researchers
        </h5>

        <form method="GET" action="find_researchers.php">

            <input type="hidden"
                   name="call_id"
                   value="<?php echo $call_id; ?>">

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Search by keyword</label>

                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Name, email, institution or expertise"
                           value="<?php echo e($search); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Specialization</label>

                    <input type="text"
                           name="specialization"
                           class="form-control"
                           placeholder="e.g. Artificial Intelligence"
                           value="<?php echo e($specialization); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Institution</label>

                    <input type="text"
                           name="institution"
                           class="form-control"
                           placeholder="Enter institution"
                           value="<?php echo e($institution); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Highest qualification</label>

                    <select name="degree" class="form-select">
                        <option value="">All qualifications</option>

                        <?php
                        $degrees = [
                            "Certificate",
                            "Diploma",
                            "Bachelor's",
                            "Postgraduate Diploma",
                            "Master's",
                            "PhD/Doctorate",
                            "Other"
                        ];

                        foreach ($degrees as $item):
                        ?>
                            <option value="<?php echo e($item); ?>"
                                <?php echo ($degree === $item) ? 'selected' : ''; ?>>
                                <?php echo e($item); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i>
                    Search
                </button>

                <a href="find_researchers.php?call_id=<?php echo $call_id; ?>"
                   class="btn btn-outline-secondary">
                    Clear Filters
                </a>
            </div>

        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Available Researchers</h5>

        <span class="badge bg-primary">
            <?php echo count($researchers); ?> researcher(s) found
        </span>
    </div>

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">
            <?php echo e($error); ?>
        </div>

    <?php elseif (empty($researchers)): ?>

        <div class="card search-card p-5 text-center">
            <i class="bi bi-person-search display-4 text-secondary"></i>

            <h5 class="mt-3">No Researchers Found</h5>

            <p class="text-muted">
                Try changing your search terms or removing some filters.
            </p>
        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($researchers as $researcher): ?>

                <div class="col-lg-4 col-md-6">

                    <div class="card researcher-card p-4">

                        <div class="d-flex align-items-center gap-3 mb-3">

                            <div class="profile-icon">
                                <i class="bi bi-person-fill"></i>
                            </div>

                            <div>
                                <h6 class="fw-bold mb-1">
                                    <?php echo e($researcher['full_name']); ?>
                                </h6>

                                <div class="muted-label">
                                    <?php echo e($researcher['highest_degree'] ?: 'Qualification not provided'); ?>
                                </div>
                            </div>

                        </div>

                        <p class="mb-2">
                            <i class="bi bi-building text-primary"></i>
                            <?php echo e($researcher['institution'] ?: 'Institution not provided'); ?>
                        </p>

                        <p class="mb-2">
                            <i class="bi bi-mortarboard text-primary"></i>
                            <?php echo e($researcher['specialization'] ?: 'Specialization not provided'); ?>
                        </p>

                        <p class="mb-2">
                            <i class="bi bi-envelope text-primary"></i>
                            <?php echo e($researcher['email']); ?>
                        </p>

                        <?php if (!empty($researcher['bio'])): ?>
                            <p class="text-muted small mt-2">
                                <?php
                                $bio = $researcher['bio'];

                                if (strlen($bio) > 150) {
                                    $bio = substr($bio, 0, 150) . "...";
                                }

                                echo e($bio);
                                ?>
                            </p>
                        <?php endif; ?>

                        <div class="mb-3">

                            <?php if (!empty($researcher['specialization'])): ?>
                                <span class="tag">
                                    <?php echo e($researcher['specialization']); ?>
                                </span>
                            <?php endif; ?>

                        </div>

                        <div class="mb-3">

                            <?php if (!empty($researcher['orcid_link'])): ?>
                                <a href="<?php echo e($researcher['orcid_link']); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-link-45deg"></i> ORCID
                                </a>
                            <?php endif; ?>

                            <?php if (!empty($researcher['linkedin_link'])): ?>
                                <a href="<?php echo e($researcher['linkedin_link']); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-linkedin"></i> LinkedIn
                                </a>
                            <?php endif; ?>

                        </div>

                        <div class="mt-auto">

                            <?php if ($researcher['invitation_status'] === 'Pending'): ?>

                                <button class="btn btn-secondary w-100" disabled>
                                    <i class="bi bi-clock"></i>
                                    Invitation Pending
                                </button>

                            <?php elseif ($researcher['invitation_status'] === 'Accepted'): ?>

                                <button class="btn btn-success w-100" disabled>
                                    <i class="bi bi-check-circle"></i>
                                    Invitation Accepted
                                </button>

                            <?php elseif ($researcher['invitation_status'] === 'Declined'): ?>

                                <button class="btn btn-outline-secondary w-100" disabled>
                                    Invitation Declined
                                </button>

                            <?php else: ?>

                                <form method="POST" action="send_invitation.php">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?php echo e($csrf_token); ?>">

                                    <input type="hidden"
                                           name="call_id"
                                           value="<?php echo $call_id; ?>">

                                    <input type="hidden"
                                           name="invitee_id"
                                           value="<?php echo (int)$researcher['user_id']; ?>">

                                    <button type="submit"
                                            class="btn btn-invite w-100">
                                        <i class="bi bi-send"></i>
                                        Invite Researcher
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>
                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

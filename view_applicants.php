
<?php
session_start();
require_once("db_connect.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* =================================================
   1. AUTHENTICATION
================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$creator_id = (int) $_SESSION['user_id'];

/* =================================================
   2. HELPER FUNCTIONS
================================================= */

function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function validProfileUrl(?string $url): ?string
{
    $url = trim($url ?? '');

    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));

    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    return $url;
}

function validCvPath(?string $path): ?string
{
    $path = trim($path ?? '');

    if ($path === '') {
        return null;
    }

    $normalPath = str_replace('\\', '/', $path);

    if (!str_starts_with($normalPath, 'uploads/cvs/')) {
        return null;
    }

    if (strtolower(pathinfo($normalPath, PATHINFO_EXTENSION)) !== 'pdf') {
        return null;
    }

    $absolutePath = __DIR__ . DIRECTORY_SEPARATOR .
        str_replace('/', DIRECTORY_SEPARATOR, $normalPath);

    if (!is_file($absolutePath)) {
        return null;
    }

    return $normalPath;
}

/* =================================================
   3. CSRF TOKEN
================================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

/* =================================================
   4. GET COLLABORATION CALL ID
================================================= */

$call_id = filter_input(INPUT_GET, 'call_id', FILTER_VALIDATE_INT);

if (!$call_id || $call_id <= 0) {
    die("Invalid collaboration call ID.");
}

/* =================================================
   5. VERIFY CALL OWNERSHIP
================================================= */

try {
    $callStmt = $conn->prepare("
        SELECT call_id, project_title, research_area, deadline
        FROM collaboration_calls
        WHERE call_id = ? AND created_by = ?
        LIMIT 1
    ");

    $callStmt->bind_param("ii", $call_id, $creator_id);
    $callStmt->execute();

    $callResult = $callStmt->get_result();
    $call = $callResult->fetch_assoc();

    $callStmt->close();

    if (!$call) {
        http_response_code(403);
        die("You are not authorised to view applicants for this collaboration call.");
    }

} catch (Throwable $exception) {
    error_log("Call verification error: " . $exception->getMessage());
    die("Unable to load the collaboration call. Please try again.");
}

/* =================================================
   6. PROCESS SHORTLIST AND REJECT ACTIONS
================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken = $_POST['csrf_token'] ?? '';
    $postedCallId = filter_input(INPUT_POST, 'call_id', FILTER_VALIDATE_INT);
    $application_id = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT);
    $decision = trim($_POST['decision'] ?? '');

    if (
        !is_string($postedToken) ||
        !hash_equals($csrf_token, $postedToken)
    ) {
        $_SESSION['flash_message'] = "Security validation failed. Please try again.";
        $_SESSION['flash_type'] = "danger";

    } elseif (!$postedCallId || $postedCallId !== (int)$call_id) {
        $_SESSION['flash_message'] = "Invalid collaboration call.";
        $_SESSION['flash_type'] = "danger";

    } elseif (!$application_id || $application_id <= 0) {
        $_SESSION['flash_message'] = "Invalid applicant application.";
        $_SESSION['flash_type'] = "danger";

    } elseif (!in_array($decision, ['Shortlisted', 'Rejected'], true)) {
        $_SESSION['flash_message'] = "Invalid applicant decision.";
        $_SESSION['flash_type'] = "danger";

    } else {

        $transactionStarted = false;

        try {

            // Confirm that the application belongs to this call.
            $applicantStmt = $conn->prepare("
                SELECT applicant_id
                FROM collaboration_applications
                WHERE application_id = ? AND call_id = ?
                LIMIT 1
            ");

            $applicantStmt->bind_param(
                "ii",
                $application_id,
                $call_id
            );

            $applicantStmt->execute();

            $application = $applicantStmt
                ->get_result()
                ->fetch_assoc();

            $applicantStmt->close();

            if (!$application) {
                throw new Exception("The selected application was not found.");
            }

            $applicant_id = (int)$application['applicant_id'];

            // Begin transaction so both tables remain consistent.
            $conn->begin_transaction();
            $transactionStarted = true;

            // Update the application status.
            $updateStmt = $conn->prepare("
                UPDATE collaboration_applications
                SET status = ?
                WHERE application_id = ? AND call_id = ?
            ");

            $updateStmt->bind_param(
                "sii",
                $decision,
                $application_id,
                $call_id
            );

            $updateStmt->execute();
            $updateStmt->close();

            if ($decision === 'Shortlisted') {

                // Check whether the applicant is already shortlisted.
                $checkStmt = $conn->prepare("
                    SELECT shortlist_id
                    FROM shortlisted_members
                    WHERE call_id = ? AND applicant_id = ?
                    LIMIT 1
                ");

                $checkStmt->bind_param(
                    "ii",
                    $call_id,
                    $applicant_id
                );

                $checkStmt->execute();

                $existing = $checkStmt
                    ->get_result()
                    ->fetch_assoc();

                $checkStmt->close();

                // Insert only if the shortlist record does not exist.
                if (!$existing) {

                    $insertStmt = $conn->prepare("
                        INSERT INTO shortlisted_members
                            (call_id, applicant_id, remarks)
                        VALUES (?, ?, NULL)
                    ");

                    $insertStmt->bind_param(
                        "ii",
                        $call_id,
                        $applicant_id
                    );

                    $insertStmt->execute();
                    $insertStmt->close();
                }

                $message = "Applicant successfully shortlisted.";

            } else {

                // Remove the applicant from the shortlist if present.
                $deleteStmt = $conn->prepare("
                    DELETE FROM shortlisted_members
                    WHERE call_id = ? AND applicant_id = ?
                ");

                $deleteStmt->bind_param(
                    "ii",
                    $call_id,
                    $applicant_id
                );

                $deleteStmt->execute();
                $deleteStmt->close();

                $message = "Applicant successfully rejected.";
            }

            $conn->commit();
            $transactionStarted = false;

            $_SESSION['flash_message'] = $message;
            $_SESSION['flash_type'] = "success";

        } catch (Throwable $exception) {

            if ($transactionStarted) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackException) {
                    error_log("Rollback error: " . $rollbackException->getMessage());
                }
            }

            error_log("Applicant decision error: " . $exception->getMessage());

            $_SESSION['flash_message'] =
                "The decision could not be saved. Please check your database structure and try again.";

            $_SESSION['flash_type'] = "danger";
        }
    }

    // Redirect to prevent duplicate form submissions.
    header(
        "Location: view_applicants.php?call_id=" . urlencode((string)$call_id)
    );

    exit();
}

/* =================================================
   7. RETRIEVE FLASH MESSAGE
================================================= */

$flash_message = $_SESSION['flash_message'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';

unset($_SESSION['flash_message'], $_SESSION['flash_type']);

/* =================================================
   8. FETCH APPLICANTS
================================================= */

$applicants = [];

try {

    $applicantListStmt = $conn->prepare("
        SELECT
            ca.application_id,
            ca.call_id,
            ca.applicant_id,
            ca.status,
            ca.application_date,

            u.full_name,
            u.email,
            u.phone_number,
            u.institution,
            u.specialization,
            u.highest_degree,
            u.bio,
            u.orcid_link,
            u.linkedin_link,
            u.cv_path,

            COALESCE(
                NULLIF(u.orcid_link, ''),
                NULLIF(u.linkedin_link, '')
            ) AS professional_profile_link

        FROM collaboration_applications ca

        INNER JOIN users u
            ON ca.applicant_id = u.user_id

        WHERE ca.call_id = ?

        ORDER BY ca.application_date DESC
    ");

    $applicantListStmt->bind_param("i", $call_id);
    $applicantListStmt->execute();

    $applicantResult = $applicantListStmt->get_result();

    while ($row = $applicantResult->fetch_assoc()) {
        $applicants[] = $row;
    }

    $applicantListStmt->close();

} catch (Throwable $exception) {

    error_log("Applicant retrieval error: " . $exception->getMessage());

    die("Unable to retrieve applicants. Please check your database columns.");
}

/* =================================================
   9. APPLICANT STATISTICS
================================================= */

$totalApplicants = count($applicants);
$pendingApplicants = 0;
$shortlistedApplicants = 0;
$rejectedApplicants = 0;

foreach ($applicants as $applicant) {

    $status = strtolower(trim($applicant['status'] ?? ''));

    if ($status === 'shortlisted') {
        $shortlistedApplicants++;
    } elseif ($status === 'rejected') {
        $rejectedApplicants++;
    } else {
        $pendingApplicants++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Applicants | GrantConnect</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
            color: #263445;
        }

        .page-header {
            background: linear-gradient(135deg, #123b68, #176b87);
            color: white;
            padding: 30px;
            border-radius: 14px;
            margin-bottom: 25px;
        }

        .stat-card {
            border: none;
            border-radius: 12px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .stat-card h3 {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-card p {
            color: #667085;
            margin-bottom: 0;
        }

        .content-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .table th {
            background: #f0f4f8;
            color: #344054;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .applicant-name {
            font-weight: 600;
            color: #123b68;
        }

        .status-badge {
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-shortlisted {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-rejected {
            background: #f8d7da;
            color: #842029;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .profile-section {
            background: #f8fafc;
            padding: 15px;
            border-radius: 9px;
            margin-bottom: 15px;
        }

        .profile-section h6 {
            color: #123b68;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .profile-section p {
            margin-bottom: 7px;
            overflow-wrap: anywhere;
        }

        .empty-state {
            text-align: center;
            padding: 45px 15px;
            color: #667085;
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 20px;
            }

            .table {
                font-size: 13px;
            }
        }

    </style>

</head>

<body>

<div class="container-fluid px-3 px-md-4 py-4">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>

                <h2 class="fw-bold mb-2">
                    <i class="bi bi-people-fill me-2"></i>
                    Collaboration Applicants
                </h2>

                <h5 class="mb-1">
                    <?= e($call['project_title']) ?>
                </h5>

                <p class="mb-0">
                    Research Area: <?= e($call['research_area']) ?>
                </p>

            </div>

            <div>

                <a href="view_calls.php" class="btn btn-light">
                    <i class="bi bi-arrow-left me-1"></i>
                    Back to Collaboration Calls
                </a>

            </div>

        </div>

    </div>

    <!-- FLASH MESSAGE -->

    <?php if ($flash_message !== ''): ?>

        <div class="alert alert-<?= e($flash_type) ?> alert-dismissible fade show">

            <?= e($flash_message) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>

    <!-- STATISTICS -->

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <h3><?= $totalApplicants ?></h3>

                <p>
                    <i class="bi bi-people me-1"></i>
                    Total Applicants
                </p>

            </div>

        </div>

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <h3 class="text-warning"><?= $pendingApplicants ?></h3>

                <p>
                    <i class="bi bi-hourglass-split me-1"></i>
                    Pending Review
                </p>

            </div>

        </div>

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <h3 class="text-success"><?= $shortlistedApplicants ?></h3>

                <p>
                    <i class="bi bi-check-circle me-1"></i>
                    Shortlisted
                </p>

            </div>

        </div>

        <div class="col-md-3 col-sm-6">

            <div class="card stat-card">

                <h3 class="text-danger"><?= $rejectedApplicants ?></h3>

                <p>
                    <i class="bi bi-x-circle me-1"></i>
                    Rejected
                </p>

            </div>

        </div>

    </div>

    <!-- APPLICANTS TABLE -->

    <div class="card content-card">

        <div class="card-header bg-white py-3">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                <h5 class="mb-0 fw-bold">
                    <i class="bi bi-person-lines-fill me-2"></i>
                    Applicant Applications
                </h5>

                <input
                    type="search"
                    id="applicantSearch"
                    class="form-control"
                    style="max-width: 300px;"
                    placeholder="Search applicants..."
                >

            </div>

        </div>

        <div class="card-body">

            <?php if (empty($applicants)): ?>

                <div class="empty-state">

                    <i class="bi bi-people display-4"></i>

                    <h5 class="mt-3">No Applicants Yet</h5>

                    <p>
                        No researchers have applied to this collaboration call.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table
                        class="table table-hover align-middle"
                        id="applicantsTable"
                    >

                        <thead>

                            <tr>
                                <th>#</th>
                                <th>Applicant</th>
                                <th>Institution</th>
                                <th>Specialization</th>
                                <th>Degree</th>
                                <th>Application Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($applicants as $index => $applicant): ?>

                            <?php

                                $status = $applicant['status'] ?? 'Pending';
                                $statusClass = 'status-pending';

                                if (strcasecmp($status, 'Shortlisted') === 0) {
                                    $statusClass = 'status-shortlisted';
                                } elseif (strcasecmp($status, 'Rejected') === 0) {
                                    $statusClass = 'status-rejected';
                                }

                                $profileUrl = validProfileUrl(
                                    $applicant['professional_profile_link'] ?? null
                                );

                                $cvPath = validCvPath(
                                    $applicant['cv_path'] ?? null
                                );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>

                                    <div class="applicant-name">
                                        <?= e($applicant['full_name']) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= e($applicant['email']) ?>
                                    </small>

                                </td>

                                <td><?= e($applicant['institution']) ?></td>

                                <td><?= e($applicant['specialization']) ?></td>

                                <td><?= e($applicant['highest_degree']) ?></td>

                                <td><?= e($applicant['application_date']) ?></td>

                                <td>

                                    <span class="status-badge <?= e($statusClass) ?>">
                                        <?= e($status) ?>
                                    </span>

                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <!-- PROFILE BUTTON -->

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#profileModal"
                                            data-name="<?= e($applicant['full_name']) ?>"
                                            data-email="<?= e($applicant['email']) ?>"
                                            data-phone="<?= e($applicant['phone_number']) ?>"
                                            data-institution="<?= e($applicant['institution']) ?>"
                                            data-specialization="<?= e($applicant['specialization']) ?>"
                                            data-degree="<?= e($applicant['highest_degree']) ?>"
                                            data-bio="<?= e($applicant['bio']) ?>"
                                            data-profile="<?= e($profileUrl ?? '') ?>"
                                            data-cv="<?= e($cvPath ?? '') ?>"
                                        >

                                            <i class="bi bi-eye"></i>
                                            Profile

                                        </button>

                                        <!-- SHORTLIST BUTTON -->

                                        <?php if (strcasecmp($status, 'Shortlisted') !== 0): ?>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to shortlist this applicant?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($csrf_token) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="call_id"
                                                    value="<?= (int)$call_id ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="application_id"
                                                    value="<?= (int)$applicant['application_id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="decision"
                                                    value="Shortlisted"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-success"
                                                >

                                                    <i class="bi bi-check-circle"></i>
                                                    Shortlist

                                                </button>

                                            </form>

                                        <?php endif; ?>

                                        <!-- REJECT BUTTON -->

                                        <?php if (strcasecmp($status, 'Rejected') !== 0): ?>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to reject this applicant?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($csrf_token) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="call_id"
                                                    value="<?= (int)$call_id ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="application_id"
                                                    value="<?= (int)$applicant['application_id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="decision"
                                                    value="Rejected"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-danger"
                                                >

                                                    <i class="bi bi-x-circle"></i>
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

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<!-- APPLICANT PROFILE MODAL -->

<div
    class="modal fade"
    id="profileModal"
    tabindex="-1"
    aria-labelledby="profileModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-lg modal-dialog-scrollable">

        <div class="modal-content">

            <div
                class="modal-header text-white"
                style="background:#123b68;"
            >

                <h5 class="modal-title" id="profileModalLabel">

                    <i class="bi bi-person-circle me-2"></i>
                    Applicant Profile

                </h5>

                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"
                ></button>

            </div>

            <div class="modal-body">

                <div class="profile-section">

                    <h6>
                        <i class="bi bi-person me-2"></i>
                        Personal Information
                    </h6>

                    <p>
                        <strong>Full Name:</strong>
                        <span id="modalName"></span>
                    </p>

                    <p>
                        <strong>Email:</strong>
                        <span id="modalEmail"></span>
                    </p>

                    <p>
                        <strong>Phone:</strong>
                        <span id="modalPhone"></span>
                    </p>

                    <p>
                        <strong>Institution:</strong>
                        <span id="modalInstitution"></span>
                    </p>

                </div>

                <div class="profile-section">

                    <h6>
                        <i class="bi bi-mortarboard me-2"></i>
                        Academic and Professional Information
                    </h6>

                    <p>
                        <strong>Specialization:</strong>
                        <span id="modalSpecialization"></span>
                    </p>

                    <p>
                        <strong>Highest Degree:</strong>
                        <span id="modalDegree"></span>
                    </p>

                    <p>
                        <strong>Professional Profile:</strong>
                        <span id="modalProfile"></span>
                    </p>

                    <p>
                        <strong>Curriculum Vitae:</strong>
                        <span id="modalCv"></span>
                    </p>

                </div>

                <div class="profile-section">

                    <h6>
                        <i class="bi bi-file-text me-2"></i>
                        Researcher Biography
                    </h6>

                    <p id="modalBio"></p>

                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Close
                </button>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

/* =================================================
   10. APPLICANT SEARCH
================================================= */

document.getElementById('applicantSearch')?.addEventListener('input', function () {

    const searchValue = this.value.toLowerCase();

    document.querySelectorAll('#applicantsTable tbody tr').forEach(function (row) {

        const rowText = row.innerText.toLowerCase();

        row.style.display = rowText.includes(searchValue) ? '' : 'none';

    });

});


/* =================================================
   11. APPLICANT PROFILE MODAL
================================================= */

const profileModal = document.getElementById('profileModal');

profileModal?.addEventListener('show.bs.modal', function (event) {

    const button = event.relatedTarget;

    const fields = {
        modalName: button.dataset.name,
        modalEmail: button.dataset.email,
        modalPhone: button.dataset.phone,
        modalInstitution: button.dataset.institution,
        modalSpecialization: button.dataset.specialization,
        modalDegree: button.dataset.degree,
        modalBio: button.dataset.bio
    };

    Object.entries(fields).forEach(function ([id, value]) {

        document.getElementById(id).textContent =
            value || 'Not provided';

    });

    // Professional profile link.
    const profileContainer = document.getElementById('modalProfile');
    profileContainer.textContent = '';

    if (button.dataset.profile) {

        const profileLink = document.createElement('a');

        profileLink.href = button.dataset.profile;
        profileLink.target = '_blank';
        profileLink.rel = 'noopener noreferrer';
        profileLink.textContent = 'View Professional Profile';

        profileContainer.appendChild(profileLink);

    } else {

        profileContainer.textContent = 'Not provided';

    }

    // CV link.
    const cvContainer = document.getElementById('modalCv');
    cvContainer.textContent = '';

    if (button.dataset.cv) {

        const cvLink = document.createElement('a');

        cvLink.href = button.dataset.cv;
        cvLink.target = '_blank';
        cvLink.rel = 'noopener noreferrer';
        cvLink.textContent = 'View / Download CV (PDF)';

        cvContainer.appendChild(cvLink);

    } else {

        cvContainer.textContent = 'CV not available';

    }

});

</script>

</body>
</html>


<?php
session_start();
include("db_connect.php");

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Fetch logged-in user's profile details
$profile_stmt = mysqli_prepare(
    $conn,
    "SELECT full_name, profile_picture
     FROM users
     WHERE user_id = ?
     LIMIT 1"
);

if (!$profile_stmt) {
    die("Unable to retrieve profile information.");
}

mysqli_stmt_bind_param($profile_stmt, "i", $user_id);
mysqli_stmt_execute($profile_stmt);

$profile_result = mysqli_stmt_get_result($profile_stmt);
$profile = mysqli_fetch_assoc($profile_result);

mysqli_stmt_close($profile_stmt);

$fullname = $profile['full_name']
    ?? $_SESSION['full_name']
    ?? $_SESSION['fullname']
    ?? "User";

$profile_picture = $profile['profile_picture'] ?? "";
$role = $_SESSION['role'] ?? "Researcher";

$_SESSION['full_name'] = $fullname;
$_SESSION['fullname'] = $fullname;

// Dashboard statistics
function getCount(mysqli $conn, string $sql): int
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);

    return (int) ($row['total'] ?? 0);
}

// General system statistics
$total_users = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);

$total_grants = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM grants"
);

$total_applications = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM grant_applications
     WHERE user_id = $user_id"
);

// All collaboration calls in the system
$total_calls = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM collaboration_calls"
);

// Collaboration calls created by the logged-in researcher
$my_total_calls = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM collaboration_calls
     WHERE created_by = $user_id"
);

// Total collaboration applications
$total_collaborations = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM collaboration_applications"
);

// Total shortlisted members
$total_shortlisted = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM collaboration_applications
     WHERE status = 'Shortlisted'"
);

// Pending collaboration invitations received by the logged-in user
$pending_invitations = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM collaboration_invitations
     WHERE invitee_id = $user_id
       AND status = 'Pending'"
);

// Get initials for profile avatar
$name_parts = preg_split('/\s+/', trim($fullname));
$initials = '';

foreach (array_slice($name_parts, 0, 2) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}

if ($initials === '') {
    $initials = 'U';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Researcher Dashboard - GrantConnect</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        /* MAIN DASHBOARD LAYOUT */
        .dashboard-layout {
            display: flex;
            align-items: flex-start;
            min-height: calc(100vh - 65px);
        }

        /* PROFILE SIDEBAR */
        .profile-sidebar {
            width: 265px;
            min-width: 265px;
            min-height: calc(100vh - 65px);
            background: #172b4d;
            color: white;
            padding: 25px 17px;
            position: sticky;
            top: 0;
            align-self: stretch;
            box-shadow: 4px 0 15px rgba(0,0,0,0.06);
        }

        .sidebar-brand {
            font-size: 21px;
            font-weight: bold;
            text-align: center;
            padding-bottom: 24px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            margin-bottom: 25px;
        }

        .profile-section {
            text-align: center;
            padding: 10px 5px 25px;
        }

        .profile-avatar {
            width: 85px;
            height: 85px;
            border-radius: 50%;
            background: linear-gradient(135deg, #60a5fa, #2563eb);
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 15px;
            font-size: 28px;
            font-weight: bold;
            color: white;
            border: 4px solid rgba(255,255,255,0.2);
            overflow: hidden;
        }

        .profile-picture {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            display: block;
        }

        .profile-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 6px;
            overflow-wrap: anywhere;
        }

        .profile-email {
            color: #cbd5e1;
            font-size: 11px;
            overflow-wrap: anywhere;
        }

        .profile-role {
            display: inline-block;
            background: rgba(59,130,246,0.2);
            color: #bfdbfe;
            padding: 6px 13px;
            border-radius: 20px;
            font-size: 11px;
            margin-top: 12px;
        }

        .sidebar-heading {
            color: #94a3b8;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1.5px;
            margin: 15px 10px 12px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 13px;
            margin-bottom: 6px;
            color: #dbeafe;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            transition: 0.25s;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #2563eb;
            color: white;
            transform: translateX(3px);
        }

        .sidebar-menu i {
            font-size: 17px;
        }

        .sidebar-logout {
            border-top: 1px solid rgba(255,255,255,0.15);
            margin-top: 25px;
            padding-top: 15px;
        }

        .sidebar-logout a {
            color: #fecaca;
        }

        /* MAIN CONTENT */
        .dashboard-content {
            flex: 1;
            min-width: 0;
            padding: 30px;
        }

        .section-title {
            font-weight: 600;
            color: #172b4d;
        }

        /* HERO BANNER */
        .research-hero {
            background: linear-gradient(120deg, #14213d, #1e497d, #2563eb);
            color: white;
            min-height: 290px;
            border-radius: 18px;
            padding: 35px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(37,99,235,0.15);
        }

        .hero-text {
            max-width: 570px;
            position: relative;
            z-index: 3;
        }

        .hero-label {
            display: inline-block;
            background: rgba(255,255,255,0.16);
            border-radius: 30px;
            padding: 8px 14px;
            font-size: 11px;
            letter-spacing: 1.5px;
            margin-bottom: 18px;
        }

        .hero-text h2 {
            font-size: 30px;
            font-weight: 750;
            margin-bottom: 13px;
        }

        .hero-text p {
            color: #dbeafe;
            font-size: 14px;
            line-height: 1.8;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .hero-btn {
            display: inline-block;
            background: white;
            color: #1d4ed8;
            text-decoration: none;
            padding: 11px 17px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.3s;
        }

        .hero-btn:hover {
            background: #dbeafe;
            color: #14213d;
            transform: translateY(-3px);
        }

        .secondary-btn {
            background: rgba(255,255,255,0.15);
            color: white;
            border: 1px solid rgba(255,255,255,0.5);
        }

        .secondary-btn:hover {
            background: white;
            color: #1d4ed8;
        }

        .role-label {
            display: block;
            margin-top: 18px;
            color: #dbeafe;
            font-size: 12px;
        }

        /* ANIMATED RESEARCH GRAPHIC */
        .research-art {
            width: 290px;
            height: 245px;
            position: relative;
            flex-shrink: 0;
            margin-right: 25px;
        }

        .art-center {
            position: absolute;
            left: 105px;
            top: 80px;
            width: 85px;
            height: 85px;
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.5);
            border-radius: 24px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 40px;
            z-index: 2;
            animation: researchPulse 3s infinite ease-in-out;
        }

        .art-orbit {
            position: absolute;
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .orbit-a {
            width: 175px;
            height: 175px;
        }

        .orbit-b {
            width: 255px;
            height: 235px;
        }

        .art-icon {
            position: absolute;
            height: 53px;
            width: 53px;
            background: white;
            border-radius: 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 25px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.18);
            z-index: 3;
            animation: researchFloat 3s infinite ease-in-out;
        }

        .art-one {
            color: #2563eb;
            left: 115px;
            top: 8px;
        }

        .art-two {
            color: #d69b32;
            right: 0;
            top: 95px;
            animation-delay: 0.6s;
        }

        .art-three {
            color: #16a36a;
            left: 55px;
            bottom: 0;
            animation-delay: 1.2s;
        }

        .art-four {
            color: #865ac7;
            left: 0;
            top: 35px;
            animation-delay: 1.8s;
        }

        @keyframes researchFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-13px); }
        }

        @keyframes researchPulse {
            0%, 100% { transform: scale(1); }
            50% {
                transform: scale(1.09);
                box-shadow: 0 0 25px rgba(255,255,255,0.3);
            }
        }

        /* STATISTICS */
        .stat-card {
            border: none;
            border-radius: 12px;
            transition: transform 0.2s ease;
            animation: statisticAppear 0.7s ease both;
        }

        .stat-card:hover {
            transform: translateY(-4px);
        }

        .stat-icon {
            font-size: 30px;
            opacity: 0.85;
        }

        @keyframes statisticAppear {
            from {
                opacity: 0;
                transform: translateY(18px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .quick-actions {
            border: none;
            border-radius: 12px;
            transition: 0.3s ease;
        }

        .quick-actions .btn {
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .quick-actions .btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.15);
        }

        /* RESPONSIVENESS */
        @media (max-width: 900px) {
            .profile-sidebar {
                width: 220px;
                min-width: 220px;
            }

            .dashboard-content {
                padding: 20px;
            }

            .research-art {
                transform: scale(0.8);
                margin-right: 0;
            }
        }

        @media (max-width: 650px) {
            .dashboard-layout {
                display: block;
            }

            .profile-sidebar {
                width: 100%;
                min-width: 100%;
                min-height: auto;
                position: relative;
                padding: 18px;
            }

            .sidebar-brand {
                margin-bottom: 12px;
                padding-bottom: 12px;
            }

            .profile-section {
                padding: 10px 5px;
            }

            .profile-avatar {
                width: 65px;
                height: 65px;
            }

            .sidebar-menu {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 5px;
            }

            .sidebar-menu a {
                margin: 0;
                padding: 10px;
                font-size: 11px;
            }

            .sidebar-heading {
                margin-top: 15px;
            }

            .dashboard-content {
                padding: 15px;
            }

            .research-hero {
                padding: 25px;
                min-height: 250px;
            }

            .research-art {
                display: none;
            }

            .hero-text h2 {
                font-size: 24px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }

        /* MOBILE SIDEBAR DRAWER */
        .mobile-menu-toggle,
        .sidebar-backdrop { display: none; }

        @media (max-width: 650px) {
            .dashboard-layout { display: block; min-height: calc(100vh - 65px); }
            .profile-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                width: min(290px, 86vw);
                min-width: 0;
                height: 100dvh;
                min-height: 100dvh;
                overflow-y: auto;
                z-index: 1060;
                padding: 20px 17px 28px;
                transform: translateX(-105%);
                transition: transform .25s ease;
                box-shadow: 8px 0 28px rgba(0,0,0,.22);
            }
            body.sidebar-open .profile-sidebar { transform: translateX(0); }
            .sidebar-brand { margin-bottom: 12px; padding-bottom: 12px; }
            .profile-section { padding: 10px 5px 18px; }
            .profile-avatar { width: 65px; height: 65px; }
            .sidebar-menu { display: block; }
            .sidebar-menu a { display: flex; margin: 0 0 5px; padding: 11px 12px; font-size: 13px; }
            .sidebar-heading { margin-top: 15px; }
            .sidebar-backdrop {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 1050;
                background: rgba(15,23,42,.55);
                opacity: 0;
                visibility: hidden;
                transition: opacity .25s ease, visibility .25s ease;
            }
            body.sidebar-open .sidebar-backdrop { opacity: 1; visibility: visible; }
            .mobile-menu-toggle {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 42px;
                height: 42px;
                margin: 10px 15px 0;
                border: 0;
                border-radius: 10px;
                background: #172b4d;
                color: #fff;
                font-size: 21px;
                position: relative;
                z-index: 10;
            }
            .dashboard-content { padding: 15px; }
            .research-hero { padding: 22px 18px; min-height: 230px; }
            .research-art { display: none; }
            .hero-text h2 { font-size: 22px; }
            body.sidebar-open { overflow: hidden; }
        }

    </style>
</head>

<body>

<!-- EXISTING TOP NAVIGATION -->
<?php include("navbar.php"); ?>

<button class="mobile-menu-toggle" type="button" aria-label="Open navigation menu" aria-controls="researcherSidebar" aria-expanded="false" onclick="toggleDashboardSidebar()"><i class="bi bi-list"></i></button>

<div class="dashboard-layout">

    <!-- LEFT PROFILE SIDEBAR -->
    <aside class="profile-sidebar" id="researcherSidebar">

        <div class="sidebar-brand">
            <i class="bi bi-mortarboard-fill"></i>
            GrantConnect
        </div>

        <div class="profile-section">

            <div class="profile-avatar">

                <?php if (
                    !empty($profile_picture) &&
                    file_exists(__DIR__ . "/" . $profile_picture)
                ): ?>

                    <img
                        src="<?php echo htmlspecialchars($profile_picture); ?>"
                        alt="Profile Picture"
                        class="profile-picture"
                    >

                <?php else: ?>

                    <?php echo htmlspecialchars($initials); ?>

                <?php endif; ?>

            </div>

            <div class="profile-name">
                <?php echo htmlspecialchars($fullname); ?>
            </div>

            <span class="profile-role">
                <i class="bi bi-person-badge"></i>
                <?php echo htmlspecialchars($role); ?>
            </span>

        </div>

        <div class="sidebar-heading">MAIN MENU</div>

        <nav class="sidebar-menu">

            <a href="dashboard.php" class="active">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </a>

            <a href="profile.php">
                <i class="bi bi-person-circle"></i>
                My Profile
            </a>

            <a href="view_grants.php">
                <i class="bi bi-award"></i>
                Available Grants
            </a>

            <a href="my_applications.php">
                <i class="bi bi-file-earmark-text"></i>
                My Applications
            </a>

            <a href="create_call.php">
                <i class="bi bi-plus-circle"></i>
                Create Call
            </a>

            <a href="view_calls.php">
                <i class="bi bi-people"></i>
                Collaboration Calls
            </a>

            <!-- MY COLLABORATION CALLS -->
            <a href="my_collaboration_calls.php">
                <i class="bi bi-folder-check"></i>
                My Collaboration Calls
            </a>

            <!-- MY COLLABORATION INVITATIONS -->
            <a href="my_invitations.php">
                <i class="bi bi-envelope-paper"></i>
                My Invitations

                <?php if ($pending_invitations > 0): ?>
                    <span class="badge bg-danger ms-auto">
                        <?php echo $pending_invitations; ?>
                    </span>
                <?php endif; ?>
            </a>

        </nav>

        <div class="sidebar-logout">

            <nav class="sidebar-menu">
                <a href="logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </nav>

        </div>

    </aside>
    <div class="sidebar-backdrop" onclick="closeDashboardSidebar()" aria-hidden="true"></div>

    <!-- RIGHT DASHBOARD CONTENT -->
    <main class="dashboard-content">

        <!-- RESEARCHER HERO -->
        <div class="research-hero mb-4">

            <div class="hero-text">

                <span class="hero-label">
                    <i class="bi bi-stars"></i>
                    RESEARCHER WORKSPACE
                </span>

                <h2>Research & Funding Opportunities</h2>

                <p>
                    Discover funding opportunities, manage your grant
                    applications and connect with researchers for
                    meaningful collaborations.
                </p>

                <div class="hero-actions">

                    <a href="view_grants.php" class="hero-btn">
                        <i class="bi bi-search"></i>
                        Explore Grants
                    </a>

                    <a href="view_calls.php"
                       class="hero-btn secondary-btn">
                        <i class="bi bi-people"></i>
                        Find Collaborations
                    </a>

                    <a href="my_collaboration_calls.php"
                       class="hero-btn secondary-btn">
                        <i class="bi bi-folder-check"></i>
                        My Calls
                    </a>

                    <a href="my_invitations.php"
                       class="hero-btn secondary-btn">
                        <i class="bi bi-envelope-paper"></i>
                        My Invitations
                        <?php if ($pending_invitations > 0): ?>
                            (<?php echo $pending_invitations; ?>)
                        <?php endif; ?>
                    </a>

                </div>

                <span class="role-label">
                    <i class="bi bi-person-circle"></i>
                    <?php echo htmlspecialchars($role); ?>
                </span>

            </div>

            <div class="research-art">

                <div class="art-orbit orbit-a"></div>
                <div class="art-orbit orbit-b"></div>

                <div class="art-center">
                    <i class="bi bi-lightbulb-fill"></i>
                </div>

                <div class="art-icon art-one">
                    <i class="bi bi-file-earmark-text-fill"></i>
                </div>

                <div class="art-icon art-two">
                    <i class="bi bi-award-fill"></i>
                </div>

                <div class="art-icon art-three">
                    <i class="bi bi-people-fill"></i>
                </div>

                <div class="art-icon art-four">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>

            </div>

        </div>


        <!-- DASHBOARD STATISTICS -->
        <h4 class="section-title mb-3">System Overview</h4>

        <div class="row">

            <!-- TOTAL USERS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-primary border-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Total Users</h6>
                                <h2 class="fw-bold text-primary">
                                    <?php echo $total_users; ?>
                                </h2>
                            </div>
                            <i class="bi bi-people-fill stat-icon text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- AVAILABLE GRANTS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-success border-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Available Grants</h6>
                                <h2 class="fw-bold text-success">
                                    <?php echo $total_grants; ?>
                                </h2>
                            </div>
                            <i class="bi bi-award-fill stat-icon text-success"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MY GRANT APPLICATIONS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-warning border-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">My Applications</h6>
                                <h2 class="fw-bold text-warning">
                                    <?php echo $total_applications; ?>
                                </h2>
                            </div>
                            <i class="bi bi-file-earmark-text-fill stat-icon text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ALL COLLABORATION CALLS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-info border-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Collaboration Calls</h6>
                                <h2 class="fw-bold text-info">
                                    <?php echo $total_calls; ?>
                                </h2>
                            </div>
                            <i class="bi bi-megaphone-fill stat-icon text-info"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MY COLLABORATION CALLS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-primary border-5">
                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">My Collaboration Calls</h6>
                                <h2 class="fw-bold text-primary">
                                    <?php echo $my_total_calls; ?>
                                </h2>
                            </div>

                            <i class="bi bi-folder-check stat-icon text-primary"></i>
                        </div>

                        <a href="my_collaboration_calls.php"
                           class="small text-decoration-none">
                            Manage my calls
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    </div>
                </div>
            </div>

            <!-- COLLABORATION APPLICATIONS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-secondary border-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Collaboration Applications</h6>
                                <h2 class="fw-bold text-secondary">
                                    <?php echo $total_collaborations; ?>
                                </h2>
                            </div>
                            <i class="bi bi-person-plus-fill stat-icon text-secondary"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SHORTLISTED MEMBERS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-danger border-5">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Shortlisted Members</h6>
                                <h2 class="fw-bold text-danger">
                                    <?php echo $total_shortlisted; ?>
                                </h2>
                            </div>
                            <i class="bi bi-check-circle-fill stat-icon text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MY COLLABORATION INVITATIONS -->
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="card stat-card shadow-sm border-start border-warning border-5">
                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>
                                <h6 class="text-muted">Pending Invitations</h6>

                                <h2 class="fw-bold text-warning">
                                    <?php echo $pending_invitations; ?>
                                </h2>
                            </div>

                            <i class="bi bi-envelope-paper-fill stat-icon text-warning"></i>

                        </div>

                        <a href="my_invitations.php"
                           class="small text-decoration-none">
                            View my invitations
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    </div>
                </div>
            </div>

        </div>


        <!-- ABOUT THE SYSTEM -->
        <div class="card shadow-sm border-0 mb-4">

            <div class="card-body">

                <h5 class="text-primary">
                    <i class="bi bi-info-circle-fill"></i>
                    About the System
                </h5>

                <p class="text-muted mb-0">
                    The Grant Application Tracking and Collaboration
                    Management System provides a centralized platform
                    for researchers to discover grant opportunities,
                    manage grant applications, create collaboration calls,
                    apply for research collaborations and shortlist
                    potential research group members.
                </p>

            </div>

        </div>

        <footer class="text-center text-muted small mt-4">
            &copy; <?php echo date("Y"); ?> GrantConnect.
            All rights reserved.
        </footer>

    </main>

</div>

<script>
function toggleDashboardSidebar() {
    const isOpen = document.body.classList.toggle('sidebar-open');
    const button = document.querySelector('.mobile-menu-toggle');
    if (button) button.setAttribute('aria-expanded', String(isOpen));
}
function closeDashboardSidebar() {
    document.body.classList.remove('sidebar-open');
    const button = document.querySelector('.mobile-menu-toggle');
    if (button) button.setAttribute('aria-expanded', 'false');
}
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeDashboardSidebar();
});
window.addEventListener('resize', function () {
    if (window.innerWidth > 650) closeDashboardSidebar();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

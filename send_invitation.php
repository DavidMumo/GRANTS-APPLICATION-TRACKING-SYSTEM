
<?php
session_start();
require_once("db_connect.php");

// Only logged-in users can send invitations
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: my_collaboration_calls.php");
    exit();
}

// Validate CSRF token
$submitted_token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submitted_token) ||
    !is_string($session_token) ||
    $session_token === '' ||
    !hash_equals($session_token, $submitted_token)
) {
    die("Invalid security token. Please go back and try again.");
}

// Validate submitted IDs
$call_id = filter_input(INPUT_POST, 'call_id', FILTER_VALIDATE_INT);
$invitee_id = filter_input(INPUT_POST, 'invitee_id', FILTER_VALIDATE_INT);

if (!$call_id || $call_id < 1 || !$invitee_id || $invitee_id < 1) {
    die("Invalid collaboration call or researcher.");
}

// Prevent inviting yourself
if ($invitee_id === $user_id) {
    die("You cannot invite yourself to your collaboration call.");
}

// Confirm that the logged-in user owns the collaboration call
$call_sql = "
    SELECT call_id, project_title
    FROM collaboration_calls
    WHERE call_id = ? AND created_by = ?
    LIMIT 1
";

$call_stmt = $conn->prepare($call_sql);

if (!$call_stmt) {
    die("Unable to verify collaboration call.");
}

$call_stmt->bind_param("ii", $call_id, $user_id);
$call_stmt->execute();

$call_result = $call_stmt->get_result();
$call = $call_result->fetch_assoc();
$call_stmt->close();

if (!$call) {
    die("You are not authorised to invite researchers to this call.");
}

// Confirm that the selected user is a researcher or collaborator
$researcher_sql = "
    SELECT user_id, full_name
    FROM users
    WHERE user_id = ?
      AND role IN ('Researcher', 'Collaborator')
    LIMIT 1
";

$researcher_stmt = $conn->prepare($researcher_sql);

if (!$researcher_stmt) {
    die("Unable to verify researcher.");
}

$researcher_stmt->bind_param("i", $invitee_id);
$researcher_stmt->execute();

$researcher_result = $researcher_stmt->get_result();
$researcher = $researcher_result->fetch_assoc();
$researcher_stmt->close();

if (!$researcher) {
    die("The selected researcher does not exist or cannot receive invitations.");
}

// Check whether the researcher has already been invited
$check_sql = "
    SELECT invitation_id, status
    FROM collaboration_invitations
    WHERE call_id = ? AND invitee_id = ?
    LIMIT 1
";

$check_stmt = $conn->prepare($check_sql);

if (!$check_stmt) {
    die("Unable to check invitation status.");
}

$check_stmt->bind_param("ii", $call_id, $invitee_id);
$check_stmt->execute();

$existing_result = $check_stmt->get_result();
$existing_invitation = $existing_result->fetch_assoc();
$check_stmt->close();

if ($existing_invitation) {
    $status = $existing_invitation['status'];

    if ($status === 'Pending') {
        $message = "This researcher has already been invited. The invitation is still pending.";
        $type = "warning";
    } elseif ($status === 'Accepted') {
        $message = "This researcher has already accepted the invitation.";
        $type = "success";
    } else {
        $message = "This researcher previously declined the invitation. A duplicate invitation cannot be sent.";
        $type = "warning";
    }

    header(
        "Location: find_researchers.php?call_id=" .
        $call_id .
        "&message=" . urlencode($message) .
        "&type=" . urlencode($type)
    );
    exit();
}

// Save the new invitation
$insert_sql = "
    INSERT INTO collaboration_invitations
        (call_id, inviter_id, invitee_id, message, status)
    VALUES (?, ?, ?, ?, 'Pending')
";

$invitation_message = "You have been invited to consider joining the research collaboration call: "
    . $call['project_title'];

$insert_stmt = $conn->prepare($insert_sql);

if (!$insert_stmt) {
    die("Unable to prepare invitation. Please check the database table structure.");
}

$insert_stmt->bind_param(
    "iiis",
    $call_id,
    $user_id,
    $invitee_id,
    $invitation_message
);

if ($insert_stmt->execute()) {
    $insert_stmt->close();

    $message = "Invitation successfully sent to " . $researcher['full_name'] . ".";

    header(
        "Location: find_researchers.php?call_id=" .
        $call_id .
        "&message=" . urlencode($message) .
        "&type=success"
    );
    exit();
}

$insert_stmt->close();

if ($conn->errno === 1062) {
    $message = "An invitation has already been sent to this researcher.";
    $type = "warning";
} else {
    $message = "An error occurred while sending the invitation. Please try again.";
    $type = "danger";
}

header(
    "Location: find_researchers.php?call_id=" .
    $call_id .
    "&message=" . urlencode($message) .
    "&type=" . urlencode($type)
);
exit();

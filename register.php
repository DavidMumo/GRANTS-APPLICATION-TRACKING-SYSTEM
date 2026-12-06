
<?php
session_start();
require_once("db_connect.php");

$message = "";
$message_type = "";

// Escape output safely
function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Preserve submitted values when registration has errors
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone_number = trim($_POST['phone_number'] ?? '');
$institution = trim($_POST['institution'] ?? '');
$orcid_link = trim($_POST['orcid_link'] ?? '');
$linkedin_link = trim($_POST['linkedin_link'] ?? '');
$bio = trim($_POST['bio'] ?? '');
$specialization = trim($_POST['specialization'] ?? '');
$highest_degree = trim($_POST['highest_degree'] ?? '');
$role = trim($_POST['role'] ?? 'Researcher');

$degree_options = [
    "Certificate",
    "Diploma",
    "Bachelor's Degree",
    "Postgraduate Diploma",
    "Master's Degree",
    "PhD / Doctorate",
    "Other"
];

if (isset($_POST['register'])) {

    $password = $_POST['password'] ?? '';

    // Count biography words
    $bio_words = $bio === ''
        ? 0
        : count(preg_split('/\s+/u', $bio, -1, PREG_SPLIT_NO_EMPTY));

    // Validate required fields
    if (
        $full_name === "" ||
        $email === "" ||
        $phone_number === "" ||
        $institution === "" ||
        $password === "" ||
        $specialization === "" ||
        $highest_degree === ""
    ) {

        $message = "Please complete all required fields.";
        $message_type = "error";

    } elseif ($role !== "Researcher") {

        $message = "Invalid role selected. Public registration is for Researchers only.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (!preg_match('/^[0-9]{10}$/', $phone_number)) {

        $message = "Phone number must contain exactly 10 digits.";
        $message_type = "error";

    } elseif (strlen($password) < 6) {

        $message = "Password must contain at least 6 characters.";
        $message_type = "error";

    } elseif (strlen($full_name) > 150) {

        $message = "Full name is too long.";
        $message_type = "error";

    } elseif (strlen($specialization) > 150) {

        $message = "Area of specialization must not exceed 150 characters.";
        $message_type = "error";

    } elseif (!in_array($highest_degree, $degree_options, true)) {

        $message = "Please select a valid highest degree.";
        $message_type = "error";

    } elseif ($bio_words > 100) {

        $message = "Your biography must not exceed 100 words. You entered " . $bio_words . " words.";
        $message_type = "error";

    } elseif (
        $orcid_link !== "" &&
        (
            !filter_var($orcid_link, FILTER_VALIDATE_URL) ||
            !in_array(
                strtolower(parse_url($orcid_link, PHP_URL_SCHEME) ?? ''),
                ['http', 'https'],
                true
            )
        )
    ) {

        $message = "Please enter a valid ORCID profile URL beginning with http:// or https://.";
        $message_type = "error";

    } elseif (
        $linkedin_link !== "" &&
        (
            !filter_var($linkedin_link, FILTER_VALIDATE_URL) ||
            !in_array(
                strtolower(parse_url($linkedin_link, PHP_URL_SCHEME) ?? ''),
                ['http', 'https'],
                true
            )
        )
    ) {

        $message = "Please enter a valid LinkedIn profile URL beginning with http:// or https://.";
        $message_type = "error";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ? LIMIT 1"
        );

        if (!$check) {

            error_log("Registration email check failed: " . $conn->error);

            $message = "Unable to process registration. Please try again.";
            $message_type = "error";

        } else {

            $check->bind_param("s", $email);
            $check->execute();

            $result = $check->get_result();

            if ($result->num_rows > 0) {

                $message = "This email is already registered. Please log in.";
                $message_type = "error";

            } else {

                // Hash password securely
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert researcher and professional profile
                $insert = $conn->prepare(
                    "INSERT INTO users
                    (
                        full_name,
                        email,
                        phone_number,
                        institution,
                        password,
                        role,
                        orcid_link,
                        linkedin_link,
                        bio,
                        specialization,
                        highest_degree
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                if (!$insert) {

                    error_log("Registration insert preparation failed: " . $conn->error);

                    $message = "Unable to prepare registration. Please try again.";
                    $message_type = "error";

                } else {

                    $insert->bind_param(
                        "sssssssssss",
                        $full_name,
                        $email,
                        $phone_number,
                        $institution,
                        $hashed_password,
                        $role,
                        $orcid_link,
                        $linkedin_link,
                        $bio,
                        $specialization,
                        $highest_degree
                    );

                    if ($insert->execute()) {

                        $message = "Registration successful! You can now log in.";
                        $message_type = "success";

                        // Clear submitted form details
                        $_POST = [];

                        $full_name = "";
                        $email = "";
                        $phone_number = "";
                        $institution = "";
                        $orcid_link = "";
                        $linkedin_link = "";
                        $bio = "";
                        $specialization = "";
                        $highest_degree = "";
                        $role = "Researcher";

                    } else {

                        error_log("Registration execution failed: " . $insert->error);

                        $message = "Registration failed. Please try again.";
                        $message_type = "error";
                    }

                    $insert->close();
                }
            }

            $check->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Join GrantConnect | Create Account</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f3f6fc;
    color: #26344a;
}

.page-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 18px;
    background:
        radial-gradient(circle at top left, #dceaff, transparent 40%),
        radial-gradient(circle at bottom right, #d9f0ff, transparent 40%),
        #f5f8fd;
}

.register-container {
    width: 100%;
    max-width: 1000px;
    display: grid;
    grid-template-columns: 0.75fr 1.4fr;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 12px 35px rgba(20, 50, 90, 0.10);
    animation: slideUp 0.5s ease;
}

/* WELCOME PANEL */

.welcome-panel {
    background: linear-gradient(145deg, #092c5c, #1262a3);
    color: white;
    padding: 32px 27px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.brand {
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 25px;
}

.brand i {
    margin-right: 8px;
    color: #7dd3fc;
}

.welcome-panel h1 {
    font-size: 27px;
    font-weight: 750;
    line-height: 1.3;
    margin-bottom: 13px;
}

.welcome-panel p {
    color: #d9eaff;
    line-height: 1.6;
    font-size: 13px;
}

.benefits {
    margin-top: 20px;
}

.benefit {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 13px;
    color: #f1f7ff;
    font-size: 12px;
}

.benefit i {
    font-size: 17px;
    color: #7dd3fc;
}

/* REGISTRATION PANEL */

.form-panel {
    padding: 27px 32px;
}

.form-heading {
    margin-bottom: 15px;
}

.form-heading h2 {
    font-size: 23px;
    font-weight: 750;
    color: #12345a;
    margin-bottom: 5px;
}

.form-heading p {
    color: #758397;
    font-size: 12px;
    margin: 0;
}

.section-heading {
    grid-column: 1 / -1;
    color: #1262a3;
    font-size: 14px;
    font-weight: 750;
    margin-top: 13px;
    margin-bottom: 12px;
    padding-bottom: 7px;
    border-bottom: 1px solid #e5edf6;
}

.section-heading i {
    margin-right: 6px;
}

/* TWO-COLUMN FORM */

form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 14px;
    row-gap: 0;
}

form > .section-heading,
form > .register-btn {
    grid-column: 1 / -1;
}

form > .mb-3.bio-field {
    grid-column: 1 / -1;
}

form .mb-3 {
    margin-bottom: 11px !important;
    min-width: 0;
}

.form-label {
    font-weight: 650;
    font-size: 12px;
    color: #34465e;
    margin-bottom: 5px;
}

.form-control {
    min-height: 39px;
    border: 1px solid #dce4ef;
    border-radius: 8px;
    padding: 8px 11px;
    font-size: 12px;
    transition: 0.2s ease;
}

textarea.form-control {
    min-height: 72px;
    resize: vertical;
}

.form-control:focus {
    border-color: #1976d2;
    box-shadow: 0 0 0 3px rgba(25, 118, 210, 0.09);
}

select.form-control {
    cursor: pointer;
    background-color: #fff;
}

.input-group .form-control {
    border-radius: 8px 0 0 8px;
}

.password-toggle {
    cursor: pointer;
    background: white;
    border: 1px solid #dce4ef;
    border-left: none;
    border-radius: 0 8px 8px 0;
}

.helper-text {
    color: #8190a4;
    font-size: 10px;
    margin-top: 4px;
    display: block;
}

.word-counter {
    text-align: right;
    font-size: 10px;
    color: #758397;
    margin-top: 4px;
}

.word-counter.limit-reached {
    color: #dc3545;
    font-weight: 700;
}

/* BUTTON */

.register-btn {
    width: 100%;
    padding: 11px;
    background: linear-gradient(100deg, #1262a3, #0879ca);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    font-size: 13px;
    margin-top: 10px;
    transition: 0.3s ease;
}

.register-btn:hover {
    background: linear-gradient(100deg, #092c5c, #1262a3);
    transform: translateY(-1px);
    box-shadow: 0 5px 14px rgba(18, 98, 163, 0.2);
}

/* LOGIN AND FOOTER */

.login-link {
    text-align: center;
    margin-top: 15px;
    font-size: 12px;
    color: #758397;
}

.login-link a {
    color: #1262a3;
    font-weight: 700;
    text-decoration: none;
}

.login-link a:hover {
    text-decoration: underline;
}

.footer-note {
    text-align: center;
    color: #9aa7b8;
    font-size: 10px;
    margin-top: 14px;
}

.alert {
    border-radius: 8px;
    font-size: 12px;
    padding: 9px 12px;
}

/* ANIMATION */

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* TABLETS */

@media(max-width: 850px) {

    .register-container {
        grid-template-columns: 1fr;
        max-width: 650px;
    }

    .welcome-panel {
        padding: 24px 28px;
    }

    .welcome-panel h1 {
        font-size: 23px;
    }

    .benefits {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 5px 12px;
        margin-top: 12px;
    }

    .benefit {
        margin-bottom: 7px;
    }

    .form-panel {
        padding: 25px;
    }
}

/* MOBILE PHONES */

@media(max-width: 550px) {

    .page-wrapper {
        padding: 10px;
        align-items: flex-start;
    }

    .register-container {
        grid-template-columns: 1fr;
        border-radius: 12px;
    }

    .welcome-panel {
        padding: 22px;
    }

    .welcome-panel h1 {
        font-size: 21px;
    }

    .welcome-panel p {
        font-size: 12px;
    }

    .benefits {
        grid-template-columns: 1fr;
    }

    .form-panel {
        padding: 22px 18px;
    }

    form {
        grid-template-columns: 1fr;
    }

    form > .section-heading,
    form > .register-btn,
    form > .mb-3.bio-field {
        grid-column: 1;
    }
}

</style>

</head>

<body>

<div class="page-wrapper">

<div class="register-container">

    <!-- WELCOME PANEL -->

    <div class="welcome-panel">

        <div class="brand">
            <i class="bi bi-mortarboard-fill"></i>
            GrantConnect
        </div>

        <h1>Connect with Opportunities. Advance Your Research.</h1>

        <p>
            Join a collaborative research community where you can
            discover funding opportunities, track grant applications
            and connect with researchers.
        </p>

        <div class="benefits">

            <div class="benefit">
                <i class="bi bi-check-circle-fill"></i>
                <span>Discover available research grants</span>
            </div>

            <div class="benefit">
                <i class="bi bi-check-circle-fill"></i>
                <span>Track your grant applications</span>
            </div>

            <div class="benefit">
                <i class="bi bi-check-circle-fill"></i>
                <span>Collaborate with other researchers</span>
            </div>

            <div class="benefit">
                <i class="bi bi-check-circle-fill"></i>
                <span>Build stronger research partnerships</span>
            </div>

        </div>

    </div>

    <!-- REGISTRATION FORM -->

    <div class="form-panel">

        <div class="form-heading">

            <h2>Create Your Account</h2>

            <p>
                Register with GrantConnect and start exploring
                research opportunities.
            </p>

        </div>

        <?php if ($message !== ""): ?>

            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?>">

                <i class="bi <?php echo $message_type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> me-2"></i>

                <?php echo e($message); ?>

            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <!-- BASIC INFORMATION -->

            <h5 class="section-heading">
                <i class="bi bi-person-circle"></i>
                Basic Account Information
            </h5>

            <div class="mb-3">

                <label class="form-label">Full Name *</label>

                <input
                    type="text"
                    name="full_name"
                    class="form-control"
                    placeholder="Enter your full name"
                    value="<?php echo e($full_name); ?>"
                    maxlength="150"
                    autocomplete="name"
                    required
                >

            </div>

            <div class="mb-3">

                <label class="form-label">Email Address *</label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter your email address"
                    value="<?php echo e($email); ?>"
                    autocomplete="email"
                    required
                >

            </div>

            <div class="mb-3">

                <label class="form-label">Phone Number *</label>

                <input
                    type="tel"
                    name="phone_number"
                    class="form-control"
                    placeholder="0712345678"
                    value="<?php echo e($phone_number); ?>"
                    maxlength="10"
                    minlength="10"
                    pattern="[0-9]{10}"
                    inputmode="numeric"
                    autocomplete="tel"
                    title="Enter exactly 10 digits"
                    required
                >

            </div>

            <div class="mb-3">

                <label class="form-label">Institution *</label>

                <input
                    type="text"
                    name="institution"
                    class="form-control"
                    placeholder="Enter your institution"
                    value="<?php echo e($institution); ?>"
                    required
                >

            </div>

            <div class="mb-3">

                <label class="form-label">Select Your Role *</label>

                <select
                    name="role"
                    class="form-control"
                    required
                >

                    <option value="Researcher" selected>
                        Researcher
                    </option>

                </select>

                <small class="helper-text">
                    Public registration is currently available to Researchers only.
                </small>

            </div>

            <!-- PROFESSIONAL RESEARCH PROFILE -->

            <h5 class="section-heading">

                <i class="bi bi-mortarboard-fill"></i>

                Professional Research Profile

            </h5>

            <div class="mb-3">

                <label class="form-label">
                    ORCID Profile Link
                    <span class="text-muted">(Optional)</span>
                </label>

                <input
                    type="url"
                    name="orcid_link"
                    class="form-control"
                    placeholder="https://orcid.org/0000-0000-0000-0000"
                    value="<?php echo e($orcid_link); ?>"
                >

                <small class="helper-text">
                    Enter your ORCID researcher identification profile URL.
                </small>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    LinkedIn Profile Link
                    <span class="text-muted">(Optional)</span>
                </label>

                <input
                    type="url"
                    name="linkedin_link"
                    class="form-control"
                    placeholder="https://www.linkedin.com/in/your-profile"
                    value="<?php echo e($linkedin_link); ?>"
                >

                <small class="helper-text">
                    Add your professional LinkedIn profile URL.
                </small>

            </div>

            <div class="mb-3 bio-field">

                <label class="form-label">
                    Biography
                    <span class="text-muted">(Maximum 100 words)</span>
                </label>

                <textarea
                    name="bio"
                    id="bio"
                    class="form-control"
                    placeholder="Briefly describe your academic background, research interests, experience and professional achievements..."
                    maxlength="2000"
                ><?php echo e($bio); ?></textarea>

                <div class="word-counter" id="wordCounter">
                    0 / 100 words
                </div>

                <small class="helper-text">
                    Write a short professional introduction about yourself.
                </small>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Area of Specialization *
                </label>

                <input
                    type="text"
                    name="specialization"
                    class="form-control"
                    placeholder="e.g. Artificial Intelligence, Cybersecurity, Networking"
                    value="<?php echo e($specialization); ?>"
                    maxlength="150"
                    required
                >

                <small class="helper-text">
                    Specify your main academic or professional research area.
                </small>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Highest Degree Attained *
                </label>

                <select
                    name="highest_degree"
                    class="form-control"
                    required
                >

                    <option value="">Select your highest degree</option>

                    <?php foreach ($degree_options as $degree): ?>

                        <option
                            value="<?php echo e($degree); ?>"
                            <?php echo $highest_degree === $degree ? 'selected' : ''; ?>
                        >

                            <?php echo e($degree); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- PASSWORD -->

            <h5 class="section-heading">

                <i class="bi bi-shield-lock-fill"></i>

                Account Security

            </h5>

            <div class="mb-3">

                <label class="form-label">Password *</label>

                <div class="input-group">

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Enter at least 6 characters"
                        minlength="6"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        class="btn password-toggle"
                        type="button"
                        onclick="togglePassword()"
                    >

                        <i class="bi bi-eye" id="eyeIcon"></i>

                    </button>

                </div>

            </div>

            <!-- REGISTER BUTTON -->

            <button
                type="submit"
                name="register"
                value="1"
                class="register-btn"
            >

                <i class="bi bi-person-plus-fill me-2"></i>

                Create Account

            </button>

        </form>

        <div class="login-link">

            Already have an account?

            <a href="login.php">Login here</a>

        </div>

        <div class="footer-note">

            © <?php echo date("Y"); ?> GrantConnect.
            Research opportunities made accessible.

        </div>

    </div>

</div>

</div>

<script>

// Show or hide password
function togglePassword() {

    const password = document.getElementById("password");
    const eyeIcon = document.getElementById("eyeIcon");

    if (password.type === "password") {

        password.type = "text";

        eyeIcon.classList.remove("bi-eye");
        eyeIcon.classList.add("bi-eye-slash");

    } else {

        password.type = "password";

        eyeIcon.classList.remove("bi-eye-slash");
        eyeIcon.classList.add("bi-eye");

    }
}

// Biography word counter
const bioInput = document.getElementById("bio");
const wordCounter = document.getElementById("wordCounter");

function updateWordCounter() {

    const text = bioInput.value.trim();

    const words = text === ""
        ? []
        : text.split(/\s+/);

    const count = words.length;

    wordCounter.textContent = count + " / 100 words";

    if (count > 100) {

        wordCounter.classList.add("limit-reached");

    } else {

        wordCounter.classList.remove("limit-reached");

    }
}

bioInput.addEventListener("input", updateWordCounter);

updateWordCounter();

</script>

</body>
</html>

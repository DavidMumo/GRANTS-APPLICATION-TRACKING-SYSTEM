
<?php
session_start();

// Prevent browser caching of the login page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

require_once "db_connect.php";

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

// Redirect users who are already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {

    if ($_SESSION['role'] === 'Administrator') {
        header("Location: admin_dashboard.php");
        exit();

    } elseif ($_SESSION['role'] === 'Researcher') {
        header("Location: dashboard.php");
        exit();
    }
}

// Default login fields are empty
$email = "";
$selected_role = "";

// Process login form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');
    $remember = isset($_POST['remember']);

    $selected_role = $role;

    // Validate required fields
    if (empty($email) || empty($password) || empty($role)) {

        $message = "Please fill in all the required fields.";
        $message_type = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } elseif (!in_array($role, ['Researcher', 'Administrator'], true)) {

        $message = "Please select a valid account type.";
        $message_type = "danger";

    } else {

        // Find user using email and selected role
        $sql = "SELECT user_id, full_name, email, password, role
                FROM users
                WHERE email = ? AND role = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            $message = "A system error occurred. Please try again.";
            $message_type = "danger";

        } else {

            $stmt->bind_param("ss", $email, $role);

            if ($stmt->execute()) {

                $result = $stmt->get_result();

                if ($result && $result->num_rows === 1) {

                    $user = $result->fetch_assoc();

                    // Verify password
                    if (password_verify($password, $user['password'])) {

                        // Regenerate session ID after successful login
                        session_regenerate_id(true);

                        // Store authenticated user details
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['fullname'] = $user['full_name'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['role'] = $user['role'];

                        // Remember email only for the current session
                        if ($remember) {
                            $_SESSION['remembered_email'] = $email;
                        } else {
                            unset($_SESSION['remembered_email']);
                        }

                        $stmt->close();

                        // Redirect according to user role
                        if ($user['role'] === 'Administrator') {

                            header("Location: admin_dashboard.php");
                            exit();

                        } elseif ($user['role'] === 'Researcher') {

                            header("Location: dashboard.php");
                            exit();
                        }

                    } else {

                        $message = "Incorrect email or password.";
                        $message_type = "danger";
                    }

                } else {

                    $message = "Incorrect email or password.";
                    $message_type = "danger";
                }

            } else {

                $message = "Unable to process your login. Please try again.";
                $message_type = "danger";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | GrantConnect</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #eaf1ff, #f5f7fb);
            font-family: Arial, sans-serif;
        }

        .login-wrapper {
            width: 100%;
            max-width: 850px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: #fff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.12);
        }

        .welcome-panel {
            background: linear-gradient(145deg, #102b55, #1765ad);
            color: white;
            padding: 45px 35px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .welcome-panel h1 {
            font-size: 30px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .welcome-panel p {
            line-height: 1.7;
            color: #e4edff;
        }

        .welcome-icon {
            font-size: 55px;
            margin-bottom: 22px;
        }

        .login-panel {
            padding: 40px 35px;
        }

        .login-panel h2 {
            color: #17345d;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .form-label {
            font-weight: 600;
            color: #34445a;
        }

        .form-control,
        .form-select {
            min-height: 45px;
            border-radius: 8px;
        }

        .input-group .btn {
            border-color: #ced4da;
        }

        .login-btn {
            width: 100%;
            min-height: 46px;
            border: none;
            border-radius: 8px;
            background: #1765ad;
            color: white;
            font-weight: 600;
            transition: 0.2s;
        }

        .login-btn:hover {
            background: #102b55;
        }

        .forgot-link,
        .register-link {
            color: #1765ad;
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-link:hover,
        .register-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 700px) {

            .login-wrapper {
                grid-template-columns: 1fr;
                max-width: 450px;
            }

            .welcome-panel {
                padding: 28px;
            }

            .welcome-panel h1 {
                font-size: 24px;
            }

            .welcome-icon {
                font-size: 40px;
                margin-bottom: 12px;
            }

            .login-panel {
                padding: 30px 25px;
            }
        }

    </style>

</head>

<body>

<div class="login-wrapper">

    <!-- Welcome Section -->
    <div class="welcome-panel">

        <div class="welcome-icon">
            <i class="bi bi-mortarboard-fill"></i>
        </div>

        <h1>Welcome to GrantConnect</h1>

        <p>
            Your central platform for discovering grant opportunities,
            tracking applications, and building meaningful research
            collaborations.
        </p>

        <p class="mt-3 mb-0">
            <i class="bi bi-check-circle-fill me-2"></i>
            Manage your research opportunities in one place.
        </p>

    </div>


    <!-- Login Section -->
    <div class="login-panel">

        <h2>Sign in</h2>

        <p class="subtitle">
            Enter your account details to continue.
        </p>


        <!-- Display login messages -->
        <?php if (!empty($message)): ?>

            <div
                class="alert alert-<?php echo e($message_type); ?> alert-dismissible fade show"
                role="alert"
            >

                <?php echo e($message); ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"
                ></button>

            </div>

        <?php endif; ?>


        <!-- Login Form -->
        <form
            method="POST"
            action="login.php"
            autocomplete="off"
        >

            <!-- Account Role -->
            <div class="mb-3">

                <label for="role" class="form-label">
                    Role
                </label>

                <select
                    name="role"
                    id="role"
                    class="form-select"
                    required
                >

                    <option value="">
                        Select account type
                    </option>

                    <option
                        value="Researcher"
                        <?php echo ($selected_role === 'Researcher') ? 'selected' : ''; ?>
                    >
                        Researcher
                    </option>

                    <option
                        value="Administrator"
                        <?php echo ($selected_role === 'Administrator') ? 'selected' : ''; ?>
                    >
                        Administrator
                    </option>

                </select>

            </div>


            <!-- Email Address -->
            <div class="mb-3">

                <label for="email" class="form-label">
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    class="form-control"
                    placeholder="Enter your email"
                    value="<?php echo e($email); ?>"
                    autocomplete="off"
                    required
                >

            </div>


            <!-- Password -->
            <div class="mb-3">

                <label for="password" class="form-label">
                    Password
                </label>

                <div class="input-group">

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Enter your password"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        class="btn btn-outline-secondary"
                        type="button"
                        id="togglePassword"
                        aria-label="Show password"
                    >

                        <i class="bi bi-eye" id="eyeIcon"></i>

                    </button>

                </div>

            </div>


            <!-- Remember Me and Forgot Password -->
            <div class="d-flex justify-content-between align-items-center mb-4">

                <div class="form-check">

                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remember"
                        id="remember"
                        value="1"
                    >

                    <label class="form-check-label" for="remember">
                        Remember Me
                    </label>

                </div>

                <a href="forgot_password.php" class="forgot-link">
                    Forgot Password?
                </a>

            </div>


            <!-- Login Button -->
            <button type="submit" class="login-btn">

                <i class="bi bi-box-arrow-in-right me-2"></i>

                Login

            </button>

        </form>


        <!-- Registration Link -->
        <div class="text-center mt-4">

            <span class="text-muted">
                Don't have an account?
            </span>

            <a href="register.php" class="register-link">
                Register
            </a>

        </div>

    </div>

</div>


<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- Password Visibility -->
<script>

    const togglePassword = document.getElementById('togglePassword');

    const passwordInput = document.getElementById('password');

    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {

        const isPassword = passwordInput.type === 'password';

        passwordInput.type = isPassword ? 'text' : 'password';

        eyeIcon.classList.toggle('bi-eye', !isPassword);

        eyeIcon.classList.toggle('bi-eye-slash', isPassword);

        togglePassword.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );

    });

</script>

</body>
</html>

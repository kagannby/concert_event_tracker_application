<?php
session_start();
require_once 'config/auth.php';
require_once 'config/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'admin') {
        redirect('/admin/dashboard.php');
    } elseif ($role === 'organizer') {
        redirect('/organizer/dashboard.php');
    } else {
        redirect('/attendee/my_registrations.php');
    }
}

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($email)) {
        $errors['email'] = 'Email is required.';
    } elseif (!validateEmail($email)) {
        $errors['email'] = 'Invalid email format.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        $result = authenticateUser($email, $password);

        if ($result['success']) {
            setFlashMessage('Welcome back, ' . $_SESSION['full_name'] . '!', 'success');

            // Redirect based on role
            $role = getCurrentUserRole();
            if ($role === 'admin') {
                redirect('/admin/dashboard.php');
            } elseif ($role === 'organizer') {
                redirect('/organizer/dashboard.php');
            } else {
                redirect('/attendee/my_registrations.php');
            }
        } else {
            $errors['general'] = $result['error'];
        }
    }
}

$page_title = 'Login - Concert Tracker';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="text-center mb-4">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </h2>

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($errors['general']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input
                            type="email"
                            class="form-control <?php echo isset($errors['email']) ? 'sticky-error' : ''; ?>"
                            id="email"
                            name="email"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="error-message"><?php echo $errors['email']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control <?php echo isset($errors['password']) ? 'sticky-error' : ''; ?>"
                            id="password"
                            name="password"
                            required>
                        <?php if (isset($errors['password'])): ?>
                            <div class="error-message"><?php echo $errors['password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </button>
                </form>

                <div class="text-center">
                    <p class="mb-0">Don't have an account?</p>
                    <a href="/register.php" class="btn btn-outline-secondary w-100 mt-2">
                        Create Account
                    </a>
                </div>

                <hr class="my-4">

                <div class="text-center">
                    <small class="text-muted">Demo Accounts (Password: admin123)</small>
                    <ul class="list-unstyled mt-2 small">
                        <li><strong>Admin:</strong> admin@concerttracker.com</li>
                        <li><strong>Organizer:</strong> livemusicinc@example.com</li>
                        <li><strong>Attendee:</strong> alice@example.com</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

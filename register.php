<?php
session_start();
require_once 'config/auth.php';
require_once 'config/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/index.php');
}

$email = '';
$full_name = '';
$role = 'attendee';
$organization_name = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $full_name = sanitize($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = sanitize($_POST['role'] ?? 'attendee');
    $organization_name = sanitize($_POST['organization_name'] ?? '');

    // Validation
    if (empty($email)) {
        $errors['email'] = 'Email is required.';
    } elseif (!validateEmail($email)) {
        $errors['email'] = 'Invalid email format.';
    }

    if (empty($full_name)) {
        $errors['full_name'] = 'Full name is required.';
    } elseif (strlen($full_name) < 2) {
        $errors['full_name'] = 'Full name must be at least 2 characters.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }

    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!in_array($role, ['attendee', 'organizer'])) {
        $errors['role'] = 'Invalid role selected.';
    }

    if ($role === 'organizer') {
        if (empty($organization_name)) {
            $errors['organization_name'] = 'Organization name is required for organizers.';
        } elseif (strlen($organization_name) < 2) {
            $errors['organization_name'] = 'Organization name must be at least 2 characters.';
        }
    }

    if (empty($errors)) {
        $result = registerUser($email, $password, $full_name, $role, $organization_name);

        if ($result['success']) {
            if ($result['approval_status'] === 'pending') {
                setFlashMessage('Registration successful! Your organizer account is pending admin approval.', 'success');
            } else {
                setFlashMessage('Registration successful! You can now log in.', 'success');
            }
            redirect('/login.php');
        } else {
            $errors['general'] = $result['error'];
        }
    }
}

$page_title = 'Register - Concert Tracker';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="text-center mb-4">
                    <i class="bi bi-person-plus"></i> Create Account
                </h2>

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($errors['general']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input
                            type="text"
                            class="form-control <?php echo isset($errors['full_name']) ? 'sticky-error' : ''; ?>"
                            id="full_name"
                            name="full_name"
                            value="<?php echo htmlspecialchars($full_name); ?>"
                            required>
                        <?php if (isset($errors['full_name'])): ?>
                            <div class="error-message"><?php echo $errors['full_name']; ?></div>
                        <?php endif; ?>
                    </div>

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
                        <label for="role" class="form-label">Register As</label>
                        <select
                            class="form-select <?php echo isset($errors['role']) ? 'sticky-error' : ''; ?>"
                            id="role"
                            name="role"
                            required>
                            <option value="attendee" <?php echo ($role === 'attendee') ? 'selected' : ''; ?>>
                                Attendee (Event Browser)
                            </option>
                            <option value="organizer" <?php echo ($role === 'organizer') ? 'selected' : ''; ?>>
                                Event Organizer
                            </option>
                        </select>
                        <?php if (isset($errors['role'])): ?>
                            <div class="error-message"><?php echo $errors['role']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3" id="organization-field" style="display: none;">
                        <label for="organization_name" class="form-label">Organization Name</label>
                        <input
                            type="text"
                            class="form-control <?php echo isset($errors['organization_name']) ? 'sticky-error' : ''; ?>"
                            id="organization_name"
                            name="organization_name"
                            value="<?php echo htmlspecialchars($organization_name); ?>">
                        <small class="form-text text-muted">
                            Note: Organizer accounts require admin approval before you can create events.
                        </small>
                        <?php if (isset($errors['organization_name'])): ?>
                            <div class="error-message"><?php echo $errors['organization_name']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control <?php echo isset($errors['password']) ? 'sticky-error' : ''; ?>"
                            id="password"
                            name="password"
                            minlength="6"
                            required>
                        <small class="form-text text-muted">Minimum 6 characters</small>
                        <?php if (isset($errors['password'])): ?>
                            <div class="error-message"><?php echo $errors['password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input
                            type="password"
                            class="form-control <?php echo isset($errors['confirm_password']) ? 'sticky-error' : ''; ?>"
                            id="confirm_password"
                            name="confirm_password"
                            required>
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="error-message"><?php echo $errors['confirm_password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="bi bi-person-plus"></i> Register
                    </button>
                </form>

                <div class="text-center">
                    <p class="mb-0">Already have an account?</p>
                    <a href="/login.php" class="btn btn-outline-secondary w-100 mt-2">
                        Login Here
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

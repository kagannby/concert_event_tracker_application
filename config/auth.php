<?php
/**
 * Authentication Functions
 */

require_once 'database.php';

/**
 * Authenticate user login
 */
function authenticateUser($email, $password) {
    $conn = getConnection();
    $email = escapeString($conn, $email);

    $query = "SELECT user_id, email, password, role, full_name, approval_status, is_active
              FROM users
              WHERE email = '$email'";

    $result = $conn->query($query);

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Check if account is active
        if (!$user['is_active']) {
            closeConnection($conn);
            return ['success' => false, 'error' => 'Your account has been deactivated.'];
        }

        // Verify password (PLAIN TEXT - for demo only, NOT secure!)
        if ($password === $user['password']) {
            // Check organizer approval status
            if ($user['role'] === 'organizer' && $user['approval_status'] !== 'approved') {
                closeConnection($conn);
                $status_msg = $user['approval_status'] === 'pending'
                    ? 'Your organizer account is pending approval.'
                    : 'Your organizer account has been rejected.';
                return ['success' => false, 'error' => $status_msg];
            }

            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];

            closeConnection($conn);
            return ['success' => true, 'user' => $user];
        }
    }

    closeConnection($conn);
    return ['success' => false, 'error' => 'Invalid email or password.'];
}

/**
 * Register new user
 */
function registerUser($email, $password, $full_name, $role, $organization_name = null) {
    $conn = getConnection();

    // Check if email already exists
    $email_escaped = escapeString($conn, $email);
    $check_query = "SELECT user_id FROM users WHERE email = '$email_escaped'";
    $check_result = $conn->query($check_query);

    if ($check_result->num_rows > 0) {
        closeConnection($conn);
        return ['success' => false, 'error' => 'Email already registered.'];
    }

    // Store password as plain text (DEMO ONLY - NOT secure!)
    $password_escaped = escapeString($conn, $password);

    // Escape inputs
    $full_name = escapeString($conn, $full_name);
    $role = escapeString($conn, $role);

    // Set approval status
    $approval_status = ($role === 'organizer') ? 'pending' : 'approved';

    // Build query
    if ($organization_name && $role === 'organizer') {
        $organization_name = escapeString($conn, $organization_name);
        $query = "INSERT INTO users (email, password, role, full_name, organization_name, approval_status)
                  VALUES ('$email_escaped', '$password_escaped', '$role', '$full_name', '$organization_name', '$approval_status')";
    } else {
        $query = "INSERT INTO users (email, password, role, full_name, approval_status)
                  VALUES ('$email_escaped', '$password_escaped', '$role', '$full_name', '$approval_status')";
    }

    if ($conn->query($query)) {
        $user_id = $conn->insert_id;
        closeConnection($conn);
        return ['success' => true, 'user_id' => $user_id, 'approval_status' => $approval_status];
    }

    $error = $conn->error;
    closeConnection($conn);
    return ['success' => false, 'error' => 'Registration failed: ' . $error];
}

/**
 * Logout user
 */
function logoutUser() {
    session_unset();
    session_destroy();
}

/**
 * Get user by ID
 */
function getUserById($user_id) {
    $conn = getConnection();
    $user_id = intval($user_id);

    $query = "SELECT user_id, email, role, full_name, organization_name, approval_status, is_active, created_at
              FROM users
              WHERE user_id = $user_id";

    $result = $conn->query($query);

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        closeConnection($conn);
        return $user;
    }

    closeConnection($conn);
    return null;
}
?>

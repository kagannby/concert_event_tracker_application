<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

$event_id = intval($_GET['id'] ?? 0);
$conn = getConnection();

// Get event details
$result = $conn->query("SELECT e.*, u.full_name AS organizer_name, u.organization_name,
                        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as registration_count
                        FROM events e
                        JOIN users u ON e.organizer_id = u.user_id
                        WHERE e.event_id = $event_id AND e.approval_status = 'approved'");

if ($result->num_rows === 0) {
    closeConnection($conn);
    setFlashMessage('Event not found.', 'error');
    redirect('/index.php');
}

$event = $result->fetch_assoc();

// Check if user is registered (only for logged-in attendees)
$is_registered = false;
if (isLoggedIn() && hasRole('attendee')) {
    $user_id = getCurrentUserId();
    $result = $conn->query("SELECT * FROM event_registrations WHERE event_id = $event_id AND user_id = $user_id");
    $is_registered = $result->num_rows > 0;
}

// Handle registration/cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && hasRole('attendee')) {
    $action = $_POST['action'] ?? '';
    $user_id = getCurrentUserId();

    if ($action === 'register' && !$is_registered) {
        $sql = "INSERT INTO event_registrations (event_id, user_id) VALUES ($event_id, $user_id)";
        if ($conn->query($sql)) {
            setFlashMessage('Successfully registered for the event!', 'success');
            redirect("/attendee/event_details.php?id=$event_id");
        }
    } elseif ($action === 'cancel' && $is_registered) {
        $sql = "DELETE FROM event_registrations WHERE event_id = $event_id AND user_id = $user_id";
        if ($conn->query($sql)) {
            setFlashMessage('Registration cancelled.', 'info');
            redirect("/attendee/event_details.php?id=$event_id");
        }
    }
}

closeConnection($conn);

$page_title = htmlspecialchars($event['title']) . ' - Concert Tracker';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <?php if ($event['poster_image']): ?>
                <img
                    src="/uploads/<?php echo htmlspecialchars($event['poster_image']); ?>"
                    class="card-img-top event-poster-large"
                    alt="<?php echo htmlspecialchars($event['title']); ?>">
            <?php endif; ?>

            <div class="card-body">
                <h1 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h1>
                <h4 class="card-subtitle mb-3 text-muted">
                    <i class="bi bi-person"></i> <?php echo htmlspecialchars($event['artist']); ?>
                </h4>

                <?php if ($event['description']): ?>
                    <div class="mb-4">
                        <h5>About This Event</h5>
                        <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                    </div>
                <?php endif; ?>

                <hr>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6><i class="bi bi-calendar3"></i> Date & Time</h6>
                        <p class="mb-0"><?php echo formatDate($event['event_date']); ?></p>
                        <p><?php echo formatTime($event['event_time']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="bi bi-geo-alt"></i> Location</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($event['venue_name']); ?></p>
                        <p><?php echo htmlspecialchars($event['location']); ?></p>
                    </div>
                </div>

                <div class="mb-3">
                    <h6><i class="bi bi-building"></i> Organized By</h6>
                    <p><?php echo htmlspecialchars($event['organization_name'] ?? $event['organizer_name']); ?></p>
                </div>

                <div class="mb-3">
                    <h6><i class="bi bi-people"></i> Attendees</h6>
                    <p><?php echo $event['registration_count']; ?> people registered</p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <?php if (isLoggedIn() && hasRole('attendee')): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Registration</h5>
                    <?php if ($is_registered): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill"></i> You are registered for this event!
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit" class="btn btn-warning w-100" onclick="return confirm('Cancel your registration?');">
                                <i class="bi bi-x-circle"></i> Cancel Registration
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="card-text">Register for this event to secure your spot!</p>
                        <form method="POST">
                            <input type="hidden" name="action" value="register">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-calendar-check"></i> Register Now
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif (!isLoggedIn()): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Want to Attend?</h5>
                    <p class="card-text">Please log in or create an account to register for this event.</p>
                    <a href="/login.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a>
                    <a href="/register.php" class="btn btn-outline-primary w-100">
                        <i class="bi bi-person-plus"></i> Create Account
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <div class="card bg-light">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-info-circle"></i> Event Info</h6>
                <ul class="list-unstyled mb-0 small">
                    <li><strong>Created:</strong> <?php echo date('M j, Y', strtotime($event['created_at'])); ?></li>
                    <li><strong>Last Updated:</strong> <?php echo date('M j, Y', strtotime($event['updated_at'])); ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col">
        <a href="/index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Events
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

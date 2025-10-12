<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('organizer');

$event_id = intval($_GET['id'] ?? 0);
$conn = getConnection();
$user_id = getCurrentUserId();

// Get event and verify ownership
$result = $conn->query("SELECT * FROM events WHERE event_id = $event_id AND organizer_id = $user_id");
if ($result->num_rows === 0) {
    closeConnection($conn);
    setFlashMessage('Event not found or access denied.', 'error');
    redirect('/organizer/dashboard.php');
}

$event = $result->fetch_assoc();

// Get attendees
$attendees = [];
$result = $conn->query("SELECT u.full_name, u.email, er.registered_at
                        FROM event_registrations er
                        JOIN users u ON er.user_id = u.user_id
                        WHERE er.event_id = $event_id
                        ORDER BY er.registered_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $attendees[] = $row;
    }
}

closeConnection($conn);

$page_title = 'Event Attendees - Organizer';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-people"></i> Event Attendees
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/organizer/dashboard.php">My Events</a></li>
                <li class="breadcrumb-item active">Attendees</li>
            </ol>
        </nav>
    </div>
</div>

<!-- Event Info Card -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-2">
                <?php if ($event['poster_image']): ?>
                    <img
                        src="/uploads/<?php echo htmlspecialchars($event['poster_image']); ?>"
                        class="img-fluid rounded"
                        alt="<?php echo htmlspecialchars($event['title']); ?>">
                <?php else: ?>
                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center rounded" style="height: 120px;">
                        <i class="bi bi-music-note-beamed" style="font-size: 2rem;"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-10">
                <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                <p class="mb-1"><i class="bi bi-person"></i> <?php echo htmlspecialchars($event['artist']); ?></p>
                <p class="mb-1"><i class="bi bi-calendar3"></i> <?php echo formatDate($event['event_date']); ?> at <?php echo formatTime($event['event_time']); ?></p>
                <p class="mb-0"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($event['venue_name']); ?>, <?php echo htmlspecialchars($event['location']); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Attendees List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-people-fill"></i> Registered Attendees (<?php echo count($attendees); ?>)
        </h5>
    </div>
    <div class="card-body">
        <?php if (count($attendees) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Registered Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendees as $index => $attendee): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($attendee['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($attendee['email']); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($attendee['registered_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No attendees have registered for this event yet.
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mt-3">
    <a href="/organizer/dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to My Events
    </a>
</div>

<?php include '../includes/footer.php'; ?>

<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('attendee');

$conn = getConnection();
$user_id = getCurrentUserId();

// Get registered events
$events = [];
$result = $conn->query("SELECT e.*, u.full_name AS organizer_name, u.organization_name, er.registered_at
                        FROM event_registrations er
                        JOIN events e ON er.event_id = e.event_id
                        JOIN users u ON e.organizer_id = u.user_id
                        WHERE er.user_id = $user_id
                        ORDER BY e.event_date ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

closeConnection($conn);

$page_title = 'My Registrations - Attendee';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-calendar-check"></i> My Registrations
        </h1>
        <p class="lead">Events you've registered to attend</p>
    </div>
</div>

<?php if (count($events) > 0): ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($events as $event): ?>
            <div class="col">
                <div class="card event-card h-100">
                    <?php if ($event['poster_image']): ?>
                        <img
                            src="/uploads/<?php echo htmlspecialchars($event['poster_image']); ?>"
                            class="card-img-top event-poster"
                            alt="<?php echo htmlspecialchars($event['title']); ?>">
                    <?php else: ?>
                        <div class="card-img-top event-poster bg-secondary d-flex align-items-center justify-content-center">
                            <i class="bi bi-music-note-beamed text-white" style="font-size: 3rem;"></i>
                        </div>
                    <?php endif; ?>

                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                        <h6 class="card-subtitle mb-2 text-muted">
                            <i class="bi bi-person"></i> <?php echo htmlspecialchars($event['artist']); ?>
                        </h6>

                        <div class="event-meta mb-2">
                            <div><i class="bi bi-calendar3"></i> <?php echo formatDate($event['event_date']); ?></div>
                            <div><i class="bi bi-clock"></i> <?php echo formatTime($event['event_time']); ?></div>
                            <div><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($event['venue_name']); ?></div>
                            <div><i class="bi bi-pin-map"></i> <?php echo htmlspecialchars($event['location']); ?></div>
                        </div>

                        <div class="mb-2">
                            <small class="text-success">
                                <i class="bi bi-check-circle-fill"></i> Registered on <?php echo date('M j, Y', strtotime($event['registered_at'])); ?>
                            </small>
                        </div>

                        <small class="text-muted">
                            Organized by: <?php echo htmlspecialchars($event['organization_name'] ?? $event['organizer_name']); ?>
                        </small>
                    </div>

                    <div class="card-footer bg-transparent">
                        <a href="/attendee/event_details.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-info-circle"></i> View Details
                        </a>
                        <form method="POST" action="/attendee/event_details.php?id=<?php echo $event['event_id']; ?>">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit" class="btn btn-outline-danger w-100 btn-sm" onclick="return confirm('Cancel your registration?');">
                                <i class="bi bi-x-circle"></i> Cancel Registration
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> You haven't registered for any events yet.
        <a href="/index.php" class="alert-link">Browse upcoming events</a> to find something you'd like to attend!
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

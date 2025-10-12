<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('organizer');

$conn = getConnection();
$user_id = getCurrentUserId();

// Get filter
$filter = sanitize($_GET['filter'] ?? 'all');

// Build query
$sql = "SELECT e.*,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as registration_count
        FROM events e
        WHERE e.organizer_id = $user_id";

if ($filter === 'pending') {
    $sql .= " AND e.approval_status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " AND e.approval_status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " AND e.approval_status = 'rejected'";
}

$sql .= " ORDER BY e.event_date DESC, e.created_at DESC";

$result = $conn->query($sql);
$events = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

// Get counts for tabs
$pending_count = $conn->query("SELECT COUNT(*) as count FROM events WHERE organizer_id = $user_id AND approval_status = 'pending'")->fetch_assoc()['count'];
$approved_count = $conn->query("SELECT COUNT(*) as count FROM events WHERE organizer_id = $user_id AND approval_status = 'approved'")->fetch_assoc()['count'];
$rejected_count = $conn->query("SELECT COUNT(*) as count FROM events WHERE organizer_id = $user_id AND approval_status = 'rejected'")->fetch_assoc()['count'];

closeConnection($conn);

$page_title = 'My Events - Organizer';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-calendar-event"></i> My Events
        </h1>
        <p class="lead">Manage your events and track registrations</p>
    </div>
    <div class="col-auto">
        <a href="/organizer/add_event.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add New Event
        </a>
    </div>
</div>

<!-- Filter Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" href="?filter=all">
            All Events (<?php echo count($events); ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'pending' ? 'active' : ''; ?>" href="?filter=pending">
            Pending (<?php echo $pending_count; ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'approved' ? 'active' : ''; ?>" href="?filter=approved">
            Approved (<?php echo $approved_count; ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'rejected' ? 'active' : ''; ?>" href="?filter=rejected">
            Rejected (<?php echo $rejected_count; ?>)
        </a>
    </li>
</ul>

<!-- Events List -->
<?php if (count($events) > 0): ?>
    <div class="row">
        <?php foreach ($events as $event): ?>
            <div class="col-md-12 mb-3">
                <div class="card">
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

                            <div class="col-md-7">
                                <h5 class="card-title mb-2">
                                    <?php echo htmlspecialchars($event['title']); ?>
                                    <span class="badge status-<?php echo $event['approval_status']; ?> ms-2">
                                        <?php echo ucfirst($event['approval_status']); ?>
                                    </span>
                                </h5>
                                <h6 class="card-subtitle mb-2 text-muted">
                                    <i class="bi bi-person"></i> <?php echo htmlspecialchars($event['artist']); ?>
                                </h6>
                                <div class="event-meta">
                                    <div><i class="bi bi-calendar3"></i> <?php echo formatDate($event['event_date']); ?> at <?php echo formatTime($event['event_time']); ?></div>
                                    <div><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($event['venue_name']); ?>, <?php echo htmlspecialchars($event['location']); ?></div>
                                    <div><i class="bi bi-people"></i> <?php echo $event['registration_count']; ?> attendees registered</div>
                                </div>
                            </div>

                            <div class="col-md-3 d-flex flex-column justify-content-center">
                                <div class="d-grid gap-2">
                                    <a href="/organizer/view_attendees.php?id=<?php echo $event['event_id']; ?>" class="btn btn-info">
                                        <i class="bi bi-people"></i> View Attendees
                                    </a>
                                    <a href="/organizer/edit_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <a href="/organizer/delete_event.php?id=<?php echo $event['event_id']; ?>"
                                       class="btn btn-danger"
                                       onclick="return confirmDelete('Delete this event?');">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No events found.
        <?php if ($filter !== 'all'): ?>
            <a href="dashboard.php" class="alert-link">View all events</a>
        <?php else: ?>
            <a href="/organizer/add_event.php" class="alert-link">Create your first event</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

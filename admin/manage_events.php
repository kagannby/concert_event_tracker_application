<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('admin');

$conn = getConnection();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $event_id = intval($_POST['event_id'] ?? 0);

    if ($event_id > 0) {
        if ($action === 'approve') {
            $sql = "UPDATE events SET approval_status = 'approved' WHERE event_id = $event_id";
            if ($conn->query($sql)) {
                setFlashMessage('Event approved successfully.', 'success');
            }
        } elseif ($action === 'reject') {
            $sql = "UPDATE events SET approval_status = 'rejected' WHERE event_id = $event_id";
            if ($conn->query($sql)) {
                setFlashMessage('Event rejected.', 'warning');
            }
        } elseif ($action === 'delete') {
            // Get poster image before deleting
            $result = $conn->query("SELECT poster_image FROM events WHERE event_id = $event_id");
            if ($result && $row = $result->fetch_assoc()) {
                if ($row['poster_image']) {
                    $image_path = '../uploads/' . $row['poster_image'];
                    if (file_exists($image_path)) {
                        unlink($image_path);
                    }
                }
            }

            $sql = "DELETE FROM events WHERE event_id = $event_id";
            if ($conn->query($sql)) {
                setFlashMessage('Event deleted successfully.', 'success');
            }
        }
        redirect('/admin/manage_events.php');
    }
}

// Get filter
$filter = sanitize($_GET['filter'] ?? 'all');

// Build query
$sql = "SELECT e.*, u.full_name AS organizer_name, u.organization_name,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as registration_count
        FROM events e
        JOIN users u ON e.organizer_id = u.user_id";

if ($filter === 'pending') {
    $sql .= " WHERE e.approval_status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " WHERE e.approval_status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " WHERE e.approval_status = 'rejected'";
}

$sql .= " ORDER BY e.event_date DESC, e.created_at DESC";

$result = $conn->query($sql);
$events = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

closeConnection($conn);

$page_title = 'Manage Events - Admin';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-calendar-event"></i> Manage Events
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/admin/dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Manage Events</li>
            </ol>
        </nav>
    </div>
</div>

<!-- Filter Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" href="?filter=all">
            All Events
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'pending' ? 'active' : ''; ?>" href="?filter=pending">
            Pending Approval
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'approved' ? 'active' : ''; ?>" href="?filter=approved">
            Approved
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'rejected' ? 'active' : ''; ?>" href="?filter=rejected">
            Rejected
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
                                    <div><i class="bi bi-building"></i> Organized by: <?php echo htmlspecialchars($event['organization_name'] ?? $event['organizer_name']); ?></div>
                                    <div><i class="bi bi-people"></i> <?php echo $event['registration_count']; ?> attendees registered</div>
                                </div>
                            </div>

                            <div class="col-md-3 d-flex flex-column justify-content-center">
                                <div class="d-grid gap-2">
                                    <?php if ($event['approval_status'] === 'pending'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>
                                        </form>
                                        <form method="POST">
                                            <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-warning w-100">
                                                <i class="bi bi-x-lg"></i> Reject
                                            </button>
                                        </form>
                                    <?php elseif ($event['approval_status'] === 'approved'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-warning w-100">
                                                <i class="bi bi-x-lg"></i> Reject
                                            </button>
                                        </form>
                                    <?php elseif ($event['approval_status'] === 'rejected'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" onsubmit="return confirmDelete('Delete this event permanently?');">
                                        <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-danger w-100">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php if ($event['description']): ?>
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <p class="mb-0"><small><?php echo nl2br(htmlspecialchars($event['description'])); ?></small></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No events found for this filter.
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
